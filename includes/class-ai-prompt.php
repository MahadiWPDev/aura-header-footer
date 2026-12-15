<?php
/**
 * Auto AI Design Prompt Generator.
 *
 * The header prompt is generated from the actual saved builder layout and
 * embeds the real dynamic CSS the plugin generates for that layout, so an
 * AI assistant edits true code instead of guessing class names. The page
 * only generates prompt text to copy; it accepts and outputs no CSS.
 * Owners who want extra CSS use the WordPress Customizer Additional CSS.
 *
 * @package TopsyTap
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TopsyTap_AI_Prompt {

	public function __construct() {
		add_action( 'admin_menu', [ $this, 'register_submenu' ], 15 );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_copy_script' ] );
	}

	public function register_submenu() {
		add_submenu_page(
			'topsytap',
			__( 'AI Prompt', 'topsytap' ),
			__( 'AI Prompt', 'topsytap' ),
			'manage_options',
			'topsytap-ai-prompt',
			[ $this, 'render_settings_page' ]
		);
	}

	/**
	 * Copy-button script, enqueued only on the AI Prompt page.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_copy_script( $hook ) {
		if ( 'topsytap_page_topsytap-ai-prompt' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'topsytap-admin-builder', TOPSYTAP_URL . 'assets/css/admin-builder.css', [], TOPSYTAP_VERSION );
		wp_enqueue_script( 'topsytap-ai-prompt', TOPSYTAP_URL . 'assets/js/admin-ai-prompt.js', [], TOPSYTAP_VERSION, true );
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
			$lines[] = '- Device layout: ' . $device_label . ' (wrapper class .topsytap-device-' . $device . ')';
			$device_sticky = TopsyTap_Security::sanitize_sticky_settings(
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
				. '. CSS variables: --topsytap-sticky-' . $device . '-bg, --topsytap-sticky-' . $device . '-height, --topsytap-sticky-' . $device . '-duration'
				. ( '' !== $device_sticky['text_color'] ? ', --topsytap-sticky-' . $device . '-text' : '' )
				. '; the generic --topsytap-sticky-bg/-height/-duration variables resolve to the current device.';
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
						$placed[] = ( $names[ $type ] ?? $type ) . ' (instance class .topsytap-el-' . sanitize_key( $item['id'] ?? '' ) . ')';
					}
					$lines[] = '    - ' . ucfirst( $zone ) . ' zone: ' . implode( ', ', $placed );
				}
			}
		}

		return implode( "\n", $lines );
	}

	private function build_dynamic_ai_prompt() {
		$config     = TopsyTap_Header_Builder_Admin::get_config();
		$structure  = $this->describe_layout_structure( $config );
		$dynamic_css = TopsyTap_Dynamic_CSS::generate( $config );

		return "You are a senior WordPress & CSS UI architect. Customize the styling of my TopsyTap header using ONLY clean, modern, responsive CSS. Never rename or remove the classes listed below, and never break the flexbox alignment or the mobile drawer behavior.\n\n"
			. "### How This Header Is Structured (my actual saved layout):\n"
			. $structure . "\n\n"
			. "### Fixed CSS Class Architecture (Do Not Alter Class Names):\n"
			. "- Outer Site Header Wrapper: `.topsytap-site-header`\n"
			. "- Sticky Header Active State: `.topsytap-site-header.is-stuck`\n"
			. "- Header Rows: `.topsytap-top-bar`, `.topsytap-main-header`, `.topsytap-bottom-header` (each also `.topsytap-header-row`)\n"
			. "- Row Inner Container: `.topsytap-header-row .topsytap-container`\n"
			. "- Zone Containers: `.topsytap-zone-left`, `.topsytap-zone-center`, `.topsytap-zone-right`\n"
			. "- Every element also carries a unique instance class `.topsytap-el-{id}` (listed in the structure above). Use instance classes when a change must affect only one element.\n"
			. "- Brand Logo: `.topsytap-brand-logo`, logo image `.topsytap-brand-logo img`, text fallback `.topsytap-site-title-text`\n"
			. "- Primary Menu List: `.topsytap-nav-menu`\n"
			. "- Top-Level Menu Links: `.topsytap-nav-menu > li > .topsytap-link-row > a`\n"
			. "- Mega Menu Dropdown Panel: `.topsytap-mega-menu-panel` (Built-in columns mode adds `.topsytap-mega-panel-columns`, columns `.topsytap-mega-column`, headings `.topsytap-mega-column-heading`, links `.topsytap-mega-column-link`, featured image `.topsytap-mega-featured`; full width adds `.topsytap-mega-panel-full`)\n"
			. "- Categories Menu: `.topsytap-categories-menu`, trigger `.topsytap-categories-trigger`, panel `.topsytap-categories-dropdown`\n"
			. "- Smart Call Button: `.topsytap-call-btn`, phone text `.topsytap-call-text`, icon `.topsytap-call-icon`. Display is the owner choice per device layout: `.topsytap-call-icon-only` is the round icon button, `.topsytap-call-with-number` shows icon plus number (unset defaults to number on desktop, icon only on tablet/mobile)\n"
			. "- Search Form: `.topsytap-search-form`, input `.topsytap-search-input`\n"
			. "- Social Icons Bar: `.topsytap-social-bar`, links `.topsytap-social-link` plus a per-network class `.topsytap-social-{network}` (facebook, instagram, youtube, linkedin, x, tiktok, whatsapp, telegram, pinterest, threads, snapchat, reddit, twitch, discord, github, dribbble, behance, spotify, vimeo, email, phone, website). The owner enables each network in the element settings and at most four icons are shown, the first four enabled in that order\n"
			. "- CTA Button: `.topsytap-cta-btn`\n"
			. "- Spacer: `.topsytap-spacer` (fixed pixel width set by the dynamic CSS below)\n"
			. "- Divider: `.topsytap-divider` (vertical line, height and color set by the dynamic CSS below)\n"
			. "- Icon Links (shared): `.topsytap-icon-link`, icon `.topsytap-icon-link-icon`, label `.topsytap-icon-link-label`\n"
			. "- WooCommerce Cart Link: `.topsytap-cart-link`, live count badge `.topsytap-cart-count`, subtotal `.topsytap-cart-subtotal`\n"
			. "- Wishlist Link: `.topsytap-wishlist-link`, count `.topsytap-wishlist-count`\n"
			. "- Compare Link: `.topsytap-compare-link`, count `.topsytap-compare-count`\n"
			. "- My Account Link: `.topsytap-account-link`\n"
			. "- Custom Text Element: `.topsytap-text-element`\n"
			. "- Mobile Hamburger Button: `.topsytap-mobile-toggle`, optional label `.topsytap-toggle-label`\n"
			. "- Every widget also carries owner settings for typography (weight, letter spacing, transform), hover effect, entrance animation, shadow and transition speed, emitted in the dynamic CSS below scoped to its instance class; keep those rules when editing. Logo variants: `.topsytap-logo-img-main`, `.topsytap-logo-img-sticky` (shown while stuck), `.topsytap-logo-img-transparent` (shown over the hero). CTA icon `.topsytap-cta-icon`, text link `.topsytap-text-link`.\n"
			. "- Mobile Off-Canvas Drawer: `.topsytap-mobile-drawer`\n\n"
			. "### Responsive Breakpoints:\n"
			. "- Desktop, tablet and mobile each have their own separate layout and settings. All three are in the page, wrapped in `.topsytap-device-desktop`, `.topsytap-device-tablet` and `.topsytap-device-mobile`, and CSS shows exactly one per breakpoint: desktop at 1025px and above, tablet between 768px and 1024px, mobile at 767px and below. Scope a rule with the device wrapper class when it must affect only one device, because the same instance class can exist in all three.\n"
			. "- At or below 1024px (`@media (max-width: 1024px)`) the mobile hamburger (`.topsytap-mobile-toggle`) appears. The smart call button follows its per-device Display setting, it no longer auto-shrinks.\n\n"
			. "### The Actual CSS This Plugin Generates For My Current Header (edit this real code, do not invent selectors):\n"
			. "```css\n" . ( '' !== trim( $dynamic_css ) ? $dynamic_css : '/* No per-element dynamic CSS is generated for the current layout. */' ) . "\n```\n\n"
			. "### My Design Request:\n"
			. "[Describe your target design, color palette, hover effects, or the reference website here. Return ONLY the complete CSS, ready to paste into Appearance > Customize > Additional CSS in WordPress.]";
	}

	/**
	 * Find the active entire-site footer template, if one exists.
	 *
	 * @return array|null Array with id and title, or null.
	 */
	private function get_active_footer_template() {
		$query = new WP_Query( [
			'post_type'      => 'topsytap_template',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- single published template lookup, posts_per_page 1.
				'relation' => 'AND',
				[
					'key'   => '_topsytap_template_type',
					'value' => 'footer',
				],
				[
					'key'   => '_topsytap_display_status',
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

	private function build_footer_ai_prompt() {
		$template = $this->get_active_footer_template();

		if ( $template ) {
			$template_line = '- Active footer template: "' . $template['title'] . '" (Elementor template ID ' . $template['id'] . '), displayed on the entire site.';
		} else {
			$template_line = '- No active entire-site footer template right now. The site theme footer is used until a TopsyTap footer template is published with display rule "Entire Site".';
		}

		return "You are a senior WordPress & CSS UI architect. Customize the styling of my TopsyTap footer using ONLY clean, modern, responsive CSS. Never rename or remove the classes listed below.\n\n"
			. "### How This Footer Is Structured:\n"
			. "- The footer is printed inside a wrapper element: `<footer id=\"topsytap-site-footer\" class=\"topsytap-site-footer topsytap-main-footer\">`.\n"
			. $template_line . "\n"
			. "- The content inside the wrapper is a full Elementor template. It is designed in the Elementor editor with containers and columns, exactly like a normal Elementor section: the user arranges containers, sets how many columns each container holds, and places widgets inside. Elementor generates its own element classes inside the template; the stable TopsyTap selectors you may rely on are the wrapper classes above.\n"
			. "- Extra CSS belongs in Appearance > Customize > Additional CSS in WordPress; TopsyTap itself stores and prints no user CSS.\n\n"
			. "### Fixed CSS Class Architecture (Do Not Alter Class Names):\n"
			. "- Footer Wrapper: `#topsytap-site-footer`, `.topsytap-site-footer`, `.topsytap-main-footer`\n"
			. "- Anything inside the wrapper belongs to the active Elementor template; target it as `#topsytap-site-footer .your-selector` to raise specificity safely.\n"
			. "- Ready made footer templates (Four Column, Three Column, Centered Minimal) add stable classes you may style: `.topsytap-footer-preset` with `.topsytap-footer-preset--four`, `.topsytap-footer-preset--three` or `.topsytap-footer-preset--centered`, plus `.topsytap-footer-main`, `.topsytap-footer-bottom`, `.topsytap-footer-col`, `.topsytap-footer-brand`, `.topsytap-footer-logo`, `.topsytap-footer-socials`, `.topsytap-footer-menu`, `.topsytap-footer-contact` and `.topsytap-footer-cta`. Preset link colors come from the CSS variables `--topsytap-footer-link`, `--topsytap-footer-link-hover`, `--topsytap-footer-border` and `--topsytap-footer-toggle` set on `.topsytap-footer-preset`.\n"
			. "- Preset menu and contact columns carry `.topsytap-footer-accordion` with an `.topsytap-footer-accordion-title` heading. At or below 767px only, TopsyTap turns each such column into a tap-to-open accordion (`.topsytap-footer-accordion-toggle`, `.topsytap-footer-accordion-panel`); on desktop and tablet every column stays open and headings are plain headings. Never hide accordion content with your own CSS above 767px.\n\n"
			. "### Responsive Breakpoints:\n"
			. "- Desktop layout applies above 1024px.\n"
			. "- Mobile layout applies at or below 1024px: `@media (max-width: 1024px)`.\n"
			. "- Small mobile adjustments may use `@media (max-width: 767px)`.\n\n"
			. "### My Design Request:\n"
			. "[Describe your target footer design, colors, spacing, or the reference website here. Return ONLY the complete CSS, ready to paste into Appearance > Customize > Additional CSS in WordPress.]";
	}

	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$ai_prompt        = $this->build_dynamic_ai_prompt();
		$footer_ai_prompt = $this->build_footer_ai_prompt();

		?>
		<div class="wrap">
			<img src="<?php echo esc_url( TOPSYTAP_URL . 'assets/images/topsytap-lockup.svg' ); ?>" alt="TopsyTap" class="topsytap-page-logo" style="margin:14px 0 6px;">
			<h1><?php esc_html_e( 'AI Prompt', 'topsytap' ); ?></h1>
			<p style="color:#475569; max-width:760px;"><?php esc_html_e( 'Copy a prompt into your AI assistant to get design ideas for your header or footer. Each prompt describes your actual saved layout. If the assistant gives you CSS, paste it in Appearance > Customize > Additional CSS.', 'topsytap' ); ?></p>

			<div class="topsytap-ai-grid">
				<div class="topsytap-ai-card">
					<h2><?php esc_html_e( 'Header AI Prompt', 'topsytap' ); ?></h2>
					<p><?php esc_html_e( 'Contains your actual header structure, the fixed class map, the breakpoints, and the real CSS the plugin generates for your current header.', 'topsytap' ); ?></p>
					<textarea id="topsytap-ai-prompt-box" rows="20" readonly class="topsytap-ai-prompt-box"><?php echo esc_textarea( $ai_prompt ); ?></textarea>
					<p style="margin-bottom:0;">
						<button type="button" class="button button-primary button-large topsytap-copy-btn" data-target="topsytap-ai-prompt-box" data-status="topsytap-copy-status"><?php esc_html_e( 'Copy Header AI Prompt', 'topsytap' ); ?></button>
						<span id="topsytap-copy-status" class="topsytap-copy-status"></span>
					</p>
				</div>

				<div class="topsytap-ai-card">
					<h2><?php esc_html_e( 'Footer AI Prompt', 'topsytap' ); ?></h2>
					<p><?php esc_html_e( 'Explains the footer wrapper and how the Elementor footer template inside it is built, so an AI assistant can suggest footer styling.', 'topsytap' ); ?></p>
					<textarea id="topsytap-footer-ai-prompt-box" rows="20" readonly class="topsytap-ai-prompt-box"><?php echo esc_textarea( $footer_ai_prompt ); ?></textarea>
					<p style="margin-bottom:0;">
						<button type="button" class="button button-primary button-large topsytap-copy-btn" data-target="topsytap-footer-ai-prompt-box" data-status="topsytap-footer-copy-status"><?php esc_html_e( 'Copy Footer AI Prompt', 'topsytap' ); ?></button>
						<span id="topsytap-footer-copy-status" class="topsytap-copy-status"></span>
					</p>
				</div>
			</div>
		</div>
		<?php
	}
}
