<?php
/**
 * Frontend Renderer for the Visual 3-Row Header Builder.
 *
 * Every rendered element carries a unique instance class (.topsytap-el-{id})
 * so TopsyTap_Dynamic_CSS can target it with per-element style rules.
 *
 * @package TopsyTap
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TopsyTap_Header_Renderer {

	public function __construct() {
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_frontend_assets' ] );

		// Keep the header cart count and subtotal live after AJAX add-to-cart.
		if ( class_exists( 'WooCommerce' ) ) {
			add_filter( 'woocommerce_add_to_cart_fragments', [ $this, 'cart_fragments' ] );
		}
	}

	public function enqueue_frontend_assets() {
		wp_enqueue_style( 'topsytap-frontend-header', TOPSYTAP_URL . 'assets/css/frontend-header.css', [], TOPSYTAP_VERSION );
		wp_enqueue_script( 'topsytap-frontend-header', TOPSYTAP_URL . 'assets/js/frontend-header.js', [], TOPSYTAP_VERSION, true );

		$dynamic_css = TopsyTap_Dynamic_CSS::generate();
		if ( '' !== trim( $dynamic_css ) ) {
			wp_add_inline_style( 'topsytap-frontend-header', $dynamic_css );
		}
	}

	/**
	 * Refresh the cart count badge and subtotal through WooCommerce fragments.
	 *
	 * @param array $fragments Cart fragment selectors and markup.
	 * @return array
	 */
	public function cart_fragments( $fragments ) {
		$fragments['span.topsytap-cart-count']    = self::cart_count_badge_html();
		$fragments['span.topsytap-cart-subtotal'] = self::cart_subtotal_html();
		return $fragments;
	}

	/**
	 * Resolve a row's bottom border color (0.0.50). Empty and the
	 * legacy light default (#e2e8f0, which the sanitizer used to
	 * store for every row) mean Automatic: a subtle light line on
	 * light rows, and the row background itself on dark or colored
	 * rows, so no thin white strip sits under a blue header in
	 * normal or sticky state. Any other color is the owner's
	 * explicit choice and is kept exactly.
	 *
	 * @param string $border Stored border color.
	 * @param string $bg     Row background color.
	 * @return string
	 */
	private static function resolve_row_border( $border, $bg ) {
		$border = TopsyTap_Security::sanitize_color_value( $border, '' );
		if ( '' !== $border && '#e2e8f0' !== strtolower( $border ) ) {
			return $border;
		}
		$bg = TopsyTap_Security::sanitize_color_value( $bg, '#ffffff' );
		if ( preg_match( '/^#([0-9a-f]{6})$/i', $bg, $m ) ) {
			$n         = hexdec( $m[1] );
			$luminance = ( 0.2126 * ( ( $n >> 16 ) & 255 ) + 0.7152 * ( ( $n >> 8 ) & 255 ) + 0.0722 * ( $n & 255 ) ) / 255;
			if ( $luminance < 0.6 ) {
				return $bg;
			}
		}
		return '#e2e8f0';
	}

	public static function cart_count_badge_html() {
		$count = 0;
		if ( class_exists( 'WooCommerce' ) && WC()->cart ) {
			$count = WC()->cart->get_cart_contents_count();
		}
		return '<span class="topsytap-cart-count">' . esc_html( $count ) . '</span>';
	}

	public static function cart_subtotal_html() {
		$subtotal = '';
		if ( class_exists( 'WooCommerce' ) && WC()->cart ) {
			$subtotal = WC()->cart->get_cart_subtotal();
		}
		return '<span class="topsytap-cart-subtotal">' . wp_kses_post( $subtotal ) . '</span>';
	}

	/**
	 * Render the header. With no argument the saved header for the
	 * current page is used; the frontend editor passes its unsaved
	 * config to preview exactly what saving would publish.
	 *
	 * @param array|null $config Builder config, or null for the saved one.
	 */
	public static function render_visual_header( $config = null ) {
		if ( null === $config || ! is_array( $config ) ) {
			$config = TopsyTap_Header_Builder_Admin::get_config();
		} else {
			$config = TopsyTap_Header_Builder_Admin::migrate_config( $config );
		}
		$transparent_header = ! empty( $config['general']['transparent_header'] );

		// Per-device sticky design (0.0.51): each device carries its
		// own sticky settings, so changing the mobile sticky color
		// can never change desktop or tablet. A device without its
		// own sticky array inherits the old shared settings. The
		// transparent header still forces the solid sticky state on
		// every device, as before.
		$sticky_by_device = [];
		$sticky_class     = '';
		$any_sticky       = false;
		foreach ( TopsyTap_Header_Builder_Admin::device_keys() as $device ) {
			$device_sticky = TopsyTap_Security::sanitize_sticky_settings(
				$config['devices'][ $device ]['sticky'] ?? null,
				is_array( $config['sticky'] ?? null ) ? $config['sticky'] : []
			);
			$sticky_by_device[ $device ] = $device_sticky;
			$device_on = ! empty( $device_sticky['enabled'] ) || $transparent_header;
			if ( $device_on ) {
				$any_sticky = true;
			}
			$sticky_class .= ' topsytap-sticky-' . $device . '-' . ( $device_on ? 'enabled' : 'disabled' )
				. ' topsytap-sticky-anim-' . $device . '-' . $device_sticky['animation']
				. ' topsytap-sticky-height-' . $device . '-' . $device_sticky['height_mode']
				. ' topsytap-sticky-shadow-' . $device . '-' . $device_sticky['shadow']
				. ( ! empty( $device_sticky['blur'] ) ? ' topsytap-sticky-blur-' . $device : '' );
		}
		if ( $any_sticky ) {
			$sticky_class = ' topsytap-is-sticky-enabled' . $sticky_class;
		}
		$blur_class = '';

		$general       = $config['general'] ?? [];
		$general_class = '';
		if ( ! empty( $general['overlap'] ) ) {
			$general_class .= ' topsytap-header-overlap';
		}
		if ( ! empty( $general['boxed'] ) ) {
			$general_class .= ' topsytap-header-boxed';
		}
		if ( ! empty( $general['full_width'] ) ) {
			$general_class .= ' topsytap-header-fullwidth';
		}
		if ( ! empty( $general['dropdowns_dark'] ) ) {
			$general_class .= ' topsytap-dropdowns-dark';
		}
		$menu_style = in_array( $general['mobile_menu_style'] ?? '', [ 'right', 'left', 'bottom', 'dropdown', 'popup' ], true )
			? $general['mobile_menu_style']
			: 'right';
		$general_class .= ' topsytap-menu-style-' . $menu_style;
		if ( $transparent_header ) {
			$general_class .= ' topsytap-transparent-header';
		}

		$sticky_durations = [ 'smooth' => '0.55s', 'normal' => '0.38s', 'fast' => '0.22s' ];
		$sticky_vars      = '';
		foreach ( $sticky_by_device as $device => $device_sticky ) {
			$sticky_vars .= sprintf(
				'--topsytap-sticky-%1$s-bg:%2$s;--topsytap-sticky-%1$s-height:%3$dpx;--topsytap-sticky-%1$s-duration:%4$s;',
				$device,
				esc_attr( $device_sticky['bg_color'] ),
				absint( $device_sticky['height'] ),
				$sticky_durations[ $device_sticky['animation_speed'] ]
			);
			if ( '' !== $device_sticky['text_color'] ) {
				$sticky_vars .= sprintf( '--topsytap-sticky-%s-text:%s;', $device, esc_attr( $device_sticky['text_color'] ) );
			}
		}
		$sticky_vars .= sprintf(
			'--topsytap-transparent-text:%s;',
			esc_attr( TopsyTap_Security::sanitize_color_value( $general['transparent_text_color'] ?? '#ffffff', '#ffffff' ) )
		);
		?>
		<header id="topsytap-site-header" class="topsytap-site-header topsytap-visual-header<?php echo esc_attr( $sticky_class . $blur_class . $general_class ); ?>" style="<?php echo esc_attr( $sticky_vars ); ?>" role="banner">
			<?php
			// One header, three device variants (0.0.29). Each device
			// has its own rows, zones, elements and row settings; the
			// frontend CSS shows exactly one variant per breakpoint
			// (desktop 1025px and up, tablet 768 to 1024px, mobile
			// 767px and below).
			$row_definitions = [
				'top_bar'       => 'topsytap-top-bar',
				'main_header'   => 'topsytap-main-header',
				'bottom_header' => 'topsytap-bottom-header',
			];

			foreach ( TopsyTap_Header_Builder_Admin::device_keys() as $device ) {
				$device_rows   = $config['devices'][ $device ]['rows'] ?? [];
				$device_sticky = $sticky_by_device[ $device ];
				$variant_class = ( ! empty( $device_sticky['enabled'] ) || $transparent_header ) ? ' topsytap-sticky-on' : ' topsytap-sticky-off';
				$variant_class .= ' topsytap-sticky-height-' . $device_sticky['height_mode'];
				if ( ! empty( $device_sticky['blur'] ) ) {
					$variant_class .= ' topsytap-sticky-blur';
				}
				?>
				<div class="topsytap-device-variant topsytap-device-<?php echo esc_attr( $device ); ?><?php echo esc_attr( $variant_class ); ?>">
				<?php
				foreach ( $row_definitions as $row_key => $row_css_class ) {
					$row = $device_rows[ $row_key ] ?? null;
					if ( empty( $row ) || empty( $row['enabled'] ) ) {
						continue;
					}

					$row_style = sprintf(
						'--topsytap-row-height:%dpx;--topsytap-row-bg:%s;--topsytap-row-text:%s;--topsytap-row-accent:%s;--topsytap-row-border:%s;',
						absint( $row['height'] ?? 70 ),
						esc_attr( TopsyTap_Security::sanitize_color_value( $row['bg_color'] ?? '#ffffff', '#ffffff' ) ),
						esc_attr( TopsyTap_Security::sanitize_color_value( $row['text_color'] ?? '#0f172a', '#0f172a' ) ),
						esc_attr( TopsyTap_Security::sanitize_color_value( $row['accent_color'] ?? '#2563eb', '#2563eb' ) ),
						esc_attr( self::resolve_row_border( $row['border_color'] ?? '', $row['bg_color'] ?? '#ffffff' ) )
					);
					if ( ! empty( $row['bg_image'] ) ) {
						$row_style .= sprintf( '--topsytap-row-bg-image:url("%s");', esc_url( $row['bg_image'] ) );
					}
					?>
					<div class="topsytap-header-row <?php echo esc_attr( $row_css_class ); ?>" style="<?php echo esc_attr( $row_style ); ?>">
						<div class="topsytap-container">
							<?php foreach ( [ 'left', 'center', 'right' ] as $zone ) : ?>
								<div class="topsytap-zone topsytap-zone-<?php echo esc_attr( $zone ); ?>">
									<?php
									$elements = $row['layout'][ $zone ] ?? [];
									foreach ( $elements as $element ) {
										self::render_element( $element, $device, $menu_style );
									}
									?>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
					<?php
				}
				?>
				</div>
				<?php
			}
			?>
		</header>
		<?php
	}
	/**
	 * Icon shape, color and hover animation classes plus color variables
	 * for the icon widgets. Returns [classes, inline style]. The default
	 * style keeps each widget's historical look (socials circled, the
	 * WooCommerce icon links plain) until the owner picks a shape.
	 */
	private static function icon_attrs( $settings, $default_style ) {
		$style = in_array( $settings['icon_style'] ?? '', [ 'plain', 'circle', 'ring', 'rounded' ], true )
			? $settings['icon_style'] : $default_style;
		$anim  = in_array( $settings['icon_hover_anim'] ?? '', [ 'lift', 'sink', 'zoom', 'shrink', 'pulse', 'bounce', 'wobble', 'rotate', 'fill' ], true )
			? $settings['icon_hover_anim'] : 'none';
		$classes = ' topsytap-icon-style-' . $style . ' topsytap-icon-anim-' . $anim;
		$vars    = '';
		$color   = TopsyTap_Security::sanitize_color_value( $settings['icon_color'] ?? '', '' );
		if ( '' !== $color ) {
			$classes .= ' topsytap-has-icon-color';
			$vars    .= '--topsytap-icon-color:' . $color . ';';
		}
		$hover = TopsyTap_Security::sanitize_color_value( $settings['icon_hover_color'] ?? '', '' );
		if ( '' !== $hover ) {
			$classes .= ' topsytap-has-icon-hover-color';
			$vars    .= '--topsytap-icon-hover-color:' . $hover . ';';
		}
		return [ $classes, $vars ];
	}

	/**
	 * Target/rel attributes for a link that may open in a new tab
	 * (0.0.45). Empty string keeps the historical same-tab link.
	 */
	private static function new_tab_attrs( $settings, $key = 'link_new_tab' ) {
		return ! empty( $settings[ $key ] ) ? ' target="_blank" rel="noopener noreferrer"' : '';
	}

	/**
	 * Toggles that default ON (0.0.45): absent key means on, so a
	 * header saved before the setting existed renders as before.
	 */
	private static function toggle_on( $settings, $key ) {
		return ! array_key_exists( $key, $settings ) || ! empty( $settings[ $key ] );
	}

	private static function render_element( $element, $device = 'desktop', $menu_style = 'right' ) {
		$type     = is_array( $element ) && is_scalar( $element['type'] ?? null ) ? (string) $element['type'] : '';
		$settings = is_array( $element ) && is_array( $element['settings'] ?? null ) ? $element['settings'] : [];
		// Defense in depth (0.0.49): a poisoned stored config must
		// not smuggle arrays into string functions at render time.
		foreach ( $settings as $key => $value ) {
			if ( ! is_scalar( $value ) ) {
				$settings[ $key ] = '';
			}
		}

		$el_id           = sanitize_key( is_scalar( $element['id'] ?? null ) ? $element['id'] : '' );
		$instance_class  = '' !== $el_id ? ' topsytap-el-' . $el_id : '';

		switch ( $type ) {
			case 'logo':
				$logo_url = ! empty( $settings['logo_url'] ) ? $settings['logo_url'] : '';
				// Each device has its own logo element, so this width
				// is simply the width on the device being rendered.
				$width    = absint( $settings['logo_width'] ?? 150 );
				// Logo variants (0.0.45): a different image while the
				// header is stuck, and one over the transparent hero.
				// Both are optional; CSS swaps them by header state.
				$sticky_logo      = ! empty( $settings['sticky_logo_url'] ) ? $settings['sticky_logo_url'] : '';
				$transparent_logo = ! empty( $settings['transparent_logo_url'] ) ? $settings['transparent_logo_url'] : '';
				$logo_link        = ! empty( $settings['url'] ) ? $settings['url'] : home_url( '/' );
				$logo_alt         = ! empty( $settings['alt_text'] ) ? $settings['alt_text'] : get_bloginfo( 'name' );
				$logo_classes     = 'topsytap-logo-img topsytap-logo-img-main'
					. ( '' !== $sticky_logo ? ' topsytap-has-sticky-logo' : '' )
					. ( '' !== $transparent_logo ? ' topsytap-has-transparent-logo' : '' );
				?>
				<div class="topsytap-element topsytap-brand-logo<?php echo esc_attr( $instance_class ); ?>">
					<a href="<?php echo esc_url( $logo_link ); ?>"<?php echo ! empty( $settings['link_new_tab'] ) ? ' target="_blank" rel="home noopener noreferrer"' : ' rel="home"'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attribute string. ?>>
						<?php if ( $logo_url || $sticky_logo || $transparent_logo ) : ?>
							<?php if ( $logo_url ) : ?>
								<img class="<?php echo esc_attr( $logo_classes ); ?>" src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $logo_alt ); ?>" style="max-width:<?php echo esc_attr( $width ); ?>px; height:auto;">
							<?php endif; ?>
							<?php if ( $sticky_logo ) : ?>
								<img class="topsytap-logo-img topsytap-logo-img-sticky" src="<?php echo esc_url( $sticky_logo ); ?>" alt="<?php echo esc_attr( $logo_alt ); ?>" style="max-width:<?php echo esc_attr( $width ); ?>px; height:auto;">
							<?php endif; ?>
							<?php if ( $transparent_logo ) : ?>
								<img class="topsytap-logo-img topsytap-logo-img-transparent" src="<?php echo esc_url( $transparent_logo ); ?>" alt="<?php echo esc_attr( $logo_alt ); ?>" style="max-width:<?php echo esc_attr( $width ); ?>px; height:auto;">
							<?php endif; ?>
						<?php else : ?>
							<span class="topsytap-site-title-text"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
						<?php endif; ?>
					</a>
				</div>
				<?php
				break;

			case 'main_menu':
				$menu_slug   = $settings['menu_slug'] ?? '';
				$hover_style = in_array( $settings['hover_style'] ?? '', [ 'underline', 'pill', 'none' ], true ) ? $settings['hover_style'] : 'underline';
				if ( empty( $menu_slug ) ) {
					break;
				}
				?>
				<nav class="topsytap-element topsytap-nav-wrapper <?php echo esc_attr( sanitize_html_class( 'topsytap-hover-' . $hover_style ) . $instance_class ); ?>" aria-label="<?php esc_attr_e( 'Primary Navigation', 'topsytap' ); ?>">
					<?php
					wp_nav_menu( [
						'menu'        => $menu_slug,
						'container'   => false,
						'menu_class'  => 'topsytap-nav-menu',
						'fallback_cb' => false,
						'walker'      => new TopsyTap_Nav_Walker(),
					] );
					?>
				</nav>
				<?php
				break;

			case 'categories_menu':
				$label     = ! empty( $settings['label'] ) ? $settings['label'] : __( 'Browse Categories', 'topsytap' );
				$menu_slug = $settings['menu_slug'] ?? '';
				?>
				<div class="topsytap-element topsytap-categories-menu<?php echo esc_attr( $instance_class ); ?>">
					<button type="button" class="topsytap-categories-trigger" aria-expanded="false">
						<?php if ( self::toggle_on( $settings, 'show_icon' ) ) : ?>
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="12" x2="15" y2="12"></line><line x1="3" y1="18" x2="19" y2="18"></line></svg>
						<?php endif; ?>
						<span><?php echo esc_html( $label ); ?></span>
						<?php if ( self::toggle_on( $settings, 'show_chevron' ) ) : ?>
						<svg class="topsytap-cat-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
						<?php endif; ?>
					</button>
					<?php if ( ! empty( $menu_slug ) ) : ?>
						<div class="topsytap-categories-dropdown">
							<?php
							wp_nav_menu( [
								'menu'        => $menu_slug,
								'container'   => false,
								'menu_class'  => 'topsytap-cat-list',
								'fallback_cb' => false,
								'walker'      => new TopsyTap_Nav_Walker(),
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
				$btn_style = in_array( $settings['button_style'] ?? '', [ 'solid', 'outline', 'soft' ], true ) ? $settings['button_style'] : 'solid';
				// Owner's display choice for this device layout (0.0.37).
				// Unset keeps the old auto behaviour: number on desktop,
				// round icon only on tablet and mobile.
				$call_display = $settings['call_display'] ?? '';
				if ( ! in_array( $call_display, [ 'icon', 'icon_number' ], true ) ) {
					$call_display = ( 'desktop' === $device ) ? 'icon_number' : 'icon';
				}
				$icon_only = ( 'icon' === $call_display );
				$call_label = ! empty( $settings['call_label'] ) ? $settings['call_label'] : '';
				$show_call_icon = self::toggle_on( $settings, 'show_icon' );
				?>
				<a href="<?php echo esc_url( $tel_href ); ?>" class="topsytap-element topsytap-call-btn <?php echo esc_attr( sanitize_html_class( 'topsytap-btn-' . $btn_style ) ); ?> <?php echo $icon_only ? 'topsytap-call-icon-only' : 'topsytap-call-with-number'; ?><?php echo esc_attr( $instance_class ); ?>" aria-label="<?php echo esc_attr( sprintf( 'Call %s', $phone ) ); ?>">
					<?php if ( $show_call_icon ) : ?>
					<span class="topsytap-call-icon" aria-hidden="true">
						<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
					</span>
					<?php endif; ?>
					<?php if ( ! $icon_only ) : ?><span class="topsytap-call-text"><?php echo esc_html( '' !== $call_label ? $call_label . ' ' . $phone : $phone ); ?></span><?php endif; ?>
				</a>
				<?php
				break;

			case 'search':
				$placeholder = ! empty( $settings['label'] ) ? $settings['label'] : __( 'Search...', 'topsytap' );
				$icon_left   = ( 'left' === ( $settings['icon_position'] ?? '' ) );
				$show_submit = self::toggle_on( $settings, 'show_search_button' );
				$search_btn  = '<button type="submit" class="topsytap-search-submit" aria-label="' . esc_attr__( 'Submit Search', 'topsytap' ) . '">'
					. '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg></button>';
				?>
				<form role="search" method="get" class="topsytap-element topsytap-search-form<?php echo $icon_left ? ' topsytap-search-icon-left' : ''; ?><?php echo esc_attr( $instance_class ); ?>" action="<?php echo esc_url( home_url( '/' ) ); ?>">
					<?php if ( $show_submit && $icon_left ) { echo $search_btn; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup, escaped label. ?>
					<input type="search" class="topsytap-search-input" placeholder="<?php echo esc_attr( $placeholder ); ?>" value="<?php echo esc_attr( get_search_query() ); ?>" name="s" aria-label="<?php esc_attr_e( 'Search', 'topsytap' ); ?>">
					<?php if ( $show_submit && ! $icon_left ) { echo $search_btn; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup, escaped label. ?>
				</form>
				<?php
				break;

			case 'socials':
				// Every network the owner enabled, in list order, at
				// most four icons (0.0.44). Disabled networks are not
				// rendered at all. Pre-0.0.44 elements keep showing
				// exactly what they showed before; see
				// TopsyTap_Social_Networks::resolve().
				$social_icons = TopsyTap_Social_Networks::resolve( $settings );
				?>
				<?php list( $icon_classes, $icon_vars ) = self::icon_attrs( $settings, 'circle' ); ?>
				<div class="topsytap-element topsytap-social-bar<?php echo esc_attr( $instance_class . $icon_classes ); ?>"<?php echo '' !== $icon_vars ? ' style="' . esc_attr( $icon_vars ) . '"' : ''; ?>>
					<?php foreach ( $social_icons as $social_icon ) : ?>
						<?php list( $net_key, $net_label, $net_href, $net_svg ) = $social_icon; ?>
						<a href="<?php echo esc_url( $net_href ); ?>"<?php echo ( 0 === strpos( $net_href, 'http' ) && self::toggle_on( $settings, 'social_new_tab' ) ) ? ' target="_blank" rel="noopener noreferrer"' : ''; ?> class="topsytap-social-link <?php echo esc_attr( sanitize_html_class( 'topsytap-social-' . $net_key ) ); ?>" data-network="<?php echo esc_attr( $net_key ); ?>" aria-label="<?php echo esc_attr( $net_label ); ?>">
							<?php echo $net_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed plugin glyph, no user input. ?>
						</a>
					<?php endforeach; ?>
				</div>
				<?php
				break;

			case 'cta_button':
				$label     = ! empty( $settings['label'] ) ? $settings['label'] : __( 'Get Started', 'topsytap' );
				$url       = ! empty( $settings['url'] ) ? $settings['url'] : '#';
				$btn_style = in_array( $settings['button_style'] ?? '', [ 'solid', 'outline', 'soft' ], true ) ? $settings['button_style'] : 'solid';
				$cta_icons = [
					'arrow' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>',
					'phone' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>',
					'cart'  => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>',
					'check' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>',
				];
				$cta_icon  = $cta_icons[ $settings['cta_icon'] ?? '' ] ?? '';
				$icon_first = ( 'left' === ( $settings['icon_position'] ?? '' ) );
				?>
				<a href="<?php echo esc_url( $url ); ?>" class="topsytap-element topsytap-cta-btn <?php echo esc_attr( sanitize_html_class( 'topsytap-btn-' . $btn_style ) . $instance_class ); ?>"<?php echo self::new_tab_attrs( $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attribute string. ?>>
					<?php if ( '' !== $cta_icon && $icon_first ) : ?><span class="topsytap-cta-icon" aria-hidden="true"><?php echo $cta_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed plugin glyph. ?></span><?php endif; ?>
					<span class="topsytap-cta-text"><?php echo esc_html( $label ); ?></span>
					<?php if ( '' !== $cta_icon && ! $icon_first ) : ?><span class="topsytap-cta-icon" aria-hidden="true"><?php echo $cta_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed plugin glyph. ?></span><?php endif; ?>
				</a>
				<?php
				break;

			case 'mobile_burger':
				$menu_slug = $settings['menu_slug'] ?? '';
				// The same element can exist in all three device
				// variants, so the drawer id carries the device to
				// stay unique in the page.
				$drawer_id = 'topsytap-mobile-drawer-' . sanitize_key( $device ) . '-' . sanitize_key( is_scalar( $element['id'] ?? null ) && '' !== $element['id'] ? $element['id'] : 'main' );
				$burger_label = ! empty( $settings['label'] ) ? $settings['label'] : '';
				$drawer_title = ! empty( $settings['drawer_title'] ) ? $settings['drawer_title'] : __( 'Menu', 'topsytap' );
				$burger_icon  = $settings['burger_icon'] ?? '';
				?>
				<div class="topsytap-element topsytap-burger-wrap<?php echo esc_attr( $instance_class ); ?>">
					<button type="button" class="topsytap-mobile-toggle<?php echo '' !== $burger_label ? ' topsytap-toggle-has-label' : ''; ?>" aria-controls="<?php echo esc_attr( $drawer_id ); ?>" aria-expanded="false" aria-label="<?php esc_attr_e( 'Open Navigation Menu', 'topsytap' ); ?>">
						<?php if ( 'dots' === $burger_icon ) : ?>
							<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="5" r="2"></circle><circle cx="12" cy="5" r="2"></circle><circle cx="19" cy="5" r="2"></circle><circle cx="5" cy="12" r="2"></circle><circle cx="12" cy="12" r="2"></circle><circle cx="19" cy="12" r="2"></circle><circle cx="5" cy="19" r="2"></circle><circle cx="12" cy="19" r="2"></circle><circle cx="19" cy="19" r="2"></circle></svg>
						<?php elseif ( 'two-lines' === $burger_icon ) : ?>
							<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="3" y1="8" x2="21" y2="8"></line><line x1="9" y1="16" x2="21" y2="16"></line></svg>
						<?php else : ?>
							<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
						<?php endif; ?>
						<?php if ( '' !== $burger_label ) : ?><span class="topsytap-toggle-label"><?php echo esc_html( $burger_label ); ?></span><?php endif; ?>
					</button>
					<div class="topsytap-drawer-overlay" data-drawer="<?php echo esc_attr( $drawer_id ); ?>"></div>
					<div id="<?php echo esc_attr( $drawer_id ); ?>" class="topsytap-mobile-drawer <?php echo esc_attr( sanitize_html_class( 'topsytap-drawer-' . $menu_style ) ); ?>">
						<div class="topsytap-drawer-header">
							<span class="topsytap-drawer-title"><?php echo esc_html( $drawer_title ); ?></span>
							<button type="button" class="topsytap-drawer-close" aria-label="<?php esc_attr_e( 'Close Menu', 'topsytap' ); ?>">
								<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
							</button>
						</div>
						<?php
						if ( ! empty( $menu_slug ) ) {
							wp_nav_menu( [
								'menu'        => $menu_slug,
								'container'   => false,
								'menu_class'  => 'topsytap-mobile-nav-list',
								'fallback_cb' => false,
								'walker'      => new TopsyTap_Nav_Walker(),
							] );
						}
						?>
					</div>
				</div>
				<?php
				break;

			case 'elementor_block':
				$tpl_id = absint( $settings['template_id'] ?? 0 );
				if ( $tpl_id > 0 && 'elementor_library' === get_post_type( $tpl_id ) && 'publish' === get_post_status( $tpl_id ) && class_exists( '\Elementor\Plugin' ) ) {
					echo '<div class="topsytap-element topsytap-elementor-block' . esc_attr( $instance_class ) . '">';
					echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $tpl_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					echo '</div>';
				}
				break;

			case 'spacer':
				// Width comes from the dynamic CSS rule for this instance.
				?>
				<div class="topsytap-element topsytap-spacer<?php echo esc_attr( $instance_class ); ?>" aria-hidden="true"></div>
				<?php
				break;

			case 'divider':
				// Height and color come from the dynamic CSS rule for this instance.
				?>
				<div class="topsytap-element topsytap-divider<?php echo esc_attr( $instance_class ); ?>" aria-hidden="true"></div>
				<?php
				break;

			case 'cart':
				if ( ! class_exists( 'WooCommerce' ) || ! WC()->cart ) {
					break;
				}
				$cart_label = ! empty( $settings['label'] ) ? $settings['label'] : __( 'Cart', 'topsytap' );

				// Display mode (0.0.08): which parts of the cart link show.
				// Without a saved mode, the legacy flags decide.
				$display_mode = $settings['display_mode'] ?? 'icon_text';
				$show_icon    = true;
				$show_label   = true;
				$show_subtotal = ! empty( $settings['show_subtotal'] );
				if ( 'text' === $display_mode ) {
					$show_icon     = false;
					$show_subtotal = false;
				} elseif ( 'text_subtotal' === $display_mode ) {
					$show_icon     = false;
					$show_subtotal = true;
				} elseif ( 'icon' === $display_mode ) {
					$show_label    = false;
					$show_subtotal = false;
				} elseif ( 'icon_subtotal' === $display_mode ) {
					$show_label    = false;
					$show_subtotal = true;
				}
				?>
				<?php list( $icon_classes, $icon_vars ) = self::icon_attrs( $settings, 'plain' ); ?>
				<a href="<?php echo esc_url( wc_get_cart_url() ); ?>" class="topsytap-element topsytap-icon-link topsytap-cart-link<?php echo esc_attr( $instance_class . $icon_classes ); ?>"<?php echo self::new_tab_attrs( $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attribute string. ?><?php echo '' !== $icon_vars ? ' style="' . esc_attr( $icon_vars ) . '"' : ''; ?> aria-label="<?php echo esc_attr( $cart_label ); ?>">
					<?php if ( $show_icon ) : ?>
					<span class="topsytap-icon-link-icon" aria-hidden="true">
						<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
					</span>
					<?php endif; ?>
					<?php if ( $show_label && ! empty( $cart_label ) ) : ?>
						<span class="topsytap-icon-link-label"><?php echo esc_html( $cart_label ); ?></span>
					<?php endif; ?>
					<?php if ( ! empty( $settings['show_count'] ) ) : ?>
						<?php echo self::cart_count_badge_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endif; ?>
					<?php if ( $show_subtotal ) : ?>
						<?php echo self::cart_subtotal_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endif; ?>
				</a>
				<?php
				break;

			case 'wishlist':
				$wish_label = array_key_exists( 'label', $settings ) ? (string) $settings['label'] : __( 'Wishlist', 'topsytap' );
				$wish_url   = ! empty( $settings['url'] ) ? $settings['url'] : '#';
				$wish_mode  = in_array( $settings['display_mode'] ?? 'icon_text', [ 'icon', 'text', 'icon_text' ], true ) ? $settings['display_mode'] : 'icon_text';
				$wish_name  = '' !== $wish_label ? $wish_label : __( 'Wishlist', 'topsytap' );
				?>
				<?php list( $icon_classes, $icon_vars ) = self::icon_attrs( $settings, 'plain' ); ?>
				<a href="<?php echo esc_url( $wish_url ); ?>" class="topsytap-element topsytap-icon-link topsytap-wishlist-link<?php echo esc_attr( $instance_class . $icon_classes ); ?>"<?php echo self::new_tab_attrs( $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attribute string. ?><?php echo '' !== $icon_vars ? ' style="' . esc_attr( $icon_vars ) . '"' : ''; ?> aria-label="<?php echo esc_attr( $wish_name ); ?>">
					<?php if ( 'text' !== $wish_mode ) : ?>
					<span class="topsytap-icon-link-icon" aria-hidden="true">
						<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>
					</span>
					<?php endif; ?>
					<?php if ( 'icon' !== $wish_mode && '' !== $wish_label ) : ?>
						<span class="topsytap-icon-link-label"><?php echo esc_html( $wish_label ); ?></span>
					<?php endif; ?>
					<?php if ( ! empty( $settings['show_count'] ) ) : ?>
						<span class="topsytap-wishlist-count">0</span>
					<?php endif; ?>
				</a>
				<?php
				break;

			case 'compare':
				$cmp_label = array_key_exists( 'label', $settings ) ? (string) $settings['label'] : __( 'Compare', 'topsytap' );
				$cmp_url   = ! empty( $settings['url'] ) ? $settings['url'] : '#';
				$cmp_mode  = in_array( $settings['display_mode'] ?? 'icon_text', [ 'icon', 'text', 'icon_text' ], true ) ? $settings['display_mode'] : 'icon_text';
				$cmp_name  = '' !== $cmp_label ? $cmp_label : __( 'Compare', 'topsytap' );
				?>
				<?php list( $icon_classes, $icon_vars ) = self::icon_attrs( $settings, 'plain' ); ?>
				<a href="<?php echo esc_url( $cmp_url ); ?>" class="topsytap-element topsytap-icon-link topsytap-compare-link<?php echo esc_attr( $instance_class . $icon_classes ); ?>"<?php echo self::new_tab_attrs( $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attribute string. ?><?php echo '' !== $icon_vars ? ' style="' . esc_attr( $icon_vars ) . '"' : ''; ?> aria-label="<?php echo esc_attr( $cmp_name ); ?>">
					<?php if ( 'text' !== $cmp_mode ) : ?>
					<span class="topsytap-icon-link-icon" aria-hidden="true">
						<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="17 1 21 5 17 9"></polyline><path d="M3 11V9a4 4 0 0 1 4-4h14"></path><polyline points="7 23 3 19 7 15"></polyline><path d="M21 13v2a4 4 0 0 1-4 4H3"></path></svg>
					</span>
					<?php endif; ?>
					<?php if ( 'icon' !== $cmp_mode && '' !== $cmp_label ) : ?>
						<span class="topsytap-icon-link-label"><?php echo esc_html( $cmp_label ); ?></span>
					<?php endif; ?>
					<?php if ( ! empty( $settings['show_count'] ) ) : ?>
						<span class="topsytap-compare-count">0</span>
					<?php endif; ?>
				</a>
				<?php
				break;

			case 'account':
				$acc_label = array_key_exists( 'label', $settings ) ? (string) $settings['label'] : __( 'My Account', 'topsytap' );
				// Separate logged in / logged out labels (0.0.45);
				// blank keeps the main label, as before.
				if ( is_user_logged_in() && ! empty( $settings['label_logged_in'] ) ) {
					$acc_label = $settings['label_logged_in'];
				} elseif ( ! is_user_logged_in() && ! empty( $settings['label_logged_out'] ) ) {
					$acc_label = $settings['label_logged_out'];
				}
				$acc_mode  = in_array( $settings['display_mode'] ?? 'icon_text', [ 'icon', 'text', 'icon_text' ], true ) ? $settings['display_mode'] : 'icon_text';
				$acc_name  = '' !== $acc_label ? $acc_label : __( 'My Account', 'topsytap' );
				if ( class_exists( 'WooCommerce' ) && wc_get_page_id( 'myaccount' ) > 0 ) {
					$acc_url = wc_get_page_permalink( 'myaccount' );
				} elseif ( is_user_logged_in() ) {
					$acc_url = admin_url( 'profile.php' );
				} else {
					$acc_url = wp_login_url();
				}
				?>
				<?php list( $icon_classes, $icon_vars ) = self::icon_attrs( $settings, 'plain' ); ?>
				<a href="<?php echo esc_url( $acc_url ); ?>" class="topsytap-element topsytap-icon-link topsytap-account-link<?php echo esc_attr( $instance_class . $icon_classes ); ?>"<?php echo self::new_tab_attrs( $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attribute string. ?><?php echo '' !== $icon_vars ? ' style="' . esc_attr( $icon_vars ) . '"' : ''; ?> aria-label="<?php echo esc_attr( $acc_name ); ?>">
					<?php if ( 'text' !== $acc_mode ) : ?>
					<span class="topsytap-icon-link-icon" aria-hidden="true">
						<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
					</span>
					<?php endif; ?>
					<?php if ( 'icon' !== $acc_mode && '' !== $acc_label ) : ?>
						<span class="topsytap-icon-link-label"><?php echo esc_html( $acc_label ); ?></span>
					<?php endif; ?>
				</a>
				<?php
				break;

			case 'text':
				$text_content = $settings['text'] ?? '';
				if ( '' === trim( (string) $text_content ) ) {
					break;
				}
				$text_url = ! empty( $settings['url'] ) ? $settings['url'] : '';
				?>
				<div class="topsytap-element topsytap-text-element<?php echo esc_attr( $instance_class ); ?>">
					<?php if ( '' !== $text_url ) : ?>
						<a class="topsytap-text-link" href="<?php echo esc_url( $text_url ); ?>"<?php echo self::new_tab_attrs( $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attribute string. ?>><?php echo wp_kses_post( $text_content ); ?></a>
					<?php else : ?>
						<?php echo wp_kses_post( $text_content ); ?>
					<?php endif; ?>
				</div>
				<?php
				break;
		}
	}
}
