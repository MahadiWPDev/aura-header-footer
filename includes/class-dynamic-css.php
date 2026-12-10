<?php
/**
 * Dynamic CSS generator: builds per-element CSS from the saved builder layout.
 *
 * Method: the builder stores a tree of rows, zones and element instances.
 * Every rendered element carries a unique instance class (.ahf-el-{id}), so
 * this generator can emit precise rules for each instance from its saved
 * settings. There is one single layout for all devices; the only rules
 * that need the @media (max-width: 1024px) block are the per-logo mobile
 * widths, because the same logo instance serves both breakpoints.
 *
 * @package AuraHF
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AuraHF_Dynamic_CSS {

	/**
	 * Generate the complete dynamic stylesheet for a builder configuration.
	 *
	 * @param array|null $config Builder config, or null to load the saved one.
	 * @return string CSS text (may be empty when nothing needs styling).
	 */
	public static function generate( $config = null ) {
		if ( null === $config || ! is_array( $config ) ) {
			$config = AuraHF_Header_Builder_Admin::get_config();
		}

		$rows = $config['rows'] ?? [];
		if ( empty( $rows ) || ! is_array( $rows ) ) {
			return '';
		}

		$rules        = [];
		$mobile_rules = [];

		foreach ( [ 'top_bar', 'main_header', 'bottom_header' ] as $row_key ) {
			$row = $rows[ $row_key ] ?? null;
			if ( empty( $row ) || empty( $row['enabled'] ) || empty( $row['layout'] ) ) {
				continue;
			}

			foreach ( [ 'left', 'center', 'right' ] as $zone ) {
				$elements = $row['layout'][ $zone ] ?? [];
				if ( ! is_array( $elements ) ) {
					continue;
				}
				foreach ( $elements as $element ) {
					$rule = self::element_rule( $element );
					if ( '' !== $rule ) {
						$rules[] = $rule;
					}
					$mobile_rule = self::logo_mobile_rule( $element );
					if ( '' !== $mobile_rule ) {
						$mobile_rules[] = $mobile_rule;
					}
				}
			}
		}

		if ( empty( $rules ) && empty( $mobile_rules ) ) {
			return '';
		}

		$css = "/* AuraHF dynamic CSS: generated from the saved Header Builder layout. */\n";
		$css .= implode( "\n", $rules );

		if ( ! empty( $mobile_rules ) ) {
			$css .= "\n@media (max-width: 1024px) {\n" . implode( "\n", $mobile_rules ) . "\n}";
		}

		return $css;
	}

	/**
	 * Mobile width rule for a logo instance, or empty string.
	 *
	 * The same logo element is rendered at every breakpoint, so its
	 * smaller mobile width can only be applied inside the media block.
	 *
	 * @param array $element Element array with id, type and settings.
	 * @return string CSS rule or empty string.
	 */
	private static function logo_mobile_rule( $element ) {
		if ( ! is_array( $element ) || empty( $element['id'] ) || ( $element['type'] ?? '' ) !== 'logo' ) {
			return '';
		}

		$settings     = is_array( $element['settings'] ?? null ) ? $element['settings'] : [];
		$mobile_width = absint( $settings['mobile_width'] ?? 0 );
		if ( $mobile_width <= 0 ) {
			return '';
		}
		$mobile_width = max( 36, min( 260, $mobile_width ) );

		return '.ahf-el-' . sanitize_key( $element['id'] ) . ' img { max-width: ' . $mobile_width . 'px; }';
	}

	/**
	 * Build the CSS rule(s) for one element instance.
	 *
	 * @param array $element Element array with id, type and settings.
	 * @return string One combined rule block, or empty string.
	 */
	private static function element_rule( $element ) {
		if ( ! is_array( $element ) || empty( $element['id'] ) || empty( $element['type'] ) ) {
			return '';
		}

		$settings = is_array( $element['settings'] ?? null ) ? $element['settings'] : [];
		$type     = sanitize_key( $element['type'] );
		$selector = '.ahf-el-' . sanitize_key( $element['id'] );

		$declarations = [];
		$link_color   = '';
		$hover_color  = '';

		// Spacer: fixed pixel width from the instance settings. The
		// single layout serves every device, so one width applies at
		// all breakpoints and no per-device width field exists.
		if ( 'spacer' === $type ) {
			$width = absint( $settings['width'] ?? 24 );
			$width = max( 0, min( 200, $width ) );
			return $selector . ' { width: ' . $width . 'px; flex: 0 0 ' . $width . 'px; }';
		}

		// Divider: vertical separator line with its own height and color.
		if ( 'divider' === $type ) {
			$height = max( 8, min( 120, absint( $settings['divider_height'] ?? 24 ) ) );
			$color  = AuraHF_Security::sanitize_color_value( $settings['divider_color'] ?? '', '' );
			$rule   = $selector . ' { height: ' . $height . 'px;';
			if ( '' !== $color ) {
				$rule .= ' background-color: ' . $color . ';';
			}
			return $rule . ' }';
		}

		$text_color = AuraHF_Security::sanitize_color_value( $settings['text_color'] ?? '', '' );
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

		$hover = AuraHF_Security::sanitize_color_value( $settings['hover_color'] ?? '', '' );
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
			$rules[] = $hover_selectors . ' { color: ' . $hover_color . '; }';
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
			$rules[]   = $selector . ' .ahf-nav-menu { justify-content: ' . ( $align_map[ $align ] ?? 'flex-start' ) . '; column-gap: ' . $gap . 'px; }';
		}

		return implode( "\n", $rules );
	}
}
