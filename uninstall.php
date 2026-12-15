<?php
/**
 * Fired when the plugin is uninstalled from WordPress.
 *
 * @package TopsyTap
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Remove plugin options
delete_option( 'topsytap_header_builder_config' );

// Multiple headers (0.0.09): remove the registry, the assignments and
// every per-header layout option.
$topsytap_registry = get_option( 'topsytap_headers_registry', [] );
if ( is_array( $topsytap_registry ) && ! empty( $topsytap_registry['headers'] ) ) {
	foreach ( $topsytap_registry['headers'] as $topsytap_header ) {
		if ( ! empty( $topsytap_header['id'] ) ) {
			delete_option( 'topsytap_header_config_' . $topsytap_header['id'] );
		}
	}
}
delete_option( 'topsytap_headers_registry' );
delete_option( 'topsytap_header_assignments' );
delete_option( 'topsytap_migrated_v1' );

// Remove the template capability granted to administrators (0.0.48).
$topsytap_admin_role = get_role( 'administrator' );
if ( $topsytap_admin_role ) {
	foreach ( [ 'edit_topsytap_templates', 'edit_others_topsytap_templates', 'publish_topsytap_templates', 'read_private_topsytap_templates', 'delete_topsytap_templates', 'delete_private_topsytap_templates', 'delete_published_topsytap_templates', 'delete_others_topsytap_templates', 'edit_private_topsytap_templates', 'edit_published_topsytap_templates', 'manage_topsytap_templates' ] as $topsytap_cap ) {
		$topsytap_admin_role->remove_cap( $topsytap_cap );
	}
}

// Clean up template post meta
global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key IN ('_topsytap_template_type', '_topsytap_display_status', '_topsytap_mega_template_id', '_topsytap_mega_mode', '_topsytap_mega_width', '_topsytap_mega_image_id', '_topsytap_mega_image_position', '_topsytap_mega_image_enabled', '_topsytap_footer_preset')" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

// Remove Elementor CPT support entries added by the plugin.
$topsytap_cpt_support = get_option( 'elementor_cpt_support', [] );
if ( is_array( $topsytap_cpt_support ) ) {
	$topsytap_cpt_support = array_values( array_diff( $topsytap_cpt_support, [ 'topsytap_template' ] ) );
	update_option( 'elementor_cpt_support', $topsytap_cpt_support );
}
