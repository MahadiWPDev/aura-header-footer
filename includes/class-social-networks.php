<?php
/**
 * Social network definitions for the Social Icons element (0.0.44).
 *
 * One ordered list of every network the element can show. The owner
 * enables or disables each network in the element settings; a
 * disabled network never reaches the page. At most four icons are
 * shown on the frontend: the first four enabled networks in list
 * order. Glyphs are simple original SVG paths drawn for this plugin.
 *
 * Settings shape per network: `{key}_url` plus `{key}_enabled`.
 * Headers saved before 0.0.44 have no `_enabled` keys at all; those
 * keep showing exactly what they showed before (the four original
 * networks with a URL, or all four homepages when every URL was
 * empty).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TopsyTap_Social_Networks {

	const MAX_SHOWN = 4;

	/** Networks that existed before 0.0.44, in display order. */
	const LEGACY = [ 'facebook', 'instagram', 'youtube', 'linkedin' ];

	/**
	 * Ordered network definitions.
	 *
	 * @return array key => [label, default_url, placeholder, svg]
	 */
	public static function networks() {
		static $networks = null;
		if ( null !== $networks ) {
			return $networks;
		}
		$fill = function ( $inner, $size = 15 ) {
			return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">' . $inner . '</svg>';
		};
		$line = function ( $inner, $size = 15 ) {
			return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $inner . '</svg>';
		};
		$phone_path = 'M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z';

		$networks = [
			'facebook'  => [ 'Facebook', 'https://facebook.com', 'https://facebook.com/yourpage', $fill( '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>', 17 ) ],
			'instagram' => [ 'Instagram', 'https://instagram.com', 'https://instagram.com/yourname', $line( '<rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>' ) ],
			'youtube'   => [ 'YouTube', 'https://youtube.com', 'https://youtube.com/@yourchannel', $fill( '<path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.5 12 3.5 12 3.5s-7.5 0-9.4.6A3 3 0 0 0 .5 6.2 31.2 31.2 0 0 0 0 12a31.2 31.2 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.6 9.4.6 9.4.6s7.5 0 9.4-.6a3 3 0 0 0 2.1-2.1A31.2 31.2 0 0 0 24 12a31.2 31.2 0 0 0-.5-5.8zM9.6 15.6V8.4l6.3 3.6-6.3 3.6z"/>' ) ],
			'linkedin'  => [ 'LinkedIn', 'https://linkedin.com', 'https://linkedin.com/in/yourname', $fill( '<path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6zM2 9h4v12H2z"/><circle cx="4" cy="4" r="2"/>' ) ],
			'x'         => [ 'X', 'https://x.com', 'https://x.com/yourname', $line( '<path d="M4 4l16 16M20 4L4 20"/>' ) ],
			'tiktok'    => [ 'TikTok', 'https://tiktok.com', 'https://tiktok.com/@yourname', $line( '<path d="M9 18V6l11-2v12"/><circle cx="6" cy="18" r="3"/><circle cx="17" cy="16" r="3"/>' ) ],
			'whatsapp'  => [ 'WhatsApp', 'https://wa.me', 'https://wa.me/8801XXXXXXXXX', $line( '<path d="M21 11.5a8.5 8.5 0 0 1-12.4 7.5L3 21l2-5.4A8.5 8.5 0 1 1 21 11.5z"/><path transform="translate(7.2 7.2) scale(0.4)" fill="currentColor" stroke="none" d="' . $phone_path . '"/>' ) ],
			'telegram'  => [ 'Telegram', 'https://telegram.org', 'https://t.me/yourname', $line( '<line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>' ) ],
			'pinterest' => [ 'Pinterest', 'https://pinterest.com', 'https://pinterest.com/yourname', $line( '<circle cx="12" cy="12" r="10"/><path d="M10.6 20.5l1.7-6.2"/><path d="M10.2 11.2c-.5 1.2.1 2.4 1.3 2.4 1.5 0 2.7-1.6 2.7-3.4a3.6 3.6 0 1 0-7.2.4c0 .9.4 1.6 1 2"/>' ) ],
			'threads'   => [ 'Threads', 'https://threads.net', 'https://threads.net/@yourname', $line( '<circle cx="12" cy="12" r="3.5"/><path d="M15.5 12v1.5a2.5 2.5 0 0 0 5 0V12a8.5 8.5 0 1 0-3.4 6.8"/>' ) ],
			'snapchat'  => [ 'Snapchat', 'https://snapchat.com', 'https://snapchat.com/add/yourname', $line( '<path d="M12 3a5 5 0 0 1 5 5c0 2 .5 3 1.5 4l-1.8.6c.3 1 .8 1.7 1.8 2.4-1.8.8-3.5-.2-6.5-.2s-4.7 1-6.5.2c1-.7 1.5-1.4 1.8-2.4L5.5 12C6.5 11 7 10 7 8a5 5 0 0 1 5-5z"/>' ) ],
			'reddit'    => [ 'Reddit', 'https://reddit.com', 'https://reddit.com/u/yourname', $line( '<ellipse cx="12" cy="14.5" rx="8" ry="5.8"/><path d="M12 8.7l1.6-4.4 4.2 1"/><circle cx="18.6" cy="5.2" r="1.3"/><circle cx="9" cy="13.8" r="0.6" fill="currentColor"/><circle cx="15" cy="13.8" r="0.6" fill="currentColor"/><path d="M9.2 16.8a4.6 4.6 0 0 0 5.6 0"/>' ) ],
			'twitch'    => [ 'Twitch', 'https://twitch.tv', 'https://twitch.tv/yourname', $line( '<path d="M4 3h16v11l-4 4h-5l-3 3H5v-3H4z"/><line x1="10" y1="8" x2="10" y2="13"/><line x1="15" y1="8" x2="15" y2="13"/>' ) ],
			'discord'   => [ 'Discord', 'https://discord.com', 'https://discord.gg/yourinvite', $line( '<rect x="4" y="6" width="16" height="12" rx="4"/><circle cx="9" cy="12" r="0.7" fill="currentColor"/><circle cx="15" cy="12" r="0.7" fill="currentColor"/><path d="M7 21l1.5-3M17 21l-1.5-3"/>' ) ],
			'github'    => [ 'GitHub', 'https://github.com', 'https://github.com/yourname', $line( '<path d="M9 19c-5 1.5-5-2.5-7-3m14 6v-3.87a3.37 3.37 0 0 0-.94-2.61c3.14-.35 6.44-1.54 6.44-7A5.44 5.44 0 0 0 20 4.77 5.07 5.07 0 0 0 19.91 1S18.73.65 16 2.48a13.38 13.38 0 0 0-7 0C6.27.65 5.09 1 5.09 1A5.07 5.07 0 0 0 5 4.77a5.44 5.44 0 0 0-1.5 3.78c0 5.42 3.3 6.61 6.44 7A3.37 3.37 0 0 0 9 18.13V22"/>' ) ],
			'dribbble'  => [ 'Dribbble', 'https://dribbble.com', 'https://dribbble.com/yourname', $line( '<circle cx="12" cy="12" r="10"/><path d="M8.56 2.75c4.37 6 6 9.42 8 17.72m2.54-15.38c-3.72 4.35-8.94 5.66-16.88 5.85m19.5 1.9c-3.5-.93-6.62-.82-8.94 0-2.58.92-5.01 2.86-7.44 6.32"/>' ) ],
			'behance'   => [ 'Behance', 'https://behance.net', 'https://behance.net/yourname', $line( '<path d="M3 6h4a2.5 2.5 0 0 1 0 5H3zM3 11h4.5a3 3 0 0 1 0 6H3z"/><path d="M13.5 6.5H20"/><path d="M12.5 14.5a3.8 3.8 0 1 1 7.4-1.3h-7.4"/>' ) ],
			'spotify'   => [ 'Spotify', 'https://spotify.com', 'https://open.spotify.com/artist/yourid', $line( '<circle cx="12" cy="12" r="10"/><path d="M8 10c2.7-.8 5.5-.6 8 .7"/><path d="M8.5 13c2.2-.6 4.4-.4 6.4.6"/><path d="M9 15.8c1.7-.5 3.4-.3 5 .5"/>' ) ],
			'vimeo'     => [ 'Vimeo', 'https://vimeo.com', 'https://vimeo.com/yourname', $fill( '<path d="M2 6c2 6 5 11 8 13 5-3 10-9 12-14-3 1-5 1-7 0-1 3-2 5-4 7C9.5 10 8 8 7 5 5.5 6 3.8 6.3 2 6z"/>' ) ],
			'email'     => [ 'Email', '', 'you@example.com', $line( '<rect x="2" y="4" width="20" height="16" rx="2"/><polyline points="22,6 12,13 2,6"/>' ) ],
			'phone'     => [ 'Phone', '', '+8801XXXXXXXXX', $line( '<path d="' . $phone_path . '"/>' ) ],
			'website'   => [ 'Website', '', 'https://yourwebsite.com', $line( '<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>' ) ],
		];
		return $networks;
	}

	public static function keys() {
		return array_keys( self::networks() );
	}

	/**
	 * Normalize a stored value into a link href for a network.
	 * Email and phone accept a bare address/number as well as a
	 * ready mailto:/tel: link.
	 */
	public static function href( $key, $value ) {
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';
		if ( '' === $value ) {
			return '';
		}
		if ( 'email' === $key && false === strpos( $value, ':' ) ) {
			return 'mailto:' . sanitize_email( $value );
		}
		if ( 'phone' === $key && false === strpos( $value, ':' ) ) {
			return 'tel:' . preg_replace( '/[^0-9+]/', '', $value );
		}
		return $value;
	}

	/**
	 * Sanitize one network value for storage. Bare email addresses
	 * and phone numbers are kept as typed; everything else goes
	 * through esc_url_raw.
	 */
	public static function sanitize_value( $key, $value ) {
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';
		if ( '' === $value ) {
			return '';
		}
		if ( 'email' === $key && false === strpos( $value, ':' ) ) {
			return sanitize_email( $value );
		}
		if ( 'phone' === $key && false === strpos( $value, ':' ) ) {
			return preg_replace( '/[^0-9+\-\s\(\)]/', '', $value );
		}
		return esc_url_raw( $value );
	}

	/**
	 * The icons to render for one socials element: enabled networks
	 * in list order, at most MAX_SHOWN. Each item is
	 * [key, label, href, svg]. Disabled networks are absent, so
	 * they never reach the page.
	 */
	public static function resolve( $settings ) {
		$settings  = is_array( $settings ) ? $settings : [];
		$has_flags = false;
		foreach ( self::keys() as $key ) {
			if ( array_key_exists( $key . '_enabled', $settings ) ) {
				$has_flags = true;
				break;
			}
		}
		$legacy_all_empty = true;
		foreach ( self::LEGACY as $key ) {
			if ( is_scalar( $settings[ $key . '_url' ] ?? null ) && '' !== trim( (string) $settings[ $key . '_url' ] ) ) {
				$legacy_all_empty = false;
				break;
			}
		}

		$out = [];
		foreach ( self::networks() as $key => $def ) {
			list( $label, $default_url, $placeholder, $svg ) = $def;
			$url = is_scalar( $settings[ $key . '_url' ] ?? null ) ? trim( (string) $settings[ $key . '_url' ] ) : '';
			if ( $has_flags ) {
				$enabled = ! empty( $settings[ $key . '_enabled' ] );
			} else {
				// Pre-0.0.44 element: a legacy network with a URL
				// shows, a cleared one stays hidden, and an element
				// with every URL empty shows all four homepages.
				$enabled = in_array( $key, self::LEGACY, true ) && ( '' !== $url || $legacy_all_empty );
			}
			if ( ! $enabled ) {
				continue;
			}
			if ( '' === $url ) {
				$url = $default_url;
			}
			$href = self::href( $key, $url );
			if ( '' === $href || 'mailto:' === $href || 'tel:' === $href ) {
				continue;
			}
			$out[] = [ $key, $label, $href, $svg ];
			if ( count( $out ) >= self::MAX_SHOWN ) {
				break;
			}
		}
		return $out;
	}
}
