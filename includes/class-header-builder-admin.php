<?php
/**
 * WoodMart-inspired Visual 3-Row Header Builder Dashboard & AJAX Persistence.
 *
 * @package AuraHF
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AuraHF_Header_Builder_Admin {

	public function __construct() {
		add_action( 'admin_menu', [ $this, 'register_builder_page' ], 5 );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );
		add_action( 'wp_ajax_ahf_save_header_builder', [ $this, 'ajax_save_header_builder' ] );
	}

	public function register_builder_page() {
		add_submenu_page(
			'edit.php?post_type=ahf_template',
			__( 'Visual Header Builder', 'aura-hf' ),
			__( 'Header Builder', 'aura-hf' ),
			'manage_options',
			'ahf-header-builder',
			[ $this, 'render_builder_dashboard' ]
		);
	}

	public static function get_default_config() {
		$menus        = wp_get_nav_menus();
		$default_menu = ! empty( $menus ) ? $menus[0]->slug : '';
		$custom_logo  = '';
		$logo_id      = get_theme_mod( 'custom_logo' );
		if ( $logo_id ) {
			$custom_logo = wp_get_attachment_image_url( $logo_id, 'full' ) ?: '';
		}

		return [
			'mode'   => 'visual',
			'sticky' => [
				'enabled'  => true,
				'bg_color' => '#ffffff',
				'blur'     => true,
				'height'   => 68,
			],
			'rows'   => [
				'top_bar'       => [
					'enabled'      => true,
					'height'       => 40,
					'bg_color'     => '#0f172a',
					'text_color'   => '#f8fafc',
					'accent_color' => '#38bdf8',
					'border_color' => '#1e293b',
					'layout'       => [
						'desktop' => [
							'left'   => [
								[
									'id'       => 'el_top_socials',
									'type'     => 'socials',
									'settings' => [
										'facebook_url'  => 'https://facebook.com',
										'instagram_url' => 'https://instagram.com',
										'youtube_url'   => 'https://youtube.com',
										'linkedin_url'  => '',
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
						'mobile'  => [
							'left'   => [],
							'center' => [],
							'right'  => [],
						],
					],
				],
				'main_header'   => [
					'enabled'      => true,
					'height'       => 78,
					'bg_color'     => '#ffffff',
					'text_color'   => '#0f172a',
					'accent_color' => '#2563eb',
					'border_color' => '#e2e8f0',
					'layout'       => [
						'desktop' => [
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
						'mobile'  => [
							'left'   => [
								[
									'id'       => 'el_mob_logo',
									'type'     => 'logo',
									'settings' => [
										'logo_url'     => $custom_logo,
										'logo_width'   => 155,
										'mobile_width' => 118,
									],
								],
							],
							'center' => [],
							'right'  => [
								[
									'id'       => 'el_mob_socials',
									'type'     => 'socials',
									'settings' => [
										'facebook_url'  => 'https://facebook.com',
										'instagram_url' => 'https://instagram.com',
										'youtube_url'   => '',
										'linkedin_url'  => '',
									],
								],
								[
									'id'       => 'el_mob_call',
									'type'     => 'call_button',
									'settings' => [
										'label'        => 'Call Us',
										'phone'        => '+1 (800) 555-0199',
										'button_style' => 'solid',
									],
								],
								[
									'id'       => 'el_mob_burger',
									'type'     => 'mobile_burger',
									'settings' => [
										'menu_slug' => $default_menu,
									],
								],
							],
						],
					],
				],
				'bottom_header' => [
					'enabled'      => false,
					'height'       => 52,
					'bg_color'     => '#f8fafc',
					'text_color'   => '#0f172a',
					'accent_color' => '#2563eb',
					'border_color' => '#e2e8f0',
					'layout'       => [
						'desktop' => [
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
						'mobile'  => [
							'left'   => [],
							'center' => [],
							'right'  => [],
						],
					],
				],
			],
		];
	}

	public static function get_config() {
		$saved = get_option( 'ahf_header_builder_config', [] );
		if ( empty( $saved ) || ! is_array( $saved ) ) {
			return self::get_default_config();
		}
		return $saved;
	}

	public function enqueue_admin_assets( $hook ) {
		if ( false === strpos( $hook, 'ahf-header-builder' ) ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style( 'ahf-admin-builder', AHF_URL . 'assets/css/admin-builder.css', [], AHF_VERSION );
		wp_enqueue_script( 'ahf-admin-builder', AHF_URL . 'assets/js/admin-builder.js', [], AHF_VERSION, true );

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
				'config'     => self::get_config(),
				'menus'      => $menus_data,
				'templates'  => $templates_data,
				'siteTitle'  => get_bloginfo( 'name' ),
				'cssPageUrl' => admin_url( 'edit.php?post_type=ahf_template&page=ahf-custom-css' ),
			]
		);
	}

	public function ajax_save_header_builder() {
		if ( ! AuraHF_Security::verify_ajax_request( 'ahf_save_builder_nonce', 'nonce', 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Security verification failed. Please reload and try again.', 'aura-hf' ) ], 403 );
		}

		$raw_json = isset( $_POST['config'] ) ? wp_unslash( $_POST['config'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$decoded  = json_decode( $raw_json, true );

		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) ) {
			wp_send_json_error( [ 'message' => __( 'Invalid configuration payload.', 'aura-hf' ) ], 400 );
		}

		$clean_config = AuraHF_Security::sanitize_builder_config( $decoded );
		update_option( 'ahf_header_builder_config', $clean_config );

		wp_send_json_success( [
			'message' => __( 'Header layout saved and published!', 'aura-hf' ),
			'config'  => $clean_config,
		] );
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
}
