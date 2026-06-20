<?php
/**
 * Admin settings for Cross Site Search.
 *
 * @package Cross_Site_Search
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles plugin settings page.
 */
class CSS_Cross_Site_Search_Admin {

	const OPTION_NAME = 'css_cross_site_search_options';

	/**
	 * Cached options.
	 *
	 * @var array
	 */
	private $options = array();

	/**
	 * Boot hooks.
	 */
	public function __construct() {
		$this->options = wp_parse_args( get_option( self::OPTION_NAME, array() ), self::get_default_options() );
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Default plugin option values.
	 *
	 * @return array
	 */
	public static function get_default_options() {
		return array(
			'endpoints'           => array(),
			'custom_params'       => '',
			'enable_cache'        => false,
			'cache_duration'      => 5,
			'enable_local_search' => true,
			'enable_google_pse'   => false,
			'google_pse_cx'       => '',
			// google_pse_key removed — JS embed approach requires no API key.
		);
	}

	// ---------------------------------------------------------------
	// Encryption helpers (AES-256-CBC using AUTH_KEY from wp-config)
	// ---------------------------------------------------------------

	/**
	 * Encrypt a plain-text value.
	 *
	 * @param string $value Plain text.
	 * @return string       Base64-encoded cipher text, or original value if openssl unavailable.
	 */
	public static function encrypt_value( $value ) {
		if ( empty( $value ) || ! function_exists( 'openssl_encrypt' ) ) {
			return $value;
		}
		$secret = defined( 'AUTH_KEY' ) ? AUTH_KEY : wp_salt( 'auth' );
		$key    = substr( hash( 'sha256', $secret ), 0, 32 );
		$iv     = substr( md5( uniqid( wp_rand(), true ) ), 0, 16 );
		$enc    = openssl_encrypt( $value, 'AES-256-CBC', $key, 0, $iv );
		return base64_encode( $iv . '::' . $enc );
	}

	/**
	 * Decrypt a value encrypted by encrypt_value().
	 *
	 * @param string $value Cipher text.
	 * @return string       Plain text, or original value on failure.
	 */
	public static function decrypt_value( $value ) {
		if ( empty( $value ) || ! function_exists( 'openssl_decrypt' ) ) {
			return $value;
		}
		$secret = defined( 'AUTH_KEY' ) ? AUTH_KEY : wp_salt( 'auth' );
		$key    = substr( hash( 'sha256', $secret ), 0, 32 );
		$raw    = base64_decode( $value );
		$parts  = explode( '::', $raw, 2 );
		if ( 2 !== count( $parts ) ) {
			return $value; // not encrypted — return as-is
		}
		list( $iv, $enc ) = $parts;
		$dec = openssl_decrypt( $enc, 'AES-256-CBC', $key, 0, $iv );
		return ( false !== $dec ) ? $dec : $value;
	}

	// ---------------------------------------------------------------
	// Constructor also registered css_test_google_pse — removed since
	// we now use the JS-embed approach which needs no server-side test.
	// ---------------------------------------------------------------

	// ---------------------------------------------------------------
	// Menu / settings registration
	// ---------------------------------------------------------------

	/**
	 * Add settings page under Settings menu.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_options_page(
			__( 'Cross Site Search', 'cross-site-search' ),
			__( 'Cross Site Search', 'cross-site-search' ),
			'manage_options',
			'cross-site-search',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register settings, sections & fields.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'css_cross_site_search',
			self::OPTION_NAME,
			array( $this, 'sanitize_options' )
		);

		// ----- Section: Remote Endpoints -----
		add_settings_section(
			'css_section_endpoints',
			__( 'Remote WordPress Endpoints', 'cross-site-search' ),
			function () {
				echo '<p>' . esc_html__( 'Provide REST API endpoints for external WordPress sites you want to include in search results.', 'cross-site-search' ) . '</p>';
			},
			'cross-site-search'
		);

		add_settings_field( 'endpoints',     __( 'API Endpoints', 'cross-site-search' ),           array( $this, 'render_endpoints_field' ),     'cross-site-search', 'css_section_endpoints' );
		add_settings_field( 'custom_params', __( 'Custom Query Parameters', 'cross-site-search' ), array( $this, 'render_params_field' ),         'cross-site-search', 'css_section_endpoints' );

		// ----- Section: Local Search -----
		add_settings_section(
			'css_section_local',
			__( 'Local Site Search', 'cross-site-search' ),
			function () {
				echo '<p>' . esc_html__( 'Search posts, pages, and custom post types on this WordPress installation.', 'cross-site-search' ) . '</p>';
			},
			'cross-site-search'
		);

		add_settings_field( 'enable_local_search', __( 'Enable Local Search', 'cross-site-search' ), array( $this, 'render_local_search_field' ), 'cross-site-search', 'css_section_local' );

		// ----- Section: Google PSE -----
		add_settings_section(
			'css_section_google',
			__( 'Google Programmable Search Engine (PSE)', 'cross-site-search' ),
			function () {
				echo '<p>' . esc_html__(
					'Merge Google CSE results with local/remote results using the JavaScript embed approach — no API key required. Results are fetched client-side via the Google CSE JS API and merged seamlessly into the search dropdown.',
					'cross-site-search'
				) . '</p>';
				echo '<p>'
					. '<a href="https://programmablesearchengine.google.com/" target="_blank" rel="noopener">' . esc_html__( 'Create / manage your PSE', 'cross-site-search' ) . '</a>'
					. ' &nbsp;&mdash;&nbsp; '
					. esc_html__( 'Copy your Engine ID (cx) from the PSE control panel and paste it below.', 'cross-site-search' )
					. '</p>';
			},
			'cross-site-search'
		);

		add_settings_field( 'enable_google_pse', __( 'Enable Google PSE',  'cross-site-search' ), array( $this, 'render_google_pse_toggle' ), 'cross-site-search', 'css_section_google' );
		add_settings_field( 'google_pse_cx',     __( 'PSE Engine ID (cx)', 'cross-site-search' ), array( $this, 'render_google_cx_field' ),   'cross-site-search', 'css_section_google' );

		// ----- Section: Caching -----
		add_settings_section(
			'css_section_cache',
			__( 'Caching', 'cross-site-search' ),
			null,
			'cross-site-search'
		);

		add_settings_field( 'enable_cache',    __( 'Enable Caching',             'cross-site-search' ), array( $this, 'render_cache_field' ),          'cross-site-search', 'css_section_cache' );
		add_settings_field( 'cache_duration',  __( 'Cache Duration (minutes)',   'cross-site-search' ), array( $this, 'render_cache_duration_field' ),  'cross-site-search', 'css_section_cache' );
	}

	// ---------------------------------------------------------------
	// Sanitization
	// ---------------------------------------------------------------

	/**
	 * Sanitize options before saving.
	 *
	 * @param array $input Raw POST input.
	 * @return array
	 */
	public function sanitize_options( $input ) {
		$defaults = self::get_default_options();

		// Endpoints
		$endpoints_raw = isset( $input['endpoints'] ) ? explode( "\n", $input['endpoints'] ) : array();
		$endpoints     = array();
		foreach ( $endpoints_raw as $ep ) {
			$ep = trim( $ep );
			if ( ! empty( $ep ) ) {
				$sanitized = esc_url_raw( $ep );
				if ( ! empty( $sanitized ) ) {
					$endpoints[] = $sanitized;
				}
			}
		}

		$options = array(
			'endpoints'           => $endpoints,
			'custom_params'       => isset( $input['custom_params'] ) ? sanitize_textarea_field( $input['custom_params'] ) : $defaults['custom_params'],
			'enable_cache'        => ! empty( $input['enable_cache'] ),
			'cache_duration'      => isset( $input['cache_duration'] ) ? max( 1, absint( $input['cache_duration'] ) ) : $defaults['cache_duration'],
			'enable_local_search' => ! empty( $input['enable_local_search'] ),
			'enable_google_pse'   => ! empty( $input['enable_google_pse'] ),
			'google_pse_cx'       => isset( $input['google_pse_cx'] ) ? sanitize_text_field( $input['google_pse_cx'] ) : '',
		);

		$this->options = wp_parse_args( $options, $defaults );

		// Clear circuit-breaker transients so freshly-saved endpoints are tried immediately.
		foreach ( $endpoints as $ep ) {
			delete_transient( 'css_fail_' . md5( $ep ) );
		}

		return $this->options;
	}

	// ---------------------------------------------------------------
	// Field renderers
	// ---------------------------------------------------------------

	/** @return void */
	public function render_endpoints_field() {
		$value = implode( "\n", $this->options['endpoints'] );
		printf(
			'<textarea name="%1$s[endpoints]" rows="6" cols="60" class="large-text code">%2$s</textarea><p class="description">%3$s</p>',
			esc_attr( self::OPTION_NAME ),
			esc_textarea( $value ),
			esc_html__( 'One REST API endpoint per line, e.g. https://example.com/wp-json/wp/v2/search', 'cross-site-search' )
		);
	}

	/** @return void */
	public function render_params_field() {
		printf(
			'<textarea name="%1$s[custom_params]" rows="3" cols="60" class="large-text code">%2$s</textarea><p class="description">%3$s</p>',
			esc_attr( self::OPTION_NAME ),
			esc_textarea( $this->options['custom_params'] ),
			esc_html__( 'Optional query string appended to every request. Example: per_page=5&context=view', 'cross-site-search' )
		);
	}

	/** @return void */
	public function render_local_search_field() {
		printf(
			'<label><input type="checkbox" name="%1$s[enable_local_search]" value="1" %2$s /> %3$s</label>',
			esc_attr( self::OPTION_NAME ),
			checked( $this->options['enable_local_search'], true, false ),
			esc_html__( 'Include posts, pages, and custom post types from this site in search results.', 'cross-site-search' )
		);
	}

	/** @return void */
	public function render_google_pse_toggle() {
		printf(
			'<label><input type="checkbox" name="%1$s[enable_google_pse]" value="1" %2$s /> %3$s</label>',
			esc_attr( self::OPTION_NAME ),
			checked( $this->options['enable_google_pse'], true, false ),
			esc_html__( 'Include results from your Google Programmable Search Engine.', 'cross-site-search' )
		);
	}

	/** @return void */
	public function render_google_cx_field() {
		printf(
			'<input type="text" name="%1$s[google_pse_cx]" value="%2$s" class="regular-text" /><p class="description">%3$s</p>',
			esc_attr( self::OPTION_NAME ),
			esc_attr( $this->options['google_pse_cx'] ),
			esc_html__( 'Your PSE Engine ID, e.g. 012345678901234567890:abcdefghijk', 'cross-site-search' )
		);
	}

// render_google_key_field() removed — JS embed approach requires no API key.

	/** @return void */
	public function render_cache_field() {
		printf(
			'<label><input type="checkbox" name="%1$s[enable_cache]" value="1" %2$s /> %3$s</label>',
			esc_attr( self::OPTION_NAME ),
			checked( $this->options['enable_cache'], true, false ),
			esc_html__( 'Cache responses to reduce duplicate network calls.', 'cross-site-search' )
		);
	}

	/** @return void */
	public function render_cache_duration_field() {
		printf(
			'<input type="number" min="1" name="%1$s[cache_duration]" value="%2$s" class="small-text" />',
			esc_attr( self::OPTION_NAME ),
			esc_attr( $this->options['cache_duration'] )
		);
	}

	// ---------------------------------------------------------------
	// Settings page
	// ---------------------------------------------------------------

	/**
	 * Render the admin settings page.
	 *
	 * @return void
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Cross Site Search', 'cross-site-search' ); ?></h1>
			<form method="post" action="options.php">
				<?php
				settings_fields( 'css_cross_site_search' );
				do_settings_sections( 'cross-site-search' );
				submit_button();
				?>
			</form>

			<hr/>
			<h2><?php esc_html_e( 'Source Status', 'cross-site-search' ); ?></h2>
			<table class="widefat striped" style="max-width:640px">
				<thead><tr><th><?php esc_html_e( 'Source', 'cross-site-search' ); ?></th><th><?php esc_html_e( 'Status', 'cross-site-search' ); ?></th></tr></thead>
				<tbody>
				<?php
				$o = $this->options;

				// Local search row
				$local_status = ! empty( $o['enable_local_search'] )
					? '<span style="color:#2ea44f">&#10003; Enabled</span>'
					: '<span style="color:#999">&#8212; Disabled</span>';
				echo '<tr><td><strong>' . esc_html__( 'Local WordPress Search', 'cross-site-search' ) . '</strong></td><td>' . wp_kses_post( $local_status ) . '</td></tr>';

				// Remote endpoints rows
				if ( ! empty( $o['endpoints'] ) ) {
					foreach ( $o['endpoints'] as $ep ) {
						$fail_count = (int) get_transient( 'css_fail_' . md5( $ep ) );
						if ( $fail_count >= 3 ) {
							$ep_status = '<span style="color:#b91c1c">&#9888; Circuit breaker OPEN (' . $fail_count . '/3 failures) — re-save settings to reset.</span>';
						} elseif ( $fail_count > 0 ) {
							$ep_status = '<span style="color:#d97706">&#9888; ' . $fail_count . '/3 recent failures — will retry.</span>';
						} else {
							$ep_status = '<span style="color:#2ea44f">&#10003; OK</span>';
						}
						echo '<tr><td>' . esc_html( $ep ) . '</td><td>' . wp_kses_post( $ep_status ) . '</td></tr>';
					}
				} else {
					echo '<tr><td><em>' . esc_html__( 'Remote Endpoints', 'cross-site-search' ) . '</em></td><td><span style="color:#999">&#8212; None configured</span></td></tr>';
				}

				// Google PSE row
				if ( ! empty( $o['enable_google_pse'] ) ) {
					if ( empty( $o['google_pse_cx'] ) ) {
						$g_status = '<span style="color:#b91c1c">&#9888; Engine ID (cx) missing</span>';
					} else {
						$g_status = '<span style="color:#2ea44f">&#10003; Enabled &amp; configured (JS embed, no API key needed)</span>';
					}
				} else {
					$g_status = '<span style="color:#999">&#8212; Disabled</span>';
				}
				echo '<tr><td><strong>' . esc_html__( 'Google PSE (JS Embed)', 'cross-site-search' ) . '</strong></td><td>' . wp_kses_post( $g_status ) . '</td></tr>';
				?>
				</tbody>
			</table>

			<p class="description"><?php esc_html_e( 'Tip: Open your browser Developer Tools Console after a search to see debug_errors from each source.', 'cross-site-search' ); ?></p>
		</div>
		<?php
	}
}
