<?php
/**
 * Elementor integration.
 *
 * @package Cross_Site_Search
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles Elementor widget registration.
 */
class CSS_Cross_Site_Search_Elementor {

	/**
	 * Setup hooks.
	 */
	public function __construct() {
		if ( did_action( 'plugins_loaded' ) ) {
			$this->init();
		} else {
			add_action( 'plugins_loaded', array( $this, 'init' ) );
		}
	}

	/**
	 * Initialize Elementor hooks if plugin is loaded.
	 *
	 * @return void
	 */
	public function init() {
		if ( ! did_action( 'elementor/loaded' ) ) {
			add_action( 'admin_notices', array( $this, 'missing_elementor_notice' ) );
			return;
		}

		add_action( 'elementor/widgets/register', array( $this, 'register_widget' ) );
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
	}

	/**
	 * Register custom widget category.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Manager.
	 *
	 * @return void
	 */
	public function register_category( $elements_manager ) {
		$elements_manager->add_category(
			'cross-site-search',
			array(
				'title' => __( 'Cross Site Search', 'cross-site-search' ),
				'icon'  => 'fa fa-search',
			)
		);
	}

	/**
	 * Register widget with Elementor.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Widget manager.
	 *
	 * @return void
	 */
	public function register_widget( $widgets_manager ) {
		require_once CSS_CROSS_SITE_SEARCH_PATH . 'includes/widgets/class-css-elementor-widget.php';

		$widgets_manager->register( new CSS_Cross_Site_Search_Elementor_Widget() );
	}

	/**
	 * Display notice if Elementor is missing.
	 *
	 * @return void
	 */
	public function missing_elementor_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$message = sprintf(
			/* translators: 1: Plugin name. 2: Elementor. */
			esc_html__( '%1$s requires %2$s to be installed and activated.', 'cross-site-search' ),
			'<strong>Cross Site Search</strong>',
			'<strong>Elementor</strong>'
		);

		printf(
			'<div class="notice notice-warning"><p>%s</p></div>',
			wp_kses_post( $message )
		);
	}
}

