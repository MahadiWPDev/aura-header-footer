<?php
/**
 * Plugin Name:       TopsyTap
 * Description:       Visual header, footer, mega menu and layout builder. Ready-made designs, separate desktop, tablet and mobile layouts, and one click to go live, no coding needed.
 * Version:           1.0.1
 * Author:            MD. HASAN MAHADI
 * Author URI:        https://github.com/MahadiWPDev
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       topsytap
 * Requires at least: 6.0
 * Requires PHP:      7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TOPSYTAP_VERSION', '1.0.1' );
define( 'TOPSYTAP_FILE', __FILE__ );
define( 'TOPSYTAP_PATH', plugin_dir_path( __FILE__ ) );
define( 'TOPSYTAP_URL', plugin_dir_url( __FILE__ ) );

// Load Core Modules
require_once TOPSYTAP_PATH . 'includes/class-security.php';
require_once TOPSYTAP_PATH . 'includes/class-social-networks.php';
require_once TOPSYTAP_PATH . 'includes/class-cpt-manager.php';
require_once TOPSYTAP_PATH . 'includes/class-mega-menu-walker.php';
require_once TOPSYTAP_PATH . 'includes/class-header-presets.php';
require_once TOPSYTAP_PATH . 'includes/class-footer-presets.php';
require_once TOPSYTAP_PATH . 'includes/class-header-builder-admin.php';
require_once TOPSYTAP_PATH . 'includes/class-dynamic-css.php';
require_once TOPSYTAP_PATH . 'includes/class-header-renderer.php';
require_once TOPSYTAP_PATH . 'includes/class-theme-compat.php';
require_once TOPSYTAP_PATH . 'includes/class-ai-prompt.php';
require_once TOPSYTAP_PATH . 'includes/class-widgets-loader.php';

final class TopsyTap_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var TopsyTap_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Retrieve singleton instance.
	 *
	 * @return TopsyTap_Plugin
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
		$this->maybe_migrate_legacy_data();
		new TopsyTap_CPT_Manager();
		new TopsyTap_Mega_Menu_Admin();
		new TopsyTap_Header_Builder_Admin();
		new TopsyTap_Header_Renderer();
		new TopsyTap_Theme_Compat();
		new TopsyTap_AI_Prompt();

		if ( did_action( 'elementor/loaded' ) ) {
			new TopsyTap_Widgets_Loader();
		}
	}

	/**
	 * One-time migration from the pre-1.0.1 AuraHF data names
	 * (ahf_ prefix) to the TopsyTap names (topsytap_ prefix), so a
	 * Replace update keeps every header, footer, assignment and
	 * template exactly as designed. Runs once, guarded by an option.
	 * The removed Custom CSS options are deleted, not migrated:
	 * arbitrary CSS insertion is no longer part of the plugin.
	 */
	private function maybe_migrate_legacy_data() {
		if ( get_option( 'topsytap_migrated_v1' ) ) {
			return;
		}

		$option_map = [
			'ahf_headers_registry'      => 'topsytap_headers_registry',
			'ahf_header_assignments'    => 'topsytap_header_assignments',
			'ahf_header_builder_config' => 'topsytap_header_builder_config',
		];
		foreach ( $option_map as $old_key => $new_key ) {
			$old_value = get_option( $old_key, null );
			if ( null !== $old_value ) {
				if ( false === get_option( $new_key, false ) ) {
					update_option( $new_key, $old_value );
				}
				delete_option( $old_key );
			}
		}

		// Per-header configs: ahf_header_config_{id}.
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-time migration key lookup.
		$legacy_keys = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
				$wpdb->esc_like( 'ahf_header_config_' ) . '%'
			)
		);
		if ( is_array( $legacy_keys ) ) {
			foreach ( $legacy_keys as $old_key ) {
				$new_key   = 'topsytap_' . substr( $old_key, 4 );
				$old_value = get_option( $old_key, null );
				if ( null !== $old_value ) {
					if ( false === get_option( $new_key, false ) ) {
						update_option( $new_key, $old_value );
					}
					delete_option( $old_key );
				}
			}
		}

		// Templates: post type and meta keys.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-time migration rename.
		$wpdb->update( $wpdb->posts, [ 'post_type' => 'topsytap_template' ], [ 'post_type' => 'ahf_template' ] );
		$meta_map = [
			'_ahf_template_type'       => '_topsytap_template_type',
			'_ahf_display_status'      => '_topsytap_display_status',
			'_ahf_footer_preset'       => '_topsytap_footer_preset',
			'_ahf_mega_mode'           => '_topsytap_mega_mode',
			'_ahf_mega_width'          => '_topsytap_mega_width',
			'_ahf_mega_image_id'       => '_topsytap_mega_image_id',
			'_ahf_mega_image_position' => '_topsytap_mega_image_position',
			'_ahf_mega_image_enabled'  => '_topsytap_mega_image_enabled',
			'_ahf_mega_template_id'    => '_topsytap_mega_template_id',
		];
		foreach ( $meta_map as $old_meta => $new_meta ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-time migration rename.
			$wpdb->update( $wpdb->postmeta, [ 'meta_key' => $new_meta ], [ 'meta_key' => $old_meta ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-time migration rename.
		}

		$cpt_support = get_option( 'elementor_cpt_support', [] );
		if ( is_array( $cpt_support ) && in_array( 'ahf_template', $cpt_support, true ) ) {
			$cpt_support = array_values( array_diff( $cpt_support, [ 'ahf_template' ] ) );
			if ( ! in_array( 'topsytap_template', $cpt_support, true ) ) {
				$cpt_support[] = 'topsytap_template';
			}
			update_option( 'elementor_cpt_support', $cpt_support );
		}

		// Custom CSS feature removed in 1.0.1: drop stored CSS so it
		// is never output again.
		delete_option( 'ahf_global_custom_css' );
		delete_option( 'ahf_footer_custom_css' );
		delete_option( 'topsytap_global_custom_css' );
		delete_option( 'topsytap_footer_custom_css' );

		update_option( 'topsytap_migrated_v1', TOPSYTAP_VERSION );
	}

	/**
	 * Activation hook: seed default header configuration and enable Elementor CPT support.
	 */
	public function on_activate() {
		$cpt_support = get_option( 'elementor_cpt_support', [ 'page', 'post' ] );
		if ( is_array( $cpt_support ) && ! in_array( 'topsytap_template', $cpt_support, true ) ) {
			$cpt_support[] = 'topsytap_template';
			update_option( 'elementor_cpt_support', $cpt_support );
		}

		if ( false === get_option( 'topsytap_header_builder_config' ) ) {
			update_option( 'topsytap_header_builder_config', TopsyTap_Header_Builder_Admin::get_default_config() );
		}

		flush_rewrite_rules();
	}
}

TopsyTap_Plugin::instance();
