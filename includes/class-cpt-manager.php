<?php
/**
 * Registers Elementor Header & Footer Templates CPT and display condition meta box.
 *
 * @package TopsyTap
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TopsyTap_CPT_Manager {

	public function __construct() {
		add_action( 'init', [ $this, 'register_cpt' ] );
		add_action( 'add_meta_boxes', [ $this, 'add_template_metabox' ] );
		add_action( 'save_post_topsytap_template', [ $this, 'save_template_meta' ] );
	}

	public function register_cpt() {
		$labels = [
			'name'          => __( 'Header & Footer Templates', 'topsytap' ),
			'singular_name' => __( 'Template', 'topsytap' ),
			'menu_name'     => __( 'TopsyTap Header/Footer', 'topsytap' ),
			'all_items'     => __( 'Elementor Templates', 'topsytap' ),
			'add_new'       => __( 'Add New Template', 'topsytap' ),
			'add_new_item'  => __( 'Add New Header/Footer Template', 'topsytap' ),
			'edit_item'     => __( 'Edit Template', 'topsytap' ),
		];

		$args = [
			'labels'              => $labels,
			'public'              => true,
			'publicly_queryable'  => true,
			'show_ui'             => true,
			// 0.0.10: the templates stay stored for the footer, but the
			// post list and Add New screens leave the menu. The Footer
			// page under TopsyTap Header/Footer manages the footer now.
			'show_in_menu'        => false,
			'menu_position'       => 59,
			'menu_icon'           => 'dashicons-layout',
			'supports'            => [ 'title', 'elementor' ],
			'exclude_from_search' => true,
			// Security (0.0.48): templates become the sitewide header
			// or footer, so only administrators may create or edit
			// them. The plain 'post' capability type let authors
			// publish a template and switch it to entire_site.
			// REST exposure is off too: nothing here needs it, and
			// published templates were readable through the API.
			// The capability is a unique name on purpose: reusing
			// 'manage_options' as a post type capability value makes
			// WordPress register it as a meta cap and breaks
			// manage_options checks sitewide. Administrators are
			// granted manage_topsytap_templates in register_cpt().
			'show_in_rest'        => false,
			// Unique capability type: WordPress generates
			// edit_topsytap_templates, publish_topsytap_templates and friends,
			// granted to administrators below. Reusing an existing
			// primitive such as manage_options as a capability value
			// would register it as a meta cap and break that
			// capability check sitewide.
			'capability_type'     => [ 'topsytap_template', 'topsytap_templates' ],
			'map_meta_cap'        => true,
		];

		register_post_type( 'topsytap_template', $args );

		$admin_role = get_role( 'administrator' );
		if ( $admin_role ) {
			foreach ( [ 'edit_topsytap_templates', 'edit_others_topsytap_templates', 'publish_topsytap_templates', 'read_private_topsytap_templates', 'delete_topsytap_templates', 'delete_private_topsytap_templates', 'delete_published_topsytap_templates', 'delete_others_topsytap_templates', 'edit_private_topsytap_templates', 'edit_published_topsytap_templates' ] as $topsytap_cap ) {
				if ( ! $admin_role->has_cap( $topsytap_cap ) ) {
					$admin_role->add_cap( $topsytap_cap );
				}
			}
			// Drop the single-cap name an earlier 0.0.48 draft used.
			if ( $admin_role->has_cap( 'manage_topsytap_templates' ) ) {
				$admin_role->remove_cap( 'manage_topsytap_templates' );
			}
		}
	}

	public function add_template_metabox() {
		add_meta_box(
			'topsytap_template_settings',
			__( 'TopsyTap Template Settings', 'topsytap' ),
			[ $this, 'render_metabox' ],
			'topsytap_template',
			'side',
			'high'
		);
	}

	public function render_metabox( $post ) {
		wp_nonce_field( 'topsytap_save_template_meta', 'topsytap_template_nonce' );

		$type   = get_post_meta( $post->ID, '_topsytap_template_type', true );
		$status = get_post_meta( $post->ID, '_topsytap_display_status', true );
		?>
		<p>
			<label for="topsytap_template_type"><strong><?php esc_html_e( 'Template Role:', 'topsytap' ); ?></strong></label><br>
			<select name="topsytap_template_type" id="topsytap_template_type" style="width:100%; margin-top:4px;">
				<option value="footer" <?php selected( $type, 'footer' ); ?>><?php esc_html_e( 'Site Footer', 'topsytap' ); ?></option>
				<option value="header" <?php selected( $type, 'header' ); ?>><?php esc_html_e( 'Site Header (Elementor Canvas Mode)', 'topsytap' ); ?></option>
			</select>
		</p>
		<p>
			<label for="topsytap_display_status"><strong><?php esc_html_e( 'Display Rule:', 'topsytap' ); ?></strong></label><br>
			<select name="topsytap_display_status" id="topsytap_display_status" style="width:100%; margin-top:4px;">
				<option value="entire_site" <?php selected( $status, 'entire_site' ); ?>><?php esc_html_e( 'Entire Website', 'topsytap' ); ?></option>
				<option value="disabled" <?php selected( $status, 'disabled' ); ?>><?php esc_html_e( 'Disabled (Draft)', 'topsytap' ); ?></option>
			</select>
		</p>
		<?php
	}

	public function save_template_meta( $post_id ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		// 'edit_post' is a meta capability: it only works when the
		// specific post ID is passed. Checking it without an ID
		// always fails in WordPress, which silently blocked every
		// metabox save. Check the meta cap against this post first,
		// then verify the nonce with a primitive capability.
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( ! TopsyTap_Security::verify_request( 'topsytap_template_nonce', 'topsytap_save_template_meta', 'manage_options' ) ) {
			return;
		}

		if ( isset( $_POST['topsytap_template_type'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce and capability verified above in this handler.
			$type = sanitize_key( wp_unslash( $_POST['topsytap_template_type'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce and capability verified above in this handler.
			if ( in_array( $type, [ 'header', 'footer' ], true ) ) {
				update_post_meta( $post_id, '_topsytap_template_type', $type );
			}
		}

		if ( isset( $_POST['topsytap_display_status'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce and capability verified above in this handler.
			$status = sanitize_key( wp_unslash( $_POST['topsytap_display_status'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce and capability verified above in this handler.
			if ( in_array( $status, [ 'entire_site', 'disabled' ], true ) ) {
				update_post_meta( $post_id, '_topsytap_display_status', $status );
			}
		}
	}
}
