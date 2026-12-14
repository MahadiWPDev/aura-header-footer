<?php
/**
 * XSS-Safe Custom CSS Studio & Dynamic Auto AI Design Prompt Generator.
 *
 * The header prompt is generated from the actual saved builder layout and
 * embeds the real dynamic CSS the plugin generates for that layout, so an
 * AI assistant edits true code instead of guessing class names. The same
 * page carries a separate footer CSS editor and footer AI prompt.
 *
 * @package AuraHF
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AuraHF_AI_Prompt {

	public function __construct() {
		add_action( 'admin_menu', [ $this, 'register_submenu' ], 15 );
		add_action( 'wp_head', [ $this, 'output_custom_css' ], 999 );
	}

	public function register_submenu() {
		add_submenu_page(
			'aura-hf',
			__( 'Custom CSS & AI Prompt', 'aura-hf' ),
			__( 'Custom CSS & AI Prompt', 'aura-hf' ),
			'manage_options',
			'ahf-custom-css',
			[ $this, 'render_settings_page' ]
		);
	}

	/**
	 * Human readable element names for the structure summary.
	 *
	 * @return array
	 */
	private function element_names() {
		return [
			'logo'            => 'Logo',
			'main_menu'       => 'Main Menu (with mega menu)',
			'categories_menu' => 'Categories Dropdown',
			'call_button'     => 'Smart Call Button',
			'search'          => 'Search Bar',
			'socials'         => 'Social Icons',
			'cta_button'      => 'CTA Button',
			'mobile_burger'   => 'Mobile Hamburger',
			'elementor_block' => 'Elementor Template Block',
			'spacer'          => 'Spacer',
			'divider'         => 'Divider',
			'cart'            => 'WooCommerce Cart',
			'wishlist'        => 'Wishlist Link',
			'compare'         => 'Compare Link',
			'account'         => 'My Account Link',
			'text'            => 'Custom Text',
		];
	}

	/**
	 * Describe the actual saved layout: rows, zones and placed elements.
	 *
	 * @param array $config Builder configuration.
	 * @return string
	 */
	private function describe_layout_structure( $config ) {
		$names     = $this->element_names();
		$row_names = [
			'top_bar'       => 'Top Bar',
			'main_header'   => 'Main Header',
			'bottom_header' => 'Bottom Header',
		];

		$lines   = [];
		$lines[] = '- Builder mode: ' . ( $config['mode'] ?? 'visual' );
		$lines[] = '- Sticky main header is designed per device (desktop, tablet and mobile each have their own sticky settings under devices.{device}.sticky; the top level sticky key mirrors desktop). Per-device sticky lines follow with each device layout.';

		$device_names = [
			'desktop' => 'Desktop (1025px and above)',
			'tablet'  => 'Tablet (768px to 1024px)',
			'mobile'  => 'Mobile (767px and below)',
		];
		foreach ( $device_names as $device => $device_label ) {
			$lines[] = '- Device layout: ' . $device_label . ' (wrapper class .ahf-device-' . $device . ')';
			$device_sticky = AuraHF_Security::sanitize_sticky_settings(
				$config['devices'][ $device ]['sticky'] ?? null,
				is_array( $config['sticky'] ?? null ) ? $config['sticky'] : []
			);
			$lines[] = '  - Sticky on this device: ' . ( ! empty( $device_sticky['enabled'] ) ? 'enabled' : 'disabled' )
				. ', background ' . $device_sticky['bg_color']
				. ', text ' . ( '' !== $device_sticky['text_color'] ? $device_sticky['text_color'] : 'Automatic (row text color)' )
				. ', animation ' . $device_sticky['animation'] . ' (' . $device_sticky['animation_speed'] . ')'
				. ', height ' . ( 'custom' === $device_sticky['height_mode'] ? $device_sticky['height'] . 'px custom' : 'same as header' )
				. ', blur ' . ( ! empty( $device_sticky['blur'] ) ? 'on' : 'off' )
				. ', shadow ' . $device_sticky['shadow']
				. '. CSS variables: --ahf-sticky-' . $device . '-bg, --ahf-sticky-' . $device . '-height, --ahf-sticky-' . $device . '-duration'
				. ( '' !== $device_sticky['text_color'] ? ', --ahf-sticky-' . $device . '-text' : '' )
				. '; the generic --ahf-sticky-bg/-height/-duration variables resolve to the current device.';
			foreach ( $row_names as $row_key => $row_label ) {
				$row = $config['devices'][ $device ]['rows'][ $row_key ] ?? null;
				if ( empty( $row ) || empty( $row['enabled'] ) ) {
					$lines[] = '  - Row "' . $row_label . '": disabled on this device';
					continue;
				}

				$lines[] = '  - Row "' . $row_label . '": height ' . absint( $row['height'] ?? 70 ) . 'px, background ' . ( $row['bg_color'] ?? '#ffffff' ) . ', text ' . ( $row['text_color'] ?? '#0f172a' ) . ', accent ' . ( $row['accent_color'] ?? '#2563eb' );

				foreach ( [ 'left', 'center', 'right' ] as $zone ) {
					$items = $row['layout'][ $zone ] ?? [];
					if ( empty( $items ) || ! is_array( $items ) ) {
						continue;
					}
					$placed = [];
					foreach ( $items as $item ) {
						$type     = $item['type'] ?? '';
						$placed[] = ( $names[ $type ] ?? $type ) . ' (instance class .ahf-el-' . sanitize_key( $item['id'] ?? '' ) . ')';
					}
					$lines[] = '    - ' . ucfirst( $zone ) . ' zone: ' . implode( ', ', $placed );
				}
			}
		}

		return implode( "\n", $lines );
	}

	private function build_dynamic_ai_prompt( $current_css ) {
		$config     = AuraHF_Header_Builder_Admin::get_config();
		$structure  = $this->describe_layout_structure( $config );
		$dynamic_css = AuraHF_Dynamic_CSS::generate( $config );

		return "You are a senior WordPress & CSS UI architect. Customize the styling of my AuraHF header using ONLY clean, modern, responsive CSS. Never rename or remove the classes listed below, and never break the flexbox alignment or the mobile drawer behavior.\n\n"
			. "### How This Header Is Structured (my actual saved layout):\n"
			. $structure . "\n\n"
			. "### Fixed CSS Class Architecture (Do Not Alter Class Names):\n"
			. "- Outer Site Header Wrapper: `.ahf-site-header`\n"
			. "- Sticky Header Active State: `.ahf-site-header.is-stuck`\n"
			. "- Header Rows: `.ahf-top-bar`, `.ahf-main-header`, `.ahf-bottom-header` (each also `.ahf-header-row`)\n"
			. "- Row Inner Container: `.ahf-header-row .ahf-container`\n"
			. "- Zone Containers: `.ahf-zone-left`, `.ahf-zone-center`, `.ahf-zone-right`\n"
			. "- Every element also carries a unique instance class `.ahf-el-{id}` (listed in the structure above). Use instance classes when a change must affect only one element.\n"
			. "- Brand Logo: `.ahf-brand-logo`, logo image `.ahf-brand-logo img`, text fallback `.ahf-site-title-text`\n"
			. "- Primary Menu List: `.ahf-nav-menu`\n"
			. "- Top-Level Menu Links: `.ahf-nav-menu > li > .ahf-link-row > a`\n"
			. "- Mega Menu Dropdown Panel: `.ahf-mega-menu-panel` (Built-in columns mode adds `.ahf-mega-panel-columns`, columns `.ahf-mega-column`, headings `.ahf-mega-column-heading`, links `.ahf-mega-column-link`, featured image `.ahf-mega-featured`; full width adds `.ahf-mega-panel-full`)\n"
			. "- Categories Menu: `.ahf-categories-menu`, trigger `.ahf-categories-trigger`, panel `.ahf-categories-dropdown`\n"
			. "- Smart Call Button: `.ahf-call-btn`, phone text `.ahf-call-text`, icon `.ahf-call-icon`. Display is the owner choice per device layout: `.ahf-call-icon-only` is the round icon button, `.ahf-call-with-number` shows icon plus number (unset defaults to number on desktop, icon only on tablet/mobile)\n"
			. "- Search Form: `.ahf-search-form`, input `.ahf-search-input`\n"
			. "- Social Icons Bar: `.ahf-social-bar`, links `.ahf-social-link` plus a per-network class `.ahf-social-{network}` (facebook, instagram, youtube, linkedin, x, tiktok, whatsapp, telegram, pinterest, threads, snapchat, reddit, twitch, discord, github, dribbble, behance, spotify, vimeo, email, phone, website). The owner enables each network in the element settings and at most four icons are shown, the first four enabled in that order\n"
			. "- CTA Button: `.ahf-cta-btn`\n"
			. "- Spacer: `.ahf-spacer` (fixed pixel width set by the dynamic CSS below)\n"
			. "- Divider: `.ahf-divider` (vertical line, height and color set by the dynamic CSS below)\n"
			. "- Icon Links (shared): `.ahf-icon-link`, icon `.ahf-icon-link-icon`, label `.ahf-icon-link-label`\n"
			. "- WooCommerce Cart Link: `.ahf-cart-link`, live count badge `.ahf-cart-count`, subtotal `.ahf-cart-subtotal`\n"
			. "- Wishlist Link: `.ahf-wishlist-link`, count `.ahf-wishlist-count`\n"
			. "- Compare Link: `.ahf-compare-link`, count `.ahf-compare-count`\n"
			. "- My Account Link: `.ahf-account-link`\n"
			. "- Custom Text Element: `.ahf-text-element`\n"
			. "- Mobile Hamburger Button: `.ahf-mobile-toggle`, optional label `.ahf-toggle-label`\n"
			. "- Every widget also carries owner settings for typography (weight, letter spacing, transform), hover effect, entrance animation, shadow and transition speed, emitted in the dynamic CSS below scoped to its instance class; keep those rules when editing. Logo variants: `.ahf-logo-img-main`, `.ahf-logo-img-sticky` (shown while stuck), `.ahf-logo-img-transparent` (shown over the hero). CTA icon `.ahf-cta-icon`, text link `.ahf-text-link`.\n"
			. "- Mobile Off-Canvas Drawer: `.ahf-mobile-drawer`\n\n"
			. "### Responsive Breakpoints:\n"
			. "- Desktop, tablet and mobile each have their own separate layout and settings. All three are in the page, wrapped in `.ahf-device-desktop`, `.ahf-device-tablet` and `.ahf-device-mobile`, and CSS shows exactly one per breakpoint: desktop at 1025px and above, tablet between 768px and 1024px, mobile at 767px and below. Scope a rule with the device wrapper class when it must affect only one device, because the same instance class can exist in all three.\n"
			. "- At or below 1024px (`@media (max-width: 1024px)`) the mobile hamburger (`.ahf-mobile-toggle`) appears. The smart call button follows its per-device Display setting, it no longer auto-shrinks.\n\n"
			. "### The Actual CSS This Plugin Generates For My Current Header (edit this real code, do not invent selectors):\n"
			. "```css\n" . ( '' !== trim( $dynamic_css ) ? $dynamic_css : '/* No per-element dynamic CSS is generated for the current layout. */' ) . "\n```\n\n"
			. "### My Current Custom CSS (already active on the site):\n"
			. "```css\n" . ( ! empty( $current_css ) ? $current_css : '/* No custom CSS applied yet */' ) . "\n```\n\n"
			. "### My Design Request:\n"
			. "[Describe your target design, color palette, hover effects, or the reference website here. Return ONLY the complete modified CSS, ready to paste into the Custom CSS box.]";
	}

	/**
	 * Find the active entire-site footer template, if one exists.
	 *
	 * @return array|null Array with id and title, or null.
	 */
	private function get_active_footer_template() {
		$query = new WP_Query( [
			'post_type'      => 'ahf_template',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => [
				'relation' => 'AND',
				[
					'key'   => '_ahf_template_type',
					'value' => 'footer',
				],
				[
					'key'   => '_ahf_display_status',
					'value' => 'entire_site',
				],
			],
		] );

		if ( empty( $query->posts ) ) {
			return null;
		}

		$id = absint( $query->posts[0] );
		return [
			'id'    => $id,
			'title' => get_the_title( $id ),
		];
	}

	private function build_footer_ai_prompt( $current_footer_css ) {
		$template = $this->get_active_footer_template();

		if ( $template ) {
			$template_line = '- Active footer template: "' . $template['title'] . '" (Elementor template ID ' . $template['id'] . '), displayed on the entire site.';
		} else {
			$template_line = '- No active entire-site footer template right now. The site theme footer is used until an AuraHF footer template is published with display rule "Entire Site".';
		}

		return "You are a senior WordPress & CSS UI architect. Customize the styling of my AuraHF footer using ONLY clean, modern, responsive CSS. Never rename or remove the classes listed below.\n\n"
			. "### How This Footer Is Structured:\n"
			. "- The footer is printed inside a wrapper element: `<footer id=\"ahf-site-footer\" class=\"ahf-site-footer ahf-main-footer\">`.\n"
			. $template_line . "\n"
			. "- The content inside the wrapper is a full Elementor template. It is designed in the Elementor editor with containers and columns, exactly like a normal Elementor section: the user arranges containers, sets how many columns each container holds, and places widgets inside. Elementor generates its own element classes inside the template; the stable AuraHF selectors you may rely on are the wrapper classes above.\n"
			. "- Footer custom CSS (the box next to this prompt) is printed in wp_head after the header custom CSS, inside a style tag marked `ahf-footer-custom-css`, so footer rules can build on header rules.\n\n"
			. "### Fixed CSS Class Architecture (Do Not Alter Class Names):\n"
			. "- Footer Wrapper: `#ahf-site-footer`, `.ahf-site-footer`, `.ahf-main-footer`\n"
			. "- Anything inside the wrapper belongs to the active Elementor template; target it as `#ahf-site-footer .your-selector` to raise specificity safely.\n"
			. "- Ready made footer templates (Four Column, Three Column, Centered Minimal) add stable classes you may style: `.ahf-footer-preset` with `.ahf-footer-preset--four`, `.ahf-footer-preset--three` or `.ahf-footer-preset--centered`, plus `.ahf-footer-main`, `.ahf-footer-bottom`, `.ahf-footer-col`, `.ahf-footer-brand`, `.ahf-footer-logo`, `.ahf-footer-socials`, `.ahf-footer-menu`, `.ahf-footer-contact` and `.ahf-footer-cta`. Preset link colors come from the CSS variables `--ahf-footer-link`, `--ahf-footer-link-hover`, `--ahf-footer-border` and `--ahf-footer-toggle` set on `.ahf-footer-preset`.\n"
			. "- Preset menu and contact columns carry `.ahf-footer-accordion` with an `.ahf-footer-accordion-title` heading. At or below 767px only, AuraHF turns each such column into a tap-to-open accordion (`.ahf-footer-accordion-toggle`, `.ahf-footer-accordion-panel`); on desktop and tablet every column stays open and headings are plain headings. Never hide accordion content with your own CSS above 767px.\n\n"
			. "### Responsive Breakpoints:\n"
			. "- Desktop layout applies above 1024px.\n"
			. "- Mobile layout applies at or below 1024px: `@media (max-width: 1024px)`.\n"
			. "- Small mobile adjustments may use `@media (max-width: 767px)`.\n\n"
			. "### My Current Footer Custom CSS (already active on the site):\n"
			. "```css\n" . ( ! empty( $current_footer_css ) ? $current_footer_css : '/* No footer custom CSS applied yet */' ) . "\n```\n\n"
			. "### My Design Request:\n"
			. "[Describe your target footer design, colors, spacing, or the reference website here. Return ONLY the complete CSS, ready to paste into the Footer Custom CSS box.]";
	}

	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Custom CSS gate (0.0.48): saving CSS requires the edit_css
		// capability, the same one core requires for Customizer CSS.
		// Single site administrators have it; multisite site admins
		// do not, so they cannot store sitewide CSS.
		$saved_header_notice = false;
		if ( isset( $_POST['ahf_save_css_submit'] ) && AuraHF_Security::verify_request( 'ahf_css_nonce', 'ahf_save_custom_css', 'edit_css' ) ) {
			$raw_css       = isset( $_POST['ahf_custom_css'] ) ? wp_unslash( $_POST['ahf_custom_css'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$sanitized_css = AuraHF_Security::sanitize_css( $raw_css );
			update_option( 'ahf_global_custom_css', $sanitized_css );
			$saved_header_notice = true;
		}

		$saved_footer_notice = false;
		if ( isset( $_POST['ahf_save_footer_css_submit'] ) && AuraHF_Security::verify_request( 'ahf_footer_css_nonce', 'ahf_save_footer_custom_css', 'edit_css' ) ) {
			$raw_footer_css       = isset( $_POST['ahf_footer_custom_css'] ) ? wp_unslash( $_POST['ahf_footer_custom_css'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$sanitized_footer_css = AuraHF_Security::sanitize_css( $raw_footer_css );
			update_option( 'ahf_footer_custom_css', $sanitized_footer_css );
			$saved_footer_notice = true;
		}

		$current_css        = get_option( 'ahf_global_custom_css', '' );
		$current_footer_css = get_option( 'ahf_footer_custom_css', '' );
		$ai_prompt          = $this->build_dynamic_ai_prompt( $current_css );
		$footer_ai_prompt   = $this->build_footer_ai_prompt( $current_footer_css );

		$editor_style = 'width:100%; font-family:ui-monospace, SFMono-Regular, Menlo, monospace; font-size:13px; line-height:1.55; background:#0f172a; color:#e2e8f0; padding:14px; border-radius:6px; border:1px solid #334155;';
		$prompt_style = 'width:100%; font-family:ui-monospace, SFMono-Regular, Menlo, monospace; font-size:12px; line-height:1.5; background:#f8fafc; color:#1e293b; padding:14px; border-radius:6px; border:1px solid #cbd5e1;';
		$card_style   = 'background:#fff; padding:22px; border:1px solid #cbd5e1; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,0.05);';
		?>
		<div class="wrap">
			<img src="<?php echo esc_url( AHF_URL . 'assets/images/aurahf-lockup.svg' ); ?>" alt="AuraHF" style="height:64px;width:auto;display:block;margin:14px 0 6px;">
			<h1><?php esc_html_e( 'AuraHF — Custom CSS Studio & Auto AI Design Prompt', 'aura-hf' ); ?></h1>

			<?php if ( $saved_header_notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Header custom CSS sanitized and saved successfully.', 'aura-hf' ); ?></p></div>
			<?php endif; ?>
			<?php if ( $saved_footer_notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Footer custom CSS sanitized and saved successfully.', 'aura-hf' ); ?></p></div>
			<?php endif; ?>

			<h2 style="margin-top:24px;"><?php esc_html_e( 'Header', 'aura-hf' ); ?></h2>
			<div style="display:grid; grid-template-columns: 1fr 1fr; gap:24px; margin-top:12px;">
				<div style="<?php echo esc_attr( $card_style ); ?>">
					<h3 style="margin-top:0;"><?php esc_html_e( '1. Header Custom CSS Editor (XSS-Protected)', 'aura-hf' ); ?></h3>
					<p style="color:#475569;"><?php esc_html_e( 'Paste the CSS generated by your AI assistant below. All HTML tags and unsafe expressions are automatically stripped before saving.', 'aura-hf' ); ?></p>
					<form method="post">
						<?php wp_nonce_field( 'ahf_save_custom_css', 'ahf_css_nonce' ); ?>
						<textarea name="ahf_custom_css" rows="20" style="<?php echo esc_attr( $editor_style ); ?>" placeholder=".ahf-main-header { box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08); }"><?php echo esc_textarea( $current_css ); ?></textarea>
						<p style="margin-bottom:0;">
							<button type="submit" name="ahf_save_css_submit" class="button button-primary button-large"><?php esc_html_e( 'Save Header Custom CSS', 'aura-hf' ); ?></button>
						</p>
					</form>
				</div>

				<div style="<?php echo esc_attr( $card_style ); ?>">
					<h3 style="margin-top:0;"><?php esc_html_e( '2. Auto-Generated AI Prompt (Header)', 'aura-hf' ); ?></h3>
					<p style="color:#475569;"><?php esc_html_e( 'Copy this prompt into your AI assistant. It contains your actual header structure, the fixed class map, the breakpoints, and the real CSS the plugin generates for your current header.', 'aura-hf' ); ?></p>
					<textarea id="ahf-ai-prompt-box" rows="20" readonly style="<?php echo esc_attr( $prompt_style ); ?>"><?php echo esc_textarea( $ai_prompt ); ?></textarea>
					<p style="margin-bottom:0;">
						<button type="button" class="button button-secondary button-large ahf-copy-btn" data-target="ahf-ai-prompt-box" data-status="ahf-copy-status"><?php esc_html_e( 'Copy Header AI Prompt', 'aura-hf' ); ?></button>
						<span id="ahf-copy-status" style="margin-left:12px; color:#16a34a; font-weight:600;"></span>
					</p>
				</div>
			</div>

			<h2 style="margin-top:32px;"><?php esc_html_e( 'Footer', 'aura-hf' ); ?></h2>
			<div style="display:grid; grid-template-columns: 1fr 1fr; gap:24px; margin-top:12px;">
				<div style="<?php echo esc_attr( $card_style ); ?>">
					<h3 style="margin-top:0;"><?php esc_html_e( '3. Footer Custom CSS Editor (XSS-Protected)', 'aura-hf' ); ?></h3>
					<p style="color:#475569;"><?php esc_html_e( 'CSS for the footer only. It is printed on the site after the header custom CSS, inside a style tag marked ahf-footer-custom-css.', 'aura-hf' ); ?></p>
					<form method="post">
						<?php wp_nonce_field( 'ahf_save_footer_custom_css', 'ahf_footer_css_nonce' ); ?>
						<textarea name="ahf_footer_custom_css" rows="16" style="<?php echo esc_attr( $editor_style ); ?>" placeholder=".ahf-site-footer { letter-spacing: 0.01em; }"><?php echo esc_textarea( $current_footer_css ); ?></textarea>
						<p style="margin-bottom:0;">
							<button type="submit" name="ahf_save_footer_css_submit" class="button button-primary button-large"><?php esc_html_e( 'Save Footer Custom CSS', 'aura-hf' ); ?></button>
						</p>
					</form>
				</div>

				<div style="<?php echo esc_attr( $card_style ); ?>">
					<h3 style="margin-top:0;"><?php esc_html_e( '4. Auto-Generated AI Prompt (Footer)', 'aura-hf' ); ?></h3>
					<p style="color:#475569;"><?php esc_html_e( 'Copy this prompt into your AI assistant to restyle the footer. It explains the footer wrapper and how the Elementor footer template inside it is built.', 'aura-hf' ); ?></p>
					<textarea id="ahf-footer-ai-prompt-box" rows="16" readonly style="<?php echo esc_attr( $prompt_style ); ?>"><?php echo esc_textarea( $footer_ai_prompt ); ?></textarea>
					<p style="margin-bottom:0;">
						<button type="button" class="button button-secondary button-large ahf-copy-btn" data-target="ahf-footer-ai-prompt-box" data-status="ahf-footer-copy-status"><?php esc_html_e( 'Copy Footer AI Prompt', 'aura-hf' ); ?></button>
						<span id="ahf-footer-copy-status" style="margin-left:12px; color:#16a34a; font-weight:600;"></span>
					</p>
				</div>
			</div>
		</div>

		<script>
		document.querySelectorAll('.ahf-copy-btn').forEach(function (btn) {
			btn.addEventListener('click', function () {
				const box = document.getElementById(btn.getAttribute('data-target'));
				const status = document.getElementById(btn.getAttribute('data-status'));
				if (!box || !status) return;
				box.select();
				navigator.clipboard.writeText(box.value).then(function () {
					status.textContent = 'Prompt copied to clipboard!';
					setTimeout(function () { status.textContent = ''; }, 3000);
				});
			});
		});
		</script>
		<?php
	}

	public function output_custom_css() {
		$css = get_option( 'ahf_global_custom_css', '' );
		if ( ! empty( $css ) ) {
			echo "\n<style id=\"ahf-global-custom-css\">\n" . AuraHF_Security::sanitize_css( $css ) . "\n</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		$footer_css = get_option( 'ahf_footer_custom_css', '' );
		if ( ! empty( $footer_css ) ) {
			echo "\n<style id=\"ahf-footer-custom-css\">\n/* AuraHF Footer Custom CSS */\n" . AuraHF_Security::sanitize_css( $footer_css ) . "\n</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}
}
