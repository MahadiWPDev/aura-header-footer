<?php
/**
 * Registers Elementor Header & Footer Templates CPT and display condition meta box.
 *
 * @package AuraHF
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AuraHF_CPT_Manager {

	public function __construct() {
		add_action( 'init', [ $this, 'register_cpt' ] );
		add_action( 'add_meta_boxes', [ $this, 'add_template_metabox' ] );
		add_action( 'save_post_ahf_template', [ $this, 'save_template_meta' ] );
	}

	public function register_cpt() {
		$labels = [
			'name'          => __( 'Header & Footer Templates', 'aura-hf' ),
			'singular_name' => __( 'Template', 'aura-hf' ),
			'menu_name'     => __( 'Aura Header/Footer', 'aura-hf' ),
			'all_items'     => __( 'Elementor Templates', 'aura-hf' ),
			'add_new'       => __( 'Add New Template', 'aura-hf' ),
			'add_new_item'  => __( 'Add New Header/Footer Template', 'aura-hf' ),
			'edit_item'     => __( 'Edit Template', 'aura-hf' ),
		];

		$args = [
			'labels'              => $labels,
			'public'              => true,
			'publicly_queryable'  => true,
			'show_ui'             => true,
			// 0.0.10: the templates stay stored for the footer, but the
			// post list and Add New screens leave the menu. The Footer
			// page under Aura Header/Footer manages the footer now.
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
			// granted manage_ahf_templates in register_cpt().
			'show_in_rest'        => false,
			// Unique capability type: WordPress generates
			// edit_ahf_templates, publish_ahf_templates and friends,
			// granted to administrators below. Reusing an existing
			// primitive such as manage_options as a capability value
			// would register it as a meta cap and break that
			// capability check sitewide.
			'capability_type'     => [ 'ahf_template', 'ahf_templates' ],
			'map_meta_cap'        => true,
		];

		register_post_type( 'ahf_template', $args );

		$admin_role = get_role( 'administrator' );
		if ( $admin_role ) {
			foreach ( [ 'edit_ahf_templates', 'edit_others_ahf_templates', 'publish_ahf_templates', 'read_private_ahf_templates', 'delete_ahf_templates', 'delete_private_ahf_templates', 'delete_published_ahf_templates', 'delete_others_ahf_templates', 'edit_private_ahf_templates', 'edit_published_ahf_templates' ] as $ahf_cap ) {
				if ( ! $admin_role->has_cap( $ahf_cap ) ) {
					$admin_role->add_cap( $ahf_cap );
				}
			}
			// Drop the single-cap name an earlier 0.0.48 draft used.
			if ( $admin_role->has_cap( 'manage_ahf_templates' ) ) {
				$admin_role->remove_cap( 'manage_ahf_templates' );
			}
		}
	}

	public function add_template_metabox() {
		add_meta_box(
			'ahf_template_settings',
			__( 'AuraHF Template Settings', 'aura-hf' ),
			[ $this, 'render_metabox' ],
			'ahf_template',
			'side',
			'high'
		);
	}

	public function render_metabox( $post ) {
		wp_nonce_field( 'ahf_save_template_meta', 'ahf_template_nonce' );

		$type   = get_post_meta( $post->ID, '_ahf_template_type', true );
		$status = get_post_meta( $post->ID, '_ahf_display_status', true );
		?>
		<p>
			<label for="ahf_template_type"><strong><?php esc_html_e( 'Template Role:', 'aura-hf' ); ?></strong></label><br>
			<select name="ahf_template_type" id="ahf_template_type" style="width:100%; margin-top:4px;">
				<option value="footer" <?php selected( $type, 'footer' ); ?>><?php esc_html_e( 'Site Footer', 'aura-hf' ); ?></option>
				<option value="header" <?php selected( $type, 'header' ); ?>><?php esc_html_e( 'Site Header (Elementor Canvas Mode)', 'aura-hf' ); ?></option>
			</select>
		</p>
		<p>
			<label for="ahf_display_status"><strong><?php esc_html_e( 'Display Rule:', 'aura-hf' ); ?></strong></label><br>
			<select name="ahf_display_status" id="ahf_display_status" style="width:100%; margin-top:4px;">
				<option value="entire_site" <?php selected( $status, 'entire_site' ); ?>><?php esc_html_e( 'Entire Website', 'aura-hf' ); ?></option>
				<option value="disabled" <?php selected( $status, 'disabled' ); ?>><?php esc_html_e( 'Disabled (Draft)', 'aura-hf' ); ?></option>
			</select>
		</p>
		<?php
	}

	public function save_template_meta( $post_id ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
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

		if ( ! AuraHF_Security::verify_request( 'ahf_template_nonce', 'ahf_save_template_meta', 'manage_options' ) ) {
			return;
		}

		if ( isset( $_POST['ahf_template_type'] ) ) {
			$type = sanitize_key( wp_unslash( $_POST['ahf_template_type'] ) );
			if ( in_array( $type, [ 'header', 'footer' ], true ) ) {
				update_post_meta( $post_id, '_ahf_template_type', $type );
			}
		}

		if ( isset( $_POST['ahf_display_status'] ) ) {
			$status = sanitize_key( wp_unslash( $_POST['ahf_display_status'] ) );
			if ( in_array( $status, [ 'entire_site', 'disabled' ], true ) ) {
				update_post_meta( $post_id, '_ahf_display_status', $status );
			}
		}
	}
}
