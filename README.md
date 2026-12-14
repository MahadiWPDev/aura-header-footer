<p align="center">
  <img src="assets/images/aurahf-lockup.svg" alt="AuraHF" width="320">
</p>

# AuraHF - All in One Header & Footer Builder for WordPress

**AuraHF** is an open-source, lightweight, security-hardened WordPress plugin combining a **visual 3-row Header Builder** with an **Elementor-designed Footer** and a built-in **Auto AI CSS Prompt Generator**.

Designed specifically to give free themes (**Hello Elementor, Astra, GeneratePress, and Kadence**) complete, update-safe header and footer customization without layout breakage.

**Current version:** 0.0.53 · **Requires:** WordPress 6.0 or later, PHP 7.4 or later · **License:** GPL-2.0-or-later

## Why AuraHF Exists

Most free WordPress themes lock the header down to a logo, a menu and not much else. The builders that go further are usually tied to a single theme, heavy, or thin on WooCommerce support. AuraHF was built to be the opposite: one small plugin that gives almost any theme a proper visual header builder, an Elementor-designed footer, real WooCommerce elements, and an AI prompt generator that describes your actual built header, so an AI assistant can write exact CSS for it.

AuraHF is under active development. New versions land step by step, each one tested on a real WordPress install before it is published here. The full history of what changed in every version is in the changelog below.

## Inspired by WoodMart

The builder experience in AuraHF, three rows with left, center and right zones and small element chips that you arrange inside them, was **inspired by the header builder of the WoodMart theme by xtemos**, which set the standard for how friendly a header builder can feel.

AuraHF is an independent project. It is not affiliated with or endorsed by xtemos or WoodMart, it contains no WoodMart code, and every line was written from scratch for WordPress and Elementor. The inspiration is the design and the workflow only, and it is credited here with respect.

## Key Features

- **Visual Header Builder Dashboard:**
  - **3-Row Architecture:** Top Bar, Main Header, and Bottom Header, each with independent Left, Center, and Right zones.
  - **Separate Layout for Every Device:** Desktop, tablet and mobile each have their own fully separate layout and settings: different elements, a different logo, different row heights and colors per device. Building once populates all three; after that, edits made with a device selected apply only to that device. A "Copy Desktop layout" button on tablet and mobile gives a one-click starting point. Headers saved by older versions migrate automatically and keep rendering exactly as before.
  - **Desktop / Tablet / Mobile Switcher:** Small device icons in the toolbar switch the builder between the three device layouts. The tablet canvas narrows to about 880px and the mobile canvas to about 420px, with all three zones editable on every device.
  - **Drag and Drop, Plus a Click Picker:** Elements are small square tiles. Drag a tile beside another one to reorder it, within its zone or into a different zone or row, with a blue edge showing where it will land. Or click the plus in any zone to open the element catalog, a searchable popup grid of icon cards, and place elements with one click.
  - **Settings Popups in One Consistent Style:** Clicking a tile opens its settings in a tabbed popup with segmented controls, toggle switches and sliders. The main menu gains item style, alignment and gap controls; the cart gains display modes (Text, Text with subtotal, Icon, Icon with subtotal, Icon with text).
  - **Row Settings Popup:** Per row height and colors for the device being edited, a Dark/Light text color scheme, background color and background image. A row is shown or hidden per device with its checkbox on that device.
  - **Header Settings Popup:** Make it overlap, Make it boxed, Full width header and Header dropdowns dark toggles, plus the sticky options under their own tab.
  - **Sticky Header Engine:** Enable sticky behavior on the Main Header with custom background and blur. Sticky Header Height is Same as header by default, so the sticky header keeps exactly the normal header size with no jump; choose Custom size to make the sticky header smaller or bigger in pixels.
  - **Transparent Header (optional, off by default):** Turn it on in header Settings and the header blends transparently over the hero at the top of the page, with a chosen text color for readability. On scroll it smoothly becomes the solid configured background and sticks; back at the top it returns to transparent. The sticky size choice still applies in the solid state.
  - **Frontend Editor with Live Preview:** "Edit on frontend" (in the builder toolbar and beside every header in the manager) takes over the full display: the WordPress dashboard steps aside, the real page shows at its exact size with the header in place, and the same builder slides in as a bottom off-canvas drawer that can collapse to reveal the full page. A Preview page picker chooses which page to look at (homepage, any page, recent posts and products), the device switcher previews desktop at exact width and tablet and mobile at their true widths, and every change shows live on the real page before saving. Unsaved work is preview-only: visitors keep seeing the published header until Save publishes it for everyone, and the Back button returns to the AuraHF builder, asking before discarding unsaved changes.
- **Multiple Headers, One Manager:**
  - Build as many headers as the site needs. The **Header** screen lists them all with search by name, Add new header, Edit, Duplicate, Set as default (gold star) and Delete (the default header cannot be deleted).
  - **Export and Import:** Any header can be exported to a JSON file and imported again, handy for moving a design between sites.
  - **Assignments:** A header can be assigned to specific pages, posts or products, or to a whole content type (Pages, Posts, Products). A specific item wins over a content type, which wins over the site default header.
  - The builder edits one header at a time, with a top strip showing a back arrow to the manager, the header name (editable) and a Default header badge.
- **A Simple Four-Entry Menu:**
  - **Templates:** Four ready made header presets (Base, eCommerce, Double Menu, Minimal), each with a drawn preview of its layout. Picking one creates a brand new header from the preset and opens it in the builder; existing headers, the default header and assignments are never touched. Every preset already has its own desktop, tablet and mobile layout.
  - **Header:** The multiple headers manager described above.
  - **Footer:** Every footer design in one list with a Live badge, plus three ready made footer templates (Four Column, Three Column, Centered Minimal). Using a template creates a new switched-off footer and opens it in Elementor, fully customizable (logo, text, menus, social icons, contact info, colors, copyright bar); the live footer never changes until you press Make live, and exactly one footer is live at a time. On mobile only, the menu and contact columns of a ready made template fold into a tap-to-open accordion; on desktop and tablet everything stays open.
  - **Custom CSS & AI Prompt:** The header and footer custom CSS editors and their AI prompt generators.
- **Full Theme Header Takeover, One Header Only:**
  - While the plugin is active and a header is published, the theme's own header steps aside completely. Hello Elementor, Astra, GeneratePress and Kadence are replaced through their own header hooks, block themes have their header template part swapped out, and other classic themes have their header hidden while the AuraHF header takes the top of the page. Deactivate the plugin and the theme header returns.
- **16 Built-in Header Elements:**
  - Site Logo (a separate logo element, image and width per device)
  - Primary Navigation with Hover Effects and Mega Menu design modes, set per top-level item in Appearance > Menus: standard dropdown, Built-in columns built from the menu itself (each child with sub-items becomes a column, no Elementor needed), or an Elementor template panel. Panel width is Contained or Full width of header.
  - Image with Mega Menu: a switch on the top-level item in Appearance > Menus. Off is the normal mega menu with clean columns only. On adds a slim, tall image area on the right of the panel; each category can carry its own image and hovering that category crossfades the right image to it (caption and link included), while the menu columns stay clean with no images inside the items. Above/beside item images still work in standard dropdowns and the mobile drawer. On mobile the panel folds into the drawer accordion with stacked columns.
  - Vertical Categories Dropdown Menu (`Browse Categories`)
  - Smart Call Button with a Display choice per device layout: Only Icon (round call icon) or Icon with Number, set separately for desktop, tablet and mobile
  - Search Bar / Search Trigger
  - Social Icons Bar
  - Custom CTA Button
  - Mobile Right-Aligned Off-Canvas Hamburger Toggle
  - Elementor Saved Template / Custom HTML Block
  - Spacer (adjustable pixel width)
  - Divider (vertical separator line with height and color)
  - WooCommerce Cart (live count badge and optional subtotal, refreshed automatically after AJAX add to cart; hidden when WooCommerce is inactive)
  - Wishlist Link (custom URL, optional count badge)
  - Compare Link (custom URL, optional count badge)
  - My Account Link (WooCommerce My Account page, or WordPress profile/login)
  - Custom Text (short rich text with color and font size controls)
- **Dynamic CSS Generation:**
  - The plugin generates CSS from your saved layout: one rule set per element instance (`.ahf-el-{id}`), printed inline with the header stylesheet. Only the per-logo mobile widths sit inside `@media (max-width: 1024px)`, because the same logo instance serves both breakpoints.
- **Auto AI Design Prompt Generator (Header & Footer):**
  - The header prompt is built from your actual saved layout: which rows are enabled, which elements sit in which zones, the fixed CSS class map, the breakpoints, and the **actual generated dynamic CSS** for the current header, plus your current custom CSS. One copy button copies the whole prompt.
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
4. Open **AuraHF > Header** and click **Edit** on the Main Header to design your visual header in the builder.
5. For the footer, open **AuraHF > Footer** and pick a ready made template (or **Create blank footer**); it opens in the Elementor editor, ready to customize. Press **Make live** on the Footer screen when the design is ready.
6. Optional: open **AuraHF > Custom CSS & AI Prompt** to copy a ready made prompt describing your header or footer, and paste CSS from any AI assistant into the matching editor.

## Changelog

### 0.0.53
- Verified external code review (Google AI Studio read the full 0.0.51 code including JavaScript). Most findings were already handled by the 0.0.48/0.0.49 security hardening and earlier work, so nothing was rewritten blindly. Three real improvements applied: the generated header CSS is now cached in a transient keyed by a hash of the saved settings, so it regenerates only when settings change and can never serve stale styles; sticky header scroll handling is coalesced into one update per animation frame for smoother scrolling; and the mobile drawer now moves keyboard focus to its close button when opened and returns focus to the burger button when closed. Footer preset copyright bars now center the copyright text and Privacy/Terms links on mobile instead of pushing them to one side; desktop layout is unchanged. Existing headers, footers and assignments render exactly as before.

### 0.0.52
- Ready made footer templates. The Footer screen now lists every footer design with a Live / Not live badge and offers three ready made templates with drawn previews: **Four Column** (logo and about text with social icons, quick links menu, services menu, contact info with a call to action button, copyright bar), **Three Column** (logo and text on one side, two menu columns on the other, social icons and contact line), and **Centered Minimal** (light centered logo, text, social icons, one menu row and copyright). Each template is built from native Elementor sections, columns and widgets and uses the site's real menus and logo where they exist, so after applying one everything is customizable in Elementor: text, menus, logo, colors. Applying a template always creates a brand new switched-off footer and opens it in Elementor; the live footer is never changed until the owner presses **Make live**, exactly one footer is live at a time, and switched-off designs can be deleted. On mobile only (767px and below) the menu and contact columns of a ready made template automatically fold into a tap-to-open accordion with smooth animation and proper aria-expanded state; on desktop and tablet everything stays open and the headings are plain headings. The brand/logo column never accordions, and without JavaScript the columns simply stay open.

### 0.0.51
- Sticky header design is now per device, the same way widget settings already work. Desktop, tablet and mobile each have their own sticky settings: enabled, background color, text color (Automatic keeps the device row text color), height (Same as header or a custom size), animation, animation speed, blur and shadow. Changing the sticky color or design on Mobile no longer changes Desktop or Tablet, and the other way around. In the builder, Settings > Sticky header edits the device selected in the device toggle and is labeled with that device, for example "Sticky header (Mobile)", with an option to also apply the same sticky settings to the other two devices when saving. Existing headers keep rendering exactly as before: the old shared sticky design becomes the starting design for all three devices until one device is edited. The transparent header still becomes solid and sticky on every device, keeping each device row background on scroll, and the sticky logo swap still works per device. The generic `--ahf-sticky-bg`, `--ahf-sticky-height` and `--ahf-sticky-duration` CSS variables now resolve to the device being viewed, and per-device variables (`--ahf-sticky-desktop-bg`, `--ahf-sticky-tablet-bg`, `--ahf-sticky-mobile-bg`, and matching height/duration/text variables) are available for custom CSS.

### 0.0.50
- Menu panels are hover-driven and can no longer get stuck or overlap. Clicking a submenu item inside a mega menu used to leave keyboard focus inside the panel, so :focus-within kept it open after the mouse moved away, and hovering the next menu opened its panel on top; a caret click also pinned the panel open with a class nothing cleared. Now, on hover devices, a dropdown or mega panel stays open only while the cursor is inside the item or its panel (with a short close delay for diagonal movement), moving to the next item closes the previous one immediately, a caret click toggles the panel closed until the cursor leaves instead of pinning it, Escape closes, and nested press-to-expand items reset when the panel closes. Keyboard focus still opens panels and keeps them while tabbing; touch devices keep tap-to-open with only one panel open at a time and tap-elsewhere to close. The categories dropdown follows the same leave-to-close rule, and the mobile drawer is unchanged.
- No more thin white line under the header. Every row carried the light default border color (#e2e8f0), which showed as a white strip under a blue or dark header in both normal and sticky states. Row Border color is now Automatic by default: a subtle light line on light rows, and the row background itself on dark or colored rows, so the header bottom edge is clean. Choosing a border color explicitly in row settings still keeps exactly that color.

### 0.0.49
- Residual security cleanup from the 0.0.48 audit. Custom CSS now strips @import in every CSS-escaped spelling as well (for example @\69mport), with its whole statement, while normal external background/font url(...) references keep working for users trusted with edit_css. Renderer class fragments (menu hover style, button style, drawer id, social network, menu image position) are allowlisted or passed through sanitize_html_class at output, so a poisoned stored config cannot inject extra classes. Text element HTML is only stored rich for users with the unfiltered_html capability; a multisite site admin without it keeps basic formatting only, no links, images or styles. Crafted JSON or imports carrying arrays where scalars belong now sanitize cleanly instead of raising PHP warnings. Mega menu links opening in a new tab always carry rel="noopener", merged with any existing XFN values. Telephone links go through esc_url, the footer action post id is unslashed and type-checked, theme suppression selectors keep the ">" child combinator through a CSS-only character validation instead of HTML escaping, and the header registry is no longer written to the database on a frontend read. No design or behavior change for administrators.

### 0.0.48
- Security hardening after a full audit against WordPress plugin security practice. Header/footer templates are now administrator-only (the template post type previously used plain post capabilities, so an author could publish a template and switch it to the whole site) and are no longer exposed through the REST API. Saving Custom CSS now requires the edit_css capability, the same one WordPress requires for Customizer CSS, so multisite site admins cannot store sitewide CSS. The builder nonce and configuration are never localized for users without manage_options. Import accepts only .json files up to 1 MB, builder save/preview payloads are capped at 512 KB, assignment lists, elements per zone, label/text lengths and Custom CSS length are capped, and assignment content types must be real post types. Mega menu and Elementor Template elements only accept real Elementor library templates. Row and sticky colors are re-validated at output, the export download sends a nosniff header, and every plugin directory carries a silence index.php. No design or behavior change for administrators: existing headers render exactly as before.

### 0.0.47
- Submenu text can no longer disappear: on a blue header bar with white menu text, the white dropdown panel inherited that white and submenu items were invisible until hovered. The menu settings now carry a clearly labeled **Submenu Text Color** option right under Text Color and Hover Color in the Main Menu and Categories settings (the Mobile Hamburger keeps its Drawer & Submenu Text Color), and its Automatic default is contrast aware. Automatic keeps the same selected menu color at every submenu level when that color reads well on the dropdown background, and falls back to a strong dark color on light panels or white on dark panels when it would not, so submenu text is always readable. Choosing a Submenu Text Color explicitly still wins at every submenu depth, in mega menu columns, categories and the mobile drawer, and hover and active colors behave as before. Saved colors from the previous Dropdown Text Color setting carry over unchanged.

### 0.0.46
- One menu text color at every level: submenu items no longer show a faded gray that does not match the main menu. Dropdown items, nested submenus however deep, mega menu headings and links, categories dropdown items and mobile drawer items now inherit the selected menu text color at full strength, the same color as the top-level items. The Dropdown Text Color setting is now clearly optional: leave it on Automatic (empty) for the same color as the main menu, or choose a color only when dropdown items should deliberately differ, and then it applies to every dropdown level. Hover and active item colors behave as before.

### 0.0.45
- Complete widget settings: every one of the 16 header elements now carries the settings, animation and effects it ought to have, inside its own settings popup. Shared across widgets: typography (font weight, letter spacing, text transform), hover effect (lift, grow, shrink, fade), entrance animation (fade in, slide up, zoom in), shadow (soft, medium, strong) and transition speed, all off/inherit by default and respecting prefers-reduced-motion. Per widget: Logo gains custom link, new-tab choice, alt text, sticky and transparent-header logo variants, max height, corner radius and alignment; Main Menu gains active item color, dropdown background/text/hover colors, dropdown radius and submenu font size; Categories gains icon/chevron toggles, trigger colors, padding and radius, and dropdown width and colors; Smart Call Button gains a label before the number, icon toggle, background/hover/border/radius/padding; Search gains input width, icon position, submit button toggle, form background and border, placeholder color and button hover color; Social Icons gain icon gap, icon box size, new-tab toggle and alignment; CTA Button gains a built-in icon with position, new-tab choice, colors, border, radius, padding and a working outline style; Mobile Hamburger gains a button label, drawer title, burger icon styles (three lines, two lines, dots), toggle colors and drawer background, text color and width; Elementor Template gains alignment, max width, wrapper background, radius and padding; Spacer gains a flexible grow mode; Divider gains thickness, dashed/dotted styles and opacity; Cart, Wishlist and Compare gain badge background, text color and size plus icon-to-label gap and new-tab choice; My Account gains separate logged-in/logged-out labels; Text gains an optional link, alignment, line height, background, radius and padding. Every default matches the previous rendering, so existing headers are unchanged until a setting is chosen. Per-element dynamic CSS is now scoped under the header ID so owner settings reliably win over theme-seal rules.

### 0.0.44
- Social Icons settings reworked. The element now lists all kinds of social networks (Facebook, Instagram, YouTube, LinkedIn, X, TikTok, WhatsApp, Telegram, Pinterest, Threads, Snapchat, Reddit, Twitch, Discord, GitHub, Dribbble, Behance, Spotify, Vimeo, Email, Phone and Website), each with its own on/off switch and link field. The four common networks show first and a View more button reveals the rest. A turned-off icon does not show on the website at all, so showing only Facebook, or any combination, is one switch each. At most four icons are shown in the header, the first four turned on in list order, with a live note in the settings saying which icons will show; turning one of the four off lets the next turned-on network take its place. Icon shape, color, hover color, hover animation and size settings apply to every network. Existing headers keep showing exactly the icons they showed before until the settings are changed.

### 0.0.43
- Fixed the main menu Hover Color setting doing nothing. The chosen color saved and was printed, but the built-in menu hover rules were more specific, so the accent blue (or white on the Background pill style) always won. The dynamic CSS now mirrors the menu structures under the element scope, so the chosen hover color applies to top-level items, dropdown items, mega menu links, the categories menu and the mobile drawer links, and the underline bar follows it too. Text color and the current item color are unchanged.
- Mobile Menu Style is now also in the Mobile Hamburger element settings, where owners look for it: From Right, From Left, From Bottom, Slide Down and Popup, clearly labeled under the menu picker. It is the same single header setting as Header Settings > General, shown in both places, so changing it in one place is reflected in the other and the two can never disagree. Existing headers keep their current style (From Right unless changed).

### 0.0.42
- Minimum PHP version back to 7.4. AuraHF again requires PHP 7.4 or later (0.0.40 had raised it to 8.1), so the plugin installs and updates on PHP 7.4 sites. The code was checked for PHP 8.0+ only syntax and functions and none were found, so no feature changes were needed for this version.

### 0.0.41
- Fixed the sticky header looking half-open for logged-in users. The stuck header was fixed to the very top of the viewport, so its top part stayed hidden behind the WordPress admin bar. It now sits exactly below the admin bar (32px on desktop, 46px on smaller screens, and back to the viewport top on phones where the admin bar scrolls away), fully open, for every sticky animation. Logged-out visitors are unchanged.

### 0.0.40
- Minimum PHP version raised to 8.1. AuraHF now requires PHP 8.1 or later (previously 7.4), matching the current supported PHP branches; WordPress will block activation and updates on older PHP versions until the server is upgraded. No feature changes in this version.

### 0.0.39
- Transparent Header system, ready for the future and off by default: a Transparent Header switch in header Settings (General tab) with a transparent text color choice. When on, the header blends transparently over the hero at the top of the page; on scroll it smoothly becomes the solid configured background and sticks, and scrolling back to the top returns it to transparent. Existing headers are unchanged until the switch is turned on.
- Sticky header keeps the same size by default. The old forced 68px sticky height made the header change size when it stuck; now the Sticky header settings have a Sticky Header Height choice: Same as header (the default, sticky stays exactly the normal header size for that device, no jump) or Custom size with a pixel height to make the sticky header smaller or bigger. Existing headers move to Same as header automatically and keep their stored custom value ready if they switch. The Shrink animation shrinks smoothly to the custom height, and the Animation Speed choice still controls how gently it happens.


### 0.0.38
- Dropdown nested arrows point down and open below, like a dropdown. A submenu item that itself has a submenu (for example Interprovincial Moving under Services) now shows a down arrow at the right end of its line instead of a sideways arrow. Pressing it expands the nested items downward inside the panel with a smooth animation, and pressing it again closes them back up; the arrow rotates to point up while open. Pressing the row itself also expands it, and pressing the row again once open follows the item's own page, the same behavior as the mobile drawer. The same down-arrow accordion applies on tablet and in the categories dropdown. Mega menu columns keep their clean heading and link layout, plain dropdown rows stay fully clickable, and the wider panel from 0.0.37 is kept.

### 0.0.37
- Smart Call Button display is now your choice, not forced. Below Button Style in the element settings there is a new Display section with two options in the same style: Only Icon and Icon with Number. Because each device has its own layout, you set it per device: show the number on tablet, keep only the icon on desktop, or show the number on mobile too, exactly as you like.
- Dropdown arrows stay on the item line. A submenu item that itself has a submenu (for example Interprovincial Moving under Services) used to show its arrow broken onto the next line at the left. The arrow now sits at the right end of the same line, vertically aligned with the text, the dropdown panel is wider so long names plus the arrow fit without wrapping, and grandchildren fly out beside their parent item. The same one-line rule applies on tablet, in the categories dropdown, and in the mobile drawer accordion; mega menu columns keep their clean heading and link layout.
- Mobile menu drawer rows are fully tappable. The whole row now navigates, including the empty space on the right side, not only the item name text. Tapping anywhere on a row with a submenu expands that submenu in place, nested levels included; tapping the row again once it is open follows the parent page link, and the arrow toggles it open and closed. Rows are bordered rounded boxes with gaps, the panel takes only the space the menu needs and grows as dropdowns expand, up to the full available height with internal scrolling for long menus, matching the full-row clickability desktop dropdowns already had.
- Mobile Menu Style setting in header Settings: choose how the mobile burger menu opens, off-canvas from the right (the previous behavior and the default), off-canvas from the left, a drawer sliding up from the bottom, a panel sliding down from under the header, or a popup panel below the header sized to its content with the page still visible underneath (long menus scroll inside the panel, same for slide-down). Every style keeps the close button, backdrop tap to close, submenu accordion, fully tappable rows, and body scroll lock while open.
- Sticky header animation is smoother and a bit slower by default, with a new Animation Speed choice in Settings, Sticky header: Smooth (gentle drop-in), Normal, or Fast. Existing headers keep their chosen animation type and get the smoother timing automatically. Menu panels and dropdown expansion animate smoothly in every style, with no instant jumps.
- Frontend editor Preview page dropdown is readable again: white text on the dark editor bar for the closed field and its options, with the same contrast fix for other top bar controls.
- Nothing changes until you choose: existing and new call buttons keep the old default, icon with number on desktop and round icon only on tablet and mobile. Once you pick an option for a device, your choice sticks for that device. Solid, Outline and Soft styles apply to both display modes, and the icon-only button stays a clickable call link with the number as its accessible label.

### 0.0.36
- Fixed the element chip hover buttons (duplicate / settings / delete) disappearing before they could be clicked. The floating bar sat a few pixels above its chip, so moving the cursor up to the buttons crossed a dead gap and the bar vanished. An invisible bridge now fills that gap, the bar stays open while the cursor is on the chip or the bar with a short hide delay for brief slips, and the three buttons have bigger click targets. Works the same in the builder and the frontend editor drawer; frontend header rendering is unchanged.

### 0.0.35
- Builder rows are now thin and compact, like single form lines. The row name, on/off toggle and settings gear sit on the same line as the three zones, zone padding and the gaps between rows are minimal, and the hover duplicate/settings/delete trio floats over the row above instead of reserving empty space inside every zone.
- Element chips stay square and icon-only, slightly smaller at 44px (40px on the mobile canvas). The same compact rows apply in the frontend editor drawer, which reuses the builder. Frontend header rendering is unchanged; this is builder UI only.

### 0.0.34
- Frontend editor is now full screen, WoodMart style: clicking "Edit on frontend" takes over the whole display. The WordPress dashboard sidebar and admin bar disappear for that moment, the page and header show at their exact full size (desktop is no longer scaled down), and the builder slides in as a bottom off-canvas drawer.
- The drawer collapses to a slim bar to reveal the full page and expands back up when you want to edit. Tablet and mobile previews keep their true 900 and 390 pixel widths, centered.
- A clear Back button in the top bar returns to the AuraHF builder and the WordPress dashboard. Leaving with unsaved changes still asks before discarding them, and Save still publishes to the whole website for all visitors. Live preview, preview page picker and the no-leak guarantee for unsaved work are unchanged.

### 0.0.33
- Mega menu image design refined: new "Image with Mega Menu" switch on the top-level item in Appearance > Menus (Built-in columns mode). Off is the normal mega menu, clean columns only. On adds a slim, tall image area on the right side of the panel.
- Menu columns stay clean: images no longer print inside menu items in the columns panel. Each category (column heading) can carry its own image; hovering that category smoothly crossfades the right image to the category image, caption and link target included. Links inside a category keep the category image unless they carry their own. The top-level item image is the resting image, and leaving the panel fades back to it. Reduced-motion preferences are respected.
- Existing panels that already had a side or hover image keep showing it (the switch starts on for them); saved above/beside images inside a columns panel now feed the right-side image instead of printing in the menu. Above/beside still print in a standard dropdown and the mobile drawer.

### 0.0.32
- Frontend editor: edit the header while looking at the real site. "Edit on frontend" in the builder toolbar (and beside every header in the Header manager) opens the same builder in a side panel with a live preview of your actual pages beside it.
- Preview page picker: switch the preview between the homepage, any published page, recent posts and products without leaving the editor or losing unsaved changes.
- True device previews: the Desktop, Tablet and Mobile switcher edits that device layout and previews it at its real width (1280, 900 and 390 pixels, scaled to fit), so breakpoints behave exactly like the live site.
- Every change (elements, settings, rows) appears in the preview immediately, rendered by the server from your unsaved layout. Nothing is published until Save, visitors never see work in progress, and leaving with unsaved changes asks before discarding them. The regular builder also warns before closing with unsaved changes now.

### 0.0.31
- Mega menu design modes in Appearance > Menus. Every top-level menu item now picks how its panel works: None (standard dropdown), Built-in columns, or Elementor template. Existing Elementor template mega menus keep working exactly as before.
- Built-in columns builds the panel from the menu itself, no Elementor needed: each child with sub-items becomes a column with a heading and links, children without sub-items collect into one simple link list column, and deeper levels flatten into their column indented.
- Menu item images: any item can carry a clickable image from the media library. Inside the panel it sits above the link or beside the link, or it becomes a hover-synced featured image: hovering different links swaps the big image, its caption and its link target on the right side of the panel. A top-level item image is the panel side image and the resting state of the featured area.
- Panel width per item: Contained or Full width of header, for both the columns and the Elementor template panel.
- Tablet menus get the same dropdown and mega panel behavior as desktop, and the caret opens the panel by tap. In the mobile drawer the columns stack inside the accordion and the featured image hides, so nothing overflows.

### 0.0.30
- The Templates screen is live: four ready made header presets (Base, eCommerce, Double Menu, Minimal), each with a drawn preview of its layout. Use this template creates a brand new header from the preset and opens it in the builder. Your existing headers, the default header and assignments stay exactly as they are.
- Every preset ships with all three device layouts ready: desktop gets the full design, tablet and mobile get their own hamburger layouts. Base has a top bar with social icons and search, account and cart on the right. eCommerce has an announcement bar, a wide product search, account, wishlist and cart with subtotal, and a categories and menu row; on tablet and mobile the search moves to its own row under the main header. Double Menu has a utility menu row on top, logo with call and action buttons, and the main menu underneath. Minimal is one clean row: logo left, menu right.
- Presets pick up your first menu and custom logo automatically, and social icons start from the default profile links, ready to replace with your own.
- A search element in the center zone now stretches to a proper wide search field instead of staying a small box.

### 0.0.29
- Desktop, tablet and mobile now have fully separate header layouts and settings. The device switcher in the builder selects which layout you are editing: elements, logo, row heights and row colors can all differ per device, and a change made with one device selected never touches the other two. The frontend renders the matching variant per breakpoint (desktop 1025px and above, tablet 768 to 1024px, mobile 767px and below).
- Building once still populates all three devices: a new header starts with the same design on desktop, tablet and mobile, and the Tablet and Mobile screens have a "Copy Desktop layout" button to restart from the desktop design at any time.
- Existing headers migrate automatically with no visual change: desktop keeps the saved layout exactly, tablet and mobile start from the left and right zones (what smaller screens showed before), the old mobile row height and logo mobile width become the tablet and mobile values, and Hide on desktop / Hide on mobile become that row being off on those devices. The row checkbox per device replaces the old hide switches, and each device sets its own row height and logo width, so the separate mobile height and mobile logo width fields are gone.
- The AI CSS prompt now describes all three device layouts and their wrapper classes.

### 0.0.28
- Tablet device mode in the builder: a Tablet button between Desktop and Mobile narrows the canvas to tablet width with the center zones hidden, like the real site between 768px and 1024px.
- Element chips are now square icon-only tiles sitting side by side in every device preview, never stacked. Hovering a chip floats three actions above it: duplicate on the left, the settings gear in the middle, and a red delete on the right. The element name shows as a tooltip.
- The builder version pill now shows the real plugin version.

### 0.0.27
- Social icons now sit in one perfectly even row at one visual size: the Facebook glyph was rendering smaller than the others and is now optically matched.
- Hover animation choices grew from four to the popular Elementor family: None, Float, Sink, Grow, Shrink, Pulse, Bounce, Wobble, Rotate and Fill, on social icons and the cart, wishlist, compare and account icons.

### 0.0.26
- A real color picker everywhere a color is chosen: click the color box and pick from preset colors, the color area and hue slider, or type a HEX or RGB value and watch it apply. Automatic keeps the inherited color. This replaces the plain hex text boxes that were glitchy and hard to use.
- Icon widgets (social icons, cart, wishlist, compare, account) gained an Icon style section: shape choices Plain, Circle filled, Ring outline and Rounded square, an icon color, a hover color, and hover animations None, Lift up, Zoom and Fill background.

### 0.0.25
- Saving a header now shows a loading veil while it saves, then a big "Header saved and published" confirmation in the center of the screen, instead of only a small note in the corner.
- The Assign panel can be closed with its new close button, and it closes on its own right after Save assignments, returning the list to its initial state.
- Dropdown rows are full-width steps: clicking anywhere in a submenu, categories or mobile drawer row opens the item, not only clicking its text. A very light line separates the rows and the hover state fills the whole row so the selectable item is clear.
- Sticky header animation choices in Settings, Sticky header: Slide down, Hide on scroll down and show on scroll up, Shrink smoothly, and Fade in.

### 0.0.24
- The previous header now really disappears. A header built with Elementor Theme Builder (or the Header Footer Elementor plugin) used to stay on the page next to the AuraHF header, because it renders outside the theme's header hooks. Its wrappers are now suppressed on every theme while the AuraHF header is active, and the same applies to an Elementor-built footer once an AuraHF footer is active.
- Fixed: hovering the menu no longer paints every menu item with the hover color. Only the item under the cursor changes now.
- Fixed: a freshly placed Social Icons element shows its icons right away. It used to render an empty, invisible bar until every profile URL was typed in by hand.

### 0.0.23
- The Account, Wishlist and Compare elements now have the same Display setting the Cart element already had: show the text only, the icon only, or both together.
- Fixed: clearing the label on those three elements now really hides the text. Before, the default words (My Account, Wishlist, Compare) quietly came back on the page.

### 0.0.22
- The menu Background (pill) hover style now actually works: the builder offered it, but the frontend rule was missing, so hovering only changed the text color. Top level items now get a rounded accent background with white text on hover.
- The remaining header buttons are sealed off from theme button styles, the same fix the search bar got in 0.0.21: the submenu caret, the categories dropdown trigger (designed as a solid accent button) and the mobile menu toggle, so themes no longer repaint them with their own button colors and borders.

### 0.0.21
- Search bar styling is now sealed off from the active theme. Some themes paint every button and input on the page with their own borders and colors, which leaked into the header search box and showed a colored box around the search icon. The search field, input and icon button now carry their own complete styling, so the search bar looks the same clean way on every theme.

### 0.0.20
- One header only, on any theme. While AuraHF is active and a header is published in the builder, the theme's own header is fully taken over, so the two never show together. Hello Elementor, Astra, GeneratePress and Kadence hand their header spot over through their own hooks, block themes get their header template part swapped for the AuraHF header, and every other classic theme has its header wrappers hidden while the AuraHF header prints at the top of the page. Deactivate the plugin and the theme header comes straight back.

### 0.0.19
- New tagline: the plugin is now **AuraHF - All in One Header & Footer Builder**, in the plugin name and this README. The name says what the plugin is growing into: the header builder, the footer builder and the mega menu tools, all in one place.
- The README header now shows the clean lockup without a tagline line, so no old wording stays baked into the logo image.

### 0.0.18
- New sidebar menu icon, drawn as a simple vector glyph in the style of the logo (the blue A with the green swoosh), the same way the built in WordPress menu icons are made, so it stays crisp and clear at menu size.
- The sidebar menu name is now just AuraHF, so it fits on one line instead of wrapping.

### 0.0.17
- The WordPress sidebar menu icon is now a transparent glyph in the style of the logo, with no white box around it, so it sits in the admin menu the same way the built in WordPress icons do. The logos inside the plugin screens and the builder are unchanged.

### 0.0.16
- The small logo used on the plugin screens and inside the Header Builder no longer carries the tagline line; it is just the symbol and the AuraHF name, so it stays clean at small sizes. The full logo at the top of this README is unchanged.

### 0.0.15
- The Header Builder shows the colorful logo again, the same lockup as the plugin screens. The dark rounded variant stays in the plugin as a small compressed alternate asset, ready to use.

### 0.0.14
- The logo images are optimized down to the sizes they are actually shown at: the four logo files drop from about 370 KB in total to about 113 KB, so the plugin and the dashboard stay light. The logos look the same on screen.

### 0.0.13
- Two logo variants, each where it reads best: the colorful logo stays in the WordPress dashboard (admin menu icon and the plugin screens, where its colors stand out), and the dark rounded logo now sits inside the Header Builder as its badge, a compact dark tile that stays sharp next to the builder title.

### 0.0.12
- The final AuraHF logo artwork (the 4K master) now ships with the plugin, as optimized images: the symbol in the WordPress admin menu, the full lockup at the top of the Header Builder and on the Templates, Header, Footer and Custom CSS & AI Prompt screens, and the full logo at the top of this README.

### 0.0.11
- The official AuraHF logo is now part of the plugin: it sits in the WordPress admin menu as the menu icon (symbol version), at the top of the Header Builder, and on the Templates, Header, Footer and Custom CSS & AI Prompt screens. It also tops this README.

### 0.0.10
- Simpler menu: one top level Aura Header/Footer menu with exactly four entries: Templates, Header, Footer and Custom CSS & AI Prompt. The Elementor Templates list and Add New Template screens are gone, and so is the Elementor canvas header engine: the visual builder is the header engine.
- Templates is new: ready made header designs will be added there in the next update; the screen already shows the first four presets (Base, eCommerce, Double Menu, Minimal) as coming soon.
- Footer is new as its own page: create the site footer, open it in Elementor, or switch it off, all from one card. Existing footers keep working exactly as before.
- The Header Builder screen no longer sits in the menu; it opens from the Header list through Edit, like other builders.

### 0.0.09
- Multiple headers: a new Headers manager (Aura Header/Footer, Headers) lists every saved header with search by name, Add new header, Edit, Duplicate, Set as default (gold star), Delete, Export to a JSON file and Import header from one. The layout you already had becomes the Main Header, untouched.
- The builder now edits one header at a time: a top strip with a back arrow to the manager, an editable header name, and a Default header badge (or a Set as default button). Saving stores the layout under that header only.
- Header assignments: from the manager, a header can be assigned to specific pages, posts or products, or to a whole content type (Pages, Posts, Products). A specific item wins over a content type, which wins over the site default header.

### 0.0.08
- All settings popups rebuilt in the reference style: light window, tabs, gray section cards, segmented option buttons, toggle switches and sliders, with the Save button at the bottom.
- Row settings (gear on each row) now open a Configure Row settings popup: General tab with row height and row height on mobile sliders plus Hide on desktop and Hide on mobile toggles, Style tab with a Dark/Light text color scheme, background color, background image upload, text, accent and border colors. The hide toggles and mobile height work on the real site.
- New Settings button in the toolbar opens Configure Header settings: General tab with Make it overlap, Make it boxed, Full width header and Header dropdowns dark toggles, and a Sticky header tab holding the sticky options that used to sit in the strip. All four toggles change the real header.
- The add element popup is now titled Add element to this section, with a live search box and icon cards for every element.
- Element settings popups use the same tabbed design. The main menu Style tab gains item style (Default, Underline, Background), alignment and gap controls that apply on the site, and the cart gains a Display control (Text, Text with subtotal, Icon, Icon with subtotal, Icon with text) that changes how the cart link renders.

### 0.0.07
- The builder now follows the reference layout: a light white toolbar, row cards with a small label line on top (enable checkbox, green status dot, row name, settings gear at the right), and full width light gray zones with no left name column.
- Elements are black icon chips with a small icon before the name, flowing side by side inside the zone. The chip gear and remove cross appear on hover, and drag and drop reordering still works.
- Empty zones show a centered plus that opens the element catalog, and the Save button moved to a bottom action bar like the reference.

### 0.0.06
- The row checkbox and the row settings gear moved out of the title line onto the top corners of each row: checkbox on the top-left corner, gear on the top-right corner, on all three rows.

### 0.0.05
- Element boxes are now small square tiles in the WoodMart builder style, no longer pill shaped, and the move arrow buttons are gone.
- Elements are rearranged by drag and drop: drag a tile beside another one to reorder it, within its zone or into a different zone or row. A blue edge shows where the tile will land.
- The settings gear now sits inside the tile, and clicking the tile still opens the settings popup with all colors and effects.

### 0.0.04
- Elements inside a zone are now small boxes in a single horizontal line, side by side exactly like they appear on the real site, never stacked one under another in the builder.
- Clicking an element box opens its settings popup (the gear button does the same), and the remove cross now sits raised on the top corner of each box.
- Rows slimmed a little further with tighter zone padding.

### 0.0.03
- Builder rows are now slim single-line strips: the row name sits on the left and the three zones run side by side on the same line, so all three rows together take about the space one row card used before. No more long scrolling to reach Save.
- Row settings (height, background, text and accent colors) moved into a small panel that opens from the gear button on each row strip.
- Zone labels now sit on the zone box border like a caption, and element chips are more compact.

### 0.0.02
- Builder interface rebuilt around one single layout: each row now shows its left, center and right zones side by side in one line, so the whole header fits on one screen with far less scrolling.
- The Desktop / Mobile toggle is now a preview only. Mobile preview narrows the canvas to phone width and hides the center zones, exactly like the real site; there is no separate mobile layout to design or keep in sync, and the Generate Mobile Layout button is gone.
- On the frontend the same single layout is rendered once: at 1024px and below the center zone is hidden, the hamburger appears, the logo uses its mobile width and the call button shrinks to a round icon.
- Configs saved by 0.0.01 are migrated automatically: the old desktop layout becomes the single layout, and a hamburger that only existed in the old mobile layout is carried into the same row and zone.
- The AI prompt now describes the single layout and the new responsive behavior.

### 0.0.01
- Initial public release.
- Visual header builder: 3 rows (Top Bar, Main Header, Bottom Header), each with left, center and right zones, a Desktop / Mobile device toggle with a narrowed phone width canvas in mobile mode, and a round plus button in every zone corner that opens the element catalog as a popup grid.
- **Generate Mobile Layout** button builds the mobile zones automatically from the desktop layout.
- 16 elements: logo, main menu with mega menu support, categories dropdown, smart call button (Only Icon or Icon with Number, your choice per device), search, socials, CTA button, mobile burger, Elementor block, **Spacer** (pixel width), **Divider**, **WooCommerce Cart** (live count badge and subtotal via cart fragments), **Wishlist**, **Compare**, **My Account**, and **Custom Text**.
- Per-element style settings: text color, hover color, font size, icon size and spacing, stored per element instance.
- Dynamic CSS generator emits per-instance rules from the saved layout, with mobile rules inside `@media (max-width: 1024px)`, attached to the frontend header stylesheet.
- Header AI prompt includes the actual layout structure, the fixed class map, the breakpoints, the real generated dynamic CSS and the current custom CSS.
- Footer section on the Custom CSS page: separate footer Custom CSS editor (option `ahf_footer_custom_css`) and a footer AI prompt describing the footer wrapper and the active Elementor footer template.
- Elementor header and footer templates, plus theme compatibility for Hello Elementor, Astra, GeneratePress and Kadence.

## License

Licensed under the [GPL-2.0-or-later](LICENSE).
