<?php
/**
 * Frontend Renderer for the WoodMart-Style Visual 3-Row Header Builder.
 *
 * @package AuraHF
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AuraHF_Header_Renderer {

	public function __construct() {
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_frontend_assets' ] );
	}

	public function enqueue_frontend_assets() {
		wp_enqueue_style( 'ahf-frontend-header', AHF_URL . 'assets/css/frontend-header.css', [], AHF_VERSION );
		wp_enqueue_script( 'ahf-frontend-header', AHF_URL . 'assets/js/frontend-header.js', [], AHF_VERSION, true );
	}

	public static function render_visual_header() {
		$config       = AuraHF_Header_Builder_Admin::get_config();
		$sticky       = $config['sticky'] ?? [];
		$sticky_class = ! empty( $sticky['enabled'] ) ? ' ahf-is-sticky-enabled' : '';
		$blur_class   = ! empty( $sticky['blur'] ) ? ' ahf-sticky-blur' : '';

		$sticky_vars = sprintf(
			'--ahf-sticky-bg:%s;--ahf-sticky-height:%dpx;',
			esc_attr( $sticky['bg_color'] ?? '#ffffff' ),
			absint( $sticky['height'] ?? 68 )
		);
		?>
		<header id="ahf-site-header" class="ahf-site-header ahf-visual-header<?php echo esc_attr( $sticky_class . $blur_class ); ?>" style="<?php echo esc_attr( $sticky_vars ); ?>" role="banner">
			<?php
			$row_definitions = [
				'top_bar'       => 'ahf-top-bar',
				'main_header'   => 'ahf-main-header',
				'bottom_header' => 'ahf-bottom-header',
			];

			foreach ( $row_definitions as $row_key => $row_css_class ) {
				$row = $config['rows'][ $row_key ] ?? null;
				if ( empty( $row ) || empty( $row['enabled'] ) ) {
					continue;
				}

				$row_style = sprintf(
					'--ahf-row-height:%dpx;--ahf-row-bg:%s;--ahf-row-text:%s;--ahf-row-accent:%s;--ahf-row-border:%s;',
					absint( $row['height'] ?? 70 ),
					esc_attr( $row['bg_color'] ?? '#ffffff' ),
					esc_attr( $row['text_color'] ?? '#0f172a' ),
					esc_attr( $row['accent_color'] ?? '#2563eb' ),
					esc_attr( $row['border_color'] ?? '#e2e8f0' )
				);
				?>
				<div class="ahf-header-row <?php echo esc_attr( $row_css_class ); ?>" style="<?php echo esc_attr( $row_style ); ?>">
					<!-- Desktop 3-Zone Grid -->
					<div class="ahf-container ahf-desktop-row">
						<?php foreach ( [ 'left', 'center', 'right' ] as $zone ) : ?>
							<div class="ahf-zone ahf-zone-<?php echo esc_attr( $zone ); ?>">
								<?php
								$elements = $row['layout']['desktop'][ $zone ] ?? [];
								foreach ( $elements as $element ) {
									self::render_element( $element, 'desktop' );
								}
								?>
							</div>
						<?php endforeach; ?>
					</div>

					<!-- Tablet & Mobile 3-Zone Grid -->
					<div class="ahf-container ahf-mobile-row">
						<?php foreach ( [ 'left', 'center', 'right' ] as $zone ) : ?>
							<div class="ahf-zone ahf-zone-<?php echo esc_attr( $zone ); ?>">
								<?php
								$elements = $row['layout']['mobile'][ $zone ] ?? [];
								foreach ( $elements as $element ) {
									self::render_element( $element, 'mobile' );
								}
								?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
				<?php
			}
			?>
		</header>
		<?php
	}

	private static function render_element( $element, $device ) {
		$type     = $element['type'] ?? '';
		$settings = $element['settings'] ?? [];

		switch ( $type ) {
			case 'logo':
				$logo_url = ! empty( $settings['logo_url'] ) ? $settings['logo_url'] : '';
				$width    = ( 'mobile' === $device ) ? absint( $settings['mobile_width'] ?? 120 ) : absint( $settings['logo_width'] ?? 150 );
				?>
				<div class="ahf-element ahf-brand-logo">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
						<?php if ( $logo_url ) : ?>
							<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" style="max-width:<?php echo esc_attr( $width ); ?>px; height:auto;">
						<?php else : ?>
							<span class="ahf-site-title-text"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
						<?php endif; ?>
					</a>
				</div>
				<?php
				break;

			case 'main_menu':
				$menu_slug   = $settings['menu_slug'] ?? '';
				$hover_style = $settings['hover_style'] ?? 'underline';
				if ( empty( $menu_slug ) ) {
					break;
				}
				?>
				<nav class="ahf-element ahf-nav-wrapper ahf-hover-<?php echo esc_attr( $hover_style ); ?>" aria-label="<?php esc_attr_e( 'Primary Navigation', 'aura-hf' ); ?>">
					<?php
					wp_nav_menu( [
						'menu'        => $menu_slug,
						'container'   => false,
						'menu_class'  => 'ahf-nav-menu',
						'fallback_cb' => false,
						'walker'      => new AuraHF_Nav_Walker(),
					] );
					?>
				</nav>
				<?php
				break;

			case 'categories_menu':
				$label     = ! empty( $settings['label'] ) ? $settings['label'] : __( 'Browse Categories', 'aura-hf' );
				$menu_slug = $settings['menu_slug'] ?? '';
				?>
				<div class="ahf-element ahf-categories-menu">
					<button type="button" class="ahf-categories-trigger" aria-expanded="false">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="12" x2="15" y2="12"></line><line x1="3" y1="18" x2="19" y2="18"></line></svg>
						<span><?php echo esc_html( $label ); ?></span>
						<svg class="ahf-cat-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
					</button>
					<?php if ( ! empty( $menu_slug ) ) : ?>
						<div class="ahf-categories-dropdown">
							<?php
							wp_nav_menu( [
								'menu'        => $menu_slug,
								'container'   => false,
								'menu_class'  => 'ahf-cat-list',
								'fallback_cb' => false,
								'walker'      => new AuraHF_Nav_Walker(),
							] );
							?>
						</div>
					<?php endif; ?>
				</div>
				<?php
				break;

			case 'call_button':
				$phone     = ! empty( $settings['phone'] ) ? $settings['phone'] : '+1 (800) 555-0199';
				$tel_href  = 'tel:' . preg_replace( '/[^0-9+]/', '', $phone );
				$btn_style = $settings['button_style'] ?? 'solid';
				?>
				<a href="<?php echo esc_attr( $tel_href ); ?>" class="ahf-element ahf-call-btn ahf-btn-<?php echo esc_attr( $btn_style ); ?>" aria-label="<?php echo esc_attr( sprintf( 'Call %s', $phone ) ); ?>">
					<span class="ahf-call-icon" aria-hidden="true">
						<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
					</span>
					<span class="ahf-call-text"><?php echo esc_html( $phone ); ?></span>
				</a>
				<?php
				break;

			case 'search':
				$placeholder = ! empty( $settings['label'] ) ? $settings['label'] : __( 'Search...', 'aura-hf' );
				?>
				<form role="search" method="get" class="ahf-element ahf-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
					<input type="search" class="ahf-search-input" placeholder="<?php echo esc_attr( $placeholder ); ?>" value="<?php echo esc_attr( get_search_query() ); ?>" name="s" aria-label="<?php esc_attr_e( 'Search', 'aura-hf' ); ?>">
					<button type="submit" class="ahf-search-submit" aria-label="<?php esc_attr_e( 'Submit Search', 'aura-hf' ); ?>">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
					</button>
				</form>
				<?php
				break;

			case 'socials':
				$networks = [
					'facebook'  => $settings['facebook_url'] ?? '',
					'instagram' => $settings['instagram_url'] ?? '',
					'youtube'   => $settings['youtube_url'] ?? '',
					'linkedin'  => $settings['linkedin_url'] ?? '',
				];
				?>
				<div class="ahf-element ahf-social-bar">
					<?php if ( ! empty( $networks['facebook'] ) ) : ?>
						<a href="<?php echo esc_url( $networks['facebook'] ); ?>" target="_blank" rel="noopener noreferrer" class="ahf-social-link" aria-label="Facebook">
							<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>
						</a>
					<?php endif; ?>
					<?php if ( ! empty( $networks['instagram'] ) ) : ?>
						<a href="<?php echo esc_url( $networks['instagram'] ); ?>" target="_blank" rel="noopener noreferrer" class="ahf-social-link" aria-label="Instagram">
							<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line></svg>
						</a>
					<?php endif; ?>
					<?php if ( ! empty( $networks['youtube'] ) ) : ?>
						<a href="<?php echo esc_url( $networks['youtube'] ); ?>" target="_blank" rel="noopener noreferrer" class="ahf-social-link" aria-label="YouTube">
							<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.5 12 3.5 12 3.5s-7.5 0-9.4.6A3 3 0 0 0 .5 6.2 31.2 31.2 0 0 0 0 12a31.2 31.2 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.6 9.4.6 9.4.6s7.5 0 9.4-.6a3 3 0 0 0 2.1-2.1A31.2 31.2 0 0 0 24 12a31.2 31.2 0 0 0-.5-5.8zM9.6 15.6V8.4l6.3 3.6-6.3 3.6z"/></svg>
						</a>
					<?php endif; ?>
					<?php if ( ! empty( $networks['linkedin'] ) ) : ?>
						<a href="<?php echo esc_url( $networks['linkedin'] ); ?>" target="_blank" rel="noopener noreferrer" class="ahf-social-link" aria-label="LinkedIn">
							<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6zM2 9h4v12H2z"/><circle cx="4" cy="4" r="2"/></svg>
						</a>
					<?php endif; ?>
				</div>
				<?php
				break;

			case 'cta_button':
				$label     = ! empty( $settings['label'] ) ? $settings['label'] : __( 'Get Started', 'aura-hf' );
				$url       = ! empty( $settings['url'] ) ? $settings['url'] : '#';
				$btn_style = $settings['button_style'] ?? 'solid';
				?>
				<a href="<?php echo esc_url( $url ); ?>" class="ahf-element ahf-cta-btn ahf-btn-<?php echo esc_attr( $btn_style ); ?>">
					<?php echo esc_html( $label ); ?>
				</a>
				<?php
				break;

			case 'mobile_burger':
				$menu_slug = $settings['menu_slug'] ?? '';
				$drawer_id = 'ahf-mobile-drawer-' . esc_attr( $element['id'] ?? 'main' );
				?>
				<div class="ahf-element ahf-burger-wrap">
					<button type="button" class="ahf-mobile-toggle" aria-controls="<?php echo esc_attr( $drawer_id ); ?>" aria-expanded="false" aria-label="<?php esc_attr_e( 'Open Navigation Menu', 'aura-hf' ); ?>">
						<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
					</button>
					<div class="ahf-drawer-overlay" data-drawer="<?php echo esc_attr( $drawer_id ); ?>"></div>
					<div id="<?php echo esc_attr( $drawer_id ); ?>" class="ahf-mobile-drawer">
						<div class="ahf-drawer-header">
							<span class="ahf-drawer-title"><?php esc_html_e( 'Menu', 'aura-hf' ); ?></span>
							<button type="button" class="ahf-drawer-close" aria-label="<?php esc_attr_e( 'Close Menu', 'aura-hf' ); ?>">
								<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
							</button>
						</div>
						<?php
						if ( ! empty( $menu_slug ) ) {
							wp_nav_menu( [
								'menu'        => $menu_slug,
								'container'   => false,
								'menu_class'  => 'ahf-mobile-nav-list',
								'fallback_cb' => false,
								'walker'      => new AuraHF_Nav_Walker(),
							] );
						}
						?>
					</div>
				</div>
				<?php
				break;

			case 'elementor_block':
				$tpl_id = absint( $settings['template_id'] ?? 0 );
				if ( $tpl_id > 0 && 'publish' === get_post_status( $tpl_id ) && class_exists( '\Elementor\Plugin' ) ) {
					echo '<div class="ahf-element ahf-elementor-block">';
					echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $tpl_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					echo '</div>';
				}
				break;
		}
	}
}
