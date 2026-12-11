(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		const app = document.getElementById('ahf-builder-app');
		if (!app || typeof AuraHFBuilderData === 'undefined') return;

		let state = JSON.parse(JSON.stringify(AuraHFBuilderData.config));
		let activeDevice = 'desktop';

		// Per-device layouts (0.0.29): desktop, tablet and mobile each
		// hold their own rows, elements and settings. The server
		// migrates older configs before they reach the builder; this
		// fallback only guards against a payload without devices.
		if (!state.devices) {
			const baseRows = state.rows || {};
			const smallRows = JSON.parse(JSON.stringify(baseRows));
			Object.keys(smallRows).forEach(function (rk) {
				if (smallRows[rk].layout) smallRows[rk].layout.center = [];
			});
			state.devices = {
				desktop: { rows: baseRows },
				tablet: { rows: JSON.parse(JSON.stringify(smallRows)) },
				mobile: { rows: smallRows }
			};
		}

		// Defaults for settings added in 0.0.08, so layouts saved by
		// older versions open cleanly.
		state.general = Object.assign({ overlap: false, boxed: false, full_width: false, dropdowns_dark: false, mobile_menu_style: 'right' }, state.general || {});
		['desktop', 'tablet', 'mobile'].forEach(function (device) {
			['top_bar', 'main_header', 'bottom_header'].forEach(function (rk) {
				const row = state.devices[device].rows[rk];
				if (!row) return;
				if (typeof row.height_mobile === 'undefined') row.height_mobile = 0;
				if (typeof row.hide_desktop === 'undefined') row.hide_desktop = false;
				if (typeof row.hide_mobile === 'undefined') row.hide_mobile = false;
				if (!row.layout) row.layout = { left: [], center: [], right: [] };
				['left', 'center', 'right'].forEach(function (zone) {
					if (!Array.isArray(row.layout[zone])) row.layout[zone] = [];
				});
			});
		});

		// The rows of the device currently being edited. Every edit in
		// the builder goes through here, so a change made with Tablet
		// or Mobile selected can never touch the desktop layout.
		function deviceRows() {
			return state.devices[activeDevice].rows;
		}

		// Unsaved-change tracking (0.0.32). The snapshot is the last
		// saved state; anything different is work in progress. The
		// frontend editor listens for these events to refresh its
		// live preview, and leaving with unsaved changes asks first
		// so edits are never lost or published by accident.
		let savedSnapshot = JSON.stringify(state);
		let savedName = AuraHFBuilderData.headerName || '';
		let leaveAllowed = false;

		function isDirty() {
			return JSON.stringify(state) !== savedSnapshot
				|| (AuraHFBuilderData.headerName || '') !== savedName;
		}

		function notifyChange() {
			document.dispatchEvent(new CustomEvent('ahf-builder-change', {
				detail: { device: activeDevice, dirty: isDirty() }
			}));
		}

		window.AuraHFBuilder = {
			getState: function () {
				const copy = JSON.parse(JSON.stringify(state));
				copy.rows = copy.devices.desktop.rows;
				return copy;
			},
			getDevice: function () { return activeDevice; },
			isDirty: isDirty,
			allowLeave: function () { leaveAllowed = true; }
		};

		window.addEventListener('beforeunload', function (e) {
			if (!leaveAllowed && isDirty()) {
				e.preventDefault();
				e.returnValue = '';
			}
		});

		const DEVICE_LABELS = { desktop: 'Desktop', tablet: 'Tablet', mobile: 'Mobile' };
		let dragSrc = null;
		let lastDragEnd = 0;

		// Chip hover intent (0.0.36): the duplicate/settings/delete
		// trio floats above its chip. Pure CSS :hover lost the bar
		// while the cursor crossed the gap between chip and bar, so
		// clicks missed again and again. Delegated listeners keep
		// the bar open while the cursor is on the chip OR the bar
		// (the bar is inside the chip), and a short hide delay
		// forgives brief slips off the edge. Chips re-render often,
		// so this binds once on the app container.
		let chipHideTimer = null;
		let chipOpenEl = null;
		function chipHoverOpen(chip) {
			if (chipHideTimer) { clearTimeout(chipHideTimer); chipHideTimer = null; }
			if (chipOpenEl && chipOpenEl !== chip) chipOpenEl.classList.remove('ahf-chip-open');
			chipOpenEl = chip;
			chip.classList.add('ahf-chip-open');
		}
		function chipHoverClose(chip) {
			if (chipHideTimer) clearTimeout(chipHideTimer);
			chipHideTimer = setTimeout(function () {
				chip.classList.remove('ahf-chip-open');
				if (chipOpenEl === chip) chipOpenEl = null;
				chipHideTimer = null;
			}, 350);
		}
		app.addEventListener('mouseover', function (e) {
			const chip = e.target.closest ? e.target.closest('.ahf-el-chip') : null;
			if (chip) chipHoverOpen(chip);
		});
		app.addEventListener('mouseout', function (e) {
			const chip = e.target.closest ? e.target.closest('.ahf-el-chip') : null;
			if (!chip) return;
			// Still inside the same chip (moving chip -> bar -> button)?
			if (e.relatedTarget && chip.contains(e.relatedTarget)) return;
			chipHoverClose(chip);
		});

		function moveElement(src, dst) {
			if (!src || !dst) return;
			const srcArr = deviceRows()[src.row].layout[src.zone];
			if (!srcArr || src.idx < 0 || src.idx >= srcArr.length) return;
			const item = srcArr.splice(src.idx, 1)[0];
			let insertIdx = dst.idx;
			if (src.row === dst.row && src.zone === dst.zone && src.idx < dst.idx) insertIdx -= 1;
			const dstArr = deviceRows()[dst.row].layout[dst.zone];
			insertIdx = Math.max(0, Math.min(insertIdx, dstArr.length));
			dstArr.splice(insertIdx, 0, item);
			dragSrc = null;
			render();
		}

		const ELEMENT_CATALOG = {
			logo: { name: 'Brand Logo', desc: 'Site logo image or site name' },
			main_menu: { name: 'Main & Mega Menu', desc: 'WordPress menu with mega dropdowns' },
			categories_menu: { name: 'Categories Dropdown', desc: 'Vertical browse categories menu' },
			search: { name: 'Search Bar', desc: 'Site search form' },
			cart: { name: 'Cart', desc: 'WooCommerce cart with live count badge' },
			wishlist: { name: 'Wishlist', desc: 'Wishlist link with optional count' },
			compare: { name: 'Compare', desc: 'Product compare link with optional count' },
			account: { name: 'My Account', desc: 'WooCommerce account or login link' },
			call_button: { name: 'Smart Call Button', desc: 'Only icon, or icon with the number, your choice per device' },
			cta_button: { name: 'CTA Button', desc: 'Custom label and link button' },
			socials: { name: 'Social Icons', desc: 'Facebook, Instagram, YouTube, LinkedIn' },
			spacer: { name: 'Spacer', desc: 'Adjustable empty gap in pixels' },
			divider: { name: 'Divider', desc: 'Thin vertical separator line' },
			text: { name: 'Text', desc: 'Short custom text or note' },
			mobile_burger: { name: 'Mobile Hamburger', desc: 'Opens the mobile drawer menu' },
			elementor_block: { name: 'Elementor Template', desc: 'Any saved Elementor template' }
		};

		const ELEMENT_ICONS = {
			logo: '▣',
			main_menu: '☰',
			categories_menu: '▤',
			search: '⌕',
			cart: '🛒',
			wishlist: '♡',
			compare: '⇄',
			account: '👤',
			call_button: '☎',
			cta_button: '▸',
			socials: '☺',
			spacer: '↔',
			divider: '¦',
			text: '¶',
			mobile_burger: '≡',
			elementor_block: '▩'
		};

		const ROW_LABELS = {
			top_bar: 'Top Bar',
			main_header: 'Main Header',
			bottom_header: 'Bottom Header'
		};

		const ICON_DESKTOP = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>';
		const ICON_MOBILE = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect><line x1="12" y1="18" x2="12.01" y2="18"></line></svg>';
		const ICON_TABLET = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="2" width="16" height="20" rx="2" ry="2"></rect><line x1="12" y1="18" x2="12.01" y2="18"></line></svg>';
		const ICON_DUPLICATE = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>';
		const ICON_TRASH = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>';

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

		// Save feedback: a loading veil over the builder while the save
		// runs, then a big confirmation in the center of the screen, so
		// it is unmistakable that the header saved and published. The
		// small corner toast alone was too easy to miss.
		function showSaveOverlay(mode, message) {
			let overlay = document.querySelector('.ahf-save-overlay');
			if (!overlay) {
				overlay = document.createElement('div');
				overlay.className = 'ahf-save-overlay';
				document.body.appendChild(overlay);
			}
			clearTimeout(overlay._ahfTimer);
			if (mode === 'saving') {
				overlay.innerHTML = '<div class="ahf-save-card"><div class="ahf-save-spinner"></div><div class="ahf-save-title">Saving header...</div></div>';
				overlay.classList.add('is-visible');
				return;
			}
			const icon = mode === 'success'
				? '<div class="ahf-save-check"><svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg></div>'
				: '<div class="ahf-save-check is-error"><svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></div>';
			overlay.innerHTML = '<div class="ahf-save-card">' + icon + '<div class="ahf-save-title">' + escHtml(message) + '</div></div>';
			overlay.classList.add('is-visible');
			overlay._ahfTimer = setTimeout(function () {
				overlay.classList.remove('is-visible');
			}, mode === 'success' ? 1900 : 3200);
			overlay.onclick = function () { overlay.classList.remove('is-visible'); };
		}

		// ----- Professional color picker (0.0.26) -----
		// A swatch box that opens a popover with preset colors, a
		// saturation/value area, a hue slider, HEX and RGB inputs, and an
		// Automatic (inherit) choice where empty is allowed. The chosen
		// value lives in a hidden input with the field id, so every
		// existing apply handler keeps reading it the same way.
		const COLOR_PRESETS = ['#0f172a', '#334155', '#64748b', '#94a3b8', '#cbd5e1', '#ffffff',
			'#dc2626', '#ea580c', '#f59e0b', '#eab308', '#16a34a', '#059669',
			'#0d9488', '#0891b2', '#0284c7', '#2563eb', '#1d4ed8', '#4f46e5',
			'#7c3aed', '#9333ea', '#c026d3', '#db2777', '#e11d48', '#78350f'];

		function colorFieldHtml(id, label, value, allowEmpty) {
			const v = value || '';
			return '<div class="ahf-form-row"><label>' + escHtml(label) + '</label>'
				+ '<div class="ahf-color-field" data-allow-empty="' + (allowEmpty ? '1' : '0') + '">'
				+ '<button type="button" class="ahf-color-swatch' + (v ? '' : ' is-empty') + '" style="' + (v ? 'background:' + escHtml(v) : '') + '" aria-label="Pick a color"></button>'
				+ '<span class="ahf-color-value">' + escHtml(v || 'Automatic') + '</span>'
				+ '<input type="hidden" id="' + id + '" value="' + escHtml(v) + '">'
				+ '</div></div>';
		}

		function hexToHsv(hex) {
			const m = /^#?([0-9a-f]{6})$/i.exec(hex || '');
			if (!m) return { h: 217, s: 0.83, v: 0.92 };
			const n = parseInt(m[1], 16);
			const r = (n >> 16) / 255, g = ((n >> 8) & 255) / 255, b = (n & 255) / 255;
			const max = Math.max(r, g, b), min = Math.min(r, g, b), d = max - min;
			let h = 0;
			if (d) {
				if (max === r) h = ((g - b) / d) % 6;
				else if (max === g) h = (b - r) / d + 2;
				else h = (r - g) / d + 4;
				h *= 60;
				if (h < 0) h += 360;
			}
			return { h: h, s: max ? d / max : 0, v: max };
		}

		function hsvToHex(h, s, v) {
			const c = v * s, x = c * (1 - Math.abs(((h / 60) % 2) - 1)), m = v - c;
			let r = 0, g = 0, b = 0;
			if (h < 60) { r = c; g = x; } else if (h < 120) { r = x; g = c; }
			else if (h < 180) { g = c; b = x; } else if (h < 240) { g = x; b = c; }
			else if (h < 300) { r = x; b = c; } else { r = c; b = x; }
			const to = function (n) { return Math.round((n + m) * 255); };
			return {
				hex: '#' + [to(r), to(g), to(b)].map(function (n) { return n.toString(16).padStart(2, '0'); }).join(''),
				r: to(r), g: to(g), b: to(b)
			};
		}

		let colorPopover = null;
		let colorTarget = null; // { field, input, swatch, valueLabel, hsv }

		function buildColorPopover() {
			const pop = document.createElement('div');
			pop.className = 'ahf-color-popover';
			pop.innerHTML = '<div class="ahf-cp-sv"><div class="ahf-cp-sv-handle"></div></div>'
				+ '<div class="ahf-cp-hue"><div class="ahf-cp-hue-handle"></div></div>'
				+ '<div class="ahf-cp-presets">' + COLOR_PRESETS.map(function (c) {
					return '<button type="button" class="ahf-cp-preset" data-color="' + c + '" style="background:' + c + '" aria-label="' + c + '"></button>';
				}).join('') + '</div>'
				+ '<div class="ahf-cp-inputs">'
				+ '<label class="ahf-cp-hex-wrap">HEX<input type="text" class="ahf-cp-hex" maxlength="7" spellcheck="false"></label>'
				+ '<label>R<input type="number" class="ahf-cp-r" min="0" max="255"></label>'
				+ '<label>G<input type="number" class="ahf-cp-g" min="0" max="255"></label>'
				+ '<label>B<input type="number" class="ahf-cp-b" min="0" max="255"></label>'
				+ '</div>'
				+ '<button type="button" class="ahf-cp-auto">Automatic (inherit)</button>';
			document.body.appendChild(pop);

			const sv = pop.querySelector('.ahf-cp-sv');
			const hue = pop.querySelector('.ahf-cp-hue');

			function drag(el, onMove) {
				el.addEventListener('pointerdown', function (e) {
					el.setPointerCapture(e.pointerId);
					onMove(e);
					const move = function (ev) { onMove(ev); };
					const up = function () {
						el.removeEventListener('pointermove', move);
						el.removeEventListener('pointerup', up);
					};
					el.addEventListener('pointermove', move);
					el.addEventListener('pointerup', up);
				});
			}
			drag(sv, function (e) {
				if (!colorTarget) return;
				const r = sv.getBoundingClientRect();
				colorTarget.hsv.s = Math.max(0, Math.min(1, (e.clientX - r.left) / r.width));
				colorTarget.hsv.v = 1 - Math.max(0, Math.min(1, (e.clientY - r.top) / r.height));
				applyColorFromHsv();
			});
			drag(hue, function (e) {
				if (!colorTarget) return;
				const r = hue.getBoundingClientRect();
				colorTarget.hsv.h = Math.max(0, Math.min(1, (e.clientX - r.left) / r.width)) * 360;
				applyColorFromHsv();
			});

			pop.querySelectorAll('.ahf-cp-preset').forEach(function (btn) {
				btn.addEventListener('click', function () {
					if (!colorTarget) return;
					colorTarget.hsv = hexToHsv(btn.getAttribute('data-color'));
					applyColorFromHsv();
				});
			});

			pop.querySelector('.ahf-cp-hex').addEventListener('input', function (e) {
				if (!colorTarget) return;
				let v = e.target.value.trim();
				if (v && v[0] !== '#') v = '#' + v;
				if (/^#[0-9a-f]{6}$/i.test(v)) {
					colorTarget.hsv = hexToHsv(v);
					applyColorFromHsv(true);
				}
			});
			['r', 'g', 'b'].forEach(function (ch) {
				pop.querySelector('.ahf-cp-' + ch).addEventListener('input', function () {
					if (!colorTarget) return;
					const clamp = function (n) { return Math.max(0, Math.min(255, Number(n) || 0)); };
					const hex = '#' + ['r', 'g', 'b'].map(function (c) {
						return clamp(pop.querySelector('.ahf-cp-' + c).value).toString(16).padStart(2, '0');
					}).join('');
					colorTarget.hsv = hexToHsv(hex);
					applyColorFromHsv(true);
				});
			});

			pop.querySelector('.ahf-cp-auto').addEventListener('click', function () {
				if (!colorTarget) return;
				setColorFieldValue('');
				closeColorPicker();
			});

			return pop;
		}

		function setColorFieldValue(hex) {
			if (!colorTarget) return;
			colorTarget.input.value = hex;
			colorTarget.swatch.style.background = hex || '';
			colorTarget.swatch.classList.toggle('is-empty', !hex);
			colorTarget.valueLabel.textContent = hex || 'Automatic';
		}

		function applyColorFromHsv(skipInputs) {
			if (!colorTarget || !colorPopover) return;
			const hsv = colorTarget.hsv;
			const out = hsvToHex(hsv.h, hsv.s, hsv.v);
			setColorFieldValue(out.hex);
			const sv = colorPopover.querySelector('.ahf-cp-sv');
			sv.style.background = 'linear-gradient(to top, #000, transparent), linear-gradient(to right, #fff, hsl(' + hsv.h + ', 100%, 50%))';
			const svHandle = colorPopover.querySelector('.ahf-cp-sv-handle');
			svHandle.style.left = (hsv.s * 100) + '%';
			svHandle.style.top = ((1 - hsv.v) * 100) + '%';
			colorPopover.querySelector('.ahf-cp-hue-handle').style.left = (hsv.h / 360 * 100) + '%';
			if (!skipInputs) {
				colorPopover.querySelector('.ahf-cp-hex').value = out.hex;
				colorPopover.querySelector('.ahf-cp-r').value = out.r;
				colorPopover.querySelector('.ahf-cp-g').value = out.g;
				colorPopover.querySelector('.ahf-cp-b').value = out.b;
			} else {
				const hexInput = colorPopover.querySelector('.ahf-cp-hex');
				if (document.activeElement !== hexInput) hexInput.value = out.hex;
			}
		}

		function closeColorPicker() {
			if (colorPopover) colorPopover.classList.remove('is-open');
			colorTarget = null;
		}

		function openColorPicker(field) {
			if (!colorPopover) colorPopover = buildColorPopover();
			const input = field.querySelector('input[type="hidden"]');
			const swatch = field.querySelector('.ahf-color-swatch');
			colorTarget = {
				field: field,
				input: input,
				swatch: swatch,
				valueLabel: field.querySelector('.ahf-color-value'),
				hsv: hexToHsv(input.value || '#2563eb')
			};
			colorPopover.querySelector('.ahf-cp-auto').style.display = field.getAttribute('data-allow-empty') === '1' ? '' : 'none';
			const rect = swatch.getBoundingClientRect();
			colorPopover.classList.add('is-open');
			const popW = 248, popH = colorPopover.offsetHeight || 360;
			let left = Math.min(rect.left, window.innerWidth - popW - 12);
			let top = rect.bottom + 8;
			if (top + popH > window.innerHeight - 8) top = Math.max(8, rect.top - popH - 8);
			colorPopover.style.left = Math.max(8, left) + 'px';
			colorPopover.style.top = top + 'px';
			const wasEmpty = !input.value;
			applyColorFromHsv();
			// Merely opening the picker must not turn Automatic into a color.
			if (wasEmpty) setColorFieldValue('');
		}

		document.addEventListener('click', function (e) {
			const swatch = e.target.closest ? e.target.closest('.ahf-color-swatch') : null;
			if (swatch) {
				const field = swatch.closest('.ahf-color-field');
				if (colorTarget && colorTarget.field === field) { closeColorPicker(); return; }
				openColorPicker(field);
				return;
			}
			if (colorPopover && colorPopover.classList.contains('is-open') && !e.target.closest('.ahf-color-popover')) {
				closeColorPicker();
			}
		});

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
				button_style: 'solid',
				display_mode: 'icon_text',
				menu_align: 'left',
				menu_gap: 'medium',
				menu_gap_custom: 20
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
					break;
				case 'divider':
					base.divider_height = 24;
					base.divider_color = '#cbd5e1';
					break;
				case 'text':
					base.text = 'Free shipping on orders over $50';
					break;
				case 'socials':
					// Default profile URLs so a freshly placed element shows
					// its icons right away; the owner replaces them with
					// their own page links in the settings.
					base.facebook_url = 'https://facebook.com';
					base.instagram_url = 'https://instagram.com';
					base.youtube_url = 'https://youtube.com';
					base.linkedin_url = 'https://linkedin.com';
					break;
			}
			return base;
		}

		function render() {
			let html = '';

			// Top Bar Shell
			html += '<div class="ahf-header-strip">';
			if (AuraHFBuilderData.frontendEditor) {
				html += '  <a class="ahf-back-link" href="' + escHtml(AuraHFBuilderData.builderUrl || AuraHFBuilderData.managerUrl || '#') + '" title="Back to builder">&#8592;</a>';
			} else {
				html += '  <a class="ahf-back-link" href="' + escHtml(AuraHFBuilderData.managerUrl || '#') + '" title="Back to headers">&#8592;</a>';
			}
			html += '  <input type="text" id="ahf-header-name" class="ahf-header-name-input" value="' + escHtml(AuraHFBuilderData.headerName || 'Header') + '" aria-label="Header name">';
			if (AuraHFBuilderData.isDefault) {
				html += '  <span class="ahf-default-badge">&#9733; Default header</span>';
			} else {
				html += '  <button type="button" id="ahf-set-default-btn" class="ahf-action-btn">&#9733; Set as default</button>';
			}
			html += '</div>';
			html += '<div class="ahf-topbar-shell">';
			if (AuraHFBuilderData.logoUrl) {
				html += '  <img class="ahf-builder-logo" src="' + escHtml(AuraHFBuilderData.logoUrl) + '" alt="AuraHF">';
			}
			html += '  <div class="ahf-brand-badge">';
			html += '    <h1>AuraHF Visual Header Builder</h1>';
			html += '    <span class="ahf-brand-pill">v' + escHtml(AuraHFBuilderData.version || '') + '</span>';
			html += '  </div>';
			html += '  <div class="ahf-toolbar-controls">';
			html += '    <div class="ahf-device-switcher" role="group" aria-label="Device layout">';
			html += '      <button type="button" class="ahf-device-btn ' + (activeDevice === 'desktop' ? 'is-active' : '') + '" data-device="desktop">' + ICON_DESKTOP + '<span>Desktop</span></button>';
			html += '      <button type="button" class="ahf-device-btn ' + (activeDevice === 'tablet' ? 'is-active' : '') + '" data-device="tablet">' + ICON_TABLET + '<span>Tablet</span></button>';
			html += '      <button type="button" class="ahf-device-btn ' + (activeDevice === 'mobile' ? 'is-active' : '') + '" data-device="mobile">' + ICON_MOBILE + '<span>Mobile</span></button>';
			html += '    </div>';
			html += '    <button type="button" id="ahf-header-settings-btn" class="ahf-action-btn">&#9881; Settings</button>';
			if (!AuraHFBuilderData.frontendEditor && AuraHFBuilderData.frontendEditorUrl) {
				html += '    <a href="' + escHtml(AuraHFBuilderData.frontendEditorUrl) + '" class="ahf-action-btn ahf-frontend-edit-btn">Edit on frontend</a>';
			}
			html += '    <a href="' + escHtml(AuraHFBuilderData.cssPageUrl) + '" class="ahf-action-btn">AI Prompt & Custom CSS</a>';
			html += '  </div>';
			html += '</div>';

			// Global Header & Sticky Settings Strip
			html += '<div class="ahf-settings-strip">';
			html += '  <div class="ahf-strip-group">';
			html += '    <span class="ahf-strip-hint">Header wide options live in the <strong>Settings</strong> button above: overlap, boxed, full width, dark dropdowns and the sticky header.</span>';
			html += '  </div>';
			html += '</div>';

			// Each device edits its own real layout now, so the note
			// says plainly which layout is on screen and that edits
			// stay on this device. Tablet and mobile also get a
			// one-click copy of the desktop layout as a starting point.
			html += '<div class="ahf-device-note"><strong>Editing the ' + DEVICE_LABELS[activeDevice] + ' layout.</strong> ';
			if (activeDevice === 'desktop') {
				html += 'Shown on screens 1025px and wider. Tablet and mobile have their own separate layouts, switch above to edit them.';
			} else if (activeDevice === 'tablet') {
				html += 'Shown on screens between 768px and 1024px. Changes here apply to tablet only, desktop and mobile stay untouched.';
			} else {
				html += 'Shown on screens 767px and narrower. Changes here apply to mobile only, desktop and tablet stay untouched.';
			}
			if (activeDevice !== 'desktop') {
				html += ' <button type="button" id="ahf-copy-desktop-btn" class="ahf-action-btn">Copy Desktop layout to ' + DEVICE_LABELS[activeDevice] + '</button>';
			}
			html += '</div>';

			// 3 Rows Canvas
			html += '<div class="ahf-canvas-body' + (activeDevice === 'mobile' ? ' ahf-canvas-narrow' : (activeDevice === 'tablet' ? ' ahf-canvas-tablet' : '')) + '">';
			['top_bar', 'main_header', 'bottom_header'].forEach(function (rowKey) {
				const row = deviceRows()[rowKey];
				html += '<div class="ahf-row-card ' + (row.enabled ? '' : 'is-disabled') + '" data-row="' + rowKey + '">';
				html += '  <div class="ahf-row-label-line">';
				html += '    <input type="checkbox" class="ahf-row-toggle" data-row="' + rowKey + '"' + (row.enabled ? ' checked' : '') + '>';
				html += '    <span class="ahf-row-dot"></span>';
				html += '    <span class="ahf-row-name">' + escHtml(ROW_LABELS[rowKey]) + '</span>';
				html += '    <button type="button" class="ahf-row-gear" data-row="' + rowKey + '" title="Row settings (height and colors)">&#9881;</button>';
				html += '  </div>';
				html += '  <div class="ahf-zones-grid">';
				['left', 'center', 'right'].forEach(function (zoneKey) {
					const items = (row.layout && row.layout[zoneKey]) || [];
					html += '    <div class="ahf-zone-box' + (zoneKey === 'center' ? ' ahf-zone-center-box' : '') + '">';
					html += '      <button type="button" class="ahf-add-el-btn ahf-zone-plus" data-row="' + rowKey + '" data-zone="' + zoneKey + '" title="Add element to the ' + zoneKey + ' zone" aria-label="Add element">+</button>';
					html += '      <div class="ahf-elements-list">';
					if (items.length === 0) {
						html += '        <button type="button" class="ahf-zone-empty-add" data-row="' + rowKey + '" data-zone="' + zoneKey + '" title="Add element">+</button>';
					}
					items.forEach(function (el, idx) {
						html += '        <div class="ahf-el-chip" tabindex="0" draggable="true" data-row="' + rowKey + '" data-zone="' + zoneKey + '" data-idx="' + idx + '" title="' + escHtml(elName(el.type)) + ' - drag to move, click to open settings">';
						html += '          <span class="ahf-el-chip-icon">' + (ELEMENT_ICONS[el.type] || '▣') + '</span>';
						html += '          <span class="ahf-chip-actions">';
						html += '            <button type="button" class="ahf-dup-el" data-row="' + rowKey + '" data-zone="' + zoneKey + '" data-idx="' + idx + '" title="Duplicate">' + ICON_DUPLICATE + '</button>';
						html += '            <button type="button" class="ahf-edit-el" data-row="' + rowKey + '" data-zone="' + zoneKey + '" data-idx="' + idx + '" title="Settings">&#9881;</button>';
						html += '            <button type="button" class="ahf-del-el ahf-chip-del" data-row="' + rowKey + '" data-zone="' + zoneKey + '" data-idx="' + idx + '" title="Remove">' + ICON_TRASH + '</button>';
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

			// Bottom action bar
			html += '<div class="ahf-bottom-bar">';
			html += '  <button type="button" id="ahf-save-builder-btn" class="ahf-save-btn">Save header</button>';
			html += '  <a href="' + escHtml(AuraHFBuilderData.cssPageUrl) + '" class="ahf-action-btn ahf-bottom-css-btn">AI Prompt & Custom CSS</a>';
			html += '</div>';

			app.innerHTML = html;
			bindEvents();
			notifyChange();
		}

		function segHtml(id, options, current) {
			let h = '<div class="ahf-seg" role="group">';
			options.forEach(function (opt) {
				h += '<button type="button" class="ahf-seg-btn' + (opt[0] === current ? ' is-active' : '') + '" data-seg="' + id + '" data-val="' + escHtml(opt[0]) + '">' + escHtml(opt[1]) + '</button>';
			});
			h += '</div><input type="hidden" id="' + id + '" value="' + escHtml(current) + '">';
			return h;
		}

		function switchHtml(id, checked, label, desc) {
			return '<div class="ahf-setting-row"><div class="ahf-setting-text"><span class="ahf-setting-label">' + escHtml(label) + '</span>'
				+ (desc ? '<span class="ahf-setting-desc">' + escHtml(desc) + '</span>' : '')
				+ '</div><label class="ahf-switch"><input type="checkbox" id="' + id + '"' + (checked ? ' checked' : '') + '><span class="ahf-switch-track"></span></label></div>';
		}

		function rangeRowHtml(id, label, desc, min, max, value) {
			return '<div class="ahf-setting-block"><span class="ahf-setting-label">' + escHtml(label) + '</span>'
				+ '<div class="ahf-range-row"><input type="range" class="ahf-range" data-num="' + id + '" min="' + min + '" max="' + max + '" value="' + value + '">'
				+ '<span class="ahf-range-val"><input type="number" id="' + id + '" min="' + min + '" max="' + max + '" value="' + value + '"> px</span></div>'
				+ (desc ? '<span class="ahf-setting-desc">' + escHtml(desc) + '</span>' : '') + '</div>';
		}

		function bindModalControls(modal) {
			modal.querySelectorAll('.ahf-seg-btn').forEach(function (btn) {
				btn.addEventListener('click', function () {
					const hidden = modal.querySelector('#' + btn.getAttribute('data-seg'));
					modal.querySelectorAll('.ahf-seg-btn[data-seg="' + btn.getAttribute('data-seg') + '"]').forEach(function (b) { b.classList.toggle('is-active', b === btn); });
					if (hidden) {
						hidden.value = btn.getAttribute('data-val');
						hidden.dispatchEvent(new Event('change'));
					}
				});
			});
			modal.querySelectorAll('.ahf-range').forEach(function (range) {
				const num = modal.querySelector('#' + range.getAttribute('data-num'));
				if (!num) return;
				range.addEventListener('input', function () { num.value = range.value; });
				num.addEventListener('input', function () { range.value = num.value; });
			});
			modal.querySelectorAll('.ahf-tab-btn').forEach(function (btn) {
				btn.addEventListener('click', function () {
					modal.querySelectorAll('.ahf-tab-btn').forEach(function (b) { b.classList.toggle('is-active', b === btn); });
					modal.querySelectorAll('.ahf-tab-pane').forEach(function (p) { p.hidden = p.getAttribute('data-pane') !== btn.getAttribute('data-tab'); });
				});
			});
		}

		function openSettingsModal(title, tabs, onSave) {
			const modal = document.createElement('div');
			modal.className = 'ahf-modal-backdrop';
			let tabsHtml = '<div class="ahf-modal-tabs">';
			let panesHtml = '';
			tabs.forEach(function (tab, i) {
				tabsHtml += '<button type="button" class="ahf-tab-btn' + (i === 0 ? ' is-active' : '') + '" data-tab="' + tab.id + '">' + escHtml(tab.label) + '</button>';
				panesHtml += '<div class="ahf-tab-pane" data-pane="' + tab.id + '"' + (i === 0 ? '' : ' hidden') + '>' + tab.html + '</div>';
			});
			tabsHtml += '</div>';
			modal.innerHTML = '<div class="ahf-modal-card ahf-modal-settings">'
				+ '<div class="ahf-modal-head"><h3>' + escHtml(title) + '</h3><button type="button" class="ahf-modal-close">&times;</button></div>'
				+ tabsHtml
				+ '<div class="ahf-modal-body">' + panesHtml + '</div>'
				+ '<div class="ahf-modal-foot"><button type="button" class="ahf-save-btn ahf-modal-save">Save</button></div></div>';
			document.body.appendChild(modal);
			modal.querySelector('.ahf-modal-close').addEventListener('click', function () { modal.remove(); });
			modal.addEventListener('click', function (e) { if (e.target === modal) modal.remove(); });
			bindModalControls(modal);
			modal.querySelector('.ahf-modal-save').addEventListener('click', function () {
				onSave(modal);
				modal.remove();
				render();
			});
			return modal;
		}

		function openRowSettingsModal(rowKey) {
			const row = deviceRows()[rowKey];
			// Row settings belong to the device being edited: its own
			// height and colors. Showing or hiding the row on a device
			// is the row checkbox on that device, so the old separate
			// mobile height and hide switches are no longer needed.
			const general = '<div class="ahf-section-card">'
				+ rangeRowHtml('rs-height', 'Row height on ' + DEVICE_LABELS[activeDevice], 'This height applies to the ' + DEVICE_LABELS[activeDevice] + ' layout only. Switch device above to set a different height there.', 32, 220, row.height)
				+ '</div>'
				+ '<p class="ahf-form-hint">To hide this row on one device, untick its checkbox while that device is selected. The other devices keep their own row.</p>';
			const scheme = (row.text_color || '').toLowerCase() === '#f8fafc' ? 'light' : 'dark';
			const style = '<h4 class="ahf-section-title">Colors</h4><div class="ahf-section-card">'
				+ '<div class="ahf-setting-block"><span class="ahf-setting-label">Text color scheme</span>'
				+ segHtml('rs-scheme', [['dark', 'Dark'], ['light', 'Light']], scheme)
				+ '<span class="ahf-setting-desc">Select different text color scheme depending on your background.</span></div>'
				+ colorFieldHtml('rs-bg', 'Background color', row.bg_color || '#ffffff', false)
				+ '<div class="ahf-form-row"><label>Background image URL</label><input type="url" id="rs-bg-image" value="' + escHtml(row.bg_image || '') + '"></div>'
				+ '<div class="ahf-form-row"><button type="button" id="rs-bg-upload" class="button">Upload an image</button></div>'
				+ colorFieldHtml('rs-text', 'Text color', row.text_color || '#0f172a', false)
				+ colorFieldHtml('rs-accent', 'Accent color', row.accent_color || '#2563eb', false)
				+ colorFieldHtml('rs-border', 'Border color', row.border_color || '#e2e8f0', false)
				+ '</div>';
			const modal = openSettingsModal('Configure ' + ROW_LABELS[rowKey] + ' settings (' + DEVICE_LABELS[activeDevice] + ')', [
				{ id: 'general', label: 'General', html: general },
				{ id: 'style', label: 'Style', html: style }
			], function (m) {
				function v(id) { const n = m.querySelector('#' + id); return n ? n.value : ''; }
				function c(id) { const n = m.querySelector('#' + id); return n ? n.checked : false; }
				row.height = Math.max(32, Math.min(220, Number(v('rs-height')) || row.height));
				row.bg_color = v('rs-bg');
				row.bg_image = v('rs-bg-image');
				row.text_color = v('rs-text');
				row.accent_color = v('rs-accent');
				row.border_color = v('rs-border');
			});
			const schemeInput = modal.querySelector('#rs-scheme');
			if (schemeInput) {
				schemeInput.addEventListener('change', function () {
					const t = modal.querySelector('#rs-text');
					if (t) {
						t.value = schemeInput.value === 'light' ? '#f8fafc' : '#0f172a';
						const field = t.closest('.ahf-color-field');
						if (field) {
							field.querySelector('.ahf-color-swatch').style.background = t.value;
							field.querySelector('.ahf-color-value').textContent = t.value;
						}
					}
				});
			}
			const up = modal.querySelector('#rs-bg-upload');
			if (up && typeof wp !== 'undefined' && wp.media) {
				up.addEventListener('click', function () {
					const frame = wp.media({ title: 'Select Row Background Image', multiple: false });
					frame.on('select', function () {
						modal.querySelector('#rs-bg-image').value = frame.state().get('selection').first().toJSON().url;
					});
					frame.open();
				});
			}
		}

		function openHeaderSettingsModal() {
			const g = state.general;
			const general = '<div class="ahf-section-card">'
				+ switchHtml('hs-overlap', g.overlap, 'Make it overlap', 'Make the header overlap the content.')
				+ switchHtml('hs-boxed', g.boxed, 'Make it boxed', 'The header will be boxed instead of full width.')
				+ switchHtml('hs-fullwidth', g.full_width, 'Full width header', 'Full width layout for the header container.')
				+ switchHtml('hs-dark', g.dropdowns_dark, 'Header dropdowns dark', 'Make all menu, shopping cart, search, mobile menu dropdowns in dark color scheme.')
				+ switchHtml('hs-transparent', g.transparent_header, 'Transparent Header', 'The header blends transparently over the hero at the top of the page. On scroll it becomes solid and sticky; back at the top it turns transparent again.')
				+ colorFieldHtml('hs-transparent-text', 'Transparent header text color', g.transparent_text_color || '#ffffff', false)
				+ '<div class="ahf-setting-block"><span class="ahf-setting-label">Mobile Menu Style</span>'
				+ segHtml('hs-mobile-menu-style', [['right', 'From Right'], ['left', 'From Left'], ['bottom', 'From Bottom'], ['dropdown', 'Slide Down'], ['popup', 'Popup']], g.mobile_menu_style || 'right')
				+ '<span class="ahf-setting-desc">How the mobile burger menu opens: off-canvas from the right or left, a drawer sliding up from the bottom, a panel sliding down from under the header, or a popup panel below the header with the page still visible underneath.</span></div>'
				+ '</div>';
			const stickyAnim = state.sticky.animation || 'slide';
			const sticky = '<div class="ahf-section-card">'
				+ switchHtml('hs-sticky-enabled', state.sticky.enabled, 'Enable sticky header', 'The main header row sticks to the top while the page scrolls.')
				+ '<div class="ahf-form-row"><label>Sticky animation</label><select id="hs-sticky-animation">'
				+ '<option value="slide"' + (stickyAnim === 'slide' ? ' selected' : '') + '>Slide down</option>'
				+ '<option value="smart"' + (stickyAnim === 'smart' ? ' selected' : '') + '>Hide on scroll down, show on scroll up</option>'
				+ '<option value="shrink"' + (stickyAnim === 'shrink' ? ' selected' : '') + '>Shrink smoothly</option>'
				+ '<option value="fade"' + (stickyAnim === 'fade' ? ' selected' : '') + '>Fade in</option>'
				+ '</select></div>'
				+ '<div class="ahf-setting-block"><span class="ahf-setting-label">Animation Speed</span>'
				+ segHtml('hs-sticky-speed', [['smooth', 'Smooth'], ['normal', 'Normal'], ['fast', 'Fast']], state.sticky.animation_speed || 'smooth')
				+ '<span class="ahf-setting-desc">Smooth drops in slowly and gently. Normal is a little quicker, Fast is snappy.</span></div>'
				+ '<p class="ahf-form-hint">How the header behaves when it becomes sticky. Slide down is the classic drop-in, the hide and show option keeps the header out of the way while reading, shrink keeps it visible and slims it down, fade in appears softly.</p>'
				+ '<div class="ahf-setting-block"><span class="ahf-setting-label">Sticky Header Height</span>'
				+ segHtml('hs-sticky-height-mode', [['auto', 'Same as header'], ['custom', 'Custom size']], state.sticky.height_mode === 'custom' ? 'custom' : 'auto')
				+ '<span class="ahf-setting-desc">Same as header keeps the sticky header exactly the same size as the normal header. Custom size lets you make the sticky header smaller or bigger with the height below. With the Shrink animation, it shrinks smoothly to the custom height.</span></div>'
				+ '<div class="ahf-form-row"><label>Custom sticky height (px)</label><input type="number" id="hs-sticky-height" min="40" max="200" value="' + escHtml(state.sticky.height || 68) + '"></div>'
				+ colorFieldHtml('hs-sticky-bg', 'Sticky background', state.sticky.bg_color || '#ffffff', false)
				+ '</div>';
			openSettingsModal('Configure Header settings', [
				{ id: 'general', label: 'General', html: general },
				{ id: 'sticky', label: 'Sticky header', html: sticky }
			], function (m) {
				function v(id) { const n = m.querySelector('#' + id); return n ? n.value : ''; }
				function c(id) { const n = m.querySelector('#' + id); return n ? n.checked : false; }
				state.general.overlap = c('hs-overlap');
				state.general.boxed = c('hs-boxed');
				state.general.full_width = c('hs-fullwidth');
				state.general.dropdowns_dark = c('hs-dark');
				state.general.transparent_header = c('hs-transparent');
				state.general.transparent_text_color = v('hs-transparent-text') || '#ffffff';
				state.general.mobile_menu_style = v('hs-mobile-menu-style') || 'right';
				state.sticky.enabled = c('hs-sticky-enabled');
				state.sticky.animation = v('hs-sticky-animation') || 'slide';
				state.sticky.animation_speed = v('hs-sticky-speed') || 'smooth';
				state.sticky.height_mode = v('hs-sticky-height-mode') === 'custom' ? 'custom' : 'auto';
				state.sticky.height = Math.max(40, Math.min(200, Number(v('hs-sticky-height')) || 68));
				state.sticky.bg_color = v('hs-sticky-bg');
			});
		}

		function openAddModal(rowKey, zoneKey) {
			const modal = document.createElement('div');
			modal.className = 'ahf-modal-backdrop';
			let gridHtml = '<div class="ahf-catalog-grid">';
			Object.keys(ELEMENT_CATALOG).forEach(function (type) {
				gridHtml += '<button type="button" class="ahf-catalog-item" data-type="' + type + '" data-search="' + escHtml((ELEMENT_CATALOG[type].name + ' ' + ELEMENT_CATALOG[type].desc).toLowerCase()) + '">'
					+ '<span class="ahf-catalog-icon">' + (ELEMENT_ICONS[type] || '\u25a3') + '</span>'
					+ '<span class="ahf-catalog-text"><span class="ahf-catalog-name">' + escHtml(ELEMENT_CATALOG[type].name) + '</span>'
					+ '<span class="ahf-catalog-desc">' + escHtml(ELEMENT_CATALOG[type].desc) + '</span></span>'
					+ '</button>';
			});
			gridHtml += '</div>';

			modal.innerHTML = '<div class="ahf-modal-card ahf-modal-wide">' +
				'<div class="ahf-modal-head"><h3>Add element to this section</h3><button type="button" class="ahf-modal-close">&times;</button></div>' +
				'<div class="ahf-modal-body"><div class="ahf-catalog-search"><input type="search" id="ahf-catalog-search-input" placeholder="Start typing to find elements..." autocomplete="off"></div>' + gridHtml + '</div>' +
				'</div>';

			document.body.appendChild(modal);

			modal.querySelector('.ahf-modal-close').addEventListener('click', function () { modal.remove(); });
			modal.addEventListener('click', function (e) { if (e.target === modal) modal.remove(); });

			const searchInput = modal.querySelector('#ahf-catalog-search-input');
			if (searchInput) {
				searchInput.addEventListener('input', function () {
					const q = searchInput.value.trim().toLowerCase();
					modal.querySelectorAll('.ahf-catalog-item').forEach(function (item) {
						item.style.display = !q || item.getAttribute('data-search').indexOf(q) !== -1 ? '' : 'none';
					});
				});
				searchInput.focus();
			}

			modal.querySelectorAll('.ahf-catalog-item').forEach(function (btn) {
				btn.addEventListener('click', function () {
					const type = btn.getAttribute('data-type');
					const newEl = {
						id: 'el_' + Math.floor(1000 + Math.random() * 9000),
						type: type,
						settings: defaultSettingsFor(type)
					};
					deviceRows()[rowKey].layout[zoneKey].push(newEl);
					modal.remove();
					render();
				});
			});
		}

		// Icon shape, color, hover color and hover animation for the icon
		// widgets (socials, cart, wishlist, compare, account).
		function iconStyleFields(s, defaultStyle) {
			let f = '<div class="ahf-form-section">Icon style</div>';
			f += '<div class="ahf-setting-block"><span class="ahf-setting-label">Shape</span>'
				+ segHtml('f-icon-style', [['plain', 'Plain'], ['circle', 'Circle filled'], ['ring', 'Ring outline'], ['rounded', 'Rounded square']], s.icon_style || defaultStyle)
				+ '<span class="ahf-setting-desc">Plain shows just the icon, the others put it inside a shape.</span></div>';
			f += colorFieldHtml('f-icon-color', 'Icon Color', s.icon_color || '', true);
			f += colorFieldHtml('f-icon-hover-color', 'Icon Hover Color', s.icon_hover_color || '', true);
			f += '<div class="ahf-setting-block"><span class="ahf-setting-label">Hover animation</span>'
				+ segHtml('f-icon-hover-anim', [['none', 'None'], ['lift', 'Float'], ['sink', 'Sink'], ['zoom', 'Grow'], ['shrink', 'Shrink'], ['pulse', 'Pulse'], ['bounce', 'Bounce'], ['wobble', 'Wobble'], ['rotate', 'Rotate'], ['fill', 'Fill']], s.icon_hover_anim || 'none')
				+ '<span class="ahf-setting-desc">The popular hover effects, the same family Elementor offers. Fill paints the background with the hover color.</span></div>';
			return f;
		}

		function styleFields(s) {
			let f = '<div class="ahf-form-section">Colors and sizes (optional, Automatic = inherit)</div>';
			f += colorFieldHtml('f-text-color', 'Text Color', s.text_color || '', true);
			f += colorFieldHtml('f-hover-color', 'Hover Color', s.hover_color || '', true);
			f += '<div class="ahf-form-row"><label>Font Size (px, 0 = inherit)</label><input type="number" id="f-font-size" min="0" max="60" value="' + escHtml(s.font_size || 0) + '"></div>';
			f += '<div class="ahf-form-row"><label>Icon Size (px, 0 = inherit)</label><input type="number" id="f-icon-size" min="0" max="64" value="' + escHtml(s.icon_size || 0) + '"></div>';
			f += '<div class="ahf-form-row"><label>Side Spacing (px, margin on both sides)</label><input type="number" id="f-spacing" min="0" max="80" value="' + escHtml(s.spacing || 0) + '"></div>';
			return f;
		}

		function openEditModal(rowKey, zoneKey, idx) {
			const el = deviceRows()[rowKey].layout[zoneKey][idx];
			if (!el) return;
			const s = el.settings || {};

			const withStyle = ['logo', 'main_menu', 'categories_menu', 'call_button', 'search', 'socials', 'cta_button', 'mobile_burger', 'cart', 'wishlist', 'compare', 'account', 'text'];

			let fields = '';
			let menuStyle = '';
			if (el.type === 'logo') {
				fields += '<div class="ahf-form-row"><label>Logo Image URL</label><input type="url" id="f-logo-url" value="' + escHtml(s.logo_url || '') + '"></div>';
				fields += '<div class="ahf-form-row"><button type="button" id="f-media-btn" class="button">Select From Media Library</button></div>';
				fields += '<div class="ahf-form-row"><label>Logo Width on ' + DEVICE_LABELS[activeDevice] + ' (px)</label><input type="number" id="f-logo-w" value="' + escHtml(s.logo_width || 150) + '"></div>';
				fields += '<p class="ahf-form-hint">Each device has its own logo element. Switch to Tablet or Mobile above to use a different logo image or width there.</p>';
			} else if (el.type === 'main_menu' || el.type === 'categories_menu' || el.type === 'mobile_burger') {
				if (el.type === 'categories_menu') {
					fields += '<div class="ahf-form-row"><label>Categories Button Label</label><input type="text" id="f-label" value="' + escHtml(s.label || 'Browse Categories') + '"></div>';
				}
				if (el.type === 'main_menu') {
					menuStyle = '<h4 class="ahf-section-title">Items</h4><div class="ahf-section-card">'
						+ '<div class="ahf-setting-block"><span class="ahf-setting-label">Style</span>' + segHtml('f-hover-style', [['none', 'Default'], ['underline', 'Underline'], ['pill', 'Background']], s.hover_style || 'underline') + '<span class="ahf-setting-desc">You can change menu style in the header.</span></div>'
						+ '<div class="ahf-setting-block"><span class="ahf-setting-label">Alignment</span>' + segHtml('f-menu-align', [['left', 'Left'], ['center', 'Center'], ['right', 'Right']], s.menu_align || 'left') + '<span class="ahf-setting-desc">Set the menu items text align.</span></div>'
						+ '<div class="ahf-setting-block"><span class="ahf-setting-label">Gap</span>' + segHtml('f-menu-gap', [['small', 'Small'], ['medium', 'Medium'], ['large', 'Large'], ['custom', 'Custom']], s.menu_gap || 'medium') + '<span class="ahf-setting-desc">Set the items gap.</span></div>'
						+ '<div class="ahf-form-row"><label>Custom gap (px)</label><input type="number" id="f-gap-custom" min="0" max="80" value="' + escHtml(s.menu_gap_custom || 20) + '"></div>'
						+ '</div>';
				}
				fields += '<div class="ahf-form-row"><label>Select WordPress Menu</label><select id="f-menu">';
				AuraHFBuilderData.menus.forEach(function (m) {
					fields += '<option value="' + escHtml(m.slug) + '"' + (s.menu_slug === m.slug ? ' selected' : '') + '>' + escHtml(m.name) + '</option>';
				});
				fields += '</select></div>';
				if (el.type === 'mobile_burger') {
					// Mobile Menu Style also lives here, where owners look
					// for it (0.0.43). It is the same single header setting
					// as Header Settings > General (state.general
					// .mobile_menu_style), surfaced in both places, so the
					// two controls can never disagree.
					fields += '<div class="ahf-setting-block"><span class="ahf-setting-label">Mobile Menu Style</span>'
						+ segHtml('f-mobile-menu-style', [['right', 'From Right'], ['left', 'From Left'], ['bottom', 'From Bottom'], ['dropdown', 'Slide Down'], ['popup', 'Popup']], state.general.mobile_menu_style || 'right')
						+ '<span class="ahf-setting-desc">How this burger menu opens: off-canvas from the right or left, a drawer sliding up from the bottom, a panel sliding down from under the header, or a popup panel below the header with the page still visible underneath. Same setting as in Header Settings.</span></div>';
				}
			} else if (el.type === 'call_button') {
				fields += '<div class="ahf-form-row"><label>Phone Number</label><input type="text" id="f-phone" value="' + escHtml(s.phone || '+1 (800) 555-0199') + '"></div>';
				fields += '<div class="ahf-setting-block"><span class="ahf-setting-label">Button Style</span>' + segHtml('f-btn-style', [['solid', 'Solid'], ['outline', 'Outline'], ['soft', 'Soft']], s.button_style || 'solid') + '</div>';
				fields += '<div class="ahf-setting-block"><span class="ahf-setting-label">Display</span>' + segHtml('f-call-display', [['icon', 'Only Icon'], ['icon_number', 'Icon with Number']], s.call_display || (activeDevice === 'desktop' ? 'icon_number' : 'icon')) + '<span class="ahf-setting-desc">Your choice for the ' + DEVICE_LABELS[activeDevice] + ' layout. Switch device above to set Tablet or Mobile differently.</span></div>';
			} else if (el.type === 'cta_button') {
				fields += '<div class="ahf-form-row"><label>Button Text</label><input type="text" id="f-label" value="' + escHtml(s.label || 'Get Started') + '"></div>';
				fields += '<div class="ahf-form-row"><label>Button Link URL</label><input type="url" id="f-url" value="' + escHtml(s.url || '#') + '"></div>';
				fields += '<div class="ahf-setting-block"><span class="ahf-setting-label">Button Style</span>' + segHtml('f-btn-style', [['solid', 'Solid'], ['outline', 'Outline'], ['soft', 'Soft']], s.button_style || 'solid') + '</div>';
			} else if (el.type === 'socials') {
				fields += '<div class="ahf-form-row"><label>Facebook URL</label><input type="url" id="f-fb" value="' + escHtml(s.facebook_url || 'https://facebook.com') + '"></div>';
				fields += '<div class="ahf-form-row"><label>Instagram URL</label><input type="url" id="f-ig" value="' + escHtml(s.instagram_url || 'https://instagram.com') + '"></div>';
				fields += '<div class="ahf-form-row"><label>YouTube URL</label><input type="url" id="f-yt" value="' + escHtml(s.youtube_url || 'https://youtube.com') + '"></div>';
				fields += '<div class="ahf-form-row"><label>LinkedIn URL</label><input type="url" id="f-li" value="' + escHtml(s.linkedin_url || 'https://linkedin.com') + '"></div>';
				fields += '<p class="ahf-form-hint">Replace these with your own page links. Clear a field to hide that one icon.</p>';
				fields += iconStyleFields(s, 'circle');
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
				fields += '<p class="ahf-form-hint">This spacer belongs to the ' + DEVICE_LABELS[activeDevice] + ' layout. The other devices have their own spacers.</p>';
			} else if (el.type === 'divider') {
				fields += '<div class="ahf-form-row"><label>Divider Height (px)</label><input type="number" id="f-divider-height" min="8" max="120" value="' + escHtml(s.divider_height || 24) + '"></div>';
				fields += colorFieldHtml('f-divider-color', 'Divider Color', s.divider_color || '', true);
			} else if (el.type === 'cart') {
				fields += '<div class="ahf-form-row"><label>Label (blank hides the text)</label><input type="text" id="f-label" value="' + escHtml(s.label || 'Cart') + '"></div>';
				fields += '<div class="ahf-setting-block"><span class="ahf-setting-label">Display</span>' + segHtml('f-display-mode', [['text', 'Text'], ['text_subtotal', 'Text with subtotal'], ['icon', 'Icon'], ['icon_subtotal', 'Icon with subtotal'], ['icon_text', 'Icon with text']], s.display_mode || 'icon_text') + '<span class="ahf-setting-desc">Select whether to display the text, the icon, or include both along with the cart subtotal.</span></div>';
				fields += switchHtml('f-show-count', !!s.show_count, 'Show count badge', 'Show the live item count badge.');
				fields += '<p class="ahf-form-hint">The cart element only appears when WooCommerce is active. The count and subtotal refresh automatically after AJAX add to cart.</p>';
				fields += iconStyleFields(s, 'plain');
			} else if (el.type === 'wishlist' || el.type === 'compare') {
				fields += '<div class="ahf-form-row"><label>Label (blank hides the text)</label><input type="text" id="f-label" value="' + escHtml(s.label || '') + '"></div>';
				fields += '<div class="ahf-setting-block"><span class="ahf-setting-label">Display</span>' + segHtml('f-display-mode', [['text', 'Text'], ['icon', 'Icon'], ['icon_text', 'Icon with text']], s.display_mode || 'icon_text') + '<span class="ahf-setting-desc">Select whether to display the text, the icon, or both.</span></div>';
				fields += '<div class="ahf-form-row"><label>Link URL (e.g. your wishlist or compare page)</label><input type="url" id="f-url" value="' + escHtml(s.url || '#') + '"></div>';
				fields += switchHtml('f-show-count', !!s.show_count, 'Show count badge', 'Starts at 0, your wishlist or compare plugin can update it.');
				fields += iconStyleFields(s, 'plain');
			} else if (el.type === 'account') {
				fields += '<div class="ahf-form-row"><label>Label (blank hides the text)</label><input type="text" id="f-label" value="' + escHtml(s.label || 'My Account') + '"></div>';
				fields += '<div class="ahf-setting-block"><span class="ahf-setting-label">Display</span>' + segHtml('f-display-mode', [['text', 'Text'], ['icon', 'Icon'], ['icon_text', 'Icon with text']], s.display_mode || 'icon_text') + '<span class="ahf-setting-desc">Select whether to display the text, the icon, or both.</span></div>';
				fields += '<p class="ahf-form-hint">Links to the WooCommerce My Account page when WooCommerce is active, otherwise to the WordPress profile or login page.</p>';
				fields += iconStyleFields(s, 'plain');
			} else if (el.type === 'text') {
				fields += '<div class="ahf-form-row"><label>Text (basic formatting tags allowed)</label><textarea id="f-text-content" rows="3">' + escHtml(s.text || '') + '</textarea></div>';
			}

			let stylePart = menuStyle;
			if (withStyle.indexOf(el.type) !== -1) {
				stylePart += styleFields(s);
			}

			const hasStyleTab = stylePart.trim() !== '';
			let tabsHtml = '';
			let panesHtml = '<div class="ahf-tab-pane" data-pane="general">' + fields + '</div>';
			if (hasStyleTab) {
				tabsHtml = '<div class="ahf-modal-tabs"><button type="button" class="ahf-tab-btn is-active" data-tab="general">General</button><button type="button" class="ahf-tab-btn" data-tab="style">Style</button></div>';
				panesHtml += '<div class="ahf-tab-pane" data-pane="style" hidden>' + stylePart + '</div>';
			}

			const modal = document.createElement('div');
			modal.className = 'ahf-modal-backdrop';
			modal.innerHTML = '<div class="ahf-modal-card ahf-modal-settings">' +
				'<div class="ahf-modal-head"><h3>Configure ' + escHtml(elName(el.type)) + ' settings</h3><button type="button" class="ahf-modal-close">&times;</button></div>' +
				tabsHtml +
				'<div class="ahf-modal-body">' + panesHtml + '</div>' +
				'<div class="ahf-modal-foot"><button type="button" id="f-apply-btn" class="ahf-save-btn">Save</button></div>' +
				'</div>';

			document.body.appendChild(modal);
			bindModalControls(modal);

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
				if (val('#f-mobile-menu-style') !== null) state.general.mobile_menu_style = val('#f-mobile-menu-style') || 'right';
				if (val('#f-hover-style') !== null) s.hover_style = val('#f-hover-style');
				if (val('#f-phone') !== null) s.phone = val('#f-phone');
				if (val('#f-btn-style') !== null) s.button_style = val('#f-btn-style');
				if (val('#f-call-display') !== null) s.call_display = val('#f-call-display');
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
				if (val('#f-display-mode') !== null) { s.display_mode = val('#f-display-mode'); s.show_subtotal = (s.display_mode === 'text_subtotal' || s.display_mode === 'icon_subtotal'); }
				if (val('#f-menu-align') !== null) s.menu_align = val('#f-menu-align');
				if (val('#f-menu-gap') !== null) s.menu_gap = val('#f-menu-gap');
				if (num('#f-gap-custom') !== null) s.menu_gap_custom = num('#f-gap-custom');
				if (val('#f-icon-style') !== null) s.icon_style = val('#f-icon-style');
				if (val('#f-icon-color') !== null) s.icon_color = val('#f-icon-color');
				if (val('#f-icon-hover-color') !== null) s.icon_hover_color = val('#f-icon-hover-color');
				if (val('#f-icon-hover-anim') !== null) s.icon_hover_anim = val('#f-icon-hover-anim');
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

		function bindEvents() {
			const nameInput = app.querySelector('#ahf-header-name');
			if (nameInput) {
				nameInput.addEventListener('input', function () {
					AuraHFBuilderData.headerName = nameInput.value;
					notifyChange();
				});
			}

			const copyDesktopBtn = app.querySelector('#ahf-copy-desktop-btn');
			if (copyDesktopBtn) {
				copyDesktopBtn.addEventListener('click', function () {
					if (!window.confirm('Replace the ' + DEVICE_LABELS[activeDevice] + ' layout with a copy of the Desktop layout? Your current ' + DEVICE_LABELS[activeDevice] + ' elements and row settings will be overwritten.')) return;
					state.devices[activeDevice].rows = JSON.parse(JSON.stringify(state.devices.desktop.rows));
					render();
					showToast(DEVICE_LABELS[activeDevice] + ' layout copied from Desktop. Remember to save.');
				});
			}

			app.querySelectorAll('.ahf-device-btn').forEach(function (btn) {
				btn.addEventListener('click', function () {
					activeDevice = btn.getAttribute('data-device');
					render();
				});
			});

			app.querySelectorAll('.ahf-row-gear').forEach(function (btn) {
				btn.addEventListener('click', function () {
					openRowSettingsModal(btn.getAttribute('data-row'));
				});
			});

			const setDefaultBtn = app.querySelector('#ahf-set-default-btn');
			if (setDefaultBtn) {
				setDefaultBtn.addEventListener('click', function () {
					const fd = new FormData();
					fd.append('action', 'ahf_header_action');
					fd.append('nonce', AuraHFBuilderData.nonce);
					fd.append('header_action', 'set_default');
					fd.append('header_id', AuraHFBuilderData.headerId || '');
					fetch(AuraHFBuilderData.ajaxUrl, { method: 'POST', body: fd })
						.then(function (r) { return r.json(); })
						.then(function (res) {
							if (res && res.success) {
								AuraHFBuilderData.isDefault = true;
								render();
							}
						});
				});
			}

			const headerSettingsBtn = app.querySelector('#ahf-header-settings-btn');
			if (headerSettingsBtn) {
				headerSettingsBtn.addEventListener('click', function () { openHeaderSettingsModal(); });
			}

			app.querySelectorAll('.ahf-row-toggle').forEach(function (chk) {
				chk.addEventListener('change', function () {
					const r = chk.getAttribute('data-row');
					deviceRows()[r].enabled = chk.checked;
					render();
				});
			});

			app.querySelectorAll('.ahf-row-prop').forEach(function (inp) {
				inp.addEventListener('change', function () {
					const r = inp.getAttribute('data-row');
					const p = inp.getAttribute('data-prop');
					deviceRows()[r][p] = inp.type === 'number' ? Number(inp.value) : inp.value;
					notifyChange();
				});
			});

			app.querySelectorAll('.ahf-zone-empty-add').forEach(function (btn) {
				btn.addEventListener('click', function () {
					openAddModal(btn.getAttribute('data-row'), btn.getAttribute('data-zone'));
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

			// Clicking anywhere on an element box (except its buttons)
			// opens the settings popup for that element.
			app.querySelectorAll('.ahf-el-chip').forEach(function (chip) {
				chip.addEventListener('click', function (e) {
					if (e.target.closest('button')) return;
					if (Date.now() - lastDragEnd < 250) return;
					openEditModal(chip.getAttribute('data-row'), chip.getAttribute('data-zone'), Number(chip.getAttribute('data-idx')));
				});
			});

			// Drag and drop: drag an element box beside another one, in
			// the same zone or into a different zone or row.
			app.querySelectorAll('.ahf-el-chip').forEach(function (chip) {
				chip.addEventListener('dragstart', function (e) {
					dragSrc = {
						row: chip.getAttribute('data-row'),
						zone: chip.getAttribute('data-zone'),
						idx: Number(chip.getAttribute('data-idx'))
					};
					chip.classList.add('is-dragging');
					if (e.dataTransfer) {
						e.dataTransfer.effectAllowed = 'move';
						try { e.dataTransfer.setData('text/plain', 'ahf-element'); } catch (err) {}
					}
				});
				chip.addEventListener('dragend', function () {
					lastDragEnd = Date.now();
					dragSrc = null;
					app.querySelectorAll('.drop-before, .drop-after').forEach(function (n) { n.classList.remove('drop-before', 'drop-after'); });
				});
				chip.addEventListener('dragover', function (e) {
					if (!dragSrc) return;
					e.preventDefault();
					if (e.dataTransfer) e.dataTransfer.dropEffect = 'move';
					const rect = chip.getBoundingClientRect();
					const after = (e.clientX - rect.left) > rect.width / 2;
					chip.classList.toggle('drop-after', after);
					chip.classList.toggle('drop-before', !after);
				});
				chip.addEventListener('dragleave', function () {
					chip.classList.remove('drop-before', 'drop-after');
				});
				chip.addEventListener('drop', function (e) {
					if (!dragSrc) return;
					e.preventDefault();
					e.stopPropagation();
					const rect = chip.getBoundingClientRect();
					const after = (e.clientX - rect.left) > rect.width / 2;
					const dst = {
						row: chip.getAttribute('data-row'),
						zone: chip.getAttribute('data-zone'),
						idx: Number(chip.getAttribute('data-idx')) + (after ? 1 : 0)
					};
					moveElement(dragSrc, dst);
				});
			});

			// Dropping on empty zone space appends the element there.
			app.querySelectorAll('.ahf-elements-list').forEach(function (list) {
				list.addEventListener('dragover', function (e) {
					if (!dragSrc) return;
					e.preventDefault();
				});
				list.addEventListener('drop', function (e) {
					if (!dragSrc) return;
					e.preventDefault();
					const zoneBox = list.closest('.ahf-zone-box');
					const addBtn = zoneBox ? zoneBox.querySelector('.ahf-add-el-btn') : null;
					if (!addBtn) return;
					const dst = {
						row: addBtn.getAttribute('data-row'),
						zone: addBtn.getAttribute('data-zone'),
						idx: deviceRows()[addBtn.getAttribute('data-row')].layout[addBtn.getAttribute('data-zone')].length
					};
					moveElement(dragSrc, dst);
				});
			});

			app.querySelectorAll('.ahf-dup-el').forEach(function (btn) {
				btn.addEventListener('click', function () {
					const r = btn.getAttribute('data-row');
					const z = btn.getAttribute('data-zone');
					const i = Number(btn.getAttribute('data-idx'));
					const copy = JSON.parse(JSON.stringify(deviceRows()[r].layout[z][i]));
					copy.id = 'el_' + Math.floor(1000 + Math.random() * 9000);
					deviceRows()[r].layout[z].splice(i + 1, 0, copy);
					render();
				});
			});

			app.querySelectorAll('.ahf-del-el').forEach(function (btn) {
				btn.addEventListener('click', function () {
					const r = btn.getAttribute('data-row');
					const z = btn.getAttribute('data-zone');
					const i = Number(btn.getAttribute('data-idx'));
					deviceRows()[r].layout[z].splice(i, 1);
					render();
				});
			});

			app.querySelectorAll('.ahf-move-el').forEach(function (btn) {
				btn.addEventListener('click', function () {
					const r = btn.getAttribute('data-row');
					const z = btn.getAttribute('data-zone');
					const i = Number(btn.getAttribute('data-idx'));
					const j = i + Number(btn.getAttribute('data-dir'));
					const arr = deviceRows()[r].layout[z];
					if (j < 0 || j >= arr.length) return;
					const tmp = arr[i];
					arr[i] = arr[j];
					arr[j] = tmp;
					render();
				});
			});

			app.querySelector('#ahf-save-builder-btn').addEventListener('click', function () {
				const saveBtn = app.querySelector('#ahf-save-builder-btn');
				const formData = new FormData();
				formData.append('action', 'ahf_save_header_builder');
				formData.append('nonce', AuraHFBuilderData.nonce);
				// Keep the legacy top level rows mirroring desktop.
				state.rows = state.devices.desktop.rows;
				formData.append('config', JSON.stringify(state));
				formData.append('header_id', AuraHFBuilderData.headerId || '');
				const nameInput = app.querySelector('#ahf-header-name');
				formData.append('header_name', nameInput ? nameInput.value : (AuraHFBuilderData.headerName || ''));

				saveBtn.disabled = true;
				showSaveOverlay('saving');
				fetch(AuraHFBuilderData.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: formData
				})
				.then(function (res) { return res.json(); })
				.then(function (data) {
					saveBtn.disabled = false;
					if (data.success) {
						state = data.data.config;
						savedSnapshot = JSON.stringify(state);
						savedName = AuraHFBuilderData.headerName || '';
						showSaveOverlay('success', 'Header saved and published');
						document.dispatchEvent(new CustomEvent('ahf-builder-saved', {
							detail: { device: activeDevice, dirty: false }
						}));
					} else {
						showSaveOverlay('error', (data.data && data.data.message) || 'Error saving header layout.');
					}
				})
				.catch(function () {
					saveBtn.disabled = false;
					showSaveOverlay('error', 'Network error while saving.');
				});
			});
		}

		render();
	});
})();
