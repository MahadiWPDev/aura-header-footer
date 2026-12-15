<?php
/**
 * Ready made footer presets for the Footer screen (0.0.52).
 *
 * Each preset is a complete Elementor footer design built from
 * native Elementor sections, columns and widgets (heading, text,
 * image, social icons, WordPress menu widget, icon list, button),
 * so after applying one the owner edits everything in Elementor
 * exactly like a footer built by hand: text, menus, logo, colors.
 * Applying a preset always creates a brand new footer template
 * that is switched off; the live footer is never changed until the
 * owner presses "Make live" on the Footer screen.
 *
 * Mobile accordion: link and contact columns carry the
 * topsytap-footer-accordion class and their heading widget carries
 * topsytap-footer-accordion-title. On screens up to 767px the frontend
 * script turns each such column into a press-to-open accordion;
 * on desktop and tablet everything stays open and the headings
 * are plain headings. The brand/logo column never accordions.
 *
 * @package TopsyTap
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TopsyTap_Footer_Presets {

	/**
	 * Element id counter, reset for every built document so ids
	 * stay unique inside one footer.
	 *
	 * @var int
	 */
	private static $counter = 0;

	/**
	 * The three presets shown on the Footer screen, in order.
	 *
	 * @return array Keyed by preset key: name and description.
	 */
	public static function definitions() {
		return [
			'four_column' => [
				'name' => __( 'Four Column', 'topsytap' ),
				'desc' => __( 'Logo and about text with social icons, quick links menu, services menu and contact info, plus a copyright bar. On mobile the link and contact columns fold into a tap-to-open accordion.', 'topsytap' ),
			],
			'three_column' => [
				'name' => __( 'Three Column', 'topsytap' ),
				'desc' => __( 'Logo and text on one side, two menu columns on the other, with social icons, contact line and a copyright bar. Menu columns become an accordion on mobile only.', 'topsytap' ),
			],
			'centered' => [
				'name' => __( 'Centered Minimal', 'topsytap' ),
				'desc' => __( 'A light, centered footer: logo, short text, social icons, one menu row and copyright. The menu folds into an accordion on mobile only.', 'topsytap' ),
			],
		];
	}

	public static function exists( $key ) {
		$definitions = self::definitions();
		return isset( $definitions[ $key ] );
	}

	/**
	 * Small drawn preview of the preset layout for its card. Plain
	 * inline SVG shapes only, no external images.
	 *
	 * @param string $key Preset key.
	 * @return string SVG markup.
	 */
	public static function preview_svg( $key ) {
		$open  = '<svg viewBox="0 0 320 150" xmlns="http://www.w3.org/2000/svg" role="img" aria-hidden="true" focusable="false">';
		$close = '</svg>';

		switch ( $key ) {
			case 'three_column':
				// Royal blue: wide brand side, two menu columns.
				return $open
					. '<rect x="0" y="0" width="320" height="150" fill="#172554"/>'
					. '<rect x="18" y="20" width="62" height="18" rx="4" fill="#38bdf8"/>'
					. '<rect x="18" y="48" width="110" height="6" rx="3" fill="#bfdbfe" opacity="0.8"/><rect x="18" y="60" width="96" height="6" rx="3" fill="#bfdbfe" opacity="0.6"/><rect x="18" y="72" width="104" height="6" rx="3" fill="#bfdbfe" opacity="0.6"/>'
					. '<circle cx="28" cy="98" r="9" fill="#2563eb"/><circle cx="54" cy="98" r="9" fill="#2563eb"/><circle cx="80" cy="98" r="9" fill="#2563eb"/>'
					. '<rect x="160" y="20" width="44" height="8" rx="4" fill="#ffffff"/><rect x="160" y="40" width="52" height="6" rx="3" fill="#bfdbfe" opacity="0.75"/><rect x="160" y="54" width="46" height="6" rx="3" fill="#bfdbfe" opacity="0.6"/><rect x="160" y="68" width="50" height="6" rx="3" fill="#bfdbfe" opacity="0.6"/><rect x="160" y="82" width="42" height="6" rx="3" fill="#bfdbfe" opacity="0.6"/>'
					. '<rect x="238" y="20" width="44" height="8" rx="4" fill="#ffffff"/><rect x="238" y="40" width="52" height="6" rx="3" fill="#bfdbfe" opacity="0.75"/><rect x="238" y="54" width="46" height="6" rx="3" fill="#bfdbfe" opacity="0.6"/><rect x="238" y="68" width="50" height="6" rx="3" fill="#bfdbfe" opacity="0.6"/><rect x="238" y="82" width="42" height="6" rx="3" fill="#bfdbfe" opacity="0.6"/>'
					. '<rect x="0" y="122" width="320" height="1" fill="#1e40af"/>'
					. '<rect x="18" y="133" width="110" height="6" rx="3" fill="#93c5fd" opacity="0.8"/><rect x="238" y="133" width="64" height="6" rx="3" fill="#93c5fd" opacity="0.8"/>'
					. $close;

			case 'centered':
				// Light centered: logo, text, socials, menu row.
				return $open
					. '<rect x="0" y="0" width="320" height="150" fill="#f8fafc"/>'
					. '<rect x="129" y="18" width="62" height="18" rx="4" fill="#0f172a"/>'
					. '<rect x="95" y="46" width="130" height="6" rx="3" fill="#64748b" opacity="0.8"/><rect x="110" y="58" width="100" height="6" rx="3" fill="#94a3b8" opacity="0.7"/>'
					. '<circle cx="134" cy="84" r="10" fill="#2563eb"/><circle cx="160" cy="84" r="10" fill="#2563eb"/><circle cx="186" cy="84" r="10" fill="#2563eb"/>'
					. '<rect x="70" y="108" width="36" height="6" rx="3" fill="#334155"/><rect x="116" y="108" width="36" height="6" rx="3" fill="#334155"/><rect x="162" y="108" width="36" height="6" rx="3" fill="#334155"/><rect x="208" y="108" width="36" height="6" rx="3" fill="#334155"/>'
					. '<rect x="0" y="128" width="320" height="1" fill="#e2e8f0"/>'
					. '<rect x="105" y="137" width="110" height="6" rx="3" fill="#94a3b8"/>'
					. $close;

			case 'four_column':
			default:
				// Dark navy: brand, two menus, contact.
				return $open
					. '<rect x="0" y="0" width="320" height="150" fill="#0f172a"/>'
					. '<rect x="16" y="18" width="52" height="16" rx="4" fill="#38bdf8"/>'
					. '<rect x="16" y="44" width="58" height="6" rx="3" fill="#cbd5e1" opacity="0.8"/><rect x="16" y="56" width="50" height="6" rx="3" fill="#cbd5e1" opacity="0.6"/><rect x="16" y="68" width="54" height="6" rx="3" fill="#cbd5e1" opacity="0.6"/>'
					. '<circle cx="25" cy="94" r="8" fill="#1e293b"/><circle cx="47" cy="94" r="8" fill="#1e293b"/><circle cx="69" cy="94" r="8" fill="#1e293b"/>'
					. '<rect x="96" y="18" width="40" height="8" rx="4" fill="#ffffff"/><rect x="96" y="38" width="46" height="6" rx="3" fill="#cbd5e1" opacity="0.75"/><rect x="96" y="52" width="40" height="6" rx="3" fill="#cbd5e1" opacity="0.6"/><rect x="96" y="66" width="44" height="6" rx="3" fill="#cbd5e1" opacity="0.6"/><rect x="96" y="80" width="38" height="6" rx="3" fill="#cbd5e1" opacity="0.6"/>'
					. '<rect x="168" y="18" width="40" height="8" rx="4" fill="#ffffff"/><rect x="168" y="38" width="46" height="6" rx="3" fill="#cbd5e1" opacity="0.75"/><rect x="168" y="52" width="40" height="6" rx="3" fill="#cbd5e1" opacity="0.6"/><rect x="168" y="66" width="44" height="6" rx="3" fill="#cbd5e1" opacity="0.6"/><rect x="168" y="80" width="38" height="6" rx="3" fill="#cbd5e1" opacity="0.6"/>'
					. '<rect x="240" y="18" width="40" height="8" rx="4" fill="#ffffff"/><rect x="240" y="38" width="56" height="6" rx="3" fill="#cbd5e1" opacity="0.75"/><rect x="240" y="52" width="48" height="6" rx="3" fill="#cbd5e1" opacity="0.6"/><rect x="240" y="66" width="52" height="6" rx="3" fill="#cbd5e1" opacity="0.6"/>'
					. '<rect x="240" y="84" width="56" height="16" rx="8" fill="#2563eb"/>'
					. '<rect x="0" y="120" width="320" height="1" fill="#1e293b"/>'
					. '<rect x="16" y="132" width="110" height="6" rx="3" fill="#94a3b8"/><rect x="238" y="132" width="66" height="6" rx="3" fill="#94a3b8"/>'
					. $close;
		}
	}

	/**
	 * Create a new footer template from a preset.
	 *
	 * The new footer is published as a template but switched off
	 * (display status "disabled"), so the live footer, whatever it
	 * is, keeps showing until the owner makes the new one live.
	 * Repeated use of the same preset auto-numbers the title.
	 *
	 * @param string $key Preset key.
	 * @return int|WP_Error New template post id.
	 */
	public static function create( $key ) {
		if ( ! self::exists( $key ) ) {
			return new WP_Error( 'topsytap_unknown_footer_preset', __( 'Unknown footer template.', 'topsytap' ) );
		}

		$definitions = self::definitions();
		/* translators: %s: footer template name, for example Four Column. */
		$base_title  = sprintf( __( '%s Footer', 'topsytap' ), $definitions[ $key ]['name'] );
		$title       = $base_title;
		$existing    = get_posts( [
			'post_type'      => 'topsytap_template',
			'post_status'    => [ 'publish', 'private', 'draft' ],
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => '_topsytap_template_type', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => 'footer', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		] );
		$titles = [];
		foreach ( $existing as $existing_id ) {
			$titles[] = get_the_title( $existing_id );
		}
		$suffix = 2;
		while ( in_array( $title, $titles, true ) ) {
			$title = $base_title . ' ' . $suffix;
			$suffix++;
		}

		$post_id = wp_insert_post( [
			'post_type'   => 'topsytap_template',
			'post_title'  => $title,
			'post_status' => 'publish',
		], true );
		if ( is_wp_error( $post_id ) || ! $post_id ) {
			return is_wp_error( $post_id ) ? $post_id : new WP_Error( 'topsytap_footer_create_failed', __( 'Could not create the footer.', 'topsytap' ) );
		}

		update_post_meta( $post_id, '_topsytap_template_type', 'footer' );
		update_post_meta( $post_id, '_topsytap_display_status', 'disabled' );
		update_post_meta( $post_id, '_topsytap_footer_preset', $key );
		update_post_meta( $post_id, '_elementor_edit_mode', 'builder' );
		// Elementor stores the document as slashed JSON in postmeta;
		// update_post_meta unslashes once, so slash before saving
		// exactly like Elementor itself does.
		update_post_meta( $post_id, '_elementor_data', wp_slash( wp_json_encode( self::elementor_data( $key ) ) ) );

		return $post_id;
	}

	/**
	 * Unique element id inside one built document.
	 */
	private static function id() {
		self::$counter++;
		return 'ahff' . str_pad( (string) self::$counter, 4, '0', STR_PAD_LEFT );
	}

	private static function dimension( $top, $right, $bottom, $left ) {
		return [
			'unit'     => 'px',
			'top'      => (string) $top,
			'right'    => (string) $right,
			'bottom'   => (string) $bottom,
			'left'     => (string) $left,
			'isLinked' => false,
		];
	}

	private static function widget( $type, $settings ) {
		// Widget CSS classes live in the Advanced tab key.
		if ( isset( $settings['css_classes'] ) ) {
			$settings['_css_classes'] = $settings['css_classes'];
			unset( $settings['css_classes'] );
		}
		return [
			'id'         => self::id(),
			'elType'     => 'widget',
			'widgetType' => $type,
			'settings'   => $settings,
			'elements'   => [],
		];
	}

	private static function column( $size, $tablet, $classes, $widgets ) {
		return [
			'id'       => self::id(),
			'elType'   => 'column',
			'settings' => [
				'_column_size'          => $size,
				'_inline_size'          => $size,
				'_inline_size_tablet'   => $tablet,
				'_inline_size_mobile'   => 100,
				'css_classes'           => $classes,
				'space_between_widgets' => '14',
			],
			'elements' => $widgets,
		];
	}

	private static function section( $classes, $bg, $columns, $padding_top = 64, $padding_bottom = 48, $border_color = '' ) {
		$settings = [
			'layout'                => 'boxed',
			'gap'                   => 'wider',
			'background_background' => 'classic',
			'background_color'      => $bg,
			'padding'               => self::dimension( $padding_top, 24, $padding_bottom, 24 ),
			'padding_tablet'        => self::dimension( 48, 24, 40, 24 ),
			'padding_mobile'        => self::dimension( 40, 20, 32, 20 ),
			'css_classes'           => $classes,
		];
		if ( '' !== $border_color ) {
			$settings['border_border'] = 'solid';
			$settings['border_width']  = self::dimension( 1, 0, 0, 0 );
			$settings['border_color']  = $border_color;
		}
		return [
			'id'       => self::id(),
			'elType'   => 'section',
			'settings' => $settings,
			'elements' => $columns,
		];
	}

	private static function heading( $title, $color, $size = 17, $classes = '', $align = 'left' ) {
		return self::widget( 'heading', [
			'title'                       => $title,
			'header_size'                 => 'h4',
			'align'                       => $align,
			'title_color'                 => $color,
			'typography_typography'       => 'custom',
			'typography_font_size'        => [ 'unit' => 'px', 'size' => $size ],
			'typography_font_weight'      => '700',
			'typography_line_height'      => [ 'unit' => 'em', 'size' => 1.3 ],
			'css_classes'                 => $classes,
		] );
	}

	private static function accordion_heading( $title, $color, $align = 'left' ) {
		return self::heading( $title, $color, 17, 'topsytap-footer-accordion-title', $align );
	}

	private static function text( $html, $color, $size = 15, $align = 'left' ) {
		return self::widget( 'text-editor', [
			'editor'                  => $html,
			'align'                   => $align,
			'text_color'              => $color,
			'typography_typography'   => 'custom',
			'typography_font_size'    => [ 'unit' => 'px', 'size' => $size ],
			'typography_line_height'  => [ 'unit' => 'em', 'size' => 1.65 ],
		] );
	}

	/**
	 * Site logo: the Customizer logo image when the site has one,
	 * otherwise the site name as an editable heading, so the
	 * preset never shows a broken or foreign logo.
	 */
	private static function logo( $color, $align = 'left' ) {
		$logo_id = get_theme_mod( 'custom_logo' );
		if ( $logo_id ) {
			$url = wp_get_attachment_image_url( $logo_id, 'full' );
			if ( $url ) {
				return self::widget( 'image', [
					'image'       => [ 'url' => $url, 'id' => (int) $logo_id ],
					'image_size'  => 'full',
					'align'       => $align,
					'width'       => [ 'unit' => 'px', 'size' => 170 ],
					'css_classes' => 'topsytap-footer-logo',
				] );
			}
		}
		return self::widget( 'heading', [
			'title'                  => get_bloginfo( 'name' ),
			'header_size'            => 'h3',
			'align'                  => $align,
			'title_color'            => $color,
			'typography_typography'  => 'custom',
			'typography_font_size'   => [ 'unit' => 'px', 'size' => 26 ],
			'typography_font_weight' => '800',
			'css_classes'            => 'topsytap-footer-logo',
		] );
	}

	private static function socials( $bg, $fg, $align = 'left' ) {
		$networks = [
			[ 'fab fa-facebook-f', 'https://facebook.com' ],
			[ 'fab fa-instagram', 'https://instagram.com' ],
			[ 'fab fa-youtube', 'https://youtube.com' ],
			[ 'fab fa-linkedin-in', 'https://linkedin.com' ],
		];
		$items = [];
		foreach ( $networks as $network ) {
			$items[] = [
				'social_icon' => [ 'value' => $network[0], 'library' => 'fa-brands' ],
				'link'        => [ 'url' => $network[1], 'is_external' => 'on' ],
				'_id'         => self::id(),
			];
		}
		return self::widget( 'social-icons', [
			'social_icon_list'     => $items,
			'shape'                => 'circle',
			'align'                => $align,
			'icon_color'           => 'custom',
			'icon_primary_color'   => $bg,
			'icon_secondary_color' => $fg,
			'icon_size'            => [ 'unit' => 'px', 'size' => 16 ],
			'icon_padding'         => [ 'unit' => 'em', 'size' => 0.55 ],
			'icon_spacing'         => [ 'unit' => 'px', 'size' => 10 ],
			'css_classes'          => 'topsytap-footer-socials',
		] );
	}

	/**
	 * A real site menu through the WordPress menu widget, so the
	 * column follows Appearance > Menus. Without a menu to use,
	 * editable fallback links stand in.
	 *
	 * @param object|null $menu     Menu term or null.
	 * @param array       $fallback Fallback link labels.
	 * @param string      $color    Link text color for fallback list.
	 * @param string      $accent   Icon color for fallback list.
	 */
	private static function menu_or_links( $menu, $fallback, $color, $accent, $inline = false ) {
		if ( $menu ) {
			return self::widget( 'wp-widget-nav_menu', [
				'wp'          => [
					'title'    => '',
					'nav_menu' => (int) $menu->term_id,
				],
				'css_classes' => 'topsytap-footer-menu' . ( $inline ? ' topsytap-footer-menu--inline' : '' ),
			] );
		}
		$items = [];
		foreach ( $fallback as $label ) {
			$items[] = [
				'text' => $label,
				'selected_icon' => [ 'value' => 'fas fa-chevron-right', 'library' => 'fa-solid' ],
				'link' => [ 'url' => '#', 'is_external' => '' ],
				'_id'  => self::id(),
			];
		}
		return self::widget( 'icon-list', [
			'icon_list'   => $items,
			'icon_color'  => $accent,
			'text_color'  => $color,
			'icon_size'   => [ 'unit' => 'px', 'size' => 11 ],
			'space_between' => [ 'unit' => 'px', 'size' => 10 ],
			'css_classes' => 'topsytap-footer-links' . ( $inline ? ' topsytap-footer-links--inline' : '' ),
		] );
	}

	private static function contact_list( $color, $accent ) {
		$email = get_option( 'admin_email' );
		$items = [
			[
				'text' => __( 'Your address, City, Country', 'topsytap' ),
				'selected_icon' => [ 'value' => 'fas fa-map-marker-alt', 'library' => 'fa-solid' ],
				'link' => [ 'url' => '', 'is_external' => '' ],
				'_id'  => self::id(),
			],
			[
				'text' => '+1 (800) 555-0199',
				'selected_icon' => [ 'value' => 'fas fa-phone-alt', 'library' => 'fa-solid' ],
				'link' => [ 'url' => 'tel:+18005550199', 'is_external' => '' ],
				'_id'  => self::id(),
			],
			[
				'text' => $email,
				'selected_icon' => [ 'value' => 'fas fa-envelope', 'library' => 'fa-solid' ],
				'link' => [ 'url' => 'mailto:' . $email, 'is_external' => '' ],
				'_id'  => self::id(),
			],
			[
				'text' => __( 'Mon - Sat: 9:00 AM - 6:00 PM', 'topsytap' ),
				'selected_icon' => [ 'value' => 'fas fa-clock', 'library' => 'fa-solid' ],
				'link' => [ 'url' => '', 'is_external' => '' ],
				'_id'  => self::id(),
			],
		];
		return self::widget( 'icon-list', [
			'icon_list'     => $items,
			'icon_color'    => $accent,
			'text_color'    => $color,
			'icon_size'     => [ 'unit' => 'px', 'size' => 14 ],
			'space_between' => [ 'unit' => 'px', 'size' => 12 ],
			'css_classes'   => 'topsytap-footer-contact',
		] );
	}

	private static function button( $label, $bg ) {
		return self::widget( 'button', [
			'text'             => $label,
			'link'             => [ 'url' => '#contact', 'is_external' => '' ],
			'align'            => 'left',
			'background_color' => $bg,
			'button_text_color' => '#ffffff',
			'border_radius'    => self::dimension( 999, 999, 999, 999 ),
			'text_padding'     => self::dimension( 12, 26, 12, 26 ),
			'css_classes'      => 'topsytap-footer-cta',
		] );
	}

	private static function copyright_bar( $preset_class, $bg, $color, $border_color, $align_center = false ) {
		$year = date_i18n( 'Y' );
		$name = get_bloginfo( 'name' );
		$left = self::text(
			sprintf(
				/* translators: 1: year, 2: site name. */
				__( '&copy; %1$s %2$s. All rights reserved.', 'topsytap' ),
				$year,
				esc_html( $name )
			),
			$color,
			14,
			$align_center ? 'center' : 'left'
		);
		if ( $align_center ) {
			return self::section(
				'topsytap-footer-preset ' . $preset_class . ' topsytap-footer-bottom',
				$bg,
				[ self::column( 100, 100, 'topsytap-footer-col', [ $left ] ) ],
				10,
				10,
				$border_color
			);
		}
		$right = self::text(
			'<a href="#">' . esc_html__( 'Privacy Policy', 'topsytap' ) . '</a> &nbsp;·&nbsp; <a href="#">' . esc_html__( 'Terms of Service', 'topsytap' ) . '</a>',
			$color,
			14,
			'right'
		);
		return self::section(
			'topsytap-footer-preset ' . $preset_class . ' topsytap-footer-bottom',
			$bg,
			[
				self::column( 60, 60, 'topsytap-footer-col', [ $left ] ),
				self::column( 40, 40, 'topsytap-footer-col topsytap-footer-bottom-links', [ $right ] ),
			],
			10,
			10,
			$border_color
		);
	}

	/**
	 * Build the Elementor document for a preset.
	 *
	 * @param string $key Preset key.
	 * @return array Elementor element tree.
	 */
	public static function elementor_data( $key ) {
		self::$counter = 0;

		$menus  = wp_get_nav_menus();
		$menu_1 = ! empty( $menus[0] ) ? $menus[0] : null;
		$menu_2 = ! empty( $menus[1] ) ? $menus[1] : null;
		$about  = __( 'We help businesses grow with a fast, modern website and honest support. Edit this text in Elementor and make it yours.', 'topsytap' );

		switch ( $key ) {
			case 'three_column':
				$bg      = '#172554';
				$heading = '#ffffff';
				$text    = '#bfdbfe';
				$accent  = '#38bdf8';
				$main    = self::section(
					'topsytap-footer-preset topsytap-footer-preset--three topsytap-footer-main',
					$bg,
					[
						self::column( 40, 100, 'topsytap-footer-col topsytap-footer-brand', [
							self::logo( $heading ),
							self::text( esc_html( $about ), $text ),
							self::socials( '#2563eb', '#ffffff' ),
							self::contact_list( $text, $accent ),
						] ),
						self::column( 30, 50, 'topsytap-footer-col topsytap-footer-accordion', [
							self::accordion_heading( __( 'Quick Links', 'topsytap' ), $heading ),
							self::menu_or_links( $menu_1, [ __( 'Home', 'topsytap' ), __( 'About Us', 'topsytap' ), __( 'Services', 'topsytap' ), __( 'Blog', 'topsytap' ), __( 'Contact', 'topsytap' ) ], $text, $accent ),
						] ),
						self::column( 30, 50, 'topsytap-footer-col topsytap-footer-accordion', [
							self::accordion_heading( __( 'Our Services', 'topsytap' ), $heading ),
							self::menu_or_links( $menu_2, [ __( 'Web Design', 'topsytap' ), __( 'WooCommerce Store', 'topsytap' ), __( 'Speed Optimization', 'topsytap' ), __( 'Maintenance', 'topsytap' ), __( 'Support', 'topsytap' ) ], $text, $accent ),
						] ),
					]
				);
				return [ $main, self::copyright_bar( 'topsytap-footer-preset--three', $bg, '#93c5fd', '#1e40af' ) ];

			case 'centered':
				$bg      = '#f8fafc';
				$heading = '#0f172a';
				$text    = '#475569';
				$accent  = '#2563eb';
				$main    = self::section(
					'topsytap-footer-preset topsytap-footer-preset--centered topsytap-footer-main',
					$bg,
					[
						self::column( 100, 100, 'topsytap-footer-col topsytap-footer-brand topsytap-footer-brand--center', [
							self::logo( $heading, 'center' ),
							self::text( esc_html( $about ), $text, 15, 'center' ),
							self::socials( '#2563eb', '#ffffff', 'center' ),
						] ),
					],
					56,
					8
				);
				$links   = self::section(
					'topsytap-footer-preset topsytap-footer-preset--centered topsytap-footer-links-row',
					$bg,
					[
						self::column( 100, 100, 'topsytap-footer-col topsytap-footer-accordion', [
							self::accordion_heading( __( 'Quick Links', 'topsytap' ), $heading, 'center' ),
							self::menu_or_links( $menu_1, [ __( 'Home', 'topsytap' ), __( 'About Us', 'topsytap' ), __( 'Services', 'topsytap' ), __( 'Blog', 'topsytap' ), __( 'Contact', 'topsytap' ) ], $text, $accent, true ),
						] ),
					],
					8,
					40
				);
				return [ $main, $links, self::copyright_bar( 'topsytap-footer-preset--centered', $bg, '#64748b', '#e2e8f0', true ) ];

			case 'four_column':
			default:
				$bg      = '#0f172a';
				$heading = '#ffffff';
				$text    = '#cbd5e1';
				$accent  = '#38bdf8';
				$main    = self::section(
					'topsytap-footer-preset topsytap-footer-preset--four topsytap-footer-main',
					$bg,
					[
						self::column( 28, 50, 'topsytap-footer-col topsytap-footer-brand', [
							self::logo( $heading ),
							self::text( esc_html( $about ), $text ),
							self::socials( '#1e293b', '#ffffff' ),
						] ),
						self::column( 22, 50, 'topsytap-footer-col topsytap-footer-accordion', [
							self::accordion_heading( __( 'Quick Links', 'topsytap' ), $heading ),
							self::menu_or_links( $menu_1, [ __( 'Home', 'topsytap' ), __( 'About Us', 'topsytap' ), __( 'Services', 'topsytap' ), __( 'Blog', 'topsytap' ), __( 'Contact', 'topsytap' ) ], $text, $accent ),
						] ),
						self::column( 22, 50, 'topsytap-footer-col topsytap-footer-accordion', [
							self::accordion_heading( __( 'Our Services', 'topsytap' ), $heading ),
							self::menu_or_links( $menu_2, [ __( 'Web Design', 'topsytap' ), __( 'WooCommerce Store', 'topsytap' ), __( 'Speed Optimization', 'topsytap' ), __( 'Maintenance', 'topsytap' ), __( 'Support', 'topsytap' ) ], $text, $accent ),
						] ),
						self::column( 28, 50, 'topsytap-footer-col topsytap-footer-accordion', [
							self::accordion_heading( __( 'Contact Us', 'topsytap' ), $heading ),
							self::contact_list( $text, $accent ),
							self::button( __( 'Get a Quote', 'topsytap' ), '#2563eb' ),
						] ),
					]
				);
				return [ $main, self::copyright_bar( 'topsytap-footer-preset--four', $bg, '#94a3b8', '#1e293b' ) ];
		}
	}
}
