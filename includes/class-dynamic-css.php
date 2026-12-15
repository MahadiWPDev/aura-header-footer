<?php
/**
 * Dynamic CSS generator: builds per-element CSS from the saved builder layout.
 *
 * Method: the builder stores a tree of rows, zones and element instances.
 * Every rendered element carries a unique instance class (.topsytap-el-{id}), so
 * this generator can emit precise rules for each instance from its saved
 * settings. Since 0.0.29 every device has its own layout, and the
 * same element id can exist in all three, so every rule is scoped to
 * its device variant (.topsytap-device-desktop, .topsytap-device-tablet,
 * .topsytap-device-mobile). That keeps a mobile-only style change from
 * leaking into the desktop header.
 *
 * @package TopsyTap
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TopsyTap_Dynamic_CSS {

	/**
	 * Generate the complete dynamic stylesheet for a builder configuration.
	 *
	 * @param array|null $config Builder config, or null to load the saved one.
	 * @return string CSS text (may be empty when nothing needs styling).
	 */
	public static function generate( $config = null ) {
		// Cache the saved header's CSS in a transient keyed by a
		// hash of the config itself (0.0.53): any settings change
		// produces a new hash, so the cache invalidates itself and
		// a stale stylesheet can never be served. Preview configs
		// passed in explicitly always generate fresh.
		$cache_key = '';
		if ( null === $config || ! is_array( $config ) ) {
			$config    = TopsyTap_Header_Builder_Admin::get_config();
			$cache_key = 'topsytap_dynamic_css_' . md5( TOPSYTAP_VERSION . wp_json_encode( $config ) );
			$cached    = get_transient( $cache_key );
			if ( is_string( $cached ) ) {
				return $cached;
			}
		}

		$config = TopsyTap_Header_Builder_Admin::migrate_config( $config );
		$devices = $config['devices'] ?? [];
		if ( empty( $devices ) || ! is_array( $devices ) ) {
			return '';
		}

		$rules   = [];
		$general = is_array( $config['general'] ?? null ) ? $config['general'] : [];

		foreach ( TopsyTap_Header_Builder_Admin::device_keys() as $device ) {
			$device_in = is_array( $devices[ $device ] ?? null ) ? $devices[ $device ] : [];
			$rows      = is_array( $device_in['rows'] ?? null ) ? $device_in['rows'] : [];
			foreach ( [ 'top_bar', 'main_header', 'bottom_header' ] as $row_key ) {
				$row = is_array( $rows[ $row_key ] ?? null ) ? $rows[ $row_key ] : null;
				if ( empty( $row ) || empty( $row['enabled'] ) || empty( $row['layout'] ) || ! is_array( $row['layout'] ) ) {
					continue;
				}

				foreach ( [ 'left', 'center', 'right' ] as $zone ) {
					$elements = $row['layout'][ $zone ] ?? [];
					if ( ! is_array( $elements ) ) {
						continue;
					}
					foreach ( $elements as $element ) {
						$rule = self::element_rule( $element, $device, [
							'row_text'       => $row['text_color'] ?? '',
							'dropdowns_dark' => ! empty( $general['dropdowns_dark'] ),
						] );
						if ( '' !== $rule ) {
							$rules[] = $rule;
						}
					}
				}
			}
		}

		if ( empty( $rules ) ) {
			if ( '' !== $cache_key ) {
				set_transient( $cache_key, '', DAY_IN_SECONDS );
			}
			return '';
		}

		$css = "/* TopsyTap dynamic CSS: generated from the saved Header Builder layout. */\n";
		$css .= implode( "\n", $rules );

		if ( '' !== $cache_key ) {
			set_transient( $cache_key, $css, DAY_IN_SECONDS );
		}

		return $css;
	}

	/**
	 * Build the CSS rule(s) for one element instance.
	 *
	 * @param array  $element Element array with id, type and settings.
	 * @param string $device  Device variant the element belongs to.
	 * @return string One combined rule block, or empty string.
	 */
	private static function element_rule( $element, $device = 'desktop', $context = [] ) {
		if ( ! is_array( $element ) || empty( $element['id'] ) || empty( $element['type'] )
			|| ! is_scalar( $element['id'] ) || ! is_scalar( $element['type'] ) ) {
			return '';
		}

		$settings = is_array( $element['settings'] ?? null ) ? $element['settings'] : [];
		foreach ( $settings as $key => $value ) {
			if ( ! is_scalar( $value ) ) {
				$settings[ $key ] = '';
			}
		}
		$type     = sanitize_key( $element['type'] );
		// Scoped under the header ID so owner settings beat the
		// ID-scoped theme-seal rules in frontend-header.css (search
		// form, categories trigger, burger toggle), which otherwise
		// outranked the per-element rules (0.0.45).
		$selector = '#topsytap-site-header .topsytap-device-' . sanitize_key( $device ) . ' .topsytap-el-' . sanitize_key( $element['id'] );

		$declarations = [];
		$link_color   = '';
		$hover_color  = '';

		// Spacer: fixed pixel width from the instance settings. Each
		// device has its own spacer element, so the width is set per
		// device in that device's layout. Flexible grow (0.0.45)
		// fills the available space instead of a fixed width.
		if ( 'spacer' === $type ) {
			$spacing = max( 0, min( 80, absint( $settings['spacing'] ?? 0 ) ) );
			$margin  = $spacing > 0 ? ' margin-left: ' . $spacing . 'px; margin-right: ' . $spacing . 'px;' : '';
			if ( ! empty( $settings['flex_grow'] ) ) {
				return $selector . ' { flex: 1 1 auto; width: auto;' . $margin . ' }';
			}
			$width = absint( $settings['width'] ?? 24 );
			$width = max( 0, min( 200, $width ) );
			return $selector . ' { width: ' . $width . 'px; flex: 0 0 ' . $width . 'px;' . $margin . ' }';
		}

		// Divider: vertical separator line with its own height and
		// color, plus thickness, line style and opacity (0.0.45).
		if ( 'divider' === $type ) {
			$height    = max( 8, min( 120, absint( $settings['divider_height'] ?? 24 ) ) );
			$color     = TopsyTap_Security::sanitize_color_value( $settings['divider_color'] ?? '', '' );
			$thickness = max( 0, min( 10, absint( $settings['divider_thickness'] ?? 0 ) ) );
			$style     = in_array( $settings['divider_style'] ?? '', [ 'dashed', 'dotted' ], true ) ? $settings['divider_style'] : '';
			$opacity   = max( 0, min( 100, absint( $settings['opacity'] ?? 0 ) ) );
			$spacing   = max( 0, min( 80, absint( $settings['spacing'] ?? 0 ) ) );
			$decl      = [ 'height: ' . $height . 'px' ];
			if ( '' !== $style ) {
				// Dashed/dotted vertical line: a left border carries
				// the pattern, the filled background steps aside.
				$decl[] = 'width: 0';
				$decl[] = 'background-color: transparent';
				$decl[] = 'border-left: ' . max( 1, $thickness ) . 'px ' . $style . ' ' . ( '' !== $color ? $color : '#cbd5e1' );
			} else {
				if ( $thickness > 0 ) {
					$decl[] = 'width: ' . $thickness . 'px';
				}
				if ( '' !== $color ) {
					$decl[] = 'background-color: ' . $color;
				}
			}
			if ( $opacity > 0 && $opacity < 100 ) {
				$decl[] = 'opacity: ' . ( $opacity / 100 );
			}
			if ( $spacing > 0 ) {
				$decl[] = 'margin-left: ' . $spacing . 'px';
				$decl[] = 'margin-right: ' . $spacing . 'px';
			}
			return $selector . ' { ' . implode( '; ', $decl ) . '; }';
		}

		$text_color = TopsyTap_Security::sanitize_color_value( $settings['text_color'] ?? '', '' );
		if ( '' !== $text_color ) {
			$declarations[] = 'color: ' . $text_color;
			$link_color     = $text_color;
		}

		$font_size = absint( $settings['font_size'] ?? 0 );
		if ( $font_size > 0 ) {
			$declarations[] = 'font-size: ' . max( 8, min( 60, $font_size ) ) . 'px';
		}

		$spacing = absint( $settings['spacing'] ?? 0 );
		if ( $spacing > 0 ) {
			$spacing        = max( 1, min( 80, $spacing ) );
			$declarations[] = 'margin-left: ' . $spacing . 'px';
			$declarations[] = 'margin-right: ' . $spacing . 'px';
		}

		$rules = [];
		if ( ! empty( $declarations ) ) {
			$rules[] = $selector . ' { ' . implode( '; ', $declarations ) . '; }';
		}

		if ( '' !== $link_color ) {
			$rules[] = $selector . ' a, ' . $selector . ' button { color: ' . $link_color . '; }';
		}

		$hover = TopsyTap_Security::sanitize_color_value( $settings['hover_color'] ?? '', '' );
		if ( '' !== $hover ) {
			$hover_color = $hover;
			// Only the hovered link or button takes the hover color. The
			// bare wrapper :hover used to be included here, which painted
			// the whole element (every menu item at once, since the links
			// inherit color) as soon as the cursor entered its area. The
			// text element has no inner link, so it keeps the wrapper rule.
			$hover_selectors = $selector . ' a:hover, ' . $selector . ' button:hover';
			if ( 'text' === $type ) {
				$hover_selectors = $selector . ':hover, ' . $hover_selectors;
			}
			// Menu elements need selectors at least as specific as the
			// built-in menu hover rules in frontend-header.css. The
			// generic "a:hover" rule above (0,3,1) lost to the top-level
			// rule ".topsytap-nav-menu > li:hover > .topsytap-link-row > a"
			// (0,3,2), the dropdown and categories rules, and the pill
			// rule (0,4,2), so the owner's hover color saved and was
			// emitted but the accent blue (or pill white) always won
			// (0.0.43). Mirroring those structures under the device and
			// element scope puts the chosen color on top for top-level,
			// dropdown, mega column, categories and drawer links alike,
			// while the current-item color keeps the accent when the
			// item is not hovered.
			if ( in_array( $type, [ 'main_menu', 'categories_menu', 'mobile_burger' ], true ) ) {
				$menu_hover = [
					$selector . ' .topsytap-nav-menu > li:hover > .topsytap-link-row > a',
					$selector . ' .topsytap-nav-menu ul.sub-menu li:hover > .topsytap-link-row > a',
					$selector . ' .topsytap-nav-menu ul.sub-menu li a:hover',
					$selector . ' .topsytap-mega-menu-panel a:hover',
					$selector . ' .topsytap-cat-list > li:hover > .topsytap-link-row > a',
					$selector . ' .topsytap-cat-list ul.sub-menu li:hover > .topsytap-link-row > a',
					$selector . ' .topsytap-mobile-nav-list li > .topsytap-link-row > a:hover',
					$selector . ' .topsytap-mobile-nav-list ul.sub-menu li a:hover',
				];
				$hover_selectors .= ', ' . implode( ', ', $menu_hover );
			}
			$rules[] = $hover_selectors . ' { color: ' . $hover_color . '; }';
			if ( 'main_menu' === $type ) {
				// The underline bar follows the chosen hover color too,
				// instead of staying on the row accent.
				$rules[] = $selector . '.topsytap-hover-underline .topsytap-nav-menu > li:hover > .topsytap-link-row > a::after { background-color: ' . $hover_color . '; }';
			}
		}

		$icon_size = absint( $settings['icon_size'] ?? 0 );
		if ( $icon_size > 0 ) {
			$icon_size = max( 10, min( 64, $icon_size ) );
			$rules[]   = $selector . ' svg { width: ' . $icon_size . 'px; height: ' . $icon_size . 'px; }';
		}

		// Main menu: item alignment and gap from the Style tab (0.0.08).
		if ( 'main_menu' === $type ) {
			$align_map = [ 'left' => 'flex-start', 'center' => 'center', 'right' => 'flex-end' ];
			$gap_map   = [ 'small' => 10, 'medium' => 20, 'large' => 32 ];
			$align     = $settings['menu_align'] ?? 'left';
			$gap_key   = $settings['menu_gap'] ?? 'medium';
			$gap       = 'custom' === $gap_key
				? max( 0, min( 80, absint( $settings['menu_gap_custom'] ?? 20 ) ) )
				: ( $gap_map[ $gap_key ] ?? 20 );
			$rules[]   = $selector . ' .topsytap-nav-menu { justify-content: ' . ( $align_map[ $align ] ?? 'flex-start' ) . '; column-gap: ' . $gap . 'px; }';
		}

		// ===== Widget settings completeness (0.0.45) =====
		// Typography, box, badge, dropdown and effect settings.
		// Every value defaults to the pre-0.0.45 rendering, so a rule
		// is emitted only when the owner actually chose something.

		// The widget's own text-bearing part, for typography that
		// must beat the built-in component rules.
		$text_targets = [
			'logo'            => $selector . ' .topsytap-site-title-text',
			'main_menu'       => $selector . ' .topsytap-nav-menu > li > .topsytap-link-row > a',
			'categories_menu' => $selector . ' .topsytap-categories-trigger',
			'call_button'     => $selector,
			'search'          => $selector . ' .topsytap-search-input',
			'cta_button'      => $selector,
			'mobile_burger'   => $selector . ' .topsytap-mobile-toggle',
			'cart'            => $selector . ' .topsytap-icon-link-label, ' . $selector . ' .topsytap-cart-subtotal',
			'wishlist'        => $selector . ' .topsytap-icon-link-label',
			'compare'         => $selector . ' .topsytap-icon-link-label',
			'account'         => $selector . ' .topsytap-icon-link-label',
			'text'            => $selector,
			'elementor_block' => $selector,
			'socials'         => $selector,
		];
		$text_target = $text_targets[ $type ] ?? $selector;

		$typo = [];
		$weight = (string) ( $settings['font_weight'] ?? '' );
		if ( in_array( $weight, [ '400', '500', '600', '700', '800' ], true ) ) {
			$typo[] = 'font-weight: ' . $weight;
		}
		$letter = max( 0, min( 10, absint( $settings['letter_spacing'] ?? 0 ) ) );
		if ( $letter > 0 ) {
			$typo[] = 'letter-spacing: ' . $letter . 'px';
		}
		$transform = $settings['text_transform'] ?? '';
		if ( in_array( $transform, [ 'none', 'uppercase', 'lowercase', 'capitalize' ], true ) ) {
			$typo[] = 'text-transform: ' . $transform;
		}
		if ( $font_size > 0 && $text_target !== $selector ) {
			// The wrapper font-size above is inherited only; component
			// rules set their own size, so repeat it on the text part.
			$typo[] = 'font-size: ' . max( 8, min( 60, $font_size ) ) . 'px';
		}
		if ( ! empty( $typo ) ) {
			$rules[] = $text_target . ' { ' . implode( '; ', $typo ) . '; }';
		}

		$line_height = max( 0, min( 30, absint( $settings['line_height'] ?? 0 ) ) );
		if ( $line_height > 0 && 'text' === $type ) {
			$rules[] = $selector . ' { line-height: ' . ( $line_height / 10 ) . '; }';
		}

		$align = $settings['align'] ?? '';
		if ( in_array( $align, [ 'left', 'center', 'right' ], true ) ) {
			if ( in_array( $type, [ 'text', 'elementor_block' ], true ) ) {
				$rules[] = $selector . ' { text-align: ' . $align . '; }';
			} elseif ( 'logo' === $type ) {
				$justify = [ 'left' => 'flex-start', 'center' => 'center', 'right' => 'flex-end' ];
				$rules[] = $selector . ' { display: flex; justify-content: ' . $justify[ $align ] . '; }';
			} elseif ( 'socials' === $type ) {
				$justify = [ 'left' => 'flex-start', 'center' => 'center', 'right' => 'flex-end' ];
				$rules[] = $selector . ' { justify-content: ' . $justify[ $align ] . '; }';
			}
		}

		// Box settings on the widget's visible surface.
		$box_targets = [
			'call_button'     => $selector,
			'cta_button'      => $selector,
			'search'          => $selector,
			'categories_menu' => $selector . ' .topsytap-categories-trigger',
			'mobile_burger'   => $selector . ' .topsytap-mobile-toggle',
			'text'            => $selector,
			'elementor_block' => $selector,
			'logo'            => $selector . ' img',
		];
		$box_target = $box_targets[ $type ] ?? '';
		if ( '' !== $box_target ) {
			$box = [];
			$bg  = TopsyTap_Security::sanitize_color_value( $settings['bg_color'] ?? '', '' );
			if ( '' !== $bg ) {
				$box[] = 'background-color: ' . $bg;
			}
			$border_color = TopsyTap_Security::sanitize_color_value( $settings['border_color'] ?? '', '' );
			$border_width = max( 0, min( 6, absint( $settings['border_width'] ?? 0 ) ) );
			if ( '' !== $border_color ) {
				$box[] = 'border-color: ' . $border_color;
				if ( $border_width > 0 ) {
					$box[] = 'border-width: ' . $border_width . 'px';
					$box[] = 'border-style: solid';
				}
			} elseif ( $border_width > 0 && 'logo' !== $type && 'text' !== $type && 'elementor_block' !== $type ) {
				$box[] = 'border-width: ' . $border_width . 'px';
			}
			$radius = max( 0, min( 60, absint( $settings['border_radius'] ?? 0 ) ) );
			if ( $radius > 0 ) {
				$box[] = 'border-radius: ' . $radius . 'px';
			}
			$pad_x = max( 0, min( 60, absint( $settings['pad_x'] ?? 0 ) ) );
			$pad_y = max( 0, min( 40, absint( $settings['pad_y'] ?? 0 ) ) );
			if ( $pad_x > 0 && 'logo' !== $type ) {
				$box[] = 'padding-left: ' . $pad_x . 'px';
				$box[] = 'padding-right: ' . $pad_x . 'px';
			}
			if ( $pad_y > 0 && 'logo' !== $type ) {
				$box[] = 'padding-top: ' . $pad_y . 'px';
				$box[] = 'padding-bottom: ' . $pad_y . 'px';
			}
			if ( ! empty( $box ) ) {
				$rules[] = $box_target . ' { ' . implode( '; ', $box ) . '; }';
			}
			$bg_hover = TopsyTap_Security::sanitize_color_value( $settings['bg_hover_color'] ?? '', '' );
			if ( '' !== $bg_hover && 'logo' !== $type ) {
				$hover_target = in_array( $type, [ 'call_button', 'cta_button' ], true )
					? $selector . ':hover'
					: $box_target . ':hover';
				if ( 'search' === $type ) {
					// For search the hover background paints the submit
					// button, which is the part the cursor acts on.
					$hover_target = $selector . ' .topsytap-search-submit:hover';
				}
				$rules[] = $hover_target . ' { background-color: ' . $bg_hover . '; }';
			}
		}

		// Logo max height; elementor block max width.
		$max_height = max( 0, min( 220, absint( $settings['max_height'] ?? 0 ) ) );
		if ( $max_height > 0 && 'logo' === $type ) {
			$rules[] = $selector . ' img { max-height: ' . $max_height . 'px; width: auto; object-fit: contain; }';
		}
		$max_width = max( 0, min( 1200, absint( $settings['max_width'] ?? 0 ) ) );
		if ( $max_width > 0 && 'elementor_block' === $type ) {
			$rules[] = $selector . ' { max-width: ' . $max_width . 'px; }';
		}

		// Menus: active item color and dropdown panel.
		if ( in_array( $type, [ 'main_menu', 'categories_menu', 'mobile_burger' ], true ) ) {
			$active = TopsyTap_Security::sanitize_color_value( $settings['active_color'] ?? '', '' );
			if ( '' !== $active ) {
				$rules[] = $selector . ' .topsytap-nav-menu > li.current-menu-item > .topsytap-link-row > a, '
					. $selector . ' .topsytap-cat-list > li.current-menu-item > .topsytap-link-row > a, '
					. $selector . ' .topsytap-mobile-nav-list > li.current-menu-item > .topsytap-link-row > a { color: ' . $active . '; }';
			}
			$panel = $selector . ' ul.sub-menu, ' . $selector . ' .topsytap-mega-menu-panel, ' . $selector . ' .topsytap-categories-dropdown';
			$panel_decl = [];
			$dropdown_bg = TopsyTap_Security::sanitize_color_value( $settings['dropdown_bg'] ?? '', '' );
			if ( '' !== $dropdown_bg ) {
				$panel_decl[] = 'background-color: ' . $dropdown_bg;
			}
			$dropdown_width = max( 0, min( 600, absint( $settings['dropdown_width'] ?? 0 ) ) );
			if ( $dropdown_width > 0 ) {
				$panel_decl[] = 'min-width: ' . $dropdown_width . 'px';
				$panel_decl[] = 'width: ' . $dropdown_width . 'px';
				$panel_decl[] = 'max-width: 94vw';
			}
			$radius = max( 0, min( 60, absint( $settings['border_radius'] ?? 0 ) ) );
			if ( $radius > 0 && 'main_menu' === $type ) {
				$panel_decl[] = 'border-radius: ' . $radius . 'px';
			}
			if ( ! empty( $panel_decl ) ) {
				$rules[] = $panel . ' { ' . implode( '; ', $panel_decl ) . '; }';
			}
			// Submenu Text Color (0.0.45 dropdown_color, renamed in
			// the UI in 0.0.47). An explicitly chosen color applies
			// to every submenu level, mega links and headings,
			// categories and drawer items alike; hover selectors are
			// more specific, so hover still wins. Automatic (empty)
			// keeps the 0.0.46 rule, the same selected menu text
			// color at every level inherited at full strength, but
			// only when that color is actually readable on the
			// dropdown panel background. A white menu on a blue bar
			// used to inherit white onto the white panel and the
			// submenu vanished (0.0.47): when contrast is too low,
			// Automatic falls back to a strong dark color on light
			// panels or white on dark panels.
			$submenu_selectors = $selector . ' ul.sub-menu li a, ' . $selector . ' ul.sub-menu .topsytap-submenu-toggle, '
				. $selector . ' .topsytap-mega-menu-panel a, ' . $selector . ' .topsytap-mega-column-heading, '
				. $selector . ' .topsytap-cat-list li a, ' . $selector . ' .topsytap-mobile-nav-list li a';
			$dropdown_color = TopsyTap_Security::sanitize_color_value( $settings['dropdown_color'] ?? '', '' );
			if ( '' !== $dropdown_color ) {
				$rules[] = $submenu_selectors . ' { color: ' . $dropdown_color . '; opacity: 1; }';
			} elseif ( 'mobile_burger' !== $type ) {
				$inherited = '' !== $text_color ? $text_color
					: TopsyTap_Security::sanitize_color_value( $context['row_text'] ?? '', '#0f172a' );
				$panel_bg  = '' !== $dropdown_bg ? $dropdown_bg
					: ( ! empty( $context['dropdowns_dark'] ) ? '#111827' : '#ffffff' );
				$readable  = self::readable_fallback( $inherited, $panel_bg );
				if ( '' !== $readable ) {
					$rules[] = $submenu_selectors . ' { color: ' . $readable . '; opacity: 1; }';
				}
			}
			$dropdown_hover_bg = TopsyTap_Security::sanitize_color_value( $settings['dropdown_hover_bg'] ?? '', '' );
			if ( '' !== $dropdown_hover_bg ) {
				$rules[] = $selector . ' ul.sub-menu li a:hover, ' . $selector . ' .topsytap-cat-list li a:hover { background-color: ' . $dropdown_hover_bg . '; }';
			}
			$submenu_size = max( 0, min( 30, absint( $settings['submenu_font_size'] ?? 0 ) ) );
			if ( $submenu_size > 0 ) {
				$rules[] = $selector . ' ul.sub-menu li a, ' . $selector . ' .topsytap-cat-list li a { font-size: ' . $submenu_size . 'px; }';
			}
		}

		// Search: width, placeholder color.
		if ( 'search' === $type ) {
			$search_width = max( 0, min( 800, absint( $settings['search_width'] ?? 0 ) ) );
			if ( $search_width > 0 ) {
				$rules[] = $selector . ' .topsytap-search-input { width: ' . $search_width . 'px; flex: none; }';
			}
			$placeholder = TopsyTap_Security::sanitize_color_value( $settings['placeholder_color'] ?? '', '' );
			if ( '' !== $placeholder ) {
				$rules[] = $selector . ' .topsytap-search-input::placeholder { color: ' . $placeholder . '; opacity: 1; }';
			}
		}

		// Socials: gap and icon box size.
		if ( 'socials' === $type ) {
			$gap = max( 0, min( 40, absint( $settings['gap_size'] ?? 0 ) ) );
			if ( $gap > 0 ) {
				$rules[] = $selector . ' { gap: ' . $gap . 'px; }';
			}
			$box_size = max( 0, min( 80, absint( $settings['icon_box_size'] ?? 0 ) ) );
			if ( $box_size > 0 ) {
				$rules[] = $selector . ' .topsytap-social-link { width: ' . $box_size . 'px; height: ' . $box_size . 'px; }';
			}
		}

		// Icon links: icon-to-label gap and count badge.
		if ( in_array( $type, [ 'cart', 'wishlist', 'compare', 'account' ], true ) ) {
			$gap = max( 0, min( 40, absint( $settings['gap_size'] ?? 0 ) ) );
			if ( $gap > 0 ) {
				$rules[] = $selector . ' { gap: ' . $gap . 'px; }';
			}
			$badge = [];
			$badge_bg = TopsyTap_Security::sanitize_color_value( $settings['badge_bg'] ?? '', '' );
			if ( '' !== $badge_bg ) {
				$badge[] = 'background-color: ' . $badge_bg;
			}
			$badge_color = TopsyTap_Security::sanitize_color_value( $settings['badge_color'] ?? '', '' );
			if ( '' !== $badge_color ) {
				$badge[] = 'color: ' . $badge_color;
			}
			$badge_size = max( 0, min( 40, absint( $settings['badge_size'] ?? 0 ) ) );
			if ( $badge_size > 0 ) {
				$badge[] = 'min-width: ' . $badge_size . 'px';
				$badge[] = 'height: ' . $badge_size . 'px';
				$badge[] = 'font-size: ' . max( 9, (int) round( $badge_size * 0.6 ) ) . 'px';
			}
			if ( ! empty( $badge ) ) {
				$rules[] = $selector . ' .topsytap-cart-count, ' . $selector . ' .topsytap-wishlist-count, '
					. $selector . ' .topsytap-compare-count { ' . implode( '; ', $badge ) . '; }';
			}
		}

		// Burger drawer surface.
		if ( 'mobile_burger' === $type ) {
			$drawer = [];
			$drawer_bg = TopsyTap_Security::sanitize_color_value( $settings['drawer_bg'] ?? '', '' );
			if ( '' !== $drawer_bg ) {
				$drawer[] = 'background-color: ' . $drawer_bg;
			}
			$drawer_color = TopsyTap_Security::sanitize_color_value( $settings['drawer_color'] ?? '', '' );
			if ( '' !== $drawer_color ) {
				$drawer[] = 'color: ' . $drawer_color;
			}
			$drawer_width = max( 0, min( 600, absint( $settings['drawer_width'] ?? 0 ) ) );
			if ( $drawer_width > 0 ) {
				$drawer[] = 'width: ' . $drawer_width . 'px';
				$drawer[] = 'max-width: 94vw';
			}
			if ( ! empty( $drawer ) ) {
				$rules[] = $selector . ' .topsytap-mobile-drawer { ' . implode( '; ', $drawer ) . '; }';
			}
			if ( '' !== $drawer_color ) {
				$rules[] = $selector . ' .topsytap-mobile-nav-list li a { color: ' . $drawer_color . '; opacity: 1; }';
			} elseif ( '' === TopsyTap_Security::sanitize_color_value( $settings['dropdown_color'] ?? '', '' ) ) {
				// Drawer Automatic (0.0.47): same readable-color guard
				// as the dropdown, so white menu text on a colored bar
				// never lands invisible on the white drawer.
				$inherited = '' !== $text_color ? $text_color
					: TopsyTap_Security::sanitize_color_value( $context['row_text'] ?? '', '#0f172a' );
				$drawer_panel_bg = '' !== $drawer_bg ? $drawer_bg
					: ( ! empty( $context['dropdowns_dark'] ) ? '#111827' : '#ffffff' );
				$readable = self::readable_fallback( $inherited, $drawer_panel_bg );
				if ( '' !== $readable ) {
					$rules[] = $selector . ' .topsytap-mobile-nav-list li a, ' . $selector . ' .topsytap-mobile-nav-list .topsytap-submenu-toggle { color: ' . $readable . '; opacity: 1; }';
				}
			}
		}

		// Effects (0.0.45): hover effect, entrance animation, shadow
		// and transition speed on the widget's interactive part.
		$effect_targets = [
			'logo'            => $selector . ' a',
			'main_menu'       => $selector . ' .topsytap-nav-menu > li > .topsytap-link-row > a',
			'categories_menu' => $selector . ' .topsytap-categories-trigger',
			'call_button'     => $selector,
			'search'          => $selector,
			'socials'         => $selector . ' .topsytap-social-link',
			'cta_button'      => $selector,
			'mobile_burger'   => $selector . ' .topsytap-mobile-toggle',
			'elementor_block' => $selector,
			'cart'            => $selector,
			'wishlist'        => $selector,
			'compare'         => $selector,
			'account'         => $selector,
			'text'            => $selector,
		];
		$effect_target = $effect_targets[ $type ] ?? '';
		if ( '' !== $effect_target ) {
			$speeds = [ 'slow' => '0.45s', 'fast' => '0.12s' ];
			$speed  = $speeds[ $settings['transition_speed'] ?? '' ] ?? '0.22s';
			$hover_effect = $settings['hover_effect'] ?? '';
			if ( in_array( $hover_effect, [ 'lift', 'grow', 'shrink', 'fade' ], true ) ) {
				$rules[] = $effect_target . ' { transition: transform ' . $speed . ' ease, opacity ' . $speed . ' ease, background-color ' . $speed . ' ease, color ' . $speed . ' ease; }';
				$hover_decl = [
					'lift'   => 'transform: translateY(-2px)',
					'grow'   => 'transform: scale(1.06)',
					'shrink' => 'transform: scale(0.94)',
					'fade'   => 'opacity: 0.75',
				];
				$rules[] = $effect_target . ':hover { ' . $hover_decl[ $hover_effect ] . '; }';
			} elseif ( isset( $speeds[ $settings['transition_speed'] ?? '' ] ) ) {
				$rules[] = $effect_target . ' { transition-duration: ' . $speed . '; }';
			}
			$entrance = $settings['entrance_anim'] ?? '';
			if ( in_array( $entrance, [ 'fade', 'slide-up', 'zoom' ], true ) ) {
				$anim_names = [ 'fade' => 'topsytapEntranceFade', 'slide-up' => 'topsytapEntranceSlideUp', 'zoom' => 'topsytapEntranceZoom' ];
				// Fill backwards only: a forwards fill would keep
				// overriding the hover transform after the entrance.
				$rules[] = $selector . ' { animation: ' . $anim_names[ $entrance ] . ' 0.6s ease backwards; }';
			}
			$shadow = $settings['shadow'] ?? '';
			if ( in_array( $shadow, [ 'soft', 'medium', 'strong' ], true ) ) {
				$shadows = [
					'soft'   => '0 2px 8px rgba(15, 23, 42, 0.10)',
					'medium' => '0 8px 24px rgba(15, 23, 42, 0.16)',
					'strong' => '0 16px 40px rgba(15, 23, 42, 0.28)',
				];
				if ( in_array( $type, [ 'main_menu', 'categories_menu' ], true ) ) {
					$rules[] = $selector . ' ul.sub-menu, ' . $selector . ' .topsytap-mega-menu-panel, '
						. $selector . ' .topsytap-categories-dropdown { box-shadow: ' . $shadows[ $shadow ] . '; }';
				} elseif ( 'mobile_burger' === $type ) {
					$rules[] = $selector . ' .topsytap-mobile-drawer { box-shadow: ' . $shadows[ $shadow ] . '; }';
				} elseif ( in_array( $type, [ 'cart', 'wishlist', 'compare', 'account' ], true ) ) {
					$rules[] = $selector . ' .topsytap-icon-link-icon { box-shadow: ' . $shadows[ $shadow ] . '; }';
				} else {
					$rules[] = $effect_target . ' { box-shadow: ' . $shadows[ $shadow ] . '; }';
				}
			}
		}

		return implode( "\n", $rules );
	}

	/**
	 * Parse a sanitized hex or rgb()/rgba() color into [r, g, b].
	 *
	 * @param string $color Color value.
	 * @return array|null RGB triple 0-255, or null when unparseable.
	 */
	private static function parse_rgb( $color ) {
		$color = trim( (string) $color );
		if ( preg_match( '/^#([0-9a-fA-F]{3})$/', $color, $m ) ) {
			return [
				hexdec( $m[1][0] . $m[1][0] ),
				hexdec( $m[1][1] . $m[1][1] ),
				hexdec( $m[1][2] . $m[1][2] ),
			];
		}
		if ( preg_match( '/^#([0-9a-fA-F]{6})$/', $color, $m ) ) {
			return [
				hexdec( substr( $m[1], 0, 2 ) ),
				hexdec( substr( $m[1], 2, 2 ) ),
				hexdec( substr( $m[1], 4, 2 ) ),
			];
		}
		if ( preg_match( '/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})/', $color, $m ) ) {
			return [ min( 255, (int) $m[1] ), min( 255, (int) $m[2] ), min( 255, (int) $m[3] ) ];
		}
		return null;
	}

	/**
	 * WCAG relative luminance of an RGB triple.
	 *
	 * @param array $rgb RGB triple 0-255.
	 * @return float Luminance 0-1.
	 */
	private static function luminance( $rgb ) {
		$parts = [];
		foreach ( $rgb as $channel ) {
			$c       = $channel / 255;
			$parts[] = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
		}
		return 0.2126 * $parts[0] + 0.7152 * $parts[1] + 0.0722 * $parts[2];
	}

	/**
	 * Automatic submenu color guard (0.0.47).
	 *
	 * Returns '' when the inherited menu color is readable on the
	 * panel background (contrast ratio at least 3:1), so the same
	 * selected color carries into every submenu level. When it is
	 * not readable, for example white menu text on the white
	 * dropdown panel, returns whichever of strong dark or white
	 * reads better on that panel.
	 *
	 * @param string $inherited Inherited menu text color.
	 * @param string $panel_bg  Dropdown or drawer background color.
	 * @return string Fallback color, or '' to keep inheriting.
	 */
	private static function readable_fallback( $inherited, $panel_bg ) {
		$fg = self::parse_rgb( $inherited );
		$bg = self::parse_rgb( $panel_bg );
		if ( null === $fg || null === $bg ) {
			return '';
		}
		$fg_lum   = self::luminance( $fg );
		$bg_lum   = self::luminance( $bg );
		$contrast = ( max( $fg_lum, $bg_lum ) + 0.05 ) / ( min( $fg_lum, $bg_lum ) + 0.05 );
		if ( $contrast >= 3.0 ) {
			return '';
		}
		$dark_contrast  = ( $bg_lum + 0.05 ) / ( self::luminance( [ 15, 23, 42 ] ) + 0.05 );
		$white_contrast = 1.05 / ( $bg_lum + 0.05 );
		return $dark_contrast >= $white_contrast ? '#0f172a' : '#ffffff';
	}
}
