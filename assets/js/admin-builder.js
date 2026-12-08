(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		const app = document.getElementById('ahf-builder-app');
		if (!app || typeof AuraHFBuilderData === 'undefined') return;

		let state = JSON.parse(JSON.stringify(AuraHFBuilderData.config));
		let activeDevice = 'desktop';

		const ELEMENT_CATALOG = {
			logo: { name: 'Brand Logo', desc: 'Site logo image or site name' },
			main_menu: { name: 'Main & Mega Menu', desc: 'WordPress menu with mega dropdowns' },
			categories_menu: { name: 'Categories Dropdown', desc: 'Vertical browse categories menu' },
			search: { name: 'Search Bar', desc: 'Site search form' },
			cart: { name: 'Cart', desc: 'WooCommerce cart with live count badge' },
			wishlist: { name: 'Wishlist', desc: 'Wishlist link with optional count' },
			compare: { name: 'Compare', desc: 'Product compare link with optional count' },
			account: { name: 'My Account', desc: 'WooCommerce account or login link' },
			call_button: { name: 'Smart Call Button', desc: 'Full number on desktop, icon on mobile' },
			cta_button: { name: 'CTA Button', desc: 'Custom label and link button' },
			socials: { name: 'Social Icons', desc: 'Facebook, Instagram, YouTube, LinkedIn' },
			spacer: { name: 'Spacer', desc: 'Adjustable empty gap in pixels' },
			divider: { name: 'Divider', desc: 'Thin vertical separator line' },
			text: { name: 'Text', desc: 'Short custom text or note' },
			mobile_burger: { name: 'Mobile Hamburger', desc: 'Opens the mobile drawer menu' },
			elementor_block: { name: 'Elementor Template', desc: 'Any saved Elementor template' }
		};

		const ROW_LABELS = {
			top_bar: 'Top Bar',
			main_header: 'Main Header',
			bottom_header: 'Bottom Header'
		};

		const ICON_DESKTOP = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>';
		const ICON_MOBILE = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect><line x1="12" y1="18" x2="12.01" y2="18"></line></svg>';

		function elName(type) {
			return (ELEMENT_CATALOG[type] && ELEMENT_CATALOG[type].name) || type;
		}

		function showToast(msg) {
			const existing = document.querySelector('.ahf-toast');
			if (existing) existing.remove();
			const toast = document.createElement('div');
			toast.className = 'ahf-toast';
			toast.textContent = msg;
			document.body.appendChild(toast);
			setTimeout(function () { toast.remove(); }, 3000);
		}

		function escHtml(str) {
			return String(str || '').replace(/[&<>"']/g, function (m) {
				return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[m];
			});
		}

		function firstMenuSlug() {
			return AuraHFBuilderData.menus[0] ? AuraHFBuilderData.menus[0].slug : '';
		}

		function defaultSettingsFor(type) {
			const base = {
				label: '',
				menu_slug: firstMenuSlug(),
				hover_style: 'underline',
				button_style: 'solid'
			};
			switch (type) {
				case 'logo':
					base.logo_width = 150;
					base.mobile_width = 120;
					break;
				case 'categories_menu':
					base.label = 'Browse Categories';
					break;
				case 'call_button':
					base.label = 'Call Us';
					base.phone = '+1 (800) 555-0199';
					break;
				case 'search':
					base.label = 'Search...';
					break;
				case 'cta_button':
					base.label = 'Get Started';
					base.url = '#';
					break;
				case 'cart':
					base.label = 'Cart';
					base.show_count = true;
					base.show_subtotal = false;
					break;
				case 'wishlist':
					base.label = 'Wishlist';
					base.url = '#';
					base.show_count = false;
					break;
				case 'compare':
					base.label = 'Compare';
					base.url = '#';
					base.show_count = false;
					break;
				case 'account':
					base.label = 'My Account';
					break;
				case 'spacer':
					base.width = 24;
					base.mobile_width = 0;
					break;
				case 'divider':
					base.divider_height = 24;
					base.divider_color = '#cbd5e1';
					break;
				case 'text':
					base.text = 'Free shipping on orders over $50';
					break;
			}
			return base;
		}

		function render() {
			let html = '';

			// Top Bar Shell
			html += '<div class="ahf-topbar-shell">';
			html += '  <div class="ahf-brand-badge">';
			html += '    <h1>AuraHF Visual Header Builder</h1>';
			html += '    <span class="ahf-brand-pill">v2.0</span>';
			html += '  </div>';
			html += '  <div class="ahf-toolbar-controls">';
			html += '    <div class="ahf-device-switcher" role="group" aria-label="Device preview">';
			html += '      <button type="button" class="ahf-device-btn ' + (activeDevice === 'desktop' ? 'is-active' : '') + '" data-device="desktop">' + ICON_DESKTOP + '<span>Desktop</span></button>';
			html += '      <button type="button" class="ahf-device-btn ' + (activeDevice === 'mobile' ? 'is-active' : '') + '" data-device="mobile">' + ICON_MOBILE + '<span>Mobile</span></button>';
			html += '    </div>';
			html += '    <button type="button" id="ahf-gen-mobile-btn" class="ahf-action-btn" title="Build the mobile layout automatically from your desktop layout">Generate Mobile Layout</button>';
			html += '    <a href="' + escHtml(AuraHFBuilderData.cssPageUrl) + '" class="ahf-action-btn">AI Prompt & Custom CSS</a>';
			html += '    <button type="button" id="ahf-save-builder-btn" class="ahf-save-btn">Save Header Layout</button>';
			html += '  </div>';
			html += '</div>';

			// Global Header & Sticky Settings Strip
			html += '<div class="ahf-settings-strip">';
			html += '  <div class="ahf-strip-group">';
			html += '    <label><strong>Active Header Engine:</strong> ';
			html += '      <select id="ahf-mode-select">';
			html += '        <option value="visual"' + (state.mode === 'visual' ? ' selected' : '') + '>Visual 3-Row Header Builder</option>';
			html += '        <option value="elementor"' + (state.mode === 'elementor' ? ' selected' : '') + '>Full Elementor Canvas Header</option>';
			html += '      </select>';
			html += '    </label>';
			html += '  </div>';
			html += '  <div class="ahf-strip-group">';
			html += '    <label><input type="checkbox" id="ahf-sticky-enabled"' + (state.sticky.enabled ? ' checked' : '') + '> <strong>Enable Sticky Main Header</strong></label>';
			html += '    <label>Sticky Height (px): <input type="number" id="ahf-sticky-height" min="48" max="150" value="' + escHtml(state.sticky.height) + '" style="width:65px;"></label>';
			html += '    <label>Sticky BG: <input type="color" id="ahf-sticky-bg" value="' + escHtml(state.sticky.bg_color) + '"></label>';
			html += '  </div>';
			html += '</div>';

			if (activeDevice === 'mobile') {
				html += '<div class="ahf-device-note">You are editing the <strong>Mobile layout</strong> (1024px and below). The canvas is narrowed to a phone width, like a real device preview.</div>';
			}

			// 3 Rows Canvas
			html += '<div class="ahf-canvas-body' + (activeDevice === 'mobile' ? ' ahf-canvas-narrow' : '') + '">';
			['top_bar', 'main_header', 'bottom_header'].forEach(function (rowKey) {
				const row = state.rows[rowKey];
				html += '<div class="ahf-row-card ' + (row.enabled ? '' : 'is-disabled') + '" data-row="' + rowKey + '">';
				html += '  <div class="ahf-row-header">';
				html += '    <div class="ahf-row-title">';
				html += '      <input type="checkbox" class="ahf-row-toggle" data-row="' + rowKey + '"' + (row.enabled ? ' checked' : '') + '>';
				html += '      <span>' + escHtml(ROW_LABELS[rowKey]) + '</span>';
				html += '    </div>';
				html += '    <div class="ahf-row-controls">';
				html += '      <label>Height: <input type="number" class="ahf-row-prop" data-row="' + rowKey + '" data-prop="height" value="' + escHtml(row.height) + '">px</label>';
				html += '      <label>BG: <input type="color" class="ahf-row-prop" data-row="' + rowKey + '" data-prop="bg_color" value="' + escHtml(row.bg_color) + '"></label>';
				html += '      <label>Text: <input type="color" class="ahf-row-prop" data-row="' + rowKey + '" data-prop="text_color" value="' + escHtml(row.text_color) + '"></label>';
				html += '      <label>Accent: <input type="color" class="ahf-row-prop" data-row="' + rowKey + '" data-prop="accent_color" value="' + escHtml(row.accent_color) + '"></label>';
				html += '    </div>';
				html += '  </div>';

				html += '  <div class="ahf-zones-grid">';
				['left', 'center', 'right'].forEach(function (zoneKey) {
					const items = (row.layout[activeDevice] && row.layout[activeDevice][zoneKey]) || [];
					html += '    <div class="ahf-zone-box">';
					html += '      <button type="button" class="ahf-add-el-btn ahf-zone-plus" data-row="' + rowKey + '" data-zone="' + zoneKey + '" title="Add element to the ' + zoneKey + ' zone" aria-label="Add element">+</button>';
					html += '      <div class="ahf-zone-label">';
					html += '        <span>' + zoneKey + ' Zone</span>';
					html += '      </div>';
					html += '      <div class="ahf-elements-list">';
					items.forEach(function (el, idx) {
						html += '        <div class="ahf-el-chip">';
						html += '          <span>' + escHtml(elName(el.type)) + '</span>';
						html += '          <span class="ahf-el-chip-actions">';
						html += '            <button type="button" class="ahf-move-el" data-row="' + rowKey + '" data-zone="' + zoneKey + '" data-idx="' + idx + '" data-dir="-1" title="Move earlier">&#8592;</button>';
						html += '            <button type="button" class="ahf-move-el" data-row="' + rowKey + '" data-zone="' + zoneKey + '" data-idx="' + idx + '" data-dir="1" title="Move later">&#8594;</button>';
						html += '            <button type="button" class="ahf-edit-el" data-row="' + rowKey + '" data-zone="' + zoneKey + '" data-idx="' + idx + '" title="Configure">&#9881;</button>';
						html += '            <button type="button" class="ahf-del-el" data-row="' + rowKey + '" data-zone="' + zoneKey + '" data-idx="' + idx + '" title="Remove">&times;</button>';
						html += '          </span>';
						html += '        </div>';
					});
					html += '      </div>';
					html += '    </div>';
				});
				html += '  </div>';
				html += '</div>';
			});
			html += '</div>';

			app.innerHTML = html;
			bindEvents();
		}

		function openAddModal(rowKey, zoneKey) {
			const modal = document.createElement('div');
			modal.className = 'ahf-modal-backdrop';
			let gridHtml = '<div class="ahf-catalog-grid">';
			Object.keys(ELEMENT_CATALOG).forEach(function (type) {
				gridHtml += '<button type="button" class="ahf-catalog-item" data-type="' + type + '">'
					+ '<span class="ahf-catalog-name">' + escHtml(ELEMENT_CATALOG[type].name) + '</span>'
					+ '<span class="ahf-catalog-desc">' + escHtml(ELEMENT_CATALOG[type].desc) + '</span>'
					+ '</button>';
			});
			gridHtml += '</div>';

			modal.innerHTML = '<div class="ahf-modal-card ahf-modal-wide">' +
				'<div class="ahf-modal-head"><h3>Add Element &mdash; ' + escHtml(ROW_LABELS[rowKey]) + ' / ' + escHtml(zoneKey) + ' zone</h3><button type="button" class="ahf-modal-close" style="background:none;border:none;color:#fff;font-size:20px;cursor:pointer;">&times;</button></div>' +
				'<div class="ahf-modal-body">' + gridHtml + '</div>' +
				'</div>';

			document.body.appendChild(modal);

			modal.querySelector('.ahf-modal-close').addEventListener('click', function () { modal.remove(); });
			modal.addEventListener('click', function (e) { if (e.target === modal) modal.remove(); });
			modal.querySelectorAll('.ahf-catalog-item').forEach(function (btn) {
				btn.addEventListener('click', function () {
					const type = btn.getAttribute('data-type');
					const newEl = {
						id: 'el_' + Math.floor(1000 + Math.random() * 9000),
						type: type,
						settings: defaultSettingsFor(type)
					};
					state.rows[rowKey].layout[activeDevice][zoneKey].push(newEl);
					modal.remove();
					render();
				});
			});
		}

		function styleFields(s) {
			let f = '<div class="ahf-form-section">Style (optional, blank = inherit)</div>';
			f += '<div class="ahf-form-row"><label>Text Color (hex, e.g. #0f172a)</label><input type="text" id="f-text-color" placeholder="#0f172a" value="' + escHtml(s.text_color || '') + '"></div>';
			f += '<div class="ahf-form-row"><label>Hover Color (hex)</label><input type="text" id="f-hover-color" placeholder="#2563eb" value="' + escHtml(s.hover_color || '') + '"></div>';
			f += '<div class="ahf-form-row"><label>Font Size (px, 0 = inherit)</label><input type="number" id="f-font-size" min="0" max="60" value="' + escHtml(s.font_size || 0) + '"></div>';
			f += '<div class="ahf-form-row"><label>Icon Size (px, 0 = inherit)</label><input type="number" id="f-icon-size" min="0" max="64" value="' + escHtml(s.icon_size || 0) + '"></div>';
			f += '<div class="ahf-form-row"><label>Side Spacing (px, margin on both sides)</label><input type="number" id="f-spacing" min="0" max="80" value="' + escHtml(s.spacing || 0) + '"></div>';
			return f;
		}

		function openEditModal(rowKey, zoneKey, idx) {
			const el = state.rows[rowKey].layout[activeDevice][zoneKey][idx];
			if (!el) return;
			const s = el.settings || {};

			const withStyle = ['logo', 'main_menu', 'categories_menu', 'call_button', 'search', 'socials', 'cta_button', 'mobile_burger', 'cart', 'wishlist', 'compare', 'account', 'text'];

			let fields = '';
			if (el.type === 'logo') {
				fields += '<div class="ahf-form-row"><label>Logo Image URL</label><input type="url" id="f-logo-url" value="' + escHtml(s.logo_url || '') + '"></div>';
				fields += '<div class="ahf-form-row"><button type="button" id="f-media-btn" class="button">Select From Media Library</button></div>';
				fields += '<div class="ahf-form-row"><label>Desktop Logo Width (px)</label><input type="number" id="f-logo-w" value="' + escHtml(s.logo_width || 150) + '"></div>';
				fields += '<div class="ahf-form-row"><label>Mobile Logo Width (px)</label><input type="number" id="f-mob-w" value="' + escHtml(s.mobile_width || 120) + '"></div>';
			} else if (el.type === 'main_menu' || el.type === 'categories_menu' || el.type === 'mobile_burger') {
				if (el.type === 'categories_menu') {
					fields += '<div class="ahf-form-row"><label>Categories Button Label</label><input type="text" id="f-label" value="' + escHtml(s.label || 'Browse Categories') + '"></div>';
				}
				if (el.type === 'main_menu') {
					fields += '<div class="ahf-form-row"><label>Hover Style</label><select id="f-hover-style"><option value="underline"' + (s.hover_style === 'underline' ? ' selected' : '') + '>Underline</option><option value="pill"' + (s.hover_style === 'pill' ? ' selected' : '') + '>Pill Background</option><option value="none"' + (s.hover_style === 'none' ? ' selected' : '') + '>None</option></select></div>';
				}
				fields += '<div class="ahf-form-row"><label>Select WordPress Menu</label><select id="f-menu">';
				AuraHFBuilderData.menus.forEach(function (m) {
					fields += '<option value="' + escHtml(m.slug) + '"' + (s.menu_slug === m.slug ? ' selected' : '') + '>' + escHtml(m.name) + '</option>';
				});
				fields += '</select></div>';
			} else if (el.type === 'call_button') {
				fields += '<div class="ahf-form-row"><label>Phone Number (Auto-morphs to Call Icon on Tablet/Mobile)</label><input type="text" id="f-phone" value="' + escHtml(s.phone || '+1 (800) 555-0199') + '"></div>';
				fields += '<div class="ahf-form-row"><label>Button Style</label><select id="f-btn-style"><option value="solid"' + (s.button_style === 'solid' ? ' selected' : '') + '>Solid Fill</option><option value="outline"' + (s.button_style === 'outline' ? ' selected' : '') + '>Outline</option><option value="soft"' + (s.button_style === 'soft' ? ' selected' : '') + '>Soft</option></select></div>';
			} else if (el.type === 'cta_button') {
				fields += '<div class="ahf-form-row"><label>Button Text</label><input type="text" id="f-label" value="' + escHtml(s.label || 'Get Started') + '"></div>';
				fields += '<div class="ahf-form-row"><label>Button Link URL</label><input type="url" id="f-url" value="' + escHtml(s.url || '#') + '"></div>';
				fields += '<div class="ahf-form-row"><label>Button Style</label><select id="f-btn-style"><option value="solid"' + (s.button_style === 'solid' ? ' selected' : '') + '>Solid Fill</option><option value="outline"' + (s.button_style === 'outline' ? ' selected' : '') + '>Outline</option><option value="soft"' + (s.button_style === 'soft' ? ' selected' : '') + '>Soft</option></select></div>';
			} else if (el.type === 'socials') {
				fields += '<div class="ahf-form-row"><label>Facebook URL</label><input type="url" id="f-fb" value="' + escHtml(s.facebook_url || '') + '"></div>';
				fields += '<div class="ahf-form-row"><label>Instagram URL</label><input type="url" id="f-ig" value="' + escHtml(s.instagram_url || '') + '"></div>';
				fields += '<div class="ahf-form-row"><label>YouTube URL</label><input type="url" id="f-yt" value="' + escHtml(s.youtube_url || '') + '"></div>';
				fields += '<div class="ahf-form-row"><label>LinkedIn URL</label><input type="url" id="f-li" value="' + escHtml(s.linkedin_url || '') + '"></div>';
			} else if (el.type === 'search') {
				fields += '<div class="ahf-form-row"><label>Search Placeholder</label><input type="text" id="f-label" value="' + escHtml(s.label || 'Search...') + '"></div>';
			} else if (el.type === 'elementor_block') {
				fields += '<div class="ahf-form-row"><label>Select Elementor Saved Template</label><select id="f-tpl">';
				AuraHFBuilderData.templates.forEach(function (t) {
					fields += '<option value="' + escHtml(t.id) + '"' + (Number(s.template_id) === Number(t.id) ? ' selected' : '') + '>' + escHtml(t.title) + '</option>';
				});
				fields += '</select></div>';
			} else if (el.type === 'spacer') {
				const w = Number(s.width || 24);
				fields += '<div class="ahf-form-row"><label>Spacer Width: <strong id="f-spacer-width-val">' + w + 'px</strong> (0 to 200)</label><input type="range" id="f-spacer-width" min="0" max="200" step="1" value="' + w + '"></div>';
				fields += '<p class="ahf-form-hint">Tip: for a different size on phones, switch the builder to Mobile view and set the width on the spacer placed in the mobile layout.</p>';
			} else if (el.type === 'divider') {
				fields += '<div class="ahf-form-row"><label>Divider Height (px)</label><input type="number" id="f-divider-height" min="8" max="120" value="' + escHtml(s.divider_height || 24) + '"></div>';
				fields += '<div class="ahf-form-row"><label>Divider Color (hex)</label><input type="text" id="f-divider-color" placeholder="#cbd5e1" value="' + escHtml(s.divider_color || '') + '"></div>';
			} else if (el.type === 'cart') {
				fields += '<div class="ahf-form-row"><label>Label (blank hides the text)</label><input type="text" id="f-label" value="' + escHtml(s.label || 'Cart') + '"></div>';
				fields += '<div class="ahf-form-row"><label><input type="checkbox" id="f-show-count"' + (s.show_count ? ' checked' : '') + '> Show live item count badge</label></div>';
				fields += '<div class="ahf-form-row"><label><input type="checkbox" id="f-show-subtotal"' + (s.show_subtotal ? ' checked' : '') + '> Show cart subtotal</label></div>';
				fields += '<p class="ahf-form-hint">The cart element only appears when WooCommerce is active. The count and subtotal refresh automatically after AJAX add to cart.</p>';
			} else if (el.type === 'wishlist' || el.type === 'compare') {
				fields += '<div class="ahf-form-row"><label>Label (blank hides the text)</label><input type="text" id="f-label" value="' + escHtml(s.label || '') + '"></div>';
				fields += '<div class="ahf-form-row"><label>Link URL (e.g. your wishlist or compare page)</label><input type="url" id="f-url" value="' + escHtml(s.url || '#') + '"></div>';
				fields += '<div class="ahf-form-row"><label><input type="checkbox" id="f-show-count"' + (s.show_count ? ' checked' : '') + '> Show count badge (starts at 0, your wishlist/compare plugin can update it)</label></div>';
			} else if (el.type === 'account') {
				fields += '<div class="ahf-form-row"><label>Label (blank hides the text)</label><input type="text" id="f-label" value="' + escHtml(s.label || 'My Account') + '"></div>';
				fields += '<p class="ahf-form-hint">Links to the WooCommerce My Account page when WooCommerce is active, otherwise to the WordPress profile or login page.</p>';
			} else if (el.type === 'text') {
				fields += '<div class="ahf-form-row"><label>Text (basic formatting tags allowed)</label><textarea id="f-text-content" rows="3">' + escHtml(s.text || '') + '</textarea></div>';
			}

			if (withStyle.indexOf(el.type) !== -1) {
				fields += styleFields(s);
			}

			const modal = document.createElement('div');
			modal.className = 'ahf-modal-backdrop';
			modal.innerHTML = '<div class="ahf-modal-card">' +
				'<div class="ahf-modal-head"><h3>Configure ' + escHtml(elName(el.type)) + '</h3><button type="button" class="ahf-modal-close" style="background:none;border:none;color:#fff;font-size:20px;cursor:pointer;">&times;</button></div>' +
				'<div class="ahf-modal-body">' + fields + '<button type="button" id="f-apply-btn" class="ahf-save-btn">Apply Settings</button></div>' +
				'</div>';

			document.body.appendChild(modal);

			modal.querySelector('.ahf-modal-close').addEventListener('click', function () { modal.remove(); });
			modal.addEventListener('click', function (e) { if (e.target === modal) modal.remove(); });

			const mediaBtn = modal.querySelector('#f-media-btn');
			if (mediaBtn && typeof wp !== 'undefined' && wp.media) {
				mediaBtn.addEventListener('click', function () {
					const frame = wp.media({ title: 'Select Header Logo', multiple: false });
					frame.on('select', function () {
						const attachment = frame.state().get('selection').first().toJSON();
						modal.querySelector('#f-logo-url').value = attachment.url;
					});
					frame.open();
				});
			}

			const spacerRange = modal.querySelector('#f-spacer-width');
			if (spacerRange) {
				spacerRange.addEventListener('input', function () {
					const val = modal.querySelector('#f-spacer-width-val');
					if (val) val.textContent = spacerRange.value + 'px';
				});
			}

			modal.querySelector('#f-apply-btn').addEventListener('click', function () {
				function val(id) { const n = modal.querySelector(id); return n ? n.value : null; }
				function num(id) { const v = val(id); return v === null ? null : Number(v); }
				function chk(id) { const n = modal.querySelector(id); return n ? n.checked : null; }

				if (val('#f-logo-url') !== null) s.logo_url = val('#f-logo-url');
				if (num('#f-logo-w') !== null) s.logo_width = num('#f-logo-w');
				if (num('#f-mob-w') !== null) s.mobile_width = num('#f-mob-w');
				if (val('#f-label') !== null) s.label = val('#f-label');
				if (val('#f-menu') !== null) s.menu_slug = val('#f-menu');
				if (val('#f-hover-style') !== null) s.hover_style = val('#f-hover-style');
				if (val('#f-phone') !== null) s.phone = val('#f-phone');
				if (val('#f-btn-style') !== null) s.button_style = val('#f-btn-style');
				if (val('#f-url') !== null) s.url = val('#f-url');
				if (val('#f-fb') !== null) s.facebook_url = val('#f-fb');
				if (val('#f-ig') !== null) s.instagram_url = val('#f-ig');
				if (val('#f-yt') !== null) s.youtube_url = val('#f-yt');
				if (val('#f-li') !== null) s.linkedin_url = val('#f-li');
				if (num('#f-tpl') !== null) s.template_id = num('#f-tpl');
				if (num('#f-spacer-width') !== null) s.width = num('#f-spacer-width');
				if (num('#f-divider-height') !== null) s.divider_height = num('#f-divider-height');
				if (val('#f-divider-color') !== null) s.divider_color = val('#f-divider-color');
				if (chk('#f-show-count') !== null) s.show_count = chk('#f-show-count');
				if (chk('#f-show-subtotal') !== null) s.show_subtotal = chk('#f-show-subtotal');
				if (val('#f-text-content') !== null) s.text = val('#f-text-content');
				if (val('#f-text-color') !== null) s.text_color = val('#f-text-color');
				if (val('#f-hover-color') !== null) s.hover_color = val('#f-hover-color');
				if (num('#f-font-size') !== null) s.font_size = num('#f-font-size');
				if (num('#f-icon-size') !== null) s.icon_size = num('#f-icon-size');
				if (num('#f-spacing') !== null) s.spacing = num('#f-spacing');

				el.settings = s;
				modal.remove();
				render();
			});
		}

		function findDesktopElement(types) {
			const rowOrder = ['main_header', 'top_bar', 'bottom_header'];
			for (let r = 0; r < rowOrder.length; r++) {
				const layout = state.rows[rowOrder[r]].layout.desktop;
				const zones = ['left', 'center', 'right'];
				for (let z = 0; z < zones.length; z++) {
					const items = layout[zones[z]] || [];
					for (let i = 0; i < items.length; i++) {
						if (types.indexOf(items[i].type) !== -1) return items[i];
					}
				}
			}
			return null;
		}

		function cloneForMobile(el) {
			const copy = JSON.parse(JSON.stringify(el));
			copy.id = (copy.id || 'el') + '_m';
			return copy;
		}

		function generateMobileLayout() {
			const logo = findDesktopElement(['logo']);
			const call = findDesktopElement(['call_button']);
			const socials = findDesktopElement(['socials']);
			const cart = findDesktopElement(['cart']);
			const search = findDesktopElement(['search']);
			const burgerSrc = findDesktopElement(['mobile_burger']);
			const menuSrc = findDesktopElement(['main_menu']);

			let burger;
			if (burgerSrc) {
				burger = cloneForMobile(burgerSrc);
			} else {
				burger = {
					id: 'el_mob_gen_burger',
					type: 'mobile_burger',
					settings: { menu_slug: (menuSrc && menuSrc.settings && menuSrc.settings.menu_slug) || firstMenuSlug() }
				};
			}

			const right = [burger];
			[call, socials, cart, search].forEach(function (found) {
				if (found) right.push(cloneForMobile(found));
			});

			state.rows.main_header.layout.mobile = {
				left: logo ? [cloneForMobile(logo)] : [],
				center: [],
				right: right
			};
			state.rows.top_bar.layout.mobile = { left: [], center: [], right: [] };
			state.rows.bottom_header.layout.mobile = { left: [], center: [], right: [] };

			activeDevice = 'mobile';
			render();
			showToast('Mobile layout generated from desktop: logo on the left, menu, call, socials, cart and search on the right. Review it, then Save.');
		}

		function bindEvents() {
			app.querySelectorAll('.ahf-device-btn').forEach(function (btn) {
				btn.addEventListener('click', function () {
					activeDevice = btn.getAttribute('data-device');
					render();
				});
			});

			const genBtn = app.querySelector('#ahf-gen-mobile-btn');
			if (genBtn) {
				genBtn.addEventListener('click', generateMobileLayout);
			}

			app.querySelector('#ahf-mode-select').addEventListener('change', function (e) {
				state.mode = e.target.value;
			});

			app.querySelector('#ahf-sticky-enabled').addEventListener('change', function (e) {
				state.sticky.enabled = e.target.checked;
			});

			app.querySelector('#ahf-sticky-height').addEventListener('change', function (e) {
				state.sticky.height = Number(e.target.value);
			});

			app.querySelector('#ahf-sticky-bg').addEventListener('change', function (e) {
				state.sticky.bg_color = e.target.value;
			});

			app.querySelectorAll('.ahf-row-toggle').forEach(function (chk) {
				chk.addEventListener('change', function () {
					const r = chk.getAttribute('data-row');
					state.rows[r].enabled = chk.checked;
					render();
				});
			});

			app.querySelectorAll('.ahf-row-prop').forEach(function (inp) {
				inp.addEventListener('change', function () {
					const r = inp.getAttribute('data-row');
					const p = inp.getAttribute('data-prop');
					state.rows[r][p] = inp.type === 'number' ? Number(inp.value) : inp.value;
				});
			});

			app.querySelectorAll('.ahf-add-el-btn').forEach(function (btn) {
				btn.addEventListener('click', function () {
					openAddModal(btn.getAttribute('data-row'), btn.getAttribute('data-zone'));
				});
			});

			app.querySelectorAll('.ahf-edit-el').forEach(function (btn) {
				btn.addEventListener('click', function () {
					openEditModal(btn.getAttribute('data-row'), btn.getAttribute('data-zone'), Number(btn.getAttribute('data-idx')));
				});
			});

			app.querySelectorAll('.ahf-del-el').forEach(function (btn) {
				btn.addEventListener('click', function () {
					const r = btn.getAttribute('data-row');
					const z = btn.getAttribute('data-zone');
					const i = Number(btn.getAttribute('data-idx'));
					state.rows[r].layout[activeDevice][z].splice(i, 1);
					render();
				});
			});

			app.querySelectorAll('.ahf-move-el').forEach(function (btn) {
				btn.addEventListener('click', function () {
					const r = btn.getAttribute('data-row');
					const z = btn.getAttribute('data-zone');
					const i = Number(btn.getAttribute('data-idx'));
					const j = i + Number(btn.getAttribute('data-dir'));
					const arr = state.rows[r].layout[activeDevice][z];
					if (j < 0 || j >= arr.length) return;
					const tmp = arr[i];
					arr[i] = arr[j];
					arr[j] = tmp;
					render();
				});
			});

			app.querySelector('#ahf-save-builder-btn').addEventListener('click', function () {
				const formData = new FormData();
				formData.append('action', 'ahf_save_header_builder');
				formData.append('nonce', AuraHFBuilderData.nonce);
				formData.append('config', JSON.stringify(state));

				fetch(AuraHFBuilderData.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: formData
				})
				.then(function (res) { return res.json(); })
				.then(function (data) {
					if (data.success) {
						state = data.data.config;
						showToast(data.data.message);
					} else {
						showToast((data.data && data.data.message) || 'Error saving header layout.');
					}
				})
				.catch(function () {
					showToast('Network error while saving.');
				});
			});
		}

		render();
	});
})();
