<?php
/**
 * Visual 3-Row Header Builder Dashboard & AJAX Persistence.
 *
 * @package AuraHF
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AuraHF_Header_Builder_Admin {

	public function __construct() {
		add_action( 'admin_menu', [ $this, 'register_builder_page' ], 5 );
		add_action( 'admin_menu', [ $this, 'hide_builder_submenu' ], 99 );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );
		add_filter( 'admin_body_class', [ $this, 'frontend_editor_body_class' ] );
		add_action( 'wp_ajax_ahf_save_header_builder', [ $this, 'ajax_save_header_builder' ] );
		add_action( 'wp_ajax_ahf_preview_header', [ $this, 'ajax_preview_header' ] );
		add_action( 'wp_ajax_ahf_header_action', [ $this, 'ajax_header_action' ] );
		add_action( 'wp_ajax_ahf_footer_action', [ $this, 'ajax_footer_action' ] );
		add_action( 'admin_post_ahf_export_header', [ $this, 'handle_export_header' ] );
		add_action( 'admin_post_ahf_import_header', [ $this, 'handle_import_header' ] );
	}

	/**
	 * 0.0.10 menu structure, one top level menu with four entries:
	 * Templates, Header, Footer, Custom CSS & AI Prompt. The builder
	 * screen itself is registered but hidden from the menu; it is
	 * reached from the Header list through the Edit button.
	 */
	public function register_builder_page() {
		add_menu_page(
			__( 'Aura Header/Footer', 'aura-hf' ),
			__( 'AuraHF', 'aura-hf' ),
			'manage_options',
			'aura-hf',
			[ $this, 'render_templates_page' ],
			AHF_URL . 'assets/images/aurahf-icon.svg',
			59
		);
		add_submenu_page(
			'aura-hf',
			__( 'Header Templates', 'aura-hf' ),
			__( 'Templates', 'aura-hf' ),
			'manage_options',
			'aura-hf',
			[ $this, 'render_templates_page' ]
		);
		add_submenu_page(
			'aura-hf',
			__( 'Headers', 'aura-hf' ),
			__( 'Header', 'aura-hf' ),
			'manage_options',
			'ahf-headers',
			[ $this, 'render_headers_manager' ]
		);
		add_submenu_page(
			'aura-hf',
			__( 'Footer', 'aura-hf' ),
			__( 'Footer', 'aura-hf' ),
			'manage_options',
			'ahf-footer',
			[ $this, 'render_footer_page' ]
		);
		// A null parent registers the builder screen without any menu
		// entry while keeping it reachable by URL. (Removing a submenu
		// page after registering it would make the screen a 403.)
		add_submenu_page(
			null,
			__( 'Visual Header Builder', 'aura-hf' ),
			__( 'Header Builder', 'aura-hf' ),
			'manage_options',
			'ahf-header-builder',
			[ $this, 'render_builder_dashboard' ]
		);
		// Frontend editor (0.0.32): the same builder beside a live
		// preview of the real site. Hidden from the menu like the
		// builder; reached from the builder toolbar or the manager.
		add_submenu_page(
			null,
			__( 'Frontend Header Editor', 'aura-hf' ),
			__( 'Frontend Editor', 'aura-hf' ),
			'manage_options',
			'ahf-frontend-editor',
			[ $this, 'render_frontend_editor' ]
		);
	}

	public function hide_builder_submenu() {
		// Kept for backward compatibility; the builder page now uses a
		// null parent, so there is no submenu entry left to remove.
	}

	/**
	 * Templates screen (0.0.30): four ready made header presets.
	 * Picking one creates a brand new header from the preset and
	 * opens it in the builder. Existing headers, the default header
	 * and assignments are never changed by applying a preset.
	 */
	public function render_templates_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$presets = AuraHF_Header_Presets::definitions();
		?>
		<div class="wrap ahf-headers-wrap">
			<div class="ahf-headers-card">
				<div class="ahf-headers-top">
					<img class="ahf-page-logo" src="<?php echo esc_url( AHF_URL . 'assets/images/aurahf-lockup.svg' ); ?>" alt="AuraHF">
					<h1><?php esc_html_e( 'Header templates', 'aura-hf' ); ?></h1>
				</div>
				<p class="ahf-assign-hint"><?php esc_html_e( 'Pick a ready made design to start from. It is created as a new header and opened in the builder, so your current headers stay untouched. Every preset already has its own desktop, tablet and mobile layout.', 'aura-hf' ); ?></p>
				<div class="ahf-preset-grid">
					<?php foreach ( $presets as $preset_key => $preset ) : ?>
						<div class="ahf-preset-card">
							<div class="ahf-preset-preview"><?php echo AuraHF_Header_Presets::preview_svg( $preset_key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static drawn preview, no user input. ?></div>
							<strong><?php echo esc_html( $preset['name'] ); ?></strong>
							<p><?php echo esc_html( $preset['desc'] ); ?></p>
							<button type="button" class="ahf-action-btn ahf-edit-btn ahf-preset-use" data-preset="<?php echo esc_attr( $preset_key ); ?>"><?php esc_html_e( 'Use this template', 'aura-hf' ); ?></button>
						</div>
					<?php endforeach; ?>
				</div>
				<p><a class="ahf-action-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=ahf-headers' ) ); ?>"><?php esc_html_e( 'Go to Header', 'aura-hf' ); ?></a></p>
			</div>
		</div>
		<?php
	}

	private static function find_footer_templates() {
		return get_posts( [
			'post_type'      => 'ahf_template',
			'posts_per_page' => 50,
			'post_status'    => [ 'publish', 'private', 'draft' ],
			'orderby'        => 'date',
			'order'          => 'ASC',
			'meta_key'       => '_ahf_template_type', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => 'footer', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		] );
	}

	/**
	 * Footer screen: every footer design in one list, plus the
	 * ready made footer templates (0.0.52). A footer is designed
	 * in Elementor; exactly one can be live on the whole site.
	 * Applying a template creates a new switched-off footer and
	 * opens it in Elementor, so the live footer is never changed
	 * until the owner presses "Make live". The footer Custom CSS
	 * lives on the Custom CSS & AI Prompt page.
	 */
	public function render_footer_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$footers  = self::find_footer_templates();
		$presets  = AuraHF_Footer_Presets::definitions();
		$has_live = false;
		foreach ( $footers as $footer ) {
			if ( 'entire_site' === get_post_meta( $footer->ID, '_ahf_display_status', true ) ) {
				$has_live = true;
			}
		}
		?>
		<div class="wrap ahf-headers-wrap">
			<div class="ahf-headers-card">
				<div class="ahf-headers-top">
					<img class="ahf-page-logo" src="<?php echo esc_url( AHF_URL . 'assets/images/aurahf-lockup.svg' ); ?>" alt="AuraHF">
					<h1><?php esc_html_e( 'Footer', 'aura-hf' ); ?></h1>
				</div>
				<?php if ( $has_live ) : ?>
					<p class="ahf-assign-hint"><?php esc_html_e( 'The footer marked Live is showing on the whole site. Other designs stay switched off until you make one live.', 'aura-hf' ); ?></p>
				<?php elseif ( ! empty( $footers ) ) : ?>
					<p class="ahf-assign-hint"><?php esc_html_e( 'Footer designs exist but none is live. Your theme footer is showing instead. Press Make live on the design you want.', 'aura-hf' ); ?></p>
				<?php else : ?>
					<p class="ahf-assign-hint"><?php esc_html_e( 'No custom footer yet. Your theme footer is showing. Start from a ready made template below, or create a blank footer and design it in Elementor.', 'aura-hf' ); ?></p>
				<?php endif; ?>

				<h2 class="ahf-footer-presets-title" style="margin-top:18px;"><?php esc_html_e( 'Your footer designs', 'aura-hf' ); ?></h2>
				<?php foreach ( $footers as $footer ) :
					$is_live  = 'entire_site' === get_post_meta( $footer->ID, '_ahf_display_status', true );
					$edit_url = admin_url( 'post.php?post=' . $footer->ID . '&action=elementor' );
					?>
					<div class="ahf-header-row-item">
						<div class="ahf-header-row-main">
							<span class="ahf-header-name">
								<?php echo esc_html( $footer->post_title ? $footer->post_title : __( 'Site Footer', 'aura-hf' ) ); ?>
								<?php if ( $is_live ) : ?>
									<span class="ahf-footer-live-badge"><?php esc_html_e( 'Live', 'aura-hf' ); ?></span>
								<?php else : ?>
									<span class="ahf-footer-off-badge"><?php esc_html_e( 'Not live', 'aura-hf' ); ?></span>
								<?php endif; ?>
							</span>
							<span class="ahf-header-actions">
								<a class="ahf-action-btn ahf-edit-btn" href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit with Elementor', 'aura-hf' ); ?></a>
								<?php if ( $is_live ) : ?>
									<button type="button" class="ahf-action-btn ahf-footer-toggle" data-mode="disable" data-id="<?php echo esc_attr( $footer->ID ); ?>"><?php esc_html_e( 'Disable footer', 'aura-hf' ); ?></button>
								<?php else : ?>
									<button type="button" class="ahf-action-btn ahf-footer-toggle" data-mode="enable" data-id="<?php echo esc_attr( $footer->ID ); ?>"><?php esc_html_e( 'Make live', 'aura-hf' ); ?></button>
									<button type="button" class="ahf-action-btn ahf-danger-btn ahf-footer-toggle" data-mode="delete" data-id="<?php echo esc_attr( $footer->ID ); ?>"><?php esc_html_e( 'Delete', 'aura-hf' ); ?></button>
								<?php endif; ?>
							</span>
						</div>
					</div>
				<?php endforeach; ?>

				<p>
					<button type="button" class="ahf-action-btn ahf-add-header-btn" id="ahf-footer-create"><?php esc_html_e( 'Create blank footer', 'aura-hf' ); ?></button>
				</p>

				<h2 class="ahf-footer-presets-title"><?php esc_html_e( 'Ready made footer templates', 'aura-hf' ); ?></h2>
				<p class="ahf-assign-hint"><?php esc_html_e( 'Three easy steps: 1) pick a design, 2) customize it in Elementor (text, menus, logo, colors), 3) come back here and press Make live. Your live footer stays untouched until step 3. On mobile the menu and contact columns automatically fold into a tap-to-open accordion; on desktop and tablet everything stays open.', 'aura-hf' ); ?></p>
				<div class="ahf-preset-grid ahf-footer-preset-grid">
					<?php foreach ( $presets as $preset_key => $preset ) : ?>
						<div class="ahf-preset-card">
							<div class="ahf-preset-preview"><?php echo AuraHF_Footer_Presets::preview_svg( $preset_key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static drawn preview, no user input. ?></div>
							<strong><?php echo esc_html( $preset['name'] ); ?></strong>
							<p><?php echo esc_html( $preset['desc'] ); ?></p>
							<button type="button" class="ahf-action-btn ahf-edit-btn ahf-footer-preset-use" data-preset="<?php echo esc_attr( $preset_key ); ?>"><?php esc_html_e( 'Use this template', 'aura-hf' ); ?></button>
						</div>
					<?php endforeach; ?>
				</div>

				<p class="ahf-assign-hint" style="margin-top:14px;"><?php esc_html_e( 'Footer colors and spacing tweaks: use the Footer Custom CSS box on the Custom CSS & AI Prompt page.', 'aura-hf' ); ?></p>
			</div>
		</div>
		<?php
	}

	public function ajax_footer_action() {
		if ( ! AuraHF_Security::verify_ajax_request( 'ahf_save_builder_nonce', 'nonce', 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Security verification failed.', 'aura-hf' ) ], 403 );
		}
		$mode = isset( $_POST['footer_mode'] ) ? sanitize_key( is_scalar( $_POST['footer_mode'] ) ? wp_unslash( $_POST['footer_mode'] ) : '' ) : '';

		if ( 'create_from_preset' === $mode ) {
			$preset_key = isset( $_POST['preset'] ) ? sanitize_key( is_scalar( $_POST['preset'] ) ? wp_unslash( $_POST['preset'] ) : '' ) : '';
			$post_id    = AuraHF_Footer_Presets::create( $preset_key );
			if ( is_wp_error( $post_id ) ) {
				wp_send_json_error( [ 'message' => $post_id->get_error_message() ], 400 );
			}
			wp_send_json_success( [
				'post_id'  => $post_id,
				'edit_url' => admin_url( 'post.php?post=' . $post_id . '&action=elementor' ),
			] );
		}

		if ( 'create' === $mode ) {
			// A blank footer goes live straight away only when no
			// footer is live yet, matching the old one-footer flow.
			// With a live footer present it starts switched off.
			$has_live = false;
			$titles   = [];
			foreach ( self::find_footer_templates() as $footer ) {
				$titles[] = $footer->post_title;
				if ( 'entire_site' === get_post_meta( $footer->ID, '_ahf_display_status', true ) ) {
					$has_live = true;
				}
			}
			$title  = __( 'Site Footer', 'aura-hf' );
			$suffix = 2;
			while ( in_array( $title, $titles, true ) ) {
				$title = __( 'Site Footer', 'aura-hf' ) . ' ' . $suffix;
				$suffix++;
			}
			$post_id = wp_insert_post( [
				'post_type'   => 'ahf_template',
				'post_title'  => $title,
				'post_status' => 'publish',
			] );
			if ( is_wp_error( $post_id ) || ! $post_id ) {
				wp_send_json_error( [ 'message' => __( 'Could not create the footer.', 'aura-hf' ) ], 500 );
			}
			update_post_meta( $post_id, '_ahf_template_type', 'footer' );
			update_post_meta( $post_id, '_ahf_display_status', $has_live ? 'disabled' : 'entire_site' );
			wp_send_json_success( [ 'edit_url' => admin_url( 'post.php?post=' . $post_id . '&action=elementor' ) ] );
		}

		$post_id = isset( $_POST['post_id'] ) && is_scalar( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified in verify_ajax_request above.
		if ( ! $post_id || 'ahf_template' !== get_post_type( $post_id ) || 'footer' !== get_post_meta( $post_id, '_ahf_template_type', true ) ) {
			wp_send_json_error( [ 'message' => __( 'Footer not found.', 'aura-hf' ) ], 404 );
		}
		if ( 'enable' === $mode ) {
			// Exactly one footer is live: switching this one on
			// switches every other footer off.
			foreach ( self::find_footer_templates() as $footer ) {
				update_post_meta( $footer->ID, '_ahf_display_status', $footer->ID === $post_id ? 'entire_site' : 'disabled' );
			}
			wp_send_json_success( [] );
		}
		if ( 'disable' === $mode ) {
			update_post_meta( $post_id, '_ahf_display_status', 'disabled' );
			wp_send_json_success( [] );
		}
		if ( 'delete' === $mode ) {
			if ( 'entire_site' === get_post_meta( $post_id, '_ahf_display_status', true ) ) {
				wp_send_json_error( [ 'message' => __( 'Disable the live footer before deleting it.', 'aura-hf' ) ], 400 );
			}
			wp_delete_post( $post_id, true );
			wp_send_json_success( [] );
		}
		wp_send_json_error( [ 'message' => __( 'Unknown action.', 'aura-hf' ) ], 400 );
	}

	/**
	 * Multiple headers registry (0.0.09). The registry option holds the
	 * list of saved headers and which one is the site default. Each
	 * header's layout lives in its own option, ahf_header_config_{id}.
	 * The pre-0.0.09 single layout becomes the first header ("main"),
	 * and saving the default header keeps mirroring into the legacy
	 * ahf_header_builder_config option for backward compatibility.
	 */
	public static function get_registry() {
		$registry = get_option( 'ahf_headers_registry', null );
		if ( is_array( $registry ) && ! empty( $registry['headers'] ) && is_array( $registry['headers'] ) ) {
			// Normalize entries (0.0.49) so a malformed stored
			// registry cannot raise warnings in name lookups.
			$headers = [];
			foreach ( $registry['headers'] as $header ) {
				if ( is_array( $header ) && is_scalar( $header['id'] ?? null ) && '' !== (string) $header['id'] ) {
					$headers[] = [
						'id'   => sanitize_key( $header['id'] ),
						'name' => is_scalar( $header['name'] ?? null ) ? (string) $header['name'] : '',
					];
				}
			}
			if ( ! empty( $headers ) ) {
				$default_id = is_scalar( $registry['default_id'] ?? null ) ? sanitize_key( $registry['default_id'] ) : 'main';
				return [ 'headers' => $headers, 'default_id' => $default_id ];
			}
		}

		$registry = [
			'headers'    => [
				[ 'id' => 'main', 'name' => __( 'Main Header', 'aura-hf' ) ],
			],
			'default_id' => 'main',
		];
		// Seed only from admin requests (0.0.49): a frontend read
		// must not write options. The seeded registry is returned
		// in memory and persisted on the first admin/save request,
		// which is where it was always written in practice.
		if ( is_admin() ) {
			update_option( 'ahf_headers_registry', $registry );

			if ( false === get_option( 'ahf_header_config_main', false ) ) {
				$legacy = get_option( 'ahf_header_builder_config', false );
				if ( is_array( $legacy ) ) {
					update_option( 'ahf_header_config_main', $legacy );
				}
			}
		}

		return $registry;
	}

	public static function get_header_name( $header_id ) {
		foreach ( self::get_registry()['headers'] as $header ) {
			if ( $header['id'] === $header_id ) {
				return $header['name'];
			}
		}
		return '';
	}

	public static function header_exists( $header_id ) {
		return '' !== self::get_header_name( $header_id );
	}

	public static function get_header_config( $header_id ) {
		$saved = get_option( 'ahf_header_config_' . $header_id, null );
		if ( empty( $saved ) || ! is_array( $saved ) ) {
			if ( 'main' === $header_id ) {
				$legacy = get_option( 'ahf_header_builder_config', [] );
				if ( ! empty( $legacy ) && is_array( $legacy ) ) {
					return self::migrate_config( $legacy );
				}
			}
			return self::get_default_config();
		}
		return self::migrate_config( $saved );
	}

	public static function save_header_config( $header_id, $clean_config, $name = null ) {
		update_option( 'ahf_header_config_' . $header_id, $clean_config );

		$registry = self::get_registry();
		if ( null !== $name && '' !== $name ) {
			foreach ( $registry['headers'] as $i => $header ) {
				if ( $header['id'] === $header_id ) {
					$registry['headers'][ $i ]['name'] = $name;
				}
			}
			update_option( 'ahf_headers_registry', $registry );
		}

		if ( $header_id === $registry['default_id'] ) {
			update_option( 'ahf_header_builder_config', $clean_config );
		}
	}

	/**
	 * Which header applies to the current page: an assignment for this
	 * exact page, post or product wins, then a content type default,
	 * then the site default header.
	 */
	public static function resolve_active_header_id() {
		$registry = self::get_registry();
		$default  = $registry['default_id'];

		if ( is_admin() ) {
			return $default;
		}

		$assignments = get_option( 'ahf_header_assignments', [ 'items' => [], 'types' => [] ] );
		$items       = is_array( $assignments['items'] ?? null ) ? $assignments['items'] : [];
		$types       = is_array( $assignments['types'] ?? null ) ? $assignments['types'] : [];

		$object_id   = 0;
		$object_type = '';
		if ( is_singular() ) {
			$object_id   = get_queried_object_id();
			$object_type = get_post_type( $object_id );
		} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
			$object_id   = function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'shop' ) : 0;
			$object_type = 'product';
		}

		if ( $object_id && ! empty( $items[ $object_id ] ) && self::header_exists( $items[ $object_id ] ) ) {
			return $items[ $object_id ];
		}
		if ( $object_type && ! empty( $types[ $object_type ] ) && self::header_exists( $types[ $object_type ] ) ) {
			return $types[ $object_type ];
		}

		return $default;
	}

	public static function get_assignments_for( $header_id ) {
		$assignments = get_option( 'ahf_header_assignments', [ 'items' => [], 'types' => [] ] );
		$mine_items  = [];
		foreach ( (array) ( $assignments['items'] ?? [] ) as $object_id => $assigned ) {
			if ( $assigned === $header_id ) {
				$mine_items[] = (int) $object_id;
			}
		}
		$mine_types = [];
		foreach ( (array) ( $assignments['types'] ?? [] ) as $type => $assigned ) {
			if ( $assigned === $header_id ) {
				$mine_types[] = $type;
			}
		}
		return [ 'items' => $mine_items, 'types' => $mine_types ];
	}

	public static function get_default_config() {
		$menus        = wp_get_nav_menus();
		$default_menu = ! empty( $menus ) ? $menus[0]->slug : '';
		$custom_logo  = '';
		$logo_id      = get_theme_mod( 'custom_logo' );
		if ( $logo_id ) {
			$custom_logo = wp_get_attachment_image_url( $logo_id, 'full' ) ?: '';
		}

		$config = [
			'mode'   => 'visual',
			'sticky' => [
				'enabled'         => true,
				'bg_color'        => '#ffffff',
				'text_color'      => '',
				'blur'            => true,
				'shadow'          => 'soft',
				'height_mode'     => 'auto',
				'height'          => 68,
				'animation'       => 'slide',
				'animation_speed' => 'smooth',
			],
			'general' => [
				'overlap'        => false,
				'boxed'          => false,
				'full_width'     => false,
				'dropdowns_dark' => false,
				'transparent_header' => false,
				'transparent_text_color' => '#ffffff',
				'mobile_menu_style' => 'right',
			],
			'rows'   => [
				'top_bar'       => [
					'enabled'      => true,
					'height'       => 40,
					'height_mobile' => 0,
					'hide_desktop'  => false,
					'hide_mobile'   => false,
					'bg_color'     => '#0f172a',
					'text_color'   => '#f8fafc',
					'accent_color' => '#38bdf8',
					'border_color' => '#1e293b',
					'bg_image'     => '',
					'layout'       => [
						'left'   => [
							[
								'id'       => 'el_top_socials',
								'type'     => 'socials',
								'settings' => [
									'facebook_url'  => 'https://facebook.com',
									'facebook_enabled' => true,
									'instagram_url' => 'https://instagram.com',
									'instagram_enabled' => true,
									'youtube_url'   => 'https://youtube.com',
									'youtube_enabled' => true,
									'linkedin_url'  => '',
									'linkedin_enabled' => false,
								],
							],
						],
						'center' => [],
						'right'  => [
							[
								'id'       => 'el_top_cta',
								'type'     => 'cta_button',
								'settings' => [
									'label'        => 'Get Free Consultation',
									'url'          => '#contact',
									'button_style' => 'soft',
								],
							],
						],
					],
				],
				'main_header'   => [
					'enabled'      => true,
					'height'       => 78,
					'height_mobile' => 0,
					'hide_desktop'  => false,
					'hide_mobile'   => false,
					'bg_color'     => '#ffffff',
					'text_color'   => '#0f172a',
					'accent_color' => '#2563eb',
					'border_color' => '#e2e8f0',
					'bg_image'     => '',
					'layout'       => [
						'left'   => [
							[
								'id'       => 'el_main_logo',
								'type'     => 'logo',
								'settings' => [
									'logo_url'     => $custom_logo,
									'logo_width'   => 155,
									'mobile_width' => 120,
								],
							],
							[
								// The hamburger only appears at tablet and
								// mobile widths (frontend CSS hides it above
								// 1024px), so it can sit in the desktop layout
								// too and still only show where it belongs.
								'id'       => 'el_main_burger',
								'type'     => 'mobile_burger',
								'settings' => [
									'menu_slug' => $default_menu,
								],
							],
						],
						'center' => [
							[
								'id'       => 'el_main_menu',
								'type'     => 'main_menu',
								'settings' => [
									'menu_slug'   => $default_menu,
									'hover_style' => 'underline',
								],
							],
						],
						'right'  => [
							[
								'id'       => 'el_main_search',
								'type'     => 'search',
								'settings' => [
									'label' => 'Search...',
								],
							],
							[
								'id'       => 'el_main_call',
								'type'     => 'call_button',
								'settings' => [
									'label'        => 'Call Us',
									'phone'        => '+1 (800) 555-0199',
									'button_style' => 'solid',
								],
							],
						],
					],
				],
				'bottom_header' => [
					'enabled'      => false,
					'height'       => 52,
					'height_mobile' => 0,
					'hide_desktop'  => false,
					'hide_mobile'   => false,
					'bg_color'     => '#f8fafc',
					'text_color'   => '#0f172a',
					'accent_color' => '#2563eb',
					'border_color' => '#e2e8f0',
					'bg_image'     => '',
					'layout'       => [
						'left'   => [
							[
								'id'       => 'el_bot_cats',
								'type'     => 'categories_menu',
								'settings' => [
									'label'     => 'Browse Categories',
									'menu_slug' => $default_menu,
								],
							],
						],
						'center' => [],
						'right'  => [],
					],
				],
			],
		];

		// A new header starts fully populated on all three devices
		// (0.0.29): the layout above becomes the desktop layout, and
		// tablet and mobile start from it exactly the way a migrated
		// header does. From then on each device is edited separately.
		$config['devices'] = self::build_devices_from_rows( $config['rows'] );
		foreach ( self::device_keys() as $device ) {
			$config['devices'][ $device ]['sticky'] = $config['sticky'];
		}
		return $config;
	}

	public static function get_config() {
		return self::get_header_config( self::resolve_active_header_id() );
	}

	/**
	 * The three device layouts every header carries since 0.0.29.
	 * Desktop applies at 1025px and above, tablet between 768px and
	 * 1024px, mobile at 767px and below.
	 *
	 * @return string[]
	 */
	public static function device_keys() {
		return [ 'desktop', 'tablet', 'mobile' ];
	}

	/**
	 * Build the three device layouts from one single-layout row set.
	 *
	 * This is both the migration path for headers saved before 0.0.29
	 * and the starting point of a brand new header, so building once
	 * populates all three devices. Desktop keeps the layout exactly as
	 * it was. Tablet and mobile start from the left and right zones
	 * only, because that is what the single layout rendered at 1024px
	 * and below (the center zone was hidden there), so an existing
	 * site looks the same after the update as before it. The old
	 * per-row switches fold into the device copies: "hide on desktop"
	 * disables the desktop copy of the row, "hide on mobile" disables
	 * the tablet and mobile copies, the mobile row height becomes the
	 * tablet and mobile row height, and a logo's mobile width becomes
	 * the logo width of its tablet and mobile copies.
	 *
	 * @param array $rows Single-layout rows (left/center/right zones).
	 * @return array Devices array keyed by desktop, tablet, mobile.
	 */
	public static function build_devices_from_rows( $rows ) {
		$desktop = [];
		$small   = [];

		foreach ( (array) $rows as $row_key => $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$desktop_row = $row;
			if ( ! empty( $row['hide_desktop'] ) ) {
				$desktop_row['enabled'] = false;
			}
			$desktop[ $row_key ] = $desktop_row;

			$small_row = $row;
			if ( ! empty( $row['hide_mobile'] ) ) {
				$small_row['enabled'] = false;
			}
			if ( ! empty( $row['height_mobile'] ) ) {
				$small_row['height'] = $row['height_mobile'];
			}
			$small_row['height_mobile'] = 0;
			$small_row['hide_desktop']  = false;
			$small_row['hide_mobile']   = false;

			$layout = [ 'left' => [], 'center' => [], 'right' => [] ];
			foreach ( [ 'left', 'right' ] as $zone ) {
				$items = ( isset( $row['layout'][ $zone ] ) && is_array( $row['layout'][ $zone ] ) ) ? $row['layout'][ $zone ] : [];
				foreach ( $items as $element ) {
					if ( is_array( $element ) && 'logo' === ( $element['type'] ?? '' ) && ! empty( $element['settings']['mobile_width'] ) ) {
						$element['settings']['logo_width'] = $element['settings']['mobile_width'];
					}
					$layout[ $zone ][] = $element;
				}
			}
			$small_row['layout'] = $layout;
			$small[ $row_key ]   = $small_row;
		}

		return [
			'desktop' => [ 'rows' => $desktop ],
			'tablet'  => [ 'rows' => $small ],
			'mobile'  => [ 'rows' => $small ],
		];
	}

	/**
	 * Bring a saved configuration to the current shape.
	 *
	 * Three generations exist. Pre-0.0.02 configs hold separate
	 * desktop and mobile layouts per row; 0.0.02 to 0.0.28 hold one
	 * single layout; 0.0.29 holds a fully separate layout and row
	 * settings per device under the "devices" key. Older shapes are
	 * converted step by step so the rendered header does not change:
	 * first the old two-layout shape collapses to the single layout
	 * (carrying a mobile-only hamburger into it, since the hamburger
	 * shows itself only at small widths), then the single layout
	 * expands into the three device layouts. The top level "rows"
	 * key always mirrors the desktop rows, so exports and anything
	 * reading the old shape keep working.
	 *
	 * @param array $config Saved configuration in any shape.
	 * @return array Configuration in the per-device shape.
	 */
	public static function migrate_config( $config ) {
		if ( ! is_array( $config ) ) {
			return $config;
		}

		// Already per-device: only fill gaps and refresh the mirror.
		if ( ! empty( $config['devices'] ) && is_array( $config['devices'] ) ) {
			$fallback = null;
			foreach ( self::device_keys() as $device ) {
				if ( ! empty( $config['devices'][ $device ]['rows'] ) && is_array( $config['devices'][ $device ]['rows'] ) ) {
					if ( null === $fallback ) {
						$fallback = $config['devices'][ $device ]['rows'];
					}
				}
			}
			if ( null !== $fallback ) {
				foreach ( self::device_keys() as $device ) {
					if ( empty( $config['devices'][ $device ]['rows'] ) || ! is_array( $config['devices'][ $device ]['rows'] ) ) {
						$config['devices'][ $device ] = [ 'rows' => $fallback ];
					}
					// Per-device sticky design (0.0.51): a device
					// saved before this version has no sticky array
					// of its own, so it inherits the old shared
					// sticky settings and renders exactly as before
					// until the owner edits that device.
					if ( empty( $config['devices'][ $device ]['sticky'] ) || ! is_array( $config['devices'][ $device ]['sticky'] ) ) {
						$config['devices'][ $device ]['sticky'] = is_array( $config['sticky'] ?? null ) ? $config['sticky'] : [];
					}
				}
				$config['rows']   = $config['devices']['desktop']['rows'];
				$config['sticky'] = $config['devices']['desktop']['sticky'];
				return $config;
			}
		}

		if ( empty( $config['rows'] ) || ! is_array( $config['rows'] ) ) {
			return $config;
		}

		// Step 1: pre-0.0.02 two-layout rows collapse to one layout.
		foreach ( $config['rows'] as $row_key => $row ) {
			if ( ! isset( $row['layout']['desktop'] ) || ! is_array( $row['layout']['desktop'] ) ) {
				continue;
			}

			$old_mobile = ( isset( $row['layout']['mobile'] ) && is_array( $row['layout']['mobile'] ) ) ? $row['layout']['mobile'] : [];
			$layout     = [];
			$has_burger = false;

			foreach ( [ 'left', 'center', 'right' ] as $zone ) {
				$layout[ $zone ] = ( isset( $row['layout']['desktop'][ $zone ] ) && is_array( $row['layout']['desktop'][ $zone ] ) ) ? $row['layout']['desktop'][ $zone ] : [];
				foreach ( $layout[ $zone ] as $element ) {
					if ( isset( $element['type'] ) && 'mobile_burger' === $element['type'] ) {
						$has_burger = true;
					}
				}
			}

			if ( ! $has_burger ) {
				foreach ( [ 'left', 'center', 'right' ] as $zone ) {
					$mobile_items = ( isset( $old_mobile[ $zone ] ) && is_array( $old_mobile[ $zone ] ) ) ? $old_mobile[ $zone ] : [];
					foreach ( $mobile_items as $element ) {
						if ( isset( $element['type'] ) && 'mobile_burger' === $element['type'] ) {
							$layout[ $zone ][] = $element;
							break 2;
						}
					}
				}
			}

			$config['rows'][ $row_key ]['layout'] = $layout;
		}

		// Step 2: the single layout expands into three device layouts.
		$config['devices'] = self::build_devices_from_rows( $config['rows'] );
		foreach ( self::device_keys() as $device ) {
			$config['devices'][ $device ]['sticky'] = is_array( $config['sticky'] ?? null ) ? $config['sticky'] : [];
		}
		$config['rows']    = $config['devices']['desktop']['rows'];
		$config['sticky']  = $config['devices']['desktop']['sticky'];

		return $config;
	}
	public function enqueue_admin_assets( $hook ) {
		// Security (0.0.48): never localize the builder nonce or
		// config for a user without the capability, whatever screen
		// hook fired. The menu capability alone is not the check.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// The menu icon is a raster image and core does not size raster
		// menu icons, so pin it to the standard 20px box on every screen.
		wp_add_inline_style( 'common', '#adminmenu #toplevel_page_aura-hf .wp-menu-image img { width: 20px; height: 20px; object-fit: contain; }' );

		if ( 'toplevel_page_aura-hf' === $hook ) {
			// Templates screen: preset cards create a new header
			// through the same AJAX action the manager uses.
			wp_enqueue_style( 'ahf-admin-builder', AHF_URL . 'assets/css/admin-builder.css', [], AHF_VERSION );
			wp_enqueue_script( 'ahf-admin-headers', AHF_URL . 'assets/js/admin-headers.js', [], AHF_VERSION, true );
			wp_localize_script(
				'ahf-admin-headers',
				'AuraHFHeadersData',
				[
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'ahf_save_builder_nonce' ),
				]
			);
			return;
		}

		if ( ( false !== strpos( $hook, 'ahf-headers' ) || false !== strpos( $hook, 'ahf-footer' ) ) && false === strpos( $hook, 'ahf-header-builder' ) ) {
			wp_enqueue_style( 'ahf-admin-builder', AHF_URL . 'assets/css/admin-builder.css', [], AHF_VERSION );
			wp_enqueue_script( 'ahf-admin-headers', AHF_URL . 'assets/js/admin-headers.js', [], AHF_VERSION, true );
			wp_localize_script(
				'ahf-admin-headers',
				'AuraHFHeadersData',
				[
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'ahf_save_builder_nonce' ),
				]
			);
			return;
		}

		$is_builder  = false !== strpos( $hook, 'ahf-header-builder' );
		$is_frontend = false !== strpos( $hook, 'ahf-frontend-editor' );
		if ( ! $is_builder && ! $is_frontend ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style( 'ahf-admin-builder', AHF_URL . 'assets/css/admin-builder.css', [], AHF_VERSION );
		wp_enqueue_script( 'ahf-admin-builder', AHF_URL . 'assets/js/admin-builder.js', [], AHF_VERSION, true );

		$registry   = self::get_registry();
		$header_id  = isset( $_GET['header'] ) ? sanitize_key( wp_unslash( $_GET['header'] ) ) : $registry['default_id']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! self::header_exists( $header_id ) ) {
			$header_id = $registry['default_id'];
		}

		$menus_data = [];
		foreach ( wp_get_nav_menus() as $menu ) {
			$menus_data[] = [
				'slug' => $menu->slug,
				'name' => $menu->name,
			];
		}

		$templates_data = [];
		$el_templates   = get_posts( [
			'post_type'      => 'elementor_library',
			'posts_per_page' => 100,
			'post_status'    => 'publish',
		] );
		foreach ( $el_templates as $tpl ) {
			$templates_data[] = [
				'id'    => $tpl->ID,
				'title' => $tpl->post_title,
			];
		}

		wp_localize_script(
			'ahf-admin-builder',
			'AuraHFBuilderData',
			[
				'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
				'nonce'      => wp_create_nonce( 'ahf_save_builder_nonce' ),
				'config'     => self::get_header_config( $header_id ),
				'headerId'   => $header_id,
				'headerName' => self::get_header_name( $header_id ),
				'isDefault'  => $header_id === $registry['default_id'],
				'managerUrl' => admin_url( 'admin.php?page=ahf-headers' ),
				'builderUrl' => admin_url( 'admin.php?page=ahf-header-builder&header=' . $header_id ),
				'frontendEditorUrl' => admin_url( 'admin.php?page=ahf-frontend-editor&header=' . $header_id ),
				'frontendEditor'    => $is_frontend,
				'menus'      => $menus_data,
				'templates'  => $templates_data,
				'siteTitle'  => get_bloginfo( 'name' ),
				'cssPageUrl' => admin_url( 'admin.php?page=ahf-custom-css' ),
				'logoUrl'    => AHF_URL . 'assets/images/aurahf-lockup.svg',
				'version'    => AHF_VERSION,
			]
		);

		if ( $is_frontend ) {
			wp_enqueue_script( 'ahf-frontend-editor', AHF_URL . 'assets/js/frontend-editor.js', [ 'ahf-admin-builder' ], AHF_VERSION, true );
			wp_localize_script(
				'ahf-frontend-editor',
				'AuraHFFrontendEditorData',
				[
					'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
					'nonce'        => wp_create_nonce( 'ahf_save_builder_nonce' ),
					'headerId'     => $header_id,
					'homeUrl'      => home_url( '/' ),
					'previewPages' => self::preview_page_options(),
				]
			);
		}
	}

	/**
	 * Pages the frontend editor can preview the header on: the
	 * homepage first, then published pages, recent posts and
	 * products. Plain permalinks only; the preview iframe loads the
	 * real page and the unsaved header is injected into it by the
	 * editor script, so nothing here leaks to visitors.
	 *
	 * @return array[] List of [label, url].
	 */
	private static function preview_page_options() {
		$options   = [
			[ 'label' => __( 'Homepage', 'aura-hf' ), 'url' => home_url( '/' ) ],
		];
		$front_id  = (int) get_option( 'page_on_front', 0 );
		$seen_urls = [ home_url( '/' ) => true ];

		$add = function ( $post, $suffix = '' ) use ( &$options, &$seen_urls ) {
			$url = get_permalink( $post );
			if ( ! $url || isset( $seen_urls[ $url ] ) ) {
				return;
			}
			$seen_urls[ $url ] = true;
			$options[]         = [
				'label' => $post->post_title . $suffix,
				'url'   => $url,
			];
		};

		foreach ( get_pages( [ 'number' => 100, 'sort_column' => 'post_title' ] ) as $page ) {
			if ( (int) $page->ID !== $front_id ) {
				$add( $page );
			}
		}
		foreach ( get_posts( [ 'post_type' => 'post', 'posts_per_page' => 20, 'post_status' => 'publish' ] ) as $post ) {
			/* translators: suffix marking a blog post in the preview page picker. */
			$add( $post, ' ' . __( '(post)', 'aura-hf' ) );
		}
		if ( post_type_exists( 'product' ) ) {
			foreach ( get_posts( [ 'post_type' => 'product', 'posts_per_page' => 20, 'post_status' => 'publish' ] ) as $product ) {
				/* translators: suffix marking a product in the preview page picker. */
				$add( $product, ' ' . __( '(product)', 'aura-hf' ) );
			}
		}

		return $options;
	}

	/**
	 * Render an unsaved builder config for the frontend editor live
	 * preview. The header HTML and its dynamic CSS go back only to
	 * the authorized editor request; nothing is saved and visitors
	 * keep seeing the published header.
	 */
	/**
	 * Decode a builder config JSON payload with a size cap
	 * (0.0.48). A real header config is a few tens of KB; anything
	 * past half a megabyte is rejected before parsing so a crafted
	 * payload cannot bloat the option or exhaust memory.
	 *
	 * @return array Decoded config, or sends a JSON error and exits.
	 */
	private function decode_config_payload() {
		$raw_json = isset( $_POST['config'] ) ? wp_unslash( $_POST['config'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( ! is_string( $raw_json ) || strlen( $raw_json ) > 524288 ) {
			wp_send_json_error( [ 'message' => __( 'Configuration payload too large.', 'aura-hf' ) ], 413 );
		}
		$decoded = json_decode( $raw_json, true );
		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) ) {
			wp_send_json_error( [ 'message' => __( 'Invalid configuration payload.', 'aura-hf' ) ], 400 );
		}
		return $decoded;
	}

	public function ajax_preview_header() {
		if ( ! AuraHF_Security::verify_ajax_request( 'ahf_save_builder_nonce', 'nonce', 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Security verification failed. Please reload and try again.', 'aura-hf' ) ], 403 );
		}

		$decoded = $this->decode_config_payload();

		$clean_config = AuraHF_Security::sanitize_builder_config( $decoded );

		ob_start();
		AuraHF_Header_Renderer::render_visual_header( $clean_config );
		$html = ob_get_clean();

		wp_send_json_success( [
			'html' => $html,
			'css'  => AuraHF_Dynamic_CSS::generate( $clean_config ),
		] );
	}

	public function ajax_save_header_builder() {
		if ( ! AuraHF_Security::verify_ajax_request( 'ahf_save_builder_nonce', 'nonce', 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Security verification failed. Please reload and try again.', 'aura-hf' ) ], 403 );
		}

		$decoded = $this->decode_config_payload();

		$clean_config = AuraHF_Security::sanitize_builder_config( $decoded );

		$registry  = self::get_registry();
		$header_id = isset( $_POST['header_id'] ) ? sanitize_key( is_scalar( $_POST['header_id'] ) ? wp_unslash( $_POST['header_id'] ) : '' ) : $registry['default_id'];
		if ( ! self::header_exists( $header_id ) ) {
			$header_id = $registry['default_id'];
		}
		$header_name = isset( $_POST['header_name'] ) ? substr( sanitize_text_field( is_scalar( $_POST['header_name'] ) ? wp_unslash( $_POST['header_name'] ) : '' ), 0, 100 ) : null;

		self::save_header_config( $header_id, $clean_config, $header_name );

		wp_send_json_success( [
			'message' => __( 'Header layout saved and published!', 'aura-hf' ),
			'config'  => $clean_config,
		] );
	}

	/**
	 * Manager actions: create, duplicate, delete, set default, and
	 * saving a header's page and content type assignments.
	 */
	public function ajax_header_action() {
		if ( ! AuraHF_Security::verify_ajax_request( 'ahf_save_builder_nonce', 'nonce', 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Security verification failed.', 'aura-hf' ) ], 403 );
		}

		$action    = isset( $_POST['header_action'] ) ? sanitize_key( is_scalar( $_POST['header_action'] ) ? wp_unslash( $_POST['header_action'] ) : '' ) : '';
		$header_id = isset( $_POST['header_id'] ) ? sanitize_key( is_scalar( $_POST['header_id'] ) ? wp_unslash( $_POST['header_id'] ) : '' ) : '';
		$registry  = self::get_registry();

		if ( 'create' === $action || 'create_from_preset' === $action ) {
			$new_id = 'h' . substr( md5( uniqid( '', true ) ), 0, 8 );
			$name   = isset( $_POST['header_name'] ) ? substr( sanitize_text_field( is_scalar( $_POST['header_name'] ) ? wp_unslash( $_POST['header_name'] ) : '' ), 0, 100 ) : '';
			if ( 'create_from_preset' === $action ) {
				// A preset always becomes a new header. The default
				// header and assignments are left exactly as they are.
				$preset_key = isset( $_POST['preset'] ) ? sanitize_key( is_scalar( $_POST['preset'] ) ? wp_unslash( $_POST['preset'] ) : '' ) : '';
				$config     = AuraHF_Header_Presets::config( $preset_key );
				if ( null === $config ) {
					wp_send_json_error( [ 'message' => __( 'Template not found.', 'aura-hf' ) ], 404 );
				}
				if ( '' === $name ) {
					$definitions = AuraHF_Header_Presets::definitions();
					/* translators: %s: template name, for example Base. */
					$name = sprintf( __( '%s Header', 'aura-hf' ), $definitions[ $preset_key ]['name'] );
				}
			} else {
				if ( '' === $name ) {
					$name = __( 'New Header', 'aura-hf' );
				}
				$source = isset( $_POST['source_id'] ) ? sanitize_key( is_scalar( $_POST['source_id'] ) ? wp_unslash( $_POST['source_id'] ) : '' ) : '';
				$config = ( $source && self::header_exists( $source ) ) ? self::get_header_config( $source ) : self::get_default_config();
			}
			// Keep header names unique so the manager list stays
			// readable when the same preset is used more than once.
			$existing_names = array_map( function ( $header ) {
				return $header['name'];
			}, $registry['headers'] );
			$unique_name    = $name;
			$suffix         = 2;
			while ( in_array( $unique_name, $existing_names, true ) ) {
				$unique_name = $name . ' ' . $suffix;
				$suffix++;
			}
			$registry['headers'][] = [ 'id' => $new_id, 'name' => $unique_name ];
			update_option( 'ahf_headers_registry', $registry );
			update_option( 'ahf_header_config_' . $new_id, $config );
			wp_send_json_success( [
				'id'       => $new_id,
				'name'     => $unique_name,
				'edit_url' => admin_url( 'admin.php?page=ahf-header-builder&header=' . $new_id ),
			] );
		}

		if ( ! self::header_exists( $header_id ) ) {
			wp_send_json_error( [ 'message' => __( 'Header not found.', 'aura-hf' ) ], 404 );
		}

		if ( 'duplicate' === $action ) {
			$new_id = 'h' . substr( md5( uniqid( '', true ) ), 0, 8 );
			$registry['headers'][] = [
				'id'   => $new_id,
				'name' => self::get_header_name( $header_id ) . ' ' . __( '(copy)', 'aura-hf' ),
			];
			update_option( 'ahf_headers_registry', $registry );
			update_option( 'ahf_header_config_' . $new_id, self::get_header_config( $header_id ) );
			wp_send_json_success( [ 'id' => $new_id ] );
		}

		if ( 'delete' === $action ) {
			if ( $header_id === $registry['default_id'] ) {
				wp_send_json_error( [ 'message' => __( 'The default header cannot be deleted. Set another header as default first.', 'aura-hf' ) ], 400 );
			}
			$registry['headers'] = array_values( array_filter( $registry['headers'], function ( $h ) use ( $header_id ) {
				return $h['id'] !== $header_id;
			} ) );
			update_option( 'ahf_headers_registry', $registry );
			delete_option( 'ahf_header_config_' . $header_id );
			$assignments = get_option( 'ahf_header_assignments', [ 'items' => [], 'types' => [] ] );
			foreach ( (array) ( $assignments['items'] ?? [] ) as $object_id => $assigned ) {
				if ( $assigned === $header_id ) {
					unset( $assignments['items'][ $object_id ] );
				}
			}
			foreach ( (array) ( $assignments['types'] ?? [] ) as $type => $assigned ) {
				if ( $assigned === $header_id ) {
					unset( $assignments['types'][ $type ] );
				}
			}
			update_option( 'ahf_header_assignments', $assignments );
			wp_send_json_success( [] );
		}

		if ( 'set_default' === $action ) {
			$registry['default_id'] = $header_id;
			update_option( 'ahf_headers_registry', $registry );
			update_option( 'ahf_header_builder_config', self::get_header_config( $header_id ) );
			wp_send_json_success( [] );
		}

		if ( 'save_assignments' === $action ) {
			$items_in = isset( $_POST['items'] ) && is_string( $_POST['items'] ) ? json_decode( wp_unslash( $_POST['items'] ), true ) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$types_in = isset( $_POST['types'] ) && is_string( $_POST['types'] ) ? json_decode( wp_unslash( $_POST['types'] ), true ) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$assignments = get_option( 'ahf_header_assignments', [ 'items' => [], 'types' => [] ] );
			foreach ( (array) ( $assignments['items'] ?? [] ) as $object_id => $assigned ) {
				if ( $assigned === $header_id ) {
					unset( $assignments['items'][ $object_id ] );
				}
			}
			foreach ( (array) ( $assignments['types'] ?? [] ) as $type => $assigned ) {
				if ( $assigned === $header_id ) {
					unset( $assignments['types'][ $type ] );
				}
			}
			// Caps (0.0.48): assignments are a short owner-picked
			// list, never thousands of entries bloating the option.
			foreach ( array_slice( is_array( $items_in ) ? $items_in : [], 0, 500 ) as $object_id ) {
				if ( is_scalar( $object_id ) && absint( $object_id ) > 0 ) {
					$assignments['items'][ absint( $object_id ) ] = $header_id;
				}
			}
			foreach ( array_slice( is_array( $types_in ) ? $types_in : [], 0, 50 ) as $type ) {
				if ( ! is_scalar( $type ) ) {
					continue;
				}
				$type = sanitize_key( $type );
				if ( post_type_exists( $type ) ) {
					$assignments['types'][ $type ] = $header_id;
				}
			}
			update_option( 'ahf_header_assignments', $assignments );
			wp_send_json_success( [] );
		}

		wp_send_json_error( [ 'message' => __( 'Unknown action.', 'aura-hf' ) ], 400 );
	}

	public function handle_export_header() {
		if ( ! current_user_can( 'manage_options' ) || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), 'ahf_export_header' ) ) {
			wp_die( esc_html__( 'Security verification failed.', 'aura-hf' ) );
		}
		$header_id = isset( $_GET['header'] ) ? sanitize_key( wp_unslash( $_GET['header'] ) ) : '';
		if ( ! self::header_exists( $header_id ) ) {
			wp_die( esc_html__( 'Header not found.', 'aura-hf' ) );
		}
		$payload = [
			'aura_hf_header' => 1,
			'name'           => self::get_header_name( $header_id ),
			'config'         => self::get_header_config( $header_id ),
		];
		$filename = 'aurahf-header-' . $header_id . '.json';
		header( 'Content-Type: application/json' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	public function handle_import_header() {
		if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_wpnonce'] ) ), 'ahf_import_header' ) ) {
			wp_die( esc_html__( 'Security verification failed.', 'aura-hf' ) );
		}
		$redirect = admin_url( 'admin.php?page=ahf-headers' );
		// Upload checks (0.0.48): a real export is a few tens of KB
		// of JSON. Reject upload errors, anything past 1 MB, and
		// files that are not named .json before reading a byte.
		$import_file = isset( $_FILES['ahf_import_file'] ) && is_array( $_FILES['ahf_import_file'] ) ? $_FILES['ahf_import_file'] : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( empty( $import_file['tmp_name'] ) || ! is_uploaded_file( $import_file['tmp_name'] )
			|| ! isset( $import_file['error'] ) || UPLOAD_ERR_OK !== (int) $import_file['error']
			|| ! isset( $import_file['size'] ) || (int) $import_file['size'] > 1048576
			|| 'json' !== strtolower( pathinfo( (string) ( $import_file['name'] ?? '' ), PATHINFO_EXTENSION ) ) ) {
			wp_safe_redirect( add_query_arg( 'ahf_import', 'failed', $redirect ) );
			exit;
		}
		$raw     = file_get_contents( $import_file['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$decoded = json_decode( (string) $raw, true );
		$config  = null;
		$name    = '';
		if ( is_array( $decoded ) && isset( $decoded['config'] ) && is_array( $decoded['config'] ) ) {
			$config = $decoded['config'];
			$name   = substr( sanitize_text_field( is_scalar( $decoded['name'] ?? null ) ? $decoded['name'] : '' ), 0, 100 );
		} elseif ( is_array( $decoded ) && isset( $decoded['rows'] ) ) {
			$config = $decoded;
		}
		if ( null === $config ) {
			wp_safe_redirect( add_query_arg( 'ahf_import', 'failed', $redirect ) );
			exit;
		}
		$clean  = AuraHF_Security::sanitize_builder_config( $config );
		$new_id = 'h' . substr( md5( uniqid( '', true ) ), 0, 8 );
		if ( '' === $name ) {
			$name = __( 'Imported Header', 'aura-hf' );
		}
		$registry = self::get_registry();
		$registry['headers'][] = [ 'id' => $new_id, 'name' => $name ];
		update_option( 'ahf_headers_registry', $registry );
		update_option( 'ahf_header_config_' . $new_id, $clean );
		wp_safe_redirect( add_query_arg( 'ahf_import', 'done', $redirect ) );
		exit;
	}

	/**
	 * Headers manager screen: search, create, duplicate, set default,
	 * delete, export, import and per-header assignments.
	 */
	public function render_headers_manager() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$registry    = self::get_registry();
		$builder_url = admin_url( 'admin.php?page=ahf-header-builder' );
		$pages       = get_pages( [ 'number' => 200, 'sort_column' => 'post_title' ] );
		$posts       = get_posts( [ 'post_type' => [ 'post', 'product' ], 'posts_per_page' => 40, 'post_status' => 'publish' ] );
		$post_types  = [ 'page' => __( 'Pages', 'aura-hf' ), 'post' => __( 'Posts', 'aura-hf' ) ];
		if ( post_type_exists( 'product' ) ) {
			$post_types['product'] = __( 'Products', 'aura-hf' );
		}
		?>
		<div class="wrap ahf-headers-wrap">
			<div class="ahf-headers-card">
				<div class="ahf-headers-top">
					<img class="ahf-page-logo" src="<?php echo esc_url( AHF_URL . 'assets/images/aurahf-lockup.svg' ); ?>" alt="AuraHF">
					<h1><?php esc_html_e( 'Headers builder', 'aura-hf' ); ?></h1>
					<input type="search" id="ahf-headers-search" placeholder="<?php esc_attr_e( 'Search by name', 'aura-hf' ); ?>">
					<span class="ahf-headers-spacer"></span>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="ahf-import-form">
						<input type="hidden" name="action" value="ahf_import_header">
						<?php wp_nonce_field( 'ahf_import_header' ); ?>
						<label class="ahf-action-btn" for="ahf-import-file"><?php esc_html_e( 'Import header', 'aura-hf' ); ?></label>
						<input type="file" id="ahf-import-file" name="ahf_import_file" accept=".json,application/json" hidden onchange="this.form.submit()">
					</form>
					<button type="button" class="ahf-action-btn ahf-add-header-btn" id="ahf-add-header"><?php esc_html_e( '+ Add new header', 'aura-hf' ); ?></button>
				</div>
				<?php if ( isset( $_GET['ahf_import'] ) && 'done' === $_GET['ahf_import'] ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
					<p class="ahf-headers-note"><?php esc_html_e( 'Header imported.', 'aura-hf' ); ?></p>
				<?php elseif ( isset( $_GET['ahf_import'] ) && 'failed' === $_GET['ahf_import'] ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
					<p class="ahf-headers-note ahf-headers-note-error"><?php esc_html_e( 'Import failed. The file was not a valid AuraHF header export.', 'aura-hf' ); ?></p>
				<?php endif; ?>
				<div id="ahf-headers-list">
					<?php foreach ( $registry['headers'] as $header ) :
						$is_default   = $header['id'] === $registry['default_id'];
						$assignments  = self::get_assignments_for( $header['id'] );
						$export_url   = wp_nonce_url( admin_url( 'admin-post.php?action=ahf_export_header&header=' . $header['id'] ), 'ahf_export_header' );
						?>
						<div class="ahf-header-row-item" data-name="<?php echo esc_attr( strtolower( $header['name'] ) ); ?>">
							<div class="ahf-header-row-main">
								<span class="ahf-header-name"><?php if ( $is_default ) : ?><span class="ahf-default-star" title="<?php esc_attr_e( 'Default header', 'aura-hf' ); ?>">&#9733;</span> <?php endif; ?><?php echo esc_html( $header['name'] ); ?></span>
								<span class="ahf-header-actions">
									<a class="ahf-action-btn ahf-edit-btn" href="<?php echo esc_url( $builder_url . '&header=' . $header['id'] ); ?>"><?php esc_html_e( 'Edit', 'aura-hf' ); ?></a>
									<a class="ahf-action-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=ahf-frontend-editor&header=' . $header['id'] ) ); ?>"><?php esc_html_e( 'Edit on frontend', 'aura-hf' ); ?></a>
									<button type="button" class="ahf-action-btn" data-act="duplicate" data-id="<?php echo esc_attr( $header['id'] ); ?>"><?php esc_html_e( 'Duplicate', 'aura-hf' ); ?></button>
									<?php if ( ! $is_default ) : ?>
										<button type="button" class="ahf-action-btn" data-act="set_default" data-id="<?php echo esc_attr( $header['id'] ); ?>"><?php esc_html_e( 'Set as default', 'aura-hf' ); ?></button>
									<?php endif; ?>
									<a class="ahf-action-btn" href="<?php echo esc_url( $export_url ); ?>"><?php esc_html_e( 'Export', 'aura-hf' ); ?></a>
									<button type="button" class="ahf-action-btn" data-act="toggle_assign" data-id="<?php echo esc_attr( $header['id'] ); ?>"><?php esc_html_e( 'Assign', 'aura-hf' ); ?></button>
									<?php if ( ! $is_default ) : ?>
										<button type="button" class="ahf-action-btn ahf-danger-btn" data-act="delete" data-id="<?php echo esc_attr( $header['id'] ); ?>"><?php esc_html_e( 'Delete', 'aura-hf' ); ?></button>
									<?php endif; ?>
								</span>
							</div>
							<div class="ahf-assign-panel" id="assign-<?php echo esc_attr( $header['id'] ); ?>" hidden>
								<div class="ahf-assign-panel-head">
									<p class="ahf-assign-hint"><?php esc_html_e( 'Show this header on these pages and items instead of the default header. A specific item wins over a content type.', 'aura-hf' ); ?></p>
									<button type="button" class="ahf-assign-close" data-id="<?php echo esc_attr( $header['id'] ); ?>" aria-label="<?php esc_attr_e( 'Close', 'aura-hf' ); ?>">&times;</button>
								</div>
								<div class="ahf-assign-cols">
									<div class="ahf-assign-col">
										<strong><?php esc_html_e( 'Pages', 'aura-hf' ); ?></strong>
										<?php foreach ( $pages as $page ) : ?>
											<label><input type="checkbox" class="ahf-assign-item" value="<?php echo esc_attr( $page->ID ); ?>" <?php checked( in_array( (int) $page->ID, $assignments['items'], true ) ); ?>> <?php echo esc_html( $page->post_title ); ?></label>
										<?php endforeach; ?>
									</div>
									<div class="ahf-assign-col">
										<strong><?php esc_html_e( 'Recent posts and products', 'aura-hf' ); ?></strong>
										<?php foreach ( $posts as $post ) : ?>
											<label><input type="checkbox" class="ahf-assign-item" value="<?php echo esc_attr( $post->ID ); ?>" <?php checked( in_array( (int) $post->ID, $assignments['items'], true ) ); ?>> <?php echo esc_html( $post->post_title ); ?> <em>(<?php echo esc_html( $post->post_type ); ?>)</em></label>
										<?php endforeach; ?>
									</div>
									<div class="ahf-assign-col">
										<strong><?php esc_html_e( 'Whole content types', 'aura-hf' ); ?></strong>
										<?php foreach ( $post_types as $type_key => $type_label ) : ?>
											<label><input type="checkbox" class="ahf-assign-type" value="<?php echo esc_attr( $type_key ); ?>" <?php checked( in_array( $type_key, $assignments['types'], true ) ); ?>> <?php echo esc_html( $type_label ); ?></label>
										<?php endforeach; ?>
										<button type="button" class="ahf-save-btn ahf-assign-save" data-id="<?php echo esc_attr( $header['id'] ); ?>"><?php esc_html_e( 'Save assignments', 'aura-hf' ); ?></button>
									</div>
								</div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<?php
	}

	public function render_builder_dashboard() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap ahf-builder-wrap">
			<div id="ahf-builder-app">
				<div class="ahf-loading-state"><?php esc_html_e( 'Loading AuraHF Visual Header Builder...', 'aura-hf' ); ?></div>
			</div>
		</div>
		<?php
	}

	/**
	 * Mark the frontend editor screen so its CSS can take over the
	 * full display: the WordPress dashboard sidebar and admin bar
	 * step aside while editing, and come back on every other
	 * screen. Scoped to this screen only.
	 *
	 * @param string $classes Space separated admin body classes.
	 * @return string
	 */
	public function frontend_editor_body_class( $classes ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['page'] ) && 'ahf-frontend-editor' === sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			$classes .= ' ahf-fe-fullscreen';
		}
		return $classes;
	}

	/**
	 * Frontend editor (0.0.32, full screen since 0.0.34): clicking
	 * Edit on frontend takes over the whole display. The real page
	 * shows at its exact size with the header in place, the regular
	 * builder slides in as a bottom off-canvas drawer, and every
	 * change is visible live on the page before saving. The preview
	 * iframe loads an ordinary page; the editor script swaps the
	 * unsaved header into it after every change, so visitors never
	 * see work in progress. Save publishes to the whole site, and
	 * the Back button returns to the AuraHF builder, discarding
	 * unsaved changes only after an explicit confirm.
	 */
	public function render_frontend_editor() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$registry  = self::get_registry();
		$header_id = isset( $_GET['header'] ) ? sanitize_key( wp_unslash( $_GET['header'] ) ) : $registry['default_id']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! self::header_exists( $header_id ) ) {
			$header_id = $registry['default_id'];
		}
		?>
		<div class="wrap ahf-frontend-editor-wrap">
			<div class="ahf-fe-topbar">
				<a class="ahf-fe-back" id="ahf-fe-exit" href="<?php echo esc_url( admin_url( 'admin.php?page=ahf-header-builder&header=' . $header_id ) ); ?>" title="<?php esc_attr_e( 'Back to the AuraHF builder', 'aura-hf' ); ?>">&#8592; <?php esc_html_e( 'Back', 'aura-hf' ); ?></a>
				<img class="ahf-fe-logo" src="<?php echo esc_url( AHF_URL . 'assets/images/aurahf-lockup.svg' ); ?>" alt="AuraHF">
				<strong class="ahf-fe-title"><?php esc_html_e( 'Frontend editor', 'aura-hf' ); ?></strong>
				<label class="ahf-fe-page-picker">
					<span><?php esc_html_e( 'Preview page', 'aura-hf' ); ?></span>
					<select id="ahf-fe-page"></select>
				</label>
				<span class="ahf-fe-status" id="ahf-fe-status"><?php esc_html_e( 'Live preview: changes show on the real page before you save.', 'aura-hf' ); ?></span>
				<span class="ahf-fe-spacer"></span>
			</div>
			<section class="ahf-fe-preview" aria-label="<?php esc_attr_e( 'Live site preview', 'aura-hf' ); ?>">
				<div class="ahf-fe-frame-wrap" id="ahf-fe-frame-wrap" data-device="desktop">
					<iframe id="ahf-fe-frame" title="<?php esc_attr_e( 'Live site preview', 'aura-hf' ); ?>" src="<?php echo esc_url( home_url( '/' ) ); ?>"></iframe>
				</div>
			</section>
			<aside class="ahf-fe-drawer" id="ahf-fe-drawer" aria-label="<?php esc_attr_e( 'Header editor panel', 'aura-hf' ); ?>">
				<div class="ahf-fe-drawer-bar">
					<span class="ahf-fe-drawer-handle" aria-hidden="true"></span>
					<strong><?php esc_html_e( 'Header editor', 'aura-hf' ); ?></strong>
					<span class="ahf-fe-drawer-hint"><?php esc_html_e( 'Every change shows live on the page above. Save header publishes it for all visitors.', 'aura-hf' ); ?></span>
					<span class="ahf-fe-spacer"></span>
					<button type="button" class="ahf-fe-drawer-toggle" id="ahf-fe-drawer-toggle" aria-expanded="true" aria-controls="ahf-fe-drawer-body"><?php esc_html_e( 'Collapse editor', 'aura-hf' ); ?></button>
				</div>
				<div class="ahf-fe-drawer-body" id="ahf-fe-drawer-body">
					<div class="ahf-fe-panel">
						<div id="ahf-builder-app">
							<div class="ahf-loading-state"><?php esc_html_e( 'Loading AuraHF Visual Header Builder...', 'aura-hf' ); ?></div>
						</div>
					</div>
				</div>
			</aside>
		</div>
		<?php
	}
}
