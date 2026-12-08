# AuraHF - Visual Header, Footer & Mega Menu Builder for WordPress

**AuraHF** is an open-source, lightweight, security-hardened WordPress plugin combining a **WoodMart-inspired 3-row visual Header Builder** with **Elementor Header & Footer Templates** and a built-in **Auto AI CSS Prompt Generator**.

Designed specifically to give free themes (**Hello Elementor, Astra, GeneratePress, and Kadence**) complete, update-safe header and footer customization without layout breakage.

## Key Features

- **WoodMart-Inspired Visual Header Builder Dashboard:**
  - **3-Row Architecture:** Top Bar, Main Header, and Bottom Header with independent Left, Center, and Right zones.
  - **Desktop & Mobile View Switcher:** Configure separate element arrangements for Desktop (`>= 1025px`) and Tablet/Mobile (`<= 1024px`).
  - **Sticky Header Engine:** Enable sticky behavior on the Main Header with custom background, blur, and height.
- **9 Built-in Header Elements:**
  - Site Logo (independent desktop & mobile widths)
  - Primary Navigation with Hover Effects & Full-Width Elementor Mega Menu support
  - Vertical Categories Dropdown Menu (`Browse Categories`)
  - Smart Responsive Call Button (displays full phone number on desktop, morphs into a clickable call icon on tablet/mobile)
  - Search Bar / Search Trigger
  - Social Icons Bar
  - Custom CTA Button
  - Mobile Right-Aligned Off-Canvas Hamburger Toggle
  - Elementor Saved Template / Custom HTML Block
- **Auto AI Design Prompt Generator:**
  - Dynamically generates a structured AI prompt containing your active header layout, fixed CSS class map, and responsive breakpoints.
  - Copy the prompt into any AI assistant, describe your desired design or reference site, and paste the resulting CSS into the XSS-sanitized Custom CSS editor.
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

## License

Licensed under the [GPL-2.0-or-later](LICENSE).
