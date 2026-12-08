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
			'show_in_rest'        => true,
			'capability_type'     => 'post',
		];

		register_post_type( 'ahf_template', $args );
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

		if ( ! AuraHF_Security::verify_request( 'ahf_template_nonce', 'ahf_save_template_meta', 'edit_posts' ) ) {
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
