<?php
/**
 * Plugin Name:       AuraHF - All in One Header & Footer Builder
 * Plugin URI:        https://github.com/MahadiWPDev/aura-header-footer
 * Description:       Visual 3-row Header Builder with separate desktop, tablet and mobile layouts, Mega Menu, Smart Responsive Call Button, WooCommerce header elements, and Elementor Footer Builder for Hello Elementor, Astra, GeneratePress, and Kadence with built-in AI CSS Prompt Generator.
 * Version:           0.0.52
 * Author:            MD. HASAN MAHADI
 * Author URI:        https://github.com/MahadiWPDev
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       aura-hf
 * Requires at least: 6.0
 * Requires PHP:      7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AHF_VERSION', '0.0.52' );
define( 'AHF_FILE', __FILE__ );
define( 'AHF_PATH', plugin_dir_path( __FILE__ ) );
define( 'AHF_URL', plugin_dir_url( __FILE__ ) );

// Load Core Modules
require_once AHF_PATH . 'includes/class-security.php';
require_once AHF_PATH . 'includes/class-social-networks.php';
require_once AHF_PATH . 'includes/class-cpt-manager.php';
require_once AHF_PATH . 'includes/class-mega-menu-walker.php';
require_once AHF_PATH . 'includes/class-header-presets.php';
require_once AHF_PATH . 'includes/class-footer-presets.php';
require_once AHF_PATH . 'includes/class-header-builder-admin.php';
require_once AHF_PATH . 'includes/class-dynamic-css.php';
require_once AHF_PATH . 'includes/class-header-renderer.php';
require_once AHF_PATH . 'includes/class-theme-compat.php';
require_once AHF_PATH . 'includes/class-ai-prompt.php';
require_once AHF_PATH . 'includes/class-widgets-loader.php';

final class AuraHF_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var AuraHF_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Retrieve singleton instance.
	 *
	 * @return AuraHF_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'plugins_loaded', [ $this, 'init_components' ] );
		register_activation_hook( __FILE__, [ $this, 'on_activate' ] );
	}

	/**
	 * Initialize all plugin subsystems.
	 */
	public function init_components() {
		new AuraHF_CPT_Manager();
		new AuraHF_Mega_Menu_Admin();
		new AuraHF_Header_Builder_Admin();
		new AuraHF_Header_Renderer();
		new AuraHF_Theme_Compat();
		new AuraHF_AI_Prompt();

		if ( did_action( 'elementor/loaded' ) ) {
			new AuraHF_Widgets_Loader();
		}
	}

	/**
	 * Activation hook: seed default header configuration and enable Elementor CPT support.
	 */
	public function on_activate() {
		$cpt_support = get_option( 'elementor_cpt_support', [ 'page', 'post' ] );
		if ( is_array( $cpt_support ) && ! in_array( 'ahf_template', $cpt_support, true ) ) {
			$cpt_support[] = 'ahf_template';
			update_option( 'elementor_cpt_support', $cpt_support );
		}

		if ( false === get_option( 'ahf_header_builder_config' ) ) {
			update_option( 'ahf_header_builder_config', AuraHF_Header_Builder_Admin::get_default_config() );
		}

		flush_rewrite_rules();
	}
}

AuraHF_Plugin::instance();
