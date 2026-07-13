<?php
/**
 * Front-end scripts — pure client-side search.
 *
 * All search happens in the browser using a JSON index built by PHP at
 * page-load time. No AJAX, no REST, no external requests are made by
 * this plugin. This avoids WAF/Cloudflare 429 "scanner activity" errors.
 *
 * @package Cross_Site_Search
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ---------------------------------------------------------------
// Shared helpers
// ---------------------------------------------------------------

/**
 * Return all public post types that are not excluded from search.
 *
 * @return string[]
 */
function css_get_searchable_post_types() {
	return array_keys(
		get_post_types(
			array(
				'public'              => true,
				'exclude_from_search' => false,
			)
		)
	);
}

/**
 * Build a flat search index of local posts to pass to the browser.
 * Results are cached in a transient so the WP_Query only runs once per hour.
 *
 * Keys are intentionally short (t/u/e/s) to keep the inline JSON small.
 *
 * @param  int $limit Max posts to include. Default 300.
 * @return array[]  Each item: [ 't' => title, 'u' => url, 'e' => excerpt, 's' => 'local' ]
 */
function css_build_search_index( $limit = 300 ) {
	$cache_key = 'css_search_index_v3_' . get_current_blog_id();
	$cached    = get_transient( $cache_key );
	if ( false !== $cached ) {
		return $cached;
	}

	$posts = get_posts(
		array(
			'posts_per_page'         => $limit,
			'post_status'            => 'publish',
			'post_type'              => css_get_searchable_post_types(),
			'no_found_rows'          => true,  // skip COUNT(*) query
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'orderby'                => 'modified',
			'order'                  => 'DESC',
		)
	);

	$index = array();
	foreach ( $posts as $post ) {
		$title   = html_entity_decode( get_the_title( $post->ID ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		
		$excerpt = wp_strip_all_tags( get_the_excerpt( $post->ID ) );
		$excerpt = html_entity_decode( $excerpt, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$excerpt = str_replace( array( '&#8217;', '&#8216;', '&hellip;', '[&hellip;]', '[…]' ), array( "'", "'", '...', '', '' ), $excerpt );
		// Trim excerpt to ~25 words to keep JSON payload small.
		$excerpt = implode( ' ', array_slice( explode( ' ', $excerpt ), 0, 25 ) );

		// Extract content for full-text search, stripped of tags and shortcodes
		$content = strip_shortcodes( $post->post_content );
		$content = wp_strip_all_tags( $content );
		$content = html_entity_decode( $content, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$content = str_replace( array( '&#8217;', '&#8216;', '&hellip;' ), array( "'", "'", '...' ), $content );
		// Minify spaces and limit to a reasonable amount (e.g. 1000 words) so JSON doesn't get too large
		$content = preg_replace( '/\s+/', ' ', $content );
		$content = implode( ' ', array_slice( explode( ' ', $content ), 0, 1000 ) );

		$index[] = array(
			't' => $title,
			'u' => get_permalink( $post->ID ),
			'e' => $excerpt,
			'c' => $content,
			's' => 'local',
		);
	}

	// Cache for 1 hour. Clear automatically when posts are saved via the
	// save_post hook registered in the constructor below.
	set_transient( $cache_key, $index, HOUR_IN_SECONDS );

	return $index;
}

/**
 * Build an array of remote-site search links from configured endpoints.
 * Instead of fetching remote endpoints (which triggers WAF rate limits),
 * we provide a direct "?s=query" link for each remote domain so the user
 * can visit the remote site's native search results with one click.
 *
 * @param  array $endpoints Raw endpoint URLs from plugin options.
 * @return array[]  Each item: [ 'd' => domain, 'u' => base search URL ]
 */
function css_build_remote_links( $endpoints ) {
	$links = array();
	$seen  = array();

	foreach ( (array) $endpoints as $endpoint ) {
		$host   = wp_parse_url( $endpoint, PHP_URL_HOST );
		$scheme = wp_parse_url( $endpoint, PHP_URL_SCHEME );
		if ( empty( $host ) || isset( $seen[ $host ] ) ) {
			continue;
		}
		$seen[ $host ] = true;
		$links[]       = array(
			'd' => $host,
			'u' => ( $scheme ?: 'https' ) . '://' . $host . '/?s=',
		);
	}

	return $links;
}

// ---------------------------------------------------------------
// Ajax class — now manages ONLY asset enqueuing.
// AJAX / REST endpoints are kept but disabled by default so they
// can be re-enabled later without code changes.
// ---------------------------------------------------------------

/**
 * Manages front-end asset loading for the plugin.
 */
class CSS_Cross_Site_Search_Ajax {

	/**
	 * Plugin options.
	 *
	 * @var array
	 */
	private $options = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->options = wp_parse_args(
			get_option( CSS_Cross_Site_Search_Admin::OPTION_NAME, array() ),
			CSS_Cross_Site_Search_Admin::get_default_options()
		);

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'elementor/frontend/after_register_scripts', array( $this, 'enqueue_assets' ) );

		// Clear the search index transient whenever any post is saved/deleted,
		// so the in-page index stays up to date.
		add_action( 'save_post',    array( $this, 'clear_index_cache' ) );
		add_action( 'delete_post',  array( $this, 'clear_index_cache' ) );
		add_action( 'trash_post',   array( $this, 'clear_index_cache' ) );
	}

	/**
	 * Delete the cached search index transient.
	 *
	 * @return void
	 */
	public function clear_index_cache() {
		delete_transient( 'css_search_index_' . get_current_blog_id() );
	}

	/**
	 * Enqueue front-end assets and pass the search index to JavaScript.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		wp_register_style(
			'css-cross-site-search',
			CSS_CROSS_SITE_SEARCH_URL . 'assets/css/cross-site-search.css',
			array(),
			CSS_CROSS_SITE_SEARCH_VERSION
		);

		wp_register_script(
			'css-cross-site-search',
			CSS_CROSS_SITE_SEARCH_URL . 'assets/js/cross-site-search.js',
			array( 'jquery' ),
			CSS_CROSS_SITE_SEARCH_VERSION,
			true
		);

		$opts        = $this->options;
		$pse_enabled = ! empty( $opts['enable_google_pse'] ) && ! empty( $opts['google_pse_cx'] );
		$pse_cx      = $pse_enabled ? sanitize_text_field( $opts['google_pse_cx'] ) : '';

		// Build the local search index (cached per hour).
		$search_index = array();
		if ( ! empty( $opts['enable_local_search'] ) ) {
			$search_index = css_build_search_index( 300 );
		}

		// Build remote-site search links (no AJAX fetch — just links).
		$remote_links = array();
		if ( ! empty( $opts['endpoints'] ) && is_array( $opts['endpoints'] ) ) {
			$remote_links = css_build_remote_links( $opts['endpoints'] );
		}

		// Google PSE: pass a base search link so JS can open the CSE results
		// page in a new tab when the user clicks "See Google results".
		$google_search_base = '';
		if ( $pse_enabled ) {
			$google_search_base = 'https://cse.google.com/cse?cx=' . rawurlencode( $pse_cx ) . '&q=';
		}

		wp_localize_script(
			'css-cross-site-search',
			'cssCrossSiteSearch',
			array(
				// ---- Client-side index (no AJAX needed) ----
				'searchIndex'      => $search_index,
				'remoteLinks'      => $remote_links,

				// ---- Google PSE (opens CSE page in new tab — no embed, no requests) ----
				'googlePseEnabled' => $pse_enabled,
				'googleSearchBase' => $google_search_base,

				// ---- UI strings ----
				'noResults'        => __( 'No results found.', 'cross-site-search' ),
				'loadingText'      => __( 'Searching…', 'cross-site-search' ),
				'siteSearchUrl'    => home_url( '/' ),
			)
		);

		wp_enqueue_style( 'css-cross-site-search' );
		wp_enqueue_script( 'css-cross-site-search' );
	}

	// ---------------------------------------------------------------
	// AJAX / REST kept below but NOT hooked — re-enable by adding
	// the add_action() calls back to __construct() if ever needed.
	// ---------------------------------------------------------------

	/**
	 * Register REST route (currently unused).
	 *
	 * @return void
	 */
	public function register_rest_route() {
		register_rest_route(
			'cross-site-search/v1',
			'/search',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => 'cross_site_search_handler',
				'permission_callback' => '__return_true',
				'args'                => array(
					'q' => array(
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
						'validate_callback' => function( $v ) {
							return is_string( $v ) && strlen( trim( $v ) ) >= 2;
						},
					),
				),
			)
		);
	}

	/**
	 * AJAX fallback (currently unused).
	 *
	 * @return void
	 */
	public function handle_search() {
		check_ajax_referer( 'css_cross_site_search_nonce', 'nonce' );

		$keyword = isset( $_POST['term'] ) ? sanitize_text_field( wp_unslash( $_POST['term'] ) ) : '';

		if ( empty( $keyword ) || strlen( $keyword ) < 2 ) {
			wp_send_json_error( array( 'message' => __( 'Search term required (min 2 characters).', 'cross-site-search' ) ), 400 );
		}

		$results = array();
		if ( ! empty( $this->options['enable_local_search'] ) ) {
			$results = css_get_local_results( $keyword );
		}

		$final = css_dedupe_results( $results, 20 );
		wp_send_json_success( array( 'items' => $final ) );
	}

	/**
	 * Build a remote endpoint URL (currently unused).
	 *
	 * @param string $endpoint Base endpoint.
	 * @param string $keyword  Search term.
	 * @param array  $extra    Additional params.
	 * @return string
	 */
	private function build_request_url( $endpoint, $keyword, $extra = array() ) {
		$endpoint = esc_url_raw( $endpoint );
		if ( empty( $endpoint ) ) {
			return '';
		}
		return add_query_arg(
			array_merge( (array) $extra, array( 'search' => $keyword ) ),
			$endpoint
		);
	}
}

// ---------------------------------------------------------------
// Helpers kept for potential future use / re-activation
// ---------------------------------------------------------------

/**
 * Run a local WP_Query search and return normalized result items.
 *
 * @param string $query Search term.
 * @param int    $limit Max posts to return.
 * @return array
 */
function css_get_local_results( $query, $limit = 10 ) {
	$local = new WP_Query(
		array(
			's'                   => $query,
			'posts_per_page'      => $limit,
			'post_status'         => 'publish',
			'post_type'           => css_get_searchable_post_types(),
			'ignore_sticky_posts' => true,
		)
	);

	$results = array();

	if ( $local->have_posts() ) {
		while ( $local->have_posts() ) {
			$local->the_post();
			$post_id   = get_the_ID();
			$results[] = array(
				'title'   => wp_strip_all_tags( get_the_title( $post_id ) ),
				'slug'    => get_post_field( 'post_name', $post_id ),
				'type'    => get_post_type( $post_id ),
				'excerpt' => wp_strip_all_tags( get_the_excerpt( $post_id ) ),
				'url'     => esc_url_raw( get_permalink( $post_id ) ),
				'source'  => 'local',
			);
		}
		wp_reset_postdata();
	}

	return $results;
}

/**
 * De-duplicate results by URL and enforce a max limit.
 *
 * @param array $results Raw results array.
 * @param int   $limit   Max items.
 * @return array
 */
function css_dedupe_results( $results, $limit = 20 ) {
	$seen  = array();
	$final = array();

	foreach ( $results as $r ) {
		if ( empty( $r['url'] ) ) {
			continue;
		}
		$key = esc_url_raw( $r['url'] );
		if ( isset( $seen[ $key ] ) ) {
			continue;
		}
		$seen[ $key ] = true;
		$final[]      = $r;
		if ( count( $final ) >= $limit ) {
			break;
		}
	}

	return $final;
}

/**
 * REST callback — kept for re-activation, not currently hooked.
 *
 * @param WP_REST_Request $request REST request object.
 * @return WP_REST_Response
 */
function cross_site_search_handler( WP_REST_Request $request ) {
	$query = $request->get_param( 'q' );
	$query = is_string( $query ) ? sanitize_text_field( wp_unslash( $query ) ) : '';

	if ( empty( $query ) ) {
		return new WP_REST_Response(
			array(
				'items'   => array(),
				'message' => __( 'Search term required.', 'cross-site-search' ),
			),
			400
		);
	}

	$opts    = wp_parse_args(
		get_option( CSS_Cross_Site_Search_Admin::OPTION_NAME, array() ),
		CSS_Cross_Site_Search_Admin::get_default_options()
	);
	$results = array();

	if ( ! empty( $opts['enable_local_search'] ) ) {
		$results = css_get_local_results( $query );
	}

	$final         = css_dedupe_results( $results, 20 );
	$response_data = array( 'items' => $final );

	if ( empty( $final ) ) {
		$response_data['message'] = __( 'No results found.', 'cross-site-search' );
	}

	return new WP_REST_Response( $response_data, 200 );
}
