(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		const app = document.getElementById('ahf-builder-app');
		if (!app || typeof AuraHFBuilderData === 'undefined') return;

		let state = JSON.parse(JSON.stringify(AuraHFBuilderData.config));
		let activeDevice = 'desktop';

		const ELEMENT_CATALOG = {
			logo: 'Brand Logo',
			main_menu: 'Main & Mega Menu',
			categories_menu: 'Categories Dropdown',
			call_button: 'Smart Call Button',
			search: 'Search Bar',
			socials: 'Social Icons',
			cta_button: 'CTA Button',
			mobile_burger: 'Mobile Hamburger',
			elementor_block: 'Elementor Template'
		};

		const ROW_LABELS = {
			top_bar: 'Top Bar Row',
			main_header: 'Main Header Row',
			bottom_header: 'Bottom Header Row'
		};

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

		function render() {
			let html = '';

			// Top Bar Shell
			html += '<div class="ahf-topbar-shell">';
			html += '  <div class="ahf-brand-badge">';
			html += '    <h1>AuraHF Visual Header Builder</h1>';
			html += '    <span class="ahf-brand-pill">WoodMart-Style Engine</span>';
			html += '  </div>';
			html += '  <div class="ahf-toolbar-controls">';
			html += '    <div class="ahf-device-switcher">';
			html += '      <button type="button" class="ahf-device-btn ' + (activeDevice === 'desktop' ? 'is-active' : '') + '" data-device="desktop">Desktop Layout</button>';
			html += '      <button type="button" class="ahf-device-btn ' + (activeDevice === 'mobile' ? 'is-active' : '') + '" data-device="mobile">Tablet & Mobile Layout</button>';
			html += '    </div>';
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

			// 3 Rows Canvas
			html += '<div class="ahf-canvas-body">';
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
					html += '      <div class="ahf-zone-label">';
					html += '        <span>' + zoneKey + ' Zone</span>';
					html += '        <button type="button" class="ahf-add-el-btn" data-row="' + rowKey + '" data-zone="' + zoneKey + '">+ Add Element</button>';
					html += '      </div>';
					html += '      <div class="ahf-elements-list">';
					items.forEach(function (el, idx) {
						const title = ELEMENT_CATALOG[el.type] || el.type;
						html += '        <div class="ahf-el-chip">';
						html += '          <span>' + escHtml(title) + '</span>';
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
				gridHtml += '<button type="button" class="ahf-catalog-item" data-type="' + type + '">' + escHtml(ELEMENT_CATALOG[type]) + '</button>';
			});
			gridHtml += '</div>';

			modal.innerHTML = '<div class="ahf-modal-card">' +
				'<div class="ahf-modal-head"><h3>Add Header Element</h3><button type="button" class="ahf-modal-close" style="background:none;border:none;color:#fff;font-size:20px;cursor:pointer;">&times;</button></div>' +
				'<div class="ahf-modal-body">' + gridHtml + '</div>' +
				'</div>';

			document.body.appendChild(modal);

			modal.querySelector('.ahf-modal-close').addEventListener('click', function () { modal.remove(); });
			modal.querySelectorAll('.ahf-catalog-item').forEach(function (btn) {
				btn.addEventListener('click', function () {
					const type = btn.getAttribute('data-type');
					const newEl = {
						id: 'el_' + Math.floor(1000 + Math.random() * 9000),
						type: type,
						settings: {
							label: type === 'categories_menu' ? 'Browse Categories' : 'Action',
							phone: '+1 (800) 555-0199',
							menu_slug: AuraHFBuilderData.menus[0] ? AuraHFBuilderData.menus[0].slug : '',
							logo_width: 150,
							mobile_width: 120,
							hover_style: 'underline',
							button_style: 'solid'
						}
					};
					state.rows[rowKey].layout[activeDevice][zoneKey].push(newEl);
					modal.remove();
					render();
				});
			});
		}

		function openEditModal(rowKey, zoneKey, idx) {
			const el = state.rows[rowKey].layout[activeDevice][zoneKey][idx];
			if (!el) return;
			const s = el.settings || {};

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
				fields += '<div class="ahf-form-row"><label>Select WordPress Menu</label><select id="f-menu">';
				AuraHFBuilderData.menus.forEach(function (m) {
					fields += '<option value="' + escHtml(m.slug) + '"' + (s.menu_slug === m.slug ? ' selected' : '') + '>' + escHtml(m.name) + '</option>';
				});
				fields += '</select></div>';
			} else if (el.type === 'call_button') {
				fields += '<div class="ahf-form-row"><label>Phone Number (Auto-morphs to Call Icon on Tablet/Mobile)</label><input type="text" id="f-phone" value="' + escHtml(s.phone || '+1 (800) 555-0199') + '"></div>';
				fields += '<div class="ahf-form-row"><label>Button Style</label><select id="f-btn-style"><option value="solid"' + (s.button_style === 'solid' ? ' selected' : '') + '>Solid Fill</option><option value="outline"' + (s.button_style === 'outline' ? ' selected' : '') + '>Outline</option></select></div>';
			} else if (el.type === 'cta_button') {
				fields += '<div class="ahf-form-row"><label>Button Text</label><input type="text" id="f-label" value="' + escHtml(s.label || 'Get Started') + '"></div>';
				fields += '<div class="ahf-form-row"><label>Button Link URL</label><input type="url" id="f-url" value="' + escHtml(s.url || '#') + '"></div>';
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
			}

			const modal = document.createElement('div');
			modal.className = 'ahf-modal-backdrop';
			modal.innerHTML = '<div class="ahf-modal-card">' +
				'<div class="ahf-modal-head"><h3>Configure ' + escHtml(ELEMENT_CATALOG[el.type] || el.type) + '</h3><button type="button" class="ahf-modal-close" style="background:none;border:none;color:#fff;font-size:20px;cursor:pointer;">&times;</button></div>' +
				'<div class="ahf-modal-body">' + fields + '<button type="button" id="f-apply-btn" class="ahf-save-btn">Apply Settings</button></div>' +
				'</div>';

			document.body.appendChild(modal);

			modal.querySelector('.ahf-modal-close').addEventListener('click', function () { modal.remove(); });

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

			modal.querySelector('#f-apply-btn').addEventListener('click', function () {
				if (modal.querySelector('#f-logo-url')) s.logo_url = modal.querySelector('#f-logo-url').value;
				if (modal.querySelector('#f-logo-w')) s.logo_width = Number(modal.querySelector('#f-logo-w').value);
				if (modal.querySelector('#f-mob-w')) s.mobile_width = Number(modal.querySelector('#f-mob-w').value);
				if (modal.querySelector('#f-label')) s.label = modal.querySelector('#f-label').value;
				if (modal.querySelector('#f-menu')) s.menu_slug = modal.querySelector('#f-menu').value;
				if (modal.querySelector('#f-phone')) s.phone = modal.querySelector('#f-phone').value;
				if (modal.querySelector('#f-btn-style')) s.button_style = modal.querySelector('#f-btn-style').value;
				if (modal.querySelector('#f-url')) s.url = modal.querySelector('#f-url').value;
				if (modal.querySelector('#f-fb')) s.facebook_url = modal.querySelector('#f-fb').value;
				if (modal.querySelector('#f-ig')) s.instagram_url = modal.querySelector('#f-ig').value;
				if (modal.querySelector('#f-yt')) s.youtube_url = modal.querySelector('#f-yt').value;
				if (modal.querySelector('#f-li')) s.linkedin_url = modal.querySelector('#f-li').value;
				if (modal.querySelector('#f-tpl')) s.template_id = Number(modal.querySelector('#f-tpl').value);

				el.settings = s;
				modal.remove();
				render();
			});
		}

		function bindEvents() {
			app.querySelectorAll('.ahf-device-btn').forEach(function (btn) {
				btn.addEventListener('click', function () {
					activeDevice = btn.getAttribute('data-device');
					render();
				});
			});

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
