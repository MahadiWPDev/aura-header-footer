<?php
/**
 * Security utilities: Nonce verification, capability checks, XSS-safe CSS & layout sanitization.
 *
 * @package AuraHF
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AuraHF_Security {

	/**
	 * Verify standard POST form request with Nonce and Capability check.
	 *
	 * @param string $nonce_field  POST field name containing nonce.
	 * @param string $nonce_action Expected nonce action name.
	 * @param string $capability   Required WordPress user capability.
	 * @return bool
	 */
	public static function verify_request( $nonce_field, $nonce_action, $capability = 'manage_options' ) {
		if ( ! current_user_can( $capability ) ) {
			return false;
		}

		if ( ! isset( $_POST[ $nonce_field ] ) ) {
			return false;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST[ $nonce_field ] ) );
		return (bool) wp_verify_nonce( $nonce, $nonce_action );
	}

	/**
	 * Verify AJAX request with Nonce and Capability check.
	 *
	 * @param string $nonce_action Expected nonce action name.
	 * @param string $query_arg    Request parameter key for nonce.
	 * @param string $capability   Required WordPress user capability.
	 * @return bool
	 */
	public static function verify_ajax_request( $nonce_action, $query_arg = 'nonce', $capability = 'manage_options' ) {
		if ( ! current_user_can( $capability ) ) {
			return false;
		}

		return (bool) check_ajax_referer( $nonce_action, $query_arg, false );
	}

	/**
	 * Sanitize Custom CSS to prevent XSS, protocol injection, and style tag breakout.
	 *
	 * @param string $css Raw CSS input.
	 * @return string Sanitized CSS.
	 */
	public static function sanitize_css( $css ) {
		if ( empty( $css ) || ! is_string( $css ) ) {
			return '';
		}

		// Length cap (0.0.48): custom CSS is a stylesheet, not a
		// data store. 100 KB is far past any real header CSS.
		$css = substr( $css, 0, 102400 );

		// Strip all HTML and PHP tags
		$css = wp_strip_all_tags( $css );

		// Block dangerous CSS expressions, protocols, and external
		// imports (0.0.49). CSS identifiers may spell any letter as
		// an escape (for example @\69mport is a valid @import), so
		// each keyword pattern accepts the plain letter, a hex
		// escape of it, or a backslash-escaped letter. @import is
		// removed with its whole statement. Plain external url(...)
		// references stay allowed: saving CSS already requires the
		// edit_css capability, and background/font URLs are a
		// legitimate use of the feature (see the 0.0.48 audit).
		$css_word = static function ( $word ) {
			$parts = [];
			foreach ( str_split( $word ) as $char ) {
				if ( '-' === $char ) {
					$parts[] = '(?:-|\\\\-)';
				} else {
					$parts[] = '(?:' . $char . '|\\\\0*' . dechex( ord( $char ) ) . '[ \t\r\n\f]?|\\\\' . $char . ')';
				}
			}
			return implode( '', $parts );
		};
		$css = preg_replace( '/@' . $css_word( 'import' ) . '[^;{]*(?:;|$)/i', '', $css );
		$dangerous_patterns = [
			'/' . $css_word( 'javascript' ) . '\s*:/i',
			'/' . $css_word( 'vbscript' ) . '\s*:/i',
			'/' . $css_word( 'expression' ) . '\s*\(/i',
			'/' . $css_word( 'behavior' ) . '\s*:/i',
			'/' . $css_word( '-moz-binding' ) . '\s*:/i',
			'/url\s*\(\s*[\'"]?\s*data:/i',
		];
		$css = preg_replace( $dangerous_patterns, '', $css );

		// Prevent breaking out of <style> blocks without destroying
		// legitimate CSS: the child combinator ">" is valid CSS that
		// AI-generated stylesheets use heavily, so only actual HTML
		// tags and style-tag breakouts are stripped, never bare ">".
		$css = preg_replace( '/<\s*\/?\s*style[^>]*>/i', '', $css );
		$css = preg_replace( '/<[a-z][^>]*>/i', '', $css );
		$css = str_replace( '</', '', $css );

		return trim( $css );
	}


	/**
	 * Sanitize one device's sticky header settings (0.0.51).
	 * $fallback carries the old shared sticky settings, so a device
	 * without its own sticky array (every header saved before
	 * 0.0.51) starts from exactly the shared design it rendered
	 * with, and only diverges when the owner edits that device.
	 *
	 * @param mixed $in       Raw sticky settings for one device.
	 * @param array $fallback Shared sticky settings to inherit.
	 * @return array
	 */
	public static function sanitize_sticky_settings( $in, $fallback = [] ) {
		$defaults = [
			'enabled'         => false,
			'bg_color'        => '#ffffff',
			'text_color'      => '',
			'blur'            => false,
			'shadow'          => 'soft',
			'height_mode'     => 'auto',
			'height'          => 68,
			'animation'       => 'slide',
			'animation_speed' => 'smooth',
		];
		$merged = $defaults;
		foreach ( [ $fallback, $in ] as $source ) {
			if ( ! is_array( $source ) ) {
				continue;
			}
			foreach ( $source as $key => $value ) {
				if ( array_key_exists( $key, $defaults ) && is_scalar( $value ) ) {
					$merged[ $key ] = $value;
				}
			}
		}
		return [
			'enabled'         => ! empty( $merged['enabled'] ),
			'bg_color'        => self::sanitize_color_value( $merged['bg_color'], '#ffffff' ),
			// Empty text color is Automatic: the sticky row keeps
			// the device row text color, as before 0.0.51.
			'text_color'      => self::sanitize_color_value( $merged['text_color'], '' ),
			'blur'            => ! empty( $merged['blur'] ),
			'shadow'          => in_array( $merged['shadow'], [ 'none', 'soft', 'medium', 'strong' ], true ) ? $merged['shadow'] : 'soft',
			// Sticky size (0.0.39): auto keeps the sticky main row
			// exactly the same height as the normal header for the
			// device being viewed. Older configs have no mode and
			// their stored height was a forced 68px default, so
			// they migrate to auto; the value is kept for Custom.
			'height_mode'     => in_array( $merged['height_mode'], [ 'auto', 'custom' ], true ) ? $merged['height_mode'] : 'auto',
			'height'          => max( 40, min( 200, absint( $merged['height'] ) ) ),
			'animation'       => in_array( $merged['animation'], [ 'slide', 'smart', 'shrink', 'fade' ], true ) ? $merged['animation'] : 'slide',
			// Sticky animation speed (0.0.37). Smooth is the slower,
			// gentler default existing headers get automatically.
			'animation_speed' => in_array( $merged['animation_speed'], [ 'smooth', 'normal', 'fast' ], true ) ? $merged['animation_speed'] : 'smooth',
		];
	}

	/**
	 * Sanitize the entire visual Header Builder configuration array.
	 *
	 * @param array $raw_config Unsanitized configuration array.
	 * @return array Sanitized configuration array.
	 */
	public static function sanitize_builder_config( $raw_config ) {
		$defaults = AuraHF_Header_Builder_Admin::get_default_config();
		if ( ! is_array( $raw_config ) ) {
			return $defaults;
		}

		// Type confusion guard (0.0.49): crafted JSON may carry
		// arrays where scalars/objects are expected. Coerce every
		// container to an array before reading keys from it, so a
		// malformed payload sanitizes cleanly instead of raising
		// PHP warnings or a TypeError.
		foreach ( [ 'sticky', 'general' ] as $container_key ) {
			if ( ! is_array( $raw_config[ $container_key ] ?? null ) ) {
				$raw_config[ $container_key ] = [];
			}
		}

		foreach ( [ 'sticky', 'general' ] as $container_key ) {
			foreach ( $raw_config[ $container_key ] as $key => $value ) {
				if ( ! is_scalar( $value ) ) {
					$raw_config[ $container_key ][ $key ] = '';
				}
			}
		}

		$shared_sticky = self::sanitize_sticky_settings( $raw_config['sticky'] );

		$clean = [
			'mode'   => in_array( $raw_config['mode'] ?? '', [ 'visual', 'elementor' ], true ) ? $raw_config['mode'] : 'visual',
			'sticky' => $shared_sticky,
			'general' => [
				'overlap'        => ! empty( $raw_config['general']['overlap'] ),
				'boxed'          => ! empty( $raw_config['general']['boxed'] ),
				'full_width'     => ! empty( $raw_config['general']['full_width'] ),
				'dropdowns_dark' => ! empty( $raw_config['general']['dropdowns_dark'] ),
				// Mobile burger menu open style (0.0.37). Default keeps
				// the historical off-canvas drawer from the right.
				// Transparent header (0.0.39): off by default, so
				// existing headers render exactly as before.
				'transparent_header' => ! empty( $raw_config['general']['transparent_header'] ),
				'transparent_text_color' => self::sanitize_color_value( $raw_config['general']['transparent_text_color'] ?? '#ffffff', '#ffffff' ),
				'mobile_menu_style' => in_array( $raw_config['general']['mobile_menu_style'] ?? '', [ 'right', 'left', 'bottom', 'dropdown', 'popup' ], true )
					? $raw_config['general']['mobile_menu_style']
					: 'right',
			],
			'rows'   => [],
		];

		// Per-device layouts (0.0.29). A payload with a "devices" key
		// is sanitized device by device; an older single-layout
		// payload (or an old export being imported) is sanitized once
		// and then expanded into the three device layouts the same
		// way migration does, so it renders exactly as it used to.
		$defaults_rows = $defaults['devices']['desktop']['rows'];

		if ( ! empty( $raw_config['devices'] ) && is_array( $raw_config['devices'] ) ) {
			$clean['devices'] = [];
			foreach ( AuraHF_Header_Builder_Admin::device_keys() as $device ) {
				$device_in   = is_array( $raw_config['devices'][ $device ] ?? null ) ? $raw_config['devices'][ $device ] : [];
				$device_rows = $device_in['rows'] ?? null;
				if ( ! is_array( $device_rows ) ) {
					// A missing device inherits the desktop rows of
					// this same payload, never an empty header.
					$desktop_in  = is_array( $raw_config['devices']['desktop'] ?? null ) ? $raw_config['devices']['desktop'] : [];
					$device_rows = $desktop_in['rows'] ?? [];
				}
				$clean['devices'][ $device ] = [
					'rows'   => self::sanitize_rows( $device_rows, $defaults_rows ),
					// Per-device sticky design (0.0.51); a device
					// without its own sticky settings inherits the
					// old shared design unchanged.
					'sticky' => self::sanitize_sticky_settings( $device_in['sticky'] ?? null, $shared_sticky ),
				];
			}
		} else {
			$single_rows       = self::sanitize_rows( is_array( $raw_config['rows'] ?? null ) ? $raw_config['rows'] : [], $defaults_rows );
			$clean['devices']  = AuraHF_Header_Builder_Admin::build_devices_from_rows( $single_rows );
			foreach ( AuraHF_Header_Builder_Admin::device_keys() as $device ) {
				$clean['devices'][ $device ]['sticky'] = $shared_sticky;
			}
		}

		// The top level rows mirror the desktop layout for exports
		// and anything still reading the pre-0.0.29 shape.
		$clean['rows'] = $clean['devices']['desktop']['rows'];

		return $clean;
	}

	/**
	 * Sanitize one device's three rows with their zones and elements.
	 *
	 * @param array $rows_in       Raw rows keyed by row name.
	 * @param array $defaults_rows Default rows for fallback values.
	 * @return array
	 */
	private static function sanitize_rows( $rows_in, $defaults_rows ) {
		$allowed_rows  = [ 'top_bar', 'main_header', 'bottom_header' ];
		$allowed_zones = [ 'left', 'center', 'right' ];
		$clean_rows    = [];

		if ( ! is_array( $rows_in ) ) {
			$rows_in = [];
		}
		foreach ( $allowed_rows as $row_key ) {
			$row_in = is_array( $rows_in[ $row_key ] ?? null ) ? $rows_in[ $row_key ] : $defaults_rows[ $row_key ];
			foreach ( $row_in as $key => $value ) {
				if ( 'layout' !== $key && ! is_scalar( $value ) ) {
					$row_in[ $key ] = '';
				}
			}
			if ( ! is_array( $row_in['layout'] ?? null ) ) {
				$row_in['layout'] = [];
			}

			$clean_rows[ $row_key ] = [
				'enabled'      => ! empty( $row_in['enabled'] ),
				'height_mobile' => max( 0, min( 220, absint( $row_in['height_mobile'] ?? 0 ) ) ),
				'hide_desktop'  => ! empty( $row_in['hide_desktop'] ),
				'hide_mobile'   => ! empty( $row_in['hide_mobile'] ),
				'height'       => max( 32, min( 220, absint( $row_in['height'] ?? $defaults_rows[ $row_key ]['height'] ) ) ),
				'bg_color'     => self::sanitize_color_value( $row_in['bg_color'] ?? $defaults_rows[ $row_key ]['bg_color'], '#ffffff' ),
				'text_color'   => self::sanitize_color_value( $row_in['text_color'] ?? $defaults_rows[ $row_key ]['text_color'], '#0f172a' ),
				'accent_color' => self::sanitize_color_value( $row_in['accent_color'] ?? $defaults_rows[ $row_key ]['accent_color'], '#2563eb' ),
				// Empty means Automatic (0.0.50): the renderer picks
				// a border that never shows as a white strip under a
				// dark or colored header.
				'border_color' => self::sanitize_color_value( $row_in['border_color'] ?? '', '' ),
				'bg_image'     => esc_url_raw( $row_in['bg_image'] ?? '' ),
				'layout'       => [],
			];

			// Rows in the pre-0.0.02 two-layout shape are accepted
			// too: their desktop layout becomes the row layout.
			$layout_desktop = is_array( $row_in['layout']['desktop'] ?? null ) ? $row_in['layout']['desktop'] : [];
			foreach ( $allowed_zones as $zone ) {
				$items = $row_in['layout'][ $zone ] ?? ( $layout_desktop[ $zone ] ?? [] );
				$clean_rows[ $row_key ]['layout'][ $zone ] = self::sanitize_zone_elements( $items );
			}
		}

		return $clean_rows;
	}
	/**
	 * Sanitize list of elements inside a header zone using a strict allowlist.
	 *
	 * @param mixed $items Raw elements array.
	 * @return array
	 */
	private static function sanitize_zone_elements( $items ) {
		if ( ! is_array( $items ) ) {
			return [];
		}

		$allowed_types = [
			'logo',
			'main_menu',
			'categories_menu',
			'call_button',
			'search',
			'socials',
			'cta_button',
			'mobile_burger',
			'elementor_block',
			'spacer',
			'divider',
			'cart',
			'wishlist',
			'compare',
			'account',
			'text',
		];

		$sanitized_items = [];

		// Cap (0.0.48): a zone holds a handful of elements. The cap
		// stops a crafted import or payload from storing thousands
		// of elements that every page load would then render.
		$items = array_slice( $items, 0, 50 );

		foreach ( $items as $item ) {
			if ( ! is_array( $item ) || empty( $item['type'] ) ) {
				continue;
			}

			if ( ! is_scalar( $item['type'] ) ) {
				continue;
			}
			$type = sanitize_key( $item['type'] );
			if ( ! in_array( $type, $allowed_types, true ) ) {
				continue;
			}

			$settings = is_array( $item['settings'] ?? null ) ? $item['settings'] : [];
			// Every setting is a scalar. Arrays/objects from a
			// crafted payload become empty instead of reaching
			// sanitize_text_field/absint/(string) casts (0.0.49).
			foreach ( $settings as $key => $value ) {
				if ( ! is_scalar( $value ) ) {
					$settings[ $key ] = '';
				}
			}

			$clean_settings = [
				'label'         => substr( sanitize_text_field( $settings['label'] ?? '' ), 0, 200 ),
				'sublabel'      => substr( sanitize_text_field( $settings['sublabel'] ?? '' ), 0, 200 ),
				'url'           => esc_url_raw( $settings['url'] ?? '' ),
				'phone'         => preg_replace( '/[^0-9+\-\s\(\)]/', '', (string) ( $settings['phone'] ?? '' ) ),
				'menu_slug'     => sanitize_title( $settings['menu_slug'] ?? '' ),
				'logo_url'      => esc_url_raw( $settings['logo_url'] ?? '' ),
				'logo_width'    => max( 40, min( 400, absint( $settings['logo_width'] ?? 150 ) ) ),
				'mobile_width'  => max( 36, min( 260, absint( $settings['mobile_width'] ?? 120 ) ) ),
				'template_id'   => absint( $settings['template_id'] ?? 0 ),
				'hover_style'   => in_array( $settings['hover_style'] ?? 'underline', [ 'underline', 'pill', 'none' ], true ) ? ( $settings['hover_style'] ?? 'underline' ) : 'underline',
				'button_style'  => in_array( $settings['button_style'] ?? 'solid', [ 'solid', 'outline', 'soft' ], true ) ? ( $settings['button_style'] ?? 'solid' ) : 'solid',
				// Smart Call Button display. Empty means the owner has not
				// chosen yet, so the renderer keeps the old default:
				// icon with number on desktop, only icon on tablet/mobile.
				'call_display'  => in_array( $settings['call_display'] ?? '', [ 'icon', 'icon_number' ], true ) ? $settings['call_display'] : '',
				'facebook_url'  => esc_url_raw( $settings['facebook_url'] ?? '' ),
				'instagram_url' => esc_url_raw( $settings['instagram_url'] ?? '' ),
				'youtube_url'   => esc_url_raw( $settings['youtube_url'] ?? '' ),
				'linkedin_url'  => esc_url_raw( $settings['linkedin_url'] ?? '' ),
				// Free text element content (basic formatting tags only).
				'text'          => self::sanitize_text_element( substr( (string) ( $settings['text'] ?? '' ), 0, 5000 ) ),
				// WooCommerce / icon link toggles.
				'show_count'    => ! empty( $settings['show_count'] ),
				'show_subtotal' => ! empty( $settings['show_subtotal'] ),
				'display_mode'  => in_array( $settings['display_mode'] ?? 'icon_text', [ 'text', 'text_subtotal', 'icon', 'icon_subtotal', 'icon_text' ], true ) ? ( $settings['display_mode'] ?? 'icon_text' ) : 'icon_text',
				'menu_align'    => in_array( $settings['menu_align'] ?? 'left', [ 'left', 'center', 'right' ], true ) ? ( $settings['menu_align'] ?? 'left' ) : 'left',
				'menu_gap'      => in_array( $settings['menu_gap'] ?? 'medium', [ 'small', 'medium', 'large', 'custom' ], true ) ? ( $settings['menu_gap'] ?? 'medium' ) : 'medium',
				'menu_gap_custom' => max( 0, min( 80, absint( $settings['menu_gap_custom'] ?? 20 ) ) ),
				// Generic per-element style controls (empty color = inherit).
				'text_color'    => self::sanitize_color_value( $settings['text_color'] ?? '', '' ),
				'hover_color'   => self::sanitize_color_value( $settings['hover_color'] ?? '', '' ),
				// Icon widget shape, colors and hover animation.
				'icon_style'       => in_array( $settings['icon_style'] ?? '', [ 'plain', 'circle', 'ring', 'rounded' ], true ) ? $settings['icon_style'] : '',
				'icon_color'       => self::sanitize_color_value( $settings['icon_color'] ?? '', '' ),
				'icon_hover_color' => self::sanitize_color_value( $settings['icon_hover_color'] ?? '', '' ),
				'icon_hover_anim'  => in_array( $settings['icon_hover_anim'] ?? '', [ 'none', 'lift', 'sink', 'zoom', 'shrink', 'pulse', 'bounce', 'wobble', 'rotate', 'fill' ], true ) ? $settings['icon_hover_anim'] : 'none',
				'font_size'     => max( 0, min( 60, absint( $settings['font_size'] ?? 0 ) ) ),
				'icon_size'     => max( 0, min( 64, absint( $settings['icon_size'] ?? 0 ) ) ),
				'spacing'       => max( 0, min( 80, absint( $settings['spacing'] ?? 0 ) ) ),
				// Spacer width in px (desktop value).
				'width'         => max( 0, min( 200, absint( $settings['width'] ?? 24 ) ) ),
				// Divider geometry.
				'divider_height' => max( 8, min( 120, absint( $settings['divider_height'] ?? 24 ) ) ),
				'divider_color'  => self::sanitize_color_value( $settings['divider_color'] ?? '', '' ),

				// Widget settings completeness (0.0.45). Every default
				// below is the pre-0.0.45 rendering, so an existing
				// header is unchanged until the owner picks a value.
				// Typography.
				'font_weight'    => in_array( (string) ( $settings['font_weight'] ?? '' ), [ '400', '500', '600', '700', '800' ], true ) ? (string) $settings['font_weight'] : '',
				'letter_spacing' => max( 0, min( 10, absint( $settings['letter_spacing'] ?? 0 ) ) ),
				'text_transform' => in_array( $settings['text_transform'] ?? '', [ 'none', 'uppercase', 'lowercase', 'capitalize' ], true ) ? $settings['text_transform'] : '',
				'line_height'    => max( 0, min( 30, absint( $settings['line_height'] ?? 0 ) ) ),
				'align'          => in_array( $settings['align'] ?? '', [ 'left', 'center', 'right' ], true ) ? $settings['align'] : '',
				// Effects: hover, entrance, shadow, transition speed.
				'hover_effect'   => in_array( $settings['hover_effect'] ?? '', [ 'lift', 'grow', 'shrink', 'fade' ], true ) ? $settings['hover_effect'] : '',
				'entrance_anim'  => in_array( $settings['entrance_anim'] ?? '', [ 'fade', 'slide-up', 'zoom' ], true ) ? $settings['entrance_anim'] : '',
				'shadow'         => in_array( $settings['shadow'] ?? '', [ 'soft', 'medium', 'strong' ], true ) ? $settings['shadow'] : '',
				'transition_speed' => in_array( $settings['transition_speed'] ?? '', [ 'slow', 'fast' ], true ) ? $settings['transition_speed'] : '',
				// Box: background, border, radius, padding.
				'bg_color'       => self::sanitize_color_value( $settings['bg_color'] ?? '', '' ),
				'bg_hover_color' => self::sanitize_color_value( $settings['bg_hover_color'] ?? '', '' ),
				'border_color'   => self::sanitize_color_value( $settings['border_color'] ?? '', '' ),
				'border_width'   => max( 0, min( 6, absint( $settings['border_width'] ?? 0 ) ) ),
				'border_radius'  => max( 0, min( 60, absint( $settings['border_radius'] ?? 0 ) ) ),
				'pad_x'          => max( 0, min( 60, absint( $settings['pad_x'] ?? 0 ) ) ),
				'pad_y'          => max( 0, min( 40, absint( $settings['pad_y'] ?? 0 ) ) ),
				'gap_size'       => max( 0, min( 40, absint( $settings['gap_size'] ?? 0 ) ) ),
				'max_width'      => max( 0, min( 1200, absint( $settings['max_width'] ?? 0 ) ) ),
				'max_height'     => max( 0, min( 220, absint( $settings['max_height'] ?? 0 ) ) ),
				'opacity'        => max( 0, min( 100, absint( $settings['opacity'] ?? 0 ) ) ),
				// Link behaviour.
				'link_new_tab'   => ! empty( $settings['link_new_tab'] ),
				// Logo variants.
				'sticky_logo_url'      => esc_url_raw( $settings['sticky_logo_url'] ?? '' ),
				'transparent_logo_url' => esc_url_raw( $settings['transparent_logo_url'] ?? '' ),
				'alt_text'       => substr( sanitize_text_field( $settings['alt_text'] ?? '' ), 0, 300 ),
				// Menus: active item and dropdown panel.
				'active_color'   => self::sanitize_color_value( $settings['active_color'] ?? '', '' ),
				'dropdown_bg'    => self::sanitize_color_value( $settings['dropdown_bg'] ?? '', '' ),
				'dropdown_color' => self::sanitize_color_value( $settings['dropdown_color'] ?? '', '' ),
				'dropdown_hover_bg' => self::sanitize_color_value( $settings['dropdown_hover_bg'] ?? '', '' ),
				'dropdown_width' => max( 0, min( 600, absint( $settings['dropdown_width'] ?? 0 ) ) ),
				'submenu_font_size' => max( 0, min( 30, absint( $settings['submenu_font_size'] ?? 0 ) ) ),
				// Search.
				'search_width'   => max( 0, min( 800, absint( $settings['search_width'] ?? 0 ) ) ),
				'placeholder_color' => self::sanitize_color_value( $settings['placeholder_color'] ?? '', '' ),
				'icon_position'  => in_array( $settings['icon_position'] ?? '', [ 'left', 'right' ], true ) ? $settings['icon_position'] : '',
				// Call button label, CTA icon, burger, drawer, divider.
				'call_label'     => substr( sanitize_text_field( $settings['call_label'] ?? '' ), 0, 100 ),
				'cta_icon'       => in_array( $settings['cta_icon'] ?? '', [ 'arrow', 'phone', 'cart', 'check' ], true ) ? $settings['cta_icon'] : '',
				'burger_icon'    => in_array( $settings['burger_icon'] ?? '', [ 'two-lines', 'dots' ], true ) ? $settings['burger_icon'] : '',
				'drawer_title'   => substr( sanitize_text_field( $settings['drawer_title'] ?? '' ), 0, 100 ),
				'drawer_bg'      => self::sanitize_color_value( $settings['drawer_bg'] ?? '', '' ),
				'drawer_color'   => self::sanitize_color_value( $settings['drawer_color'] ?? '', '' ),
				'drawer_width'   => max( 0, min( 600, absint( $settings['drawer_width'] ?? 0 ) ) ),
				'divider_thickness' => max( 0, min( 10, absint( $settings['divider_thickness'] ?? 0 ) ) ),
				'divider_style'  => in_array( $settings['divider_style'] ?? '', [ 'dashed', 'dotted' ], true ) ? $settings['divider_style'] : '',
				'flex_grow'      => ! empty( $settings['flex_grow'] ),
				// Count badge (cart, wishlist, compare).
				'badge_bg'       => self::sanitize_color_value( $settings['badge_bg'] ?? '', '' ),
				'badge_color'    => self::sanitize_color_value( $settings['badge_color'] ?? '', '' ),
				'badge_size'     => max( 0, min( 40, absint( $settings['badge_size'] ?? 0 ) ) ),
				// Socials box size; account labels by login state.
				'icon_box_size'  => max( 0, min( 80, absint( $settings['icon_box_size'] ?? 0 ) ) ),
				'label_logged_in'  => substr( sanitize_text_field( $settings['label_logged_in'] ?? '' ), 0, 100 ),
				'label_logged_out' => substr( sanitize_text_field( $settings['label_logged_out'] ?? '' ), 0, 100 ),
			];

			// Toggles that default ON (0.0.45): the flag is only
			// stored when the input carries it, so a header saved
			// before these settings existed keeps showing its icon,
			// chevron, search button and new-tab social links.
			foreach ( [ 'show_icon', 'show_chevron', 'show_search_button', 'social_new_tab' ] as $toggle_key ) {
				if ( array_key_exists( $toggle_key, $settings ) ) {
					$clean_settings[ $toggle_key ] = ! empty( $settings[ $toggle_key ] );
				}
			}

			// The spacer reuses the mobile_width key but with its own
			// 0-200px range (the logo range starts at 36px, which would
			// corrupt a slim spacer), so re-clamp it for this type only.
			if ( 'spacer' === $type ) {
				$clean_settings['mobile_width'] = max( 0, min( 200, absint( $settings['mobile_width'] ?? 0 ) ) );
			}

			// Social Icons networks (0.0.44): one URL plus an
			// enable flag per network, allowlisted by network key.
			// The flag is only stored when the input carries it, so
			// a pre-0.0.44 element saved without opening its
			// settings keeps its old rendering (see
			// AuraHF_Social_Networks::resolve()).
			if ( 'socials' === $type ) {
				foreach ( AuraHF_Social_Networks::keys() as $net_key ) {
					$clean_settings[ $net_key . '_url' ] = AuraHF_Social_Networks::sanitize_value( $net_key, $settings[ $net_key . '_url' ] ?? '' );
					if ( array_key_exists( $net_key . '_enabled', $settings ) ) {
						$clean_settings[ $net_key . '_enabled' ] = ! empty( $settings[ $net_key . '_enabled' ] );
					}
				}
			}

			$sanitized_items[] = [
				'id'       => sanitize_key( is_scalar( $item['id'] ?? null ) ? $item['id'] : ( 'el_' . wp_rand( 1000, 9999 ) ) ),
				'type'     => $type,
				'settings' => $clean_settings,
			];
		}

		return $sanitized_items;
	}

	/**
	 * Sanitize free text element content (0.0.49). Rich HTML is
	 * only stored for users WordPress trusts with unfiltered HTML.
	 * A multisite site admin has manage_options but not
	 * unfiltered_html, so for them only basic formatting without
	 * attributes (no links, images or styles) is kept. Single-site
	 * administrators keep the historical wp_kses_post behaviour.
	 *
	 * @param string $text Raw text element content.
	 * @return string
	 */
	private static function sanitize_text_element( $text ) {
		if ( current_user_can( 'unfiltered_html' ) ) {
			return wp_kses_post( $text );
		}
		return wp_kses( $text, [
			'b'      => [],
			'strong' => [],
			'em'     => [],
			'i'      => [],
			'br'     => [],
			'span'   => [],
		] );
	}

	/**
	 * Sanitize hex or rgba CSS color string safely.
	 *
	 * @param string $color   Raw color value.
	 * @param string $default Fallback hex color.
	 * @return string
	 */
	public static function sanitize_color_value( $color, $default = '#ffffff' ) {
		$color = is_scalar( $color ) ? trim( (string) $color ) : '';
		if ( '' === $color ) {
			return $default;
		}

		$hex = sanitize_hex_color( $color );
		if ( $hex ) {
			return $hex;
		}

		if ( preg_match( '/^rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}(?:\s*,\s*(?:0|1|0?\.\d+))?\s*\)$/', $color ) ) {
			return $color;
		}

		return $default;
	}
}
