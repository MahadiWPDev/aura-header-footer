<?php
/**
 * Fired when the plugin is uninstalled from WordPress.
 *
 * @package AuraHF
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Remove plugin options
delete_option( 'ahf_header_builder_config' );
delete_option( 'ahf_global_custom_css' );
delete_option( 'ahf_footer_custom_css' );

// Clean up template post meta
global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key IN ('_ahf_template_type', '_ahf_display_status', '_ahf_mega_template_id')" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
