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

// Multiple headers (0.0.09): remove the registry, the assignments and
// every per-header layout option.
$ahf_registry = get_option( 'ahf_headers_registry', [] );
if ( is_array( $ahf_registry ) && ! empty( $ahf_registry['headers'] ) ) {
	foreach ( $ahf_registry['headers'] as $ahf_header ) {
		if ( ! empty( $ahf_header['id'] ) ) {
			delete_option( 'ahf_header_config_' . $ahf_header['id'] );
		}
	}
}
delete_option( 'ahf_headers_registry' );
delete_option( 'ahf_header_assignments' );
delete_option( 'ahf_global_custom_css' );
delete_option( 'ahf_footer_custom_css' );

// Remove the template capability granted to administrators (0.0.48).
$ahf_admin_role = get_role( 'administrator' );
if ( $ahf_admin_role ) {
	foreach ( [ 'edit_ahf_templates', 'edit_others_ahf_templates', 'publish_ahf_templates', 'read_private_ahf_templates', 'delete_ahf_templates', 'delete_private_ahf_templates', 'delete_published_ahf_templates', 'delete_others_ahf_templates', 'edit_private_ahf_templates', 'edit_published_ahf_templates', 'manage_ahf_templates' ] as $ahf_cap ) {
		$ahf_admin_role->remove_cap( $ahf_cap );
	}
}

// Clean up template post meta
global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key IN ('_ahf_template_type', '_ahf_display_status', '_ahf_mega_template_id', '_ahf_mega_mode', '_ahf_mega_width', '_ahf_mega_image_id', '_ahf_mega_image_position', '_ahf_mega_image_enabled')" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
