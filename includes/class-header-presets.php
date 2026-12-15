<?php
/**
 * Ready made header presets for the Templates screen (0.0.30).
 *
 * Each preset is a complete header configuration in the per-device
 * shape: desktop gets the full design, tablet and mobile get their
 * own left/right layouts with a hamburger, exactly like a header the
 * owner built by hand. Applying a preset always creates a brand new
 * header; existing headers, the default header and assignments are
 * never touched. The designs are original, drawn from common header
 * patterns; no third party assets or code.
 *
 * @package TopsyTap
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TopsyTap_Header_Presets {

	/**
	 * The four presets shown on the Templates screen, in order.
	 *
	 * @return array Keyed by preset key: name and description.
	 */
	public static function definitions() {
		return [
			'base'        => [
				'name' => __( 'Base', 'topsytap' ),
				'desc' => __( 'Top bar with a welcome line and social icons, logo left, menu in the middle, search, account and cart on the right.', 'topsytap' ),
			],
			'ecommerce'   => [
				'name' => __( 'eCommerce', 'topsytap' ),
				'desc' => __( 'Announcement bar, a wide product search in the middle, full shop tools, and a categories and menu row underneath.', 'topsytap' ),
			],
			'double_menu' => [
				'name' => __( 'Double Menu', 'topsytap' ),
				'desc' => __( 'Two menu rows: a utility menu on top, logo with call and action buttons in the middle, main menu underneath.', 'topsytap' ),
			],
			'minimal'     => [
				'name' => __( 'Minimal', 'topsytap' ),
				'desc' => __( 'One clean row only: logo on the left, menu on the right. Nothing else.', 'topsytap' ),
			],
		];
	}

	public static function exists( $key ) {
		$definitions = self::definitions();
		return isset( $definitions[ $key ] );
	}

	/**
	 * Small drawn preview of the preset layout for its card. Plain
	 * inline SVG shapes only, no external images. The bars stand for
	 * text and menu links, the circles for icon buttons, the wide
	 * rounded box for the logo or search field.
	 *
	 * @param string $key Preset key.
	 * @return string SVG markup.
	 */
	public static function preview_svg( $key ) {
		$open  = '<svg viewBox="0 0 320 118" xmlns="http://www.w3.org/2000/svg" role="img" aria-hidden="true" focusable="false">';
		$close = '</svg>';

		switch ( $key ) {
			case 'ecommerce':
				// Dark announcement bar, logo + wide search + shop
				// icons, then a categories and menu row.
				return $open
					. '<rect x="0" y="0" width="320" height="118" fill="#f8fafc"/>'
					. '<rect x="0" y="0" width="320" height="22" fill="#0f172a"/>'
					. '<rect x="105" y="8" width="110" height="6" rx="3" fill="#f8fafc" opacity="0.85"/>'
					. '<rect x="0" y="22" width="320" height="56" fill="#ffffff"/>'
					. '<rect x="16" y="40" width="58" height="20" rx="4" fill="#0f766e"/>'
					. '<rect x="92" y="39" width="128" height="22" rx="11" fill="#ffffff" stroke="#cbd5e1" stroke-width="2"/>'
					. '<circle cx="204" cy="50" r="5" fill="none" stroke="#94a3b8" stroke-width="2"/>'
					. '<circle cx="242" cy="50" r="9" fill="#e2e8f0"/><circle cx="268" cy="50" r="9" fill="#e2e8f0"/><circle cx="294" cy="50" r="9" fill="#0f766e"/>'
					. '<rect x="0" y="78" width="320" height="40" fill="#f1f5f9"/>'
					. '<rect x="16" y="90" width="86" height="16" rx="4" fill="#0f172a"/>'
					. '<rect x="122" y="95" width="34" height="6" rx="3" fill="#64748b"/><rect x="166" y="95" width="34" height="6" rx="3" fill="#64748b"/><rect x="210" y="95" width="34" height="6" rx="3" fill="#64748b"/>'
					. $close;

			case 'double_menu':
				// Utility menu row, logo with call and CTA, main
				// menu row underneath.
				return $open
					. '<rect x="0" y="0" width="320" height="118" fill="#f8fafc"/>'
					. '<rect x="0" y="0" width="320" height="26" fill="#f1f5f9"/>'
					. '<rect x="16" y="10" width="30" height="6" rx="3" fill="#64748b"/><rect x="54" y="10" width="30" height="6" rx="3" fill="#64748b"/><rect x="92" y="10" width="30" height="6" rx="3" fill="#64748b"/>'
					. '<circle cx="256" cy="13" r="7" fill="#cbd5e1"/><circle cx="276" cy="13" r="7" fill="#cbd5e1"/><circle cx="296" cy="13" r="7" fill="#cbd5e1"/>'
					. '<rect x="0" y="26" width="320" height="52" fill="#ffffff"/>'
					. '<rect x="16" y="42" width="64" height="20" rx="4" fill="#1e3a8a"/>'
					. '<rect x="196" y="41" width="52" height="22" rx="11" fill="#ffffff" stroke="#cbd5e1" stroke-width="2"/>'
					. '<rect x="256" y="41" width="48" height="22" rx="6" fill="#2563eb"/>'
					. '<rect x="0" y="78" width="320" height="40" fill="#0f172a"/>'
					. '<rect x="76" y="95" width="36" height="6" rx="3" fill="#f8fafc"/><rect x="122" y="95" width="36" height="6" rx="3" fill="#f8fafc"/><rect x="168" y="95" width="36" height="6" rx="3" fill="#f8fafc"/><rect x="214" y="95" width="36" height="6" rx="3" fill="#f8fafc"/>'
					. $close;

			case 'minimal':
				// A single white row, logo left, menu right, lots of
				// empty space around it.
				return $open
					. '<rect x="0" y="0" width="320" height="118" fill="#f8fafc"/>'
					. '<rect x="0" y="34" width="320" height="50" fill="#ffffff"/>'
					. '<rect x="0" y="83" width="320" height="1" fill="#e2e8f0"/>'
					. '<rect x="16" y="49" width="58" height="20" rx="4" fill="#0f172a"/>'
					. '<rect x="168" y="56" width="32" height="6" rx="3" fill="#475569"/><rect x="208" y="56" width="32" height="6" rx="3" fill="#475569"/><rect x="248" y="56" width="32" height="6" rx="3" fill="#475569"/>'
					. $close;

			case 'base':
			default:
				// Dark top bar, then logo, centered menu, search and
				// icon buttons.
				return $open
					. '<rect x="0" y="0" width="320" height="118" fill="#f8fafc"/>'
					. '<rect x="0" y="0" width="320" height="24" fill="#0f172a"/>'
					. '<rect x="16" y="9" width="84" height="6" rx="3" fill="#f8fafc" opacity="0.85"/>'
					. '<circle cx="252" cy="12" r="7" fill="#38bdf8"/><circle cx="272" cy="12" r="7" fill="#334155"/><circle cx="292" cy="12" r="7" fill="#334155"/>'
					. '<rect x="0" y="24" width="320" height="62" fill="#ffffff"/>'
					. '<rect x="16" y="45" width="58" height="20" rx="4" fill="#2563eb"/>'
					. '<rect x="104" y="52" width="30" height="6" rx="3" fill="#475569"/><rect x="142" y="52" width="30" height="6" rx="3" fill="#475569"/><rect x="180" y="52" width="30" height="6" rx="3" fill="#475569"/>'
					. '<rect x="222" y="44" width="40" height="22" rx="11" fill="#ffffff" stroke="#cbd5e1" stroke-width="2"/>'
					. '<circle cx="278" cy="55" r="8" fill="#e2e8f0"/><circle cx="298" cy="55" r="8" fill="#2563eb"/>'
					. '<rect x="0" y="86" width="320" height="32" fill="#eef2f7"/>'
					. $close;
		}
	}

	/**
	 * One element in a preset layout. Ids are unique per device and
	 * element so per-element styles never collide between variants.
	 */
	private static function el( $id, $type, $settings = [] ) {
		return [
			'id'       => $id,
			'type'     => $type,
			'settings' => $settings,
		];
	}

	/**
	 * One row of a preset layout with the full row settings shape.
	 */
	private static function row( $enabled, $height, $bg, $text, $accent, $border, $left = [], $center = [], $right = [] ) {
		return [
			'enabled'       => $enabled,
			'height'        => $height,
			'height_mobile' => 0,
			'hide_desktop'  => false,
			'hide_mobile'   => false,
			'bg_color'      => $bg,
			'text_color'    => $text,
			'accent_color'  => $accent,
			'border_color'  => $border,
			'bg_image'      => '',
			'layout'        => [
				'left'   => $left,
				'center' => $center,
				'right'  => $right,
			],
		];
	}

	/**
	 * Build the complete configuration for a preset.
	 *
	 * The site's first menu and custom logo are picked up the same
	 * way a brand new header does, social icons start from the
	 * default profile URLs, and icon elements carry the same style
	 * defaults as freshly placed ones. The result is run through
	 * the normal sanitizer, so a preset can never save a shape the
	 * builder itself could not save.
	 *
	 * @param string $key Preset key.
	 * @return array|null Sanitized configuration, or null if unknown.
	 */
	public static function config( $key ) {
		if ( ! self::exists( $key ) ) {
			return null;
		}

		$menus        = wp_get_nav_menus();
		$menu         = ! empty( $menus ) ? $menus[0]->slug : '';
		$custom_logo  = '';
		$logo_id      = get_theme_mod( 'custom_logo' );
		if ( $logo_id ) {
			$custom_logo = wp_get_attachment_image_url( $logo_id, 'full' ) ?: '';
		}

		// Shared element builders. The device suffix keeps element
		// ids unique across the three variants of the same header.
		$logo = function ( $suffix, $width ) use ( $custom_logo ) {
			return self::el( 'el_preset_logo_' . $suffix, 'logo', [
				'logo_url'     => $custom_logo,
				'logo_width'   => $width,
				'mobile_width' => 120,
			] );
		};
		$burger = function ( $suffix ) use ( $menu ) {
			return self::el( 'el_preset_burger_' . $suffix, 'mobile_burger', [
				'menu_slug' => $menu,
			] );
		};
		$main_menu = function ( $suffix, $align = 'center' ) use ( $menu ) {
			return self::el( 'el_preset_menu_' . $suffix, 'main_menu', [
				'menu_slug'   => $menu,
				'hover_style' => 'underline',
				'menu_align'  => $align,
				'menu_gap'    => 'medium',
			] );
		};
		$socials = function ( $suffix ) {
			return self::el( 'el_preset_socials_' . $suffix, 'socials', [
				'facebook_url'    => 'https://facebook.com',
				'facebook_enabled' => true,
				'instagram_url'   => 'https://instagram.com',
				'instagram_enabled' => true,
				'youtube_url'     => 'https://youtube.com',
				'youtube_enabled' => true,
				'linkedin_url'    => 'https://linkedin.com',
				'linkedin_enabled' => true,
				'icon_style'      => 'circle',
				'icon_hover_anim' => 'lift',
			] );
		};
		$search = function ( $suffix, $label = 'Search...' ) {
			return self::el( 'el_preset_search_' . $suffix, 'search', [
				'label' => $label,
			] );
		};
		$account = function ( $suffix, $mode = 'icon_text' ) {
			return self::el( 'el_preset_account_' . $suffix, 'account', [
				'label'           => 'My Account',
				'display_mode'    => $mode,
				'icon_style'      => 'plain',
				'icon_hover_anim' => 'lift',
			] );
		};
		$wishlist = function ( $suffix, $mode = 'icon_text' ) {
			return self::el( 'el_preset_wishlist_' . $suffix, 'wishlist', [
				'label'           => 'Wishlist',
				'url'             => '#',
				'display_mode'    => $mode,
				'show_count'      => false,
				'icon_style'      => 'plain',
				'icon_hover_anim' => 'lift',
			] );
		};
		$cart = function ( $suffix, $mode = 'icon_text' ) {
			return self::el( 'el_preset_cart_' . $suffix, 'cart', [
				'label'           => 'Cart',
				'display_mode'    => $mode,
				'show_count'      => true,
				'show_subtotal'   => ( 'icon_subtotal' === $mode || 'text_subtotal' === $mode ),
				'icon_style'      => 'plain',
				'icon_hover_anim' => 'lift',
			] );
		};
		$text = function ( $suffix, $content ) {
			return self::el( 'el_preset_text_' . $suffix, 'text', [
				'text' => $content,
			] );
		};
		$off = function ( $height = 52 ) {
			return self::row( false, $height, '#ffffff', '#0f172a', '#2563eb', '#e2e8f0' );
		};

		$dark_top = function ( $left, $center, $right, $accent = '#38bdf8' ) {
			return self::row( true, 40, '#0f172a', '#f8fafc', $accent, '#1e293b', $left, $center, $right );
		};
		$white_main = function ( $height, $left, $center, $right, $accent = '#2563eb' ) {
			return self::row( true, $height, '#ffffff', '#0f172a', $accent, '#e2e8f0', $left, $center, $right );
		};

		switch ( $key ) {
			case 'ecommerce':
				$devices = [
					'desktop' => [ 'rows' => [
						'top_bar'       => $dark_top( [], [ $text( 'd', 'Free shipping on orders over $50' ) ], [], '#2dd4bf' ),
						'main_header'   => $white_main( 84, [ $logo( 'd', 160 ) ], [ $search( 'd', 'Search for products...' ) ], [ $account( 'd' ), $wishlist( 'd' ), $cart( 'd', 'icon_subtotal' ) ], '#0f766e' ),
						'bottom_header' => self::row( true, 52, '#f8fafc', '#0f172a', '#0f766e', '#e2e8f0',
							[ self::el( 'el_preset_cats_d', 'categories_menu', [ 'label' => 'Browse Categories', 'menu_slug' => $menu ] ) ],
							[ $main_menu( 'd', 'left' ) ],
							[] ),
					] ],
					'tablet'  => [ 'rows' => [
						'top_bar'       => $dark_top( [], [ $text( 't', 'Free shipping on orders over $50' ) ], [], '#2dd4bf' ),
						'main_header'   => $white_main( 68, [ $burger( 't' ), $logo( 't', 130 ) ], [], [ $account( 't', 'icon' ), $wishlist( 't', 'icon' ), $cart( 't', 'icon' ) ], '#0f766e' ),
						// The wide search gets its own row under the
						// main header on smaller screens.
						'bottom_header' => self::row( true, 58, '#ffffff', '#0f172a', '#0f766e', '#e2e8f0', [], [ $search( 't', 'Search for products...' ) ], [] ),
					] ],
					'mobile'  => [ 'rows' => [
						'top_bar'       => $dark_top( [], [ $text( 'm', 'Free shipping on orders over $50' ) ], [], '#2dd4bf' ),
						'main_header'   => $white_main( 64, [ $burger( 'm' ), $logo( 'm', 120 ) ], [], [ $cart( 'm', 'icon' ) ], '#0f766e' ),
						'bottom_header' => self::row( true, 58, '#ffffff', '#0f172a', '#0f766e', '#e2e8f0', [], [ $search( 'm', 'Search for products...' ) ], [] ),
					] ],
				];
				break;

			case 'double_menu':
				$call = function ( $suffix, $display = 'icon' ) {
					return self::el( 'el_preset_call_' . $suffix, 'call_button', [
						'label'        => 'Call Us',
						'phone'        => '+1 (800) 555-0199',
						'button_style' => 'outline',
						'call_display' => $display,
					] );
				};
				$devices = [
					'desktop' => [ 'rows' => [
						'top_bar'       => self::row( true, 44, '#f8fafc', '#334155', '#2563eb', '#e2e8f0',
							[ self::el( 'el_preset_topmenu_d', 'main_menu', [ 'menu_slug' => $menu, 'hover_style' => 'none', 'menu_align' => 'left', 'menu_gap' => 'small' ] ) ],
							[],
							[ $socials( 'd' ) ] ),
						'main_header'   => $white_main( 84, [ $logo( 'd', 170 ) ], [], [
							$call( 'd', 'icon_number' ),
							self::el( 'el_preset_cta_d', 'cta_button', [ 'label' => 'Get Started', 'url' => '#contact', 'button_style' => 'solid' ] ),
						] ),
						'bottom_header' => self::row( true, 52, '#0f172a', '#f8fafc', '#38bdf8', '#1e293b', [], [ $main_menu( 'd' ) ], [] ),
					] ],
					'tablet'  => [ 'rows' => [
						'top_bar'       => $off( 44 ),
						'main_header'   => $white_main( 68, [ $burger( 't' ), $logo( 't', 140 ) ], [], [ $call( 't' ) ] ),
						'bottom_header' => $off(),
					] ],
					'mobile'  => [ 'rows' => [
						'top_bar'       => $off( 44 ),
						'main_header'   => $white_main( 64, [ $burger( 'm' ), $logo( 'm', 120 ) ], [], [ $call( 'm' ) ] ),
						'bottom_header' => $off(),
					] ],
				];
				break;

			case 'minimal':
				$devices = [
					'desktop' => [ 'rows' => [
						'top_bar'       => $off( 40 ),
						'main_header'   => $white_main( 72, [ $logo( 'd', 150 ) ], [], [ $main_menu( 'd', 'right' ) ], '#0f172a' ),
						'bottom_header' => $off(),
					] ],
					'tablet'  => [ 'rows' => [
						'top_bar'       => $off( 40 ),
						'main_header'   => $white_main( 66, [ $burger( 't' ), $logo( 't', 130 ) ], [], [], '#0f172a' ),
						'bottom_header' => $off(),
					] ],
					'mobile'  => [ 'rows' => [
						'top_bar'       => $off( 40 ),
						'main_header'   => $white_main( 62, [ $burger( 'm' ), $logo( 'm', 120 ) ], [], [], '#0f172a' ),
						'bottom_header' => $off(),
					] ],
				];
				break;

			case 'base':
			default:
				$devices = [
					'desktop' => [ 'rows' => [
						'top_bar'       => $dark_top( [ $text( 'd', 'Welcome to our website' ) ], [], [ $socials( 'd' ) ] ),
						'main_header'   => $white_main( 78, [ $logo( 'd', 155 ) ], [ $main_menu( 'd' ) ], [ $search( 'd' ), $account( 'd', 'icon' ), $cart( 'd' ) ] ),
						'bottom_header' => $off(),
					] ],
					'tablet'  => [ 'rows' => [
						'top_bar'       => $dark_top( [ $text( 't', 'Welcome to our website' ) ], [], [ $socials( 't' ) ] ),
						'main_header'   => $white_main( 68, [ $burger( 't' ), $logo( 't', 135 ) ], [], [ $account( 't', 'icon' ), $cart( 't', 'icon' ) ] ),
						'bottom_header' => $off(),
					] ],
					'mobile'  => [ 'rows' => [
						'top_bar'       => $off( 40 ),
						'main_header'   => $white_main( 64, [ $burger( 'm' ), $logo( 'm', 120 ) ], [], [ $cart( 'm', 'icon' ) ] ),
						'bottom_header' => $off(),
					] ],
				];
				break;
		}

		// Start from the normal new-header defaults so sticky and
		// general settings match every other header, then swap in
		// the preset device layouts.
		$config            = TopsyTap_Header_Builder_Admin::get_default_config();
		$config['devices'] = $devices;
		$config['rows']    = $devices['desktop']['rows'];

		return TopsyTap_Security::sanitize_builder_config( $config );
	}
}
