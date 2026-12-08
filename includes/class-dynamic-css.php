<?php
/**
 * Dynamic CSS generator: builds per-element CSS from the saved builder layout.
 *
 * Method: the builder stores a tree of rows, zones and element instances.
 * Every rendered element carries a unique instance class (.ahf-el-{id}), so
 * this generator can emit precise rules for each instance from its saved
 * settings. Desktop layout rules are emitted as the base block; mobile
 * layout rules are wrapped in a single @media (max-width: 1024px) block,
 * matching the frontend breakpoint where the mobile rows take over.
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

		$desktop_rules = [];
		$mobile_rules  = [];

		foreach ( [ 'top_bar', 'main_header', 'bottom_header' ] as $row_key ) {
			$row = $rows[ $row_key ] ?? null;
			if ( empty( $row ) || empty( $row['enabled'] ) || empty( $row['layout'] ) ) {
				continue;
			}

			foreach ( [ 'left', 'center', 'right' ] as $zone ) {
				$desktop_elements = $row['layout']['desktop'][ $zone ] ?? [];
				if ( is_array( $desktop_elements ) ) {
					foreach ( $desktop_elements as $element ) {
						$rule = self::element_rule( $element, 'desktop' );
						if ( '' !== $rule ) {
							$desktop_rules[] = $rule;
						}
					}
				}

				$mobile_elements = $row['layout']['mobile'][ $zone ] ?? [];
				if ( is_array( $mobile_elements ) ) {
					foreach ( $mobile_elements as $element ) {
						$rule = self::element_rule( $element, 'mobile' );
						if ( '' !== $rule ) {
							$mobile_rules[] = $rule;
						}
					}
				}
			}
		}

		if ( empty( $desktop_rules ) && empty( $mobile_rules ) ) {
			return '';
		}

		$css = "/* AuraHF dynamic CSS: generated from the saved Header Builder layout. */\n";
		$css .= implode( "\n", $desktop_rules );

		if ( ! empty( $mobile_rules ) ) {
			$css .= "\n@media (max-width: 1024px) {\n" . implode( "\n", $mobile_rules ) . "\n}";
		}

		return $css;
	}

	/**
	 * Build the CSS rule(s) for one element instance.
	 *
	 * @param array  $element Element array with id, type and settings.
	 * @param string $device  Layout the element belongs to: desktop or mobile.
	 * @return string One combined rule block, or empty string.
	 */
	private static function element_rule( $element, $device ) {
		if ( ! is_array( $element ) || empty( $element['id'] ) || empty( $element['type'] ) ) {
			return '';
		}

		$settings = is_array( $element['settings'] ?? null ) ? $element['settings'] : [];
		$type     = sanitize_key( $element['type'] );
		$selector = '.ahf-el-' . sanitize_key( $element['id'] );

		$declarations = [];
		$link_color   = '';
		$hover_color  = '';

		// Spacer: fixed pixel width. Each layout (desktop and mobile)
		// holds its own spacer instances, so the width set on the
		// instance in the layout being styled is the width that
		// applies for that device. There is deliberately no separate
		// mobile width field: it could never take effect, because
		// desktop rows are hidden on mobile and vice versa.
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
			$rules[]     = $selector . ':hover, ' . $selector . ' a:hover, ' . $selector . ' button:hover { color: ' . $hover_color . '; }';
		}

		$icon_size = absint( $settings['icon_size'] ?? 0 );
		if ( $icon_size > 0 ) {
			$icon_size = max( 10, min( 64, $icon_size ) );
			$rules[]   = $selector . ' svg { width: ' . $icon_size . 'px; height: ' . $icon_size . 'px; }';
		}

		return implode( "\n", $rules );
	}
}
