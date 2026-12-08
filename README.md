# AuraHF - Visual Header, Footer & Mega Menu Builder for WordPress

**AuraHF** is an open-source, lightweight, security-hardened WordPress plugin combining a **visual 3-row Header Builder** with **Elementor Header & Footer Templates** and a built-in **Auto AI CSS Prompt Generator**.

Designed specifically to give free themes (**Hello Elementor, Astra, GeneratePress, and Kadence**) complete, update-safe header and footer customization without layout breakage.

## Key Features

- **Visual Header Builder Dashboard:**
  - **3-Row Architecture:** Top Bar, Main Header, and Bottom Header, each with independent Left, Center, and Right zones.
  - **Desktop / Mobile Device Toggle:** Small device icons in the toolbar switch the builder between a full width desktop canvas and a narrowed phone width canvas (about 420px), so the mobile header is arranged in a true device preview.
  - **Plus Button Element Picker:** Every zone carries a round plus button in its top corner. Clicking it opens the element catalog as a popup grid of small cards; one click places the element in that zone.
  - **Generate Mobile Layout Button:** Builds the mobile layout automatically from the desktop one (logo on the left; hamburger, call, socials, cart and search on the right), so designing desktop alone still produces a working mobile header.
  - **Per-Element Settings:** Text color, hover color, font size, icon size and side spacing per element instance, applied through generated per-instance CSS.
  - **Sticky Header Engine:** Enable sticky behavior on the Main Header with custom background, blur, and height.
- **16 Built-in Header Elements:**
  - Site Logo (independent desktop & mobile widths)
  - Primary Navigation with Hover Effects & Full-Width Elementor Mega Menu support
  - Vertical Categories Dropdown Menu (`Browse Categories`)
  - Smart Responsive Call Button (displays full phone number on desktop, morphs into a clickable call icon on tablet/mobile)
  - Search Bar / Search Trigger
  - Social Icons Bar
  - Custom CTA Button
  - Mobile Right-Aligned Off-Canvas Hamburger Toggle
  - Elementor Saved Template / Custom HTML Block
  - Spacer (adjustable pixel width, optional separate mobile width)
  - Divider (vertical separator line with height and color)
  - WooCommerce Cart (live count badge and optional subtotal, refreshed automatically after AJAX add to cart; hidden when WooCommerce is inactive)
  - Wishlist Link (custom URL, optional count badge)
  - Compare Link (custom URL, optional count badge)
  - My Account Link (WooCommerce My Account page, or WordPress profile/login)
  - Custom Text (short rich text with color and font size controls)
- **Dynamic CSS Generation:**
  - The plugin generates CSS from your saved layout: one rule set per element instance (`.ahf-el-{id}`), with mobile layout rules wrapped in `@media (max-width: 1024px)`, printed inline with the header stylesheet.
- **Auto AI Design Prompt Generator (Header & Footer):**
  - The header prompt is built from your actual saved layout: which rows are enabled, which elements sit in which zones on desktop and mobile, the fixed CSS class map, the breakpoints, and the **actual generated dynamic CSS** for the current header, plus your current custom CSS. One copy button copies the whole prompt.
  - A separate **Footer** section provides a footer-only Custom CSS editor (printed after the header CSS with its own style marker) and a footer AI prompt describing the footer wrapper (`.ahf-site-footer`), the active Elementor footer template, and how its content is built in Elementor with containers.
  - Copy a prompt into any AI assistant, describe your desired design or reference site, and paste the resulting CSS into the matching XSS-sanitized editor.
- **Native Elementor Widgets (`AuraHF Elements`):**
  - `Smart Mega Menu`
  - `Smart Call Button`
  - `Adaptive Logo & Socials`
- **Security-First Engineering:**
  - Strict `ABSPATH` direct-access guards on all PHP files.
  - CSRF Nonce verification on all form submissions and AJAX endpoints.
  - Role-based capability checks (`manage_options`, `edit_post`, `edit_theme_options`).
  - Allowlist-based recursive sanitization for JSON header layouts and XSS-safe CSS filtering.

## Installation

1. Download the `aura-header-footer` folder or release `.zip` archive from GitHub.
2. In your WordPress Admin Dashboard, navigate to **Plugins > Add New > Upload Plugin**.
3. Upload the `.zip` file, click **Install Now**, and **Activate** the plugin.
4. Go to **Aura Header/Footer > Header Builder** to design your visual header, or create full-canvas Elementor Header/Footer templates under **Aura Header/Footer > Templates**.

## Changelog

### 2.0.0
- Builder rebuilt: Desktop / Mobile device toggle with icons and a narrowed phone width canvas in mobile mode.
- Round plus button in every zone corner opens the element catalog as a popup grid of small cards.
- New **Generate Mobile Layout** button builds the mobile zones automatically from the desktop layout.
- New elements: **Spacer** (pixel width with optional mobile width), **Divider**, **WooCommerce Cart** (live count badge and subtotal via cart fragments), **Wishlist**, **Compare**, **My Account**, and **Custom Text**.
- Per-element style settings: text color, hover color, font size, icon size and spacing, stored per element instance.
- New dynamic CSS generator emits per-instance rules from the saved layout, with mobile rules inside `@media (max-width: 1024px)`, attached to the frontend header stylesheet.
- Header AI prompt now includes the actual layout structure, the fixed class map, the breakpoints, the real generated dynamic CSS and the current custom CSS.
- New footer section on the Custom CSS page: separate footer Custom CSS editor (option `ahf_footer_custom_css`) and a footer AI prompt describing the footer wrapper and the active Elementor footer template.
- Row titles simplified to Top Bar, Main Header and Bottom Header; overall builder UI polish.

### 1.0.0
- Initial public release: 3-row visual header builder, 9 header elements, mega menu, smart call button, Elementor header/footer templates, theme compatibility for Hello Elementor, Astra, GeneratePress and Kadence, and the first AI prompt generator.

## License

Licensed under the [GPL-2.0-or-later](LICENSE).
