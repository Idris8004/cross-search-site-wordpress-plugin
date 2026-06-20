<?php
/**
 * Plugin Name:       Cross Site Search
 * Plugin URI:        https://example.com/cross-site-search
 * Description:       Allows cross-site searching across multiple WordPress sites via API with Elementor integration.
 * Version:           1.0.0
 * Author:            Muhammad Idrees
 * Author URI:        https://example.com
 * License:           MIT
 * License URI:       https://opensource.org/licenses/MIT
 * Text Domain:       cross-site-search
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CSS_CROSS_SITE_SEARCH_VERSION', '1.0.0' );
define( 'CSS_CROSS_SITE_SEARCH_FILE', __FILE__ );
define( 'CSS_CROSS_SITE_SEARCH_PATH', plugin_dir_path( __FILE__ ) );
define( 'CSS_CROSS_SITE_SEARCH_URL', plugin_dir_url( __FILE__ ) );

require_once CSS_CROSS_SITE_SEARCH_PATH . 'includes/class-css-admin.php';
require_once CSS_CROSS_SITE_SEARCH_PATH . 'includes/class-css-search.php';
require_once CSS_CROSS_SITE_SEARCH_PATH . 'includes/class-css-elementor.php';

// Initialize Plugin Update Checker
require_once CSS_CROSS_SITE_SEARCH_PATH . 'plugin-update-checker/plugin-update-checker.php';
use YahnisElsts\PluginUpdateChecker\v5\PucFactory;

$css_myUpdateChecker = PucFactory::buildUpdateChecker(
	'https://github.com/your-username/cross-site-search', // TODO: Update with your real GitHub repo URL
	__FILE__,
	'cross-site-search'
);

/**
 * Main plugin bootstrap.
 */
final class CSS_Cross_Site_Search {
	/**
	 * Holds single instance.
	 *
	 * @var CSS_Cross_Site_Search|null
	 */
	private static $instance = null;

	/**
	 * Singleton bootstrap.
	 *
	 * @return CSS_Cross_Site_Search
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * CSS_Cross_Site_Search constructor.
	 */
	private function __construct() {
		register_activation_hook( CSS_CROSS_SITE_SEARCH_FILE, array( $this, 'maybe_set_defaults' ) );
		add_action( 'plugins_loaded', array( $this, 'init_plugin' ) );
	}

	/**
	 * Initialize plugin pieces.
	 *
	 * @return void
	 */
	public function init_plugin() {
		new CSS_Cross_Site_Search_Admin();
		new CSS_Cross_Site_Search_Ajax();
		new CSS_Cross_Site_Search_Elementor();
	}

	/**
	 * Ensure options exist with safe defaults.
	 *
	 * @return void
	 */
	public function maybe_set_defaults() {
		if ( false === get_option( CSS_Cross_Site_Search_Admin::OPTION_NAME ) ) {
			$defaults = CSS_Cross_Site_Search_Admin::get_default_options();
			add_option( CSS_Cross_Site_Search_Admin::OPTION_NAME, $defaults );
		}
	}
}

CSS_Cross_Site_Search::instance();













