(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		const app = document.getElementById('topsytap-builder-app');
		if (!app || typeof TopsyTapBuilderData === 'undefined') return;

		let state = JSON.parse(JSON.stringify(TopsyTapBuilderData.config));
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
		// Per-device sticky design (0.0.51): each device carries its
		// own sticky settings. A header saved before this version
		// only has the shared state.sticky, which becomes the
		// starting design for all three devices unchanged.
		const STICKY_DEFAULTS = { enabled: false, bg_color: '#ffffff', text_color: '', blur: false, shadow: 'soft', height_mode: 'auto', height: 68, animation: 'slide', animation_speed: 'smooth' };
		['desktop', 'tablet', 'mobile'].forEach(function (device) {
			if (!state.devices[device]) state.devices[device] = { rows: {} };
			state.devices[device].sticky = Object.assign({}, STICKY_DEFAULTS, state.sticky || {}, state.devices[device].sticky || {});
		});
		state.sticky = state.devices.desktop.sticky;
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

		// The sticky settings of the device currently being edited.
		// Editing them here can never change another device.
		function deviceSticky() {
			return state.devices[activeDevice].sticky;
		}

		// Unsaved-change tracking (0.0.32). The snapshot is the last
		// saved state; anything different is work in progress. The
		// frontend editor listens for these events to refresh its
		// live preview, and leaving with unsaved changes asks first
		// so edits are never lost or published by accident.
		let savedSnapshot = JSON.stringify(state);
		let savedName = TopsyTapBuilderData.headerName || '';
		let leaveAllowed = false;

		function isDirty() {
			return JSON.stringify(state) !== savedSnapshot
				|| (TopsyTapBuilderData.headerName || '') !== savedName;
		}

		function notifyChange() {
			document.dispatchEvent(new CustomEvent('topsytap-builder-change', {
				detail: { device: activeDevice, dirty: isDirty() }
			}));
		}

		window.TopsyTapBuilder = {
			getState: function () {
				const copy = JSON.parse(JSON.stringify(state));
				copy.rows = copy.devices.desktop.rows;
				copy.sticky = copy.devices.desktop.sticky;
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
			if (chipOpenEl && chipOpenEl !== chip) chipOpenEl.classList.remove('topsytap-chip-open');
			chipOpenEl = chip;
			chip.classList.add('topsytap-chip-open');
		}
		function chipHoverClose(chip) {
			if (chipHideTimer) clearTimeout(chipHideTimer);
			chipHideTimer = setTimeout(function () {
				chip.classList.remove('topsytap-chip-open');
				if (chipOpenEl === chip) chipOpenEl = null;
				chipHideTimer = null;
			}, 350);
		}
		app.addEventListener('mouseover', function (e) {
			const chip = e.target.closest ? e.target.closest('.topsytap-el-chip') : null;
			if (chip) chipHoverOpen(chip);
		});
		app.addEventListener('mouseout', function (e) {
			const chip = e.target.closest ? e.target.closest('.topsytap-el-chip') : null;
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
			socials: { name: 'Social Icons', desc: 'Facebook, Instagram, YouTube, LinkedIn and more, up to 4 shown' },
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
			const existing = document.querySelector('.topsytap-toast');
			if (existing) existing.remove();
			const toast = document.createElement('div');
			toast.className = 'topsytap-toast';
			toast.textContent = msg;
			document.body.appendChild(toast);
			setTimeout(function () { toast.remove(); }, 3000);
		}

		// Save feedback: a loading veil over the builder while the save
		// runs, then a big confirmation in the center of the screen, so
		// it is unmistakable that the header saved and published. The
		// small corner toast alone was too easy to miss.
		function showSaveOverlay(mode, message) {
			let overlay = document.querySelector('.topsytap-save-overlay');
			if (!overlay) {
				overlay = document.createElement('div');
				overlay.className = 'topsytap-save-overlay';
				document.body.appendChild(overlay);
			}
			clearTimeout(overlay._ahfTimer);
			if (mode === 'saving') {
				overlay.innerHTML = '<div class="topsytap-save-card"><div class="topsytap-save-spinner"></div><div class="topsytap-save-title">Saving header...</div></div>';
				overlay.classList.add('is-visible');
				return;
			}
			const icon = mode === 'success'
				? '<div class="topsytap-save-check"><svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg></div>'
				: '<div class="topsytap-save-check is-error"><svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></div>';
			overlay.innerHTML = '<div class="topsytap-save-card">' + icon + '<div class="topsytap-save-title">' + escHtml(message) + '</div></div>';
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
			return '<div class="topsytap-form-row"><label>' + escHtml(label) + '</label>'
				+ '<div class="topsytap-color-field" data-allow-empty="' + (allowEmpty ? '1' : '0') + '">'
				+ '<button type="button" class="topsytap-color-swatch' + (v ? '' : ' is-empty') + '" style="' + (v ? 'background:' + escHtml(v) : '') + '" aria-label="Pick a color"></button>'
				+ '<span class="topsytap-color-value">' + escHtml(v || 'Automatic') + '</span>'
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
			pop.className = 'topsytap-color-popover';
			pop.innerHTML = '<div class="topsytap-cp-sv"><div class="topsytap-cp-sv-handle"></div></div>'
				+ '<div class="topsytap-cp-hue"><div class="topsytap-cp-hue-handle"></div></div>'
				+ '<div class="topsytap-cp-presets">' + COLOR_PRESETS.map(function (c) {
					return '<button type="button" class="topsytap-cp-preset" data-color="' + c + '" style="background:' + c + '" aria-label="' + c + '"></button>';
				}).join('') + '</div>'
				+ '<div class="topsytap-cp-inputs">'
				+ '<label class="topsytap-cp-hex-wrap">HEX<input type="text" class="topsytap-cp-hex" maxlength="7" spellcheck="false"></label>'
				+ '<label>R<input type="number" class="topsytap-cp-r" min="0" max="255"></label>'
				+ '<label>G<input type="number" class="topsytap-cp-g" min="0" max="255"></label>'
				+ '<label>B<input type="number" class="topsytap-cp-b" min="0" max="255"></label>'
				+ '</div>'
				+ '<button type="button" class="topsytap-cp-auto">Automatic (inherit)</button>';
			document.body.appendChild(pop);

			const sv = pop.querySelector('.topsytap-cp-sv');
			const hue = pop.querySelector('.topsytap-cp-hue');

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

			pop.querySelectorAll('.topsytap-cp-preset').forEach(function (btn) {
				btn.addEventListener('click', function () {
					if (!colorTarget) return;
					colorTarget.hsv = hexToHsv(btn.getAttribute('data-color'));
					applyColorFromHsv();
				});
			});

			pop.querySelector('.topsytap-cp-hex').addEventListener('input', function (e) {
				if (!colorTarget) return;
				let v = e.target.value.trim();
				if (v && v[0] !== '#') v = '#' + v;
				if (/^#[0-9a-f]{6}$/i.test(v)) {
					colorTarget.hsv = hexToHsv(v);
					applyColorFromHsv(true);
				}
			});
			['r', 'g', 'b'].forEach(function (ch) {
				pop.querySelector('.topsytap-cp-' + ch).addEventListener('input', function () {
					if (!colorTarget) return;
					const clamp = function (n) { return Math.max(0, Math.min(255, Number(n) || 0)); };
					const hex = '#' + ['r', 'g', 'b'].map(function (c) {
						return clamp(pop.querySelector('.topsytap-cp-' + c).value).toString(16).padStart(2, '0');
					}).join('');
					colorTarget.hsv = hexToHsv(hex);
					applyColorFromHsv(true);
				});
			});

			pop.querySelector('.topsytap-cp-auto').addEventListener('click', function () {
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
			const sv = colorPopover.querySelector('.topsytap-cp-sv');
			sv.style.background = 'linear-gradient(to top, #000, transparent), linear-gradient(to right, #fff, hsl(' + hsv.h + ', 100%, 50%))';
			const svHandle = colorPopover.querySelector('.topsytap-cp-sv-handle');
			svHandle.style.left = (hsv.s * 100) + '%';
			svHandle.style.top = ((1 - hsv.v) * 100) + '%';
			colorPopover.querySelector('.topsytap-cp-hue-handle').style.left = (hsv.h / 360 * 100) + '%';
			if (!skipInputs) {
				colorPopover.querySelector('.topsytap-cp-hex').value = out.hex;
				colorPopover.querySelector('.topsytap-cp-r').value = out.r;
				colorPopover.querySelector('.topsytap-cp-g').value = out.g;
				colorPopover.querySelector('.topsytap-cp-b').value = out.b;
			} else {
				const hexInput = colorPopover.querySelector('.topsytap-cp-hex');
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
			const swatch = field.querySelector('.topsytap-color-swatch');
			colorTarget = {
				field: field,
				input: input,
				swatch: swatch,
				valueLabel: field.querySelector('.topsytap-color-value'),
				hsv: hexToHsv(input.value || '#2563eb')
			};
			colorPopover.querySelector('.topsytap-cp-auto').style.display = field.getAttribute('data-allow-empty') === '1' ? '' : 'none';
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
			const swatch = e.target.closest ? e.target.closest('.topsytap-color-swatch') : null;
			if (swatch) {
				const field = swatch.closest('.topsytap-color-field');
				if (colorTarget && colorTarget.field === field) { closeColorPicker(); return; }
				openColorPicker(field);
				return;
			}
			if (colorPopover && colorPopover.classList.contains('is-open') && !e.target.closest('.topsytap-color-popover')) {
				closeColorPicker();
			}
		});

		function escHtml(str) {
			return String(str || '').replace(/[&<>"']/g, function (m) {
				return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[m];
			});
		}

		function firstMenuSlug() {
			return TopsyTapBuilderData.menus[0] ? TopsyTapBuilderData.menus[0].slug : '';
		}


		// Social networks (0.0.44): every network the Social Icons
		// element can show, in display order. The owner turns each
		// one on or off in the element settings; at most four icons
		// show on the frontend, the first four turned on in this
		// order. Mirrors TopsyTap_Social_Networks in PHP.
		const SOCIAL_NETWORKS = [{"key":"facebook","label":"Facebook","def":"https://facebook.com","ph":"https://facebook.com/yourpage","svg":"<svg width=\"17\" height=\"17\" viewBox=\"0 0 24 24\" fill=\"currentColor\" aria-hidden=\"true\"><path d=\"M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z\"/></svg>"},{"key":"instagram","label":"Instagram","def":"https://instagram.com","ph":"https://instagram.com/yourname","svg":"<svg width=\"15\" height=\"15\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\"><rect x=\"2\" y=\"2\" width=\"20\" height=\"20\" rx=\"5\" ry=\"5\"></rect><path d=\"M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z\"></path><line x1=\"17.5\" y1=\"6.5\" x2=\"17.51\" y2=\"6.5\"></line></svg>"},{"key":"youtube","label":"YouTube","def":"https://youtube.com","ph":"https://youtube.com/@yourchannel","svg":"<svg width=\"15\" height=\"15\" viewBox=\"0 0 24 24\" fill=\"currentColor\" aria-hidden=\"true\"><path d=\"M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.5 12 3.5 12 3.5s-7.5 0-9.4.6A3 3 0 0 0 .5 6.2 31.2 31.2 0 0 0 0 12a31.2 31.2 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.6 9.4.6 9.4.6s7.5 0 9.4-.6a3 3 0 0 0 2.1-2.1A31.2 31.2 0 0 0 24 12a31.2 31.2 0 0 0-.5-5.8zM9.6 15.6V8.4l6.3 3.6-6.3 3.6z\"/></svg>"},{"key":"linkedin","label":"LinkedIn","def":"https://linkedin.com","ph":"https://linkedin.com/in/yourname","svg":"<svg width=\"15\" height=\"15\" viewBox=\"0 0 24 24\" fill=\"currentColor\" aria-hidden=\"true\"><path d=\"M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6zM2 9h4v12H2z\"/><circle cx=\"4\" cy=\"4\" r=\"2\"/></svg>"},{"key":"x","label":"X","def":"https://x.com","ph":"https://x.com/yourname","svg":"<svg width=\"15\" height=\"15\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\"><path d=\"M4 4l16 16M20 4L4 20\"/></svg>"},{"key":"tiktok","label":"TikTok","def":"https://tiktok.com","ph":"https://tiktok.com/@yourname","svg":"<svg width=\"15\" height=\"15\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\"><path d=\"M9 18V6l11-2v12\"/><circle cx=\"6\" cy=\"18\" r=\"3\"/><circle cx=\"17\" cy=\"16\" r=\"3\"/></svg>"},{"key":"whatsapp","label":"WhatsApp","def":"https://wa.me","ph":"https://wa.me/8801XXXXXXXXX","svg":"<svg width=\"15\" height=\"15\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\"><path d=\"M21 11.5a8.5 8.5 0 0 1-12.4 7.5L3 21l2-5.4A8.5 8.5 0 1 1 21 11.5z\"/><path transform=\"translate(7.2 7.2) scale(0.4)\" fill=\"currentColor\" stroke=\"none\" d=\"M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z\"/></svg>"},{"key":"telegram","label":"Telegram","def":"https://telegram.org","ph":"https://t.me/yourname","svg":"<svg width=\"15\" height=\"15\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\"><line x1=\"22\" y1=\"2\" x2=\"11\" y2=\"13\"></line><polygon points=\"22 2 15 22 11 13 2 9 22 2\"></polygon></svg>"},{"key":"pinterest","label":"Pinterest","def":"https://pinterest.com","ph":"https://pinterest.com/yourname","svg":"<svg width=\"15\" height=\"15\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\"><circle cx=\"12\" cy=\"12\" r=\"10\"/><path d=\"M10.6 20.5l1.7-6.2\"/><path d=\"M10.2 11.2c-.5 1.2.1 2.4 1.3 2.4 1.5 0 2.7-1.6 2.7-3.4a3.6 3.6 0 1 0-7.2.4c0 .9.4 1.6 1 2\"/></svg>"},{"key":"threads","label":"Threads","def":"https://threads.net","ph":"https://threads.net/@yourname","svg":"<svg width=\"15\" height=\"15\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\"><circle cx=\"12\" cy=\"12\" r=\"3.5\"/><path d=\"M15.5 12v1.5a2.5 2.5 0 0 0 5 0V12a8.5 8.5 0 1 0-3.4 6.8\"/></svg>"},{"key":"snapchat","label":"Snapchat","def":"https://snapchat.com","ph":"https://snapchat.com/add/yourname","svg":"<svg width=\"15\" height=\"15\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\"><path d=\"M12 3a5 5 0 0 1 5 5c0 2 .5 3 1.5 4l-1.8.6c.3 1 .8 1.7 1.8 2.4-1.8.8-3.5-.2-6.5-.2s-4.7 1-6.5.2c1-.7 1.5-1.4 1.8-2.4L5.5 12C6.5 11 7 10 7 8a5 5 0 0 1 5-5z\"/></svg>"},{"key":"reddit","label":"Reddit","def":"https://reddit.com","ph":"https://reddit.com/u/yourname","svg":"<svg width=\"15\" height=\"15\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\"><ellipse cx=\"12\" cy=\"14.5\" rx=\"8\" ry=\"5.8\"/><path d=\"M12 8.7l1.6-4.4 4.2 1\"/><circle cx=\"18.6\" cy=\"5.2\" r=\"1.3\"/><circle cx=\"9\" cy=\"13.8\" r=\"0.6\" fill=\"currentColor\"/><circle cx=\"15\" cy=\"13.8\" r=\"0.6\" fill=\"currentColor\"/><path d=\"M9.2 16.8a4.6 4.6 0 0 0 5.6 0\"/></svg>"},{"key":"twitch","label":"Twitch","def":"https://twitch.tv","ph":"https://twitch.tv/yourname","svg":"<svg width=\"15\" height=\"15\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\"><path d=\"M4 3h16v11l-4 4h-5l-3 3H5v-3H4z\"/><line x1=\"10\" y1=\"8\" x2=\"10\" y2=\"13\"/><line x1=\"15\" y1=\"8\" x2=\"15\" y2=\"13\"/></svg>"},{"key":"discord","label":"Discord","def":"https://discord.com","ph":"https://discord.gg/yourinvite","svg":"<svg width=\"15\" height=\"15\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\"><rect x=\"4\" y=\"6\" width=\"16\" height=\"12\" rx=\"4\"/><circle cx=\"9\" cy=\"12\" r=\"0.7\" fill=\"currentColor\"/><circle cx=\"15\" cy=\"12\" r=\"0.7\" fill=\"currentColor\"/><path d=\"M7 21l1.5-3M17 21l-1.5-3\"/></svg>"},{"key":"github","label":"GitHub","def":"https://github.com","ph":"https://github.com/yourname","svg":"<svg width=\"15\" height=\"15\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\"><path d=\"M9 19c-5 1.5-5-2.5-7-3m14 6v-3.87a3.37 3.37 0 0 0-.94-2.61c3.14-.35 6.44-1.54 6.44-7A5.44 5.44 0 0 0 20 4.77 5.07 5.07 0 0 0 19.91 1S18.73.65 16 2.48a13.38 13.38 0 0 0-7 0C6.27.65 5.09 1 5.09 1A5.07 5.07 0 0 0 5 4.77a5.44 5.44 0 0 0-1.5 3.78c0 5.42 3.3 6.61 6.44 7A3.37 3.37 0 0 0 9 18.13V22\"/></svg>"},{"key":"dribbble","label":"Dribbble","def":"https://dribbble.com","ph":"https://dribbble.com/yourname","svg":"<svg width=\"15\" height=\"15\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\"><circle cx=\"12\" cy=\"12\" r=\"10\"/><path d=\"M8.56 2.75c4.37 6 6 9.42 8 17.72m2.54-15.38c-3.72 4.35-8.94 5.66-16.88 5.85m19.5 1.9c-3.5-.93-6.62-.82-8.94 0-2.58.92-5.01 2.86-7.44 6.32\"/></svg>"},{"key":"behance","label":"Behance","def":"https://behance.net","ph":"https://behance.net/yourname","svg":"<svg width=\"15\" height=\"15\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\"><path d=\"M3 6h4a2.5 2.5 0 0 1 0 5H3zM3 11h4.5a3 3 0 0 1 0 6H3z\"/><path d=\"M13.5 6.5H20\"/><path d=\"M12.5 14.5a3.8 3.8 0 1 1 7.4-1.3h-7.4\"/></svg>"},{"key":"spotify","label":"Spotify","def":"https://spotify.com","ph":"https://open.spotify.com/artist/yourid","svg":"<svg width=\"15\" height=\"15\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\"><circle cx=\"12\" cy=\"12\" r=\"10\"/><path d=\"M8 10c2.7-.8 5.5-.6 8 .7\"/><path d=\"M8.5 13c2.2-.6 4.4-.4 6.4.6\"/><path d=\"M9 15.8c1.7-.5 3.4-.3 5 .5\"/></svg>"},{"key":"vimeo","label":"Vimeo","def":"https://vimeo.com","ph":"https://vimeo.com/yourname","svg":"<svg width=\"15\" height=\"15\" viewBox=\"0 0 24 24\" fill=\"currentColor\" aria-hidden=\"true\"><path d=\"M2 6c2 6 5 11 8 13 5-3 10-9 12-14-3 1-5 1-7 0-1 3-2 5-4 7C9.5 10 8 8 7 5 5.5 6 3.8 6.3 2 6z\"/></svg>"},{"key":"email","label":"Email","def":"","ph":"you@example.com","svg":"<svg width=\"15\" height=\"15\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\"><rect x=\"2\" y=\"4\" width=\"20\" height=\"16\" rx=\"2\"/><polyline points=\"22,6 12,13 2,6\"/></svg>"},{"key":"phone","label":"Phone","def":"","ph":"+8801XXXXXXXXX","svg":"<svg width=\"15\" height=\"15\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\"><path d=\"M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z\"/></svg>"},{"key":"website","label":"Website","def":"","ph":"https://yourwebsite.com","svg":"<svg width=\"15\" height=\"15\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\"><circle cx=\"12\" cy=\"12\" r=\"10\"/><line x1=\"2\" y1=\"12\" x2=\"22\" y2=\"12\"/><path d=\"M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z\"/></svg>"}];
		const SOCIAL_LEGACY = ['facebook', 'instagram', 'youtube', 'linkedin'];

		// Current on/off + link per network. Elements saved before
		// 0.0.44 have no _enabled keys; they keep showing what they
		// showed before (legacy networks with a link, or all four
		// homepages when every link was empty).
		function socialState(s) {
			const hasFlags = SOCIAL_NETWORKS.some(function (n) { return (n.key + '_enabled') in s; });
			const legacyEmpty = SOCIAL_LEGACY.every(function (k) { return !String(s[k + '_url'] || '').trim(); });
			const out = {};
			SOCIAL_NETWORKS.forEach(function (n) {
				const url = String(s[n.key + '_url'] || '');
				let enabled;
				if (hasFlags) {
					enabled = !!s[n.key + '_enabled'];
				} else {
					enabled = SOCIAL_LEGACY.indexOf(n.key) !== -1 && (!!url.trim() || legacyEmpty);
				}
				out[n.key] = { enabled: enabled, url: url || (enabled && legacyEmpty && !hasFlags ? n.def : url) };
			});
			return out;
		}

		function socialRowHtml(n, st) {
			return '<div class="topsytap-social-row' + (st.enabled ? ' is-enabled' : ' is-disabled') + '" data-network="' + n.key + '">'
				+ '<span class="topsytap-social-row-icon">' + n.svg + '</span>'
				+ '<div class="topsytap-social-row-main"><span class="topsytap-social-row-label">' + escHtml(n.label) + '</span>'
				+ '<input type="text" class="topsytap-social-url" data-network="' + n.key + '" placeholder="' + escHtml(n.ph) + '" value="' + escHtml(st.url) + '"></div>'
				+ '<label class="topsytap-switch" title="Show ' + escHtml(n.label) + '"><input type="checkbox" class="topsytap-social-toggle" data-network="' + n.key + '"' + (st.enabled ? ' checked' : '') + '><span class="topsytap-switch-track"></span></label>'
				+ '</div>';
		}

		function socialFieldsHtml(s) {
			const st = socialState(s);
			let h = '<div class="topsytap-form-section">Social networks</div>';
			h += '<p class="topsytap-form-hint">Turn on the networks you have and add your link for each one. A turned-off icon does not show on the website. <strong>Up to 4 icons are shown</strong> in the header: the first four turned on in this list.</p>';
			h += '<div id="f-social-list">';
			SOCIAL_NETWORKS.slice(0, 4).forEach(function (n) { h += socialRowHtml(n, st[n.key]); });
			h += '<div id="f-social-more" hidden>';
			SOCIAL_NETWORKS.slice(4).forEach(function (n) { h += socialRowHtml(n, st[n.key]); });
			h += '</div></div>';
			h += '<button type="button" id="f-social-view-more" class="button topsytap-social-view-more">View more networks</button>';
			h += '<p class="topsytap-form-hint" id="f-social-count-hint"></p>';
			return h;
		}

		function updateSocialHint(modal) {
			const hint = modal.querySelector('#f-social-count-hint');
			if (!hint) return;
			const on = [];
			modal.querySelectorAll('.topsytap-social-toggle').forEach(function (chk) {
				if (!chk.checked) return;
				const net = SOCIAL_NETWORKS.filter(function (n) { return n.key === chk.getAttribute('data-network'); })[0];
				if (net) on.push(net.label);
			});
			if (on.length === 0) {
				hint.textContent = 'No network is turned on, so no social icons will show.';
			} else if (on.length <= 4) {
				hint.textContent = on.length + (on.length === 1 ? ' icon' : ' icons') + ' will show: ' + on.join(', ') + '.';
			} else {
				hint.textContent = on.length + ' networks are turned on. Only the first 4 will show: ' + on.slice(0, 4).join(', ') + '. Turn one of those off and the next one takes its place.';
			}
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
					// The four common networks start turned on with
					// default profile URLs so a freshly placed element
					// shows its icons right away; the owner replaces
					// them with their own page links, and can turn any
					// network on or off, in the settings (0.0.44).
					SOCIAL_NETWORKS.forEach(function (n, i) {
						base[n.key + '_enabled'] = i < 4;
						base[n.key + '_url'] = i < 4 ? n.def : '';
					});
					break;
			}
			return base;
		}

		function render() {
			let html = '';

			// Top Bar Shell
			html += '<div class="topsytap-header-strip">';
			if (TopsyTapBuilderData.frontendEditor) {
				html += '  <a class="topsytap-back-link" href="' + escHtml(TopsyTapBuilderData.builderUrl || TopsyTapBuilderData.managerUrl || '#') + '" title="Back to builder">&#8592;</a>';
			} else {
				html += '  <a class="topsytap-back-link" href="' + escHtml(TopsyTapBuilderData.managerUrl || '#') + '" title="Back to headers">&#8592;</a>';
			}
			html += '  <input type="text" id="topsytap-header-name" class="topsytap-header-name-input" value="' + escHtml(TopsyTapBuilderData.headerName || 'Header') + '" aria-label="Header name">';
			if (TopsyTapBuilderData.isDefault) {
				html += '  <span class="topsytap-default-badge">&#9733; Default header</span>';
			} else {
				html += '  <button type="button" id="topsytap-set-default-btn" class="topsytap-action-btn">&#9733; Set as default</button>';
			}
			html += '</div>';
			html += '<div class="topsytap-topbar-shell">';
			if (TopsyTapBuilderData.logoUrl) {
				html += '  <img class="topsytap-builder-logo" src="' + escHtml(TopsyTapBuilderData.logoUrl) + '" alt="TopsyTap">';
			}
			html += '  <div class="topsytap-brand-badge">';
			html += '    <h1>Header builder</h1>';
			html += '    <span class="topsytap-brand-pill">v' + escHtml(TopsyTapBuilderData.version || '') + '</span>';
			html += '  </div>';
			html += '  <div class="topsytap-toolbar-controls">';
			html += '    <div class="topsytap-device-switcher" role="group" aria-label="Device layout">';
			html += '      <button type="button" class="topsytap-device-btn ' + (activeDevice === 'desktop' ? 'is-active' : '') + '" data-device="desktop">' + ICON_DESKTOP + '<span>Desktop</span></button>';
			html += '      <button type="button" class="topsytap-device-btn ' + (activeDevice === 'tablet' ? 'is-active' : '') + '" data-device="tablet">' + ICON_TABLET + '<span>Tablet</span></button>';
			html += '      <button type="button" class="topsytap-device-btn ' + (activeDevice === 'mobile' ? 'is-active' : '') + '" data-device="mobile">' + ICON_MOBILE + '<span>Mobile</span></button>';
			html += '    </div>';
			html += '    <button type="button" id="topsytap-header-settings-btn" class="topsytap-action-btn">&#9881; Settings</button>';
			if (!TopsyTapBuilderData.frontendEditor && TopsyTapBuilderData.frontendEditorUrl) {
				html += '    <a href="' + escHtml(TopsyTapBuilderData.frontendEditorUrl) + '" class="topsytap-action-btn topsytap-frontend-edit-btn">Edit on frontend</a>';
			}
			html += '    <a href="' + escHtml(TopsyTapBuilderData.aiPromptUrl) + '" class="topsytap-action-btn">AI Prompt</a>';
			html += '  </div>';
			html += '</div>';

			// Global Header & Sticky Settings Strip
			html += '<div class="topsytap-settings-strip">';
			html += '  <div class="topsytap-strip-group">';
			html += '    <span class="topsytap-strip-hint">Header wide options live in the <strong>Settings</strong> button above: overlap, boxed, full width, dark dropdowns and the sticky header.</span>';
			html += '  </div>';
			html += '</div>';

			// Each device edits its own real layout now, so the note
			// says plainly which layout is on screen and that edits
			// stay on this device. Tablet and mobile also get a
			// one-click copy of the desktop layout as a starting point.
			html += '<div class="topsytap-device-note"><strong>Editing the ' + DEVICE_LABELS[activeDevice] + ' layout.</strong> ';
			if (activeDevice === 'desktop') {
				html += 'Shown on screens 1025px and wider. Tablet and mobile have their own separate layouts, switch above to edit them.';
			} else if (activeDevice === 'tablet') {
				html += 'Shown on screens between 768px and 1024px. Changes here apply to tablet only, desktop and mobile stay untouched.';
			} else {
				html += 'Shown on screens 767px and narrower. Changes here apply to mobile only, desktop and tablet stay untouched.';
			}
			if (activeDevice !== 'desktop') {
				html += ' <button type="button" id="topsytap-copy-desktop-btn" class="topsytap-action-btn">Copy Desktop layout to ' + DEVICE_LABELS[activeDevice] + '</button>';
			}
			html += '</div>';

			// 3 Rows Canvas
			html += '<div class="topsytap-canvas-body' + (activeDevice === 'mobile' ? ' topsytap-canvas-narrow' : (activeDevice === 'tablet' ? ' topsytap-canvas-tablet' : '')) + '">';
			['top_bar', 'main_header', 'bottom_header'].forEach(function (rowKey) {
				const row = deviceRows()[rowKey];
				html += '<div class="topsytap-row-card ' + (row.enabled ? '' : 'is-disabled') + '" data-row="' + rowKey + '">';
				html += '  <div class="topsytap-row-label-line">';
				html += '    <input type="checkbox" class="topsytap-row-toggle" data-row="' + rowKey + '"' + (row.enabled ? ' checked' : '') + '>';
				html += '    <span class="topsytap-row-dot"></span>';
				html += '    <span class="topsytap-row-name">' + escHtml(ROW_LABELS[rowKey]) + '</span>';
				html += '    <button type="button" class="topsytap-row-gear" data-row="' + rowKey + '" title="Row settings (height and colors)">&#9881;</button>';
				html += '  </div>';
				html += '  <div class="topsytap-zones-grid">';
				['left', 'center', 'right'].forEach(function (zoneKey) {
					const items = (row.layout && row.layout[zoneKey]) || [];
					html += '    <div class="topsytap-zone-box' + (zoneKey === 'center' ? ' topsytap-zone-center-box' : '') + '">';
					html += '      <button type="button" class="topsytap-add-el-btn topsytap-zone-plus" data-row="' + rowKey + '" data-zone="' + zoneKey + '" title="Add element to the ' + zoneKey + ' zone" aria-label="Add element">+</button>';
					html += '      <div class="topsytap-elements-list">';
					if (items.length === 0) {
						html += '        <button type="button" class="topsytap-zone-empty-add" data-row="' + rowKey + '" data-zone="' + zoneKey + '" title="Add element">+</button>';
					}
					items.forEach(function (el, idx) {
						html += '        <div class="topsytap-el-chip" tabindex="0" draggable="true" data-row="' + rowKey + '" data-zone="' + zoneKey + '" data-idx="' + idx + '" title="' + escHtml(elName(el.type)) + ' - drag to move, click to open settings">';
						html += '          <span class="topsytap-el-chip-icon">' + (ELEMENT_ICONS[el.type] || '▣') + '</span>';
						html += '          <span class="topsytap-chip-actions">';
						html += '            <button type="button" class="topsytap-dup-el" data-row="' + rowKey + '" data-zone="' + zoneKey + '" data-idx="' + idx + '" title="Duplicate">' + ICON_DUPLICATE + '</button>';
						html += '            <button type="button" class="topsytap-edit-el" data-row="' + rowKey + '" data-zone="' + zoneKey + '" data-idx="' + idx + '" title="Settings">&#9881;</button>';
						html += '            <button type="button" class="topsytap-del-el topsytap-chip-del" data-row="' + rowKey + '" data-zone="' + zoneKey + '" data-idx="' + idx + '" title="Remove">' + ICON_TRASH + '</button>';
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
			html += '<div class="topsytap-bottom-bar">';
			html += '  <button type="button" id="topsytap-save-builder-btn" class="topsytap-save-btn">Save header</button>';
			html += '  <a href="' + escHtml(TopsyTapBuilderData.aiPromptUrl) + '" class="topsytap-action-btn topsytap-bottom-css-btn">AI Prompt</a>';
			html += '</div>';

			app.innerHTML = html;
			bindEvents();
			notifyChange();
		}

		function segHtml(id, options, current) {
			let h = '<div class="topsytap-seg" role="group">';
			options.forEach(function (opt) {
				h += '<button type="button" class="topsytap-seg-btn' + (opt[0] === current ? ' is-active' : '') + '" data-seg="' + id + '" data-val="' + escHtml(opt[0]) + '">' + escHtml(opt[1]) + '</button>';
			});
			h += '</div><input type="hidden" id="' + id + '" value="' + escHtml(current) + '">';
			return h;
		}

		function switchHtml(id, checked, label, desc) {
			return '<div class="topsytap-setting-row"><div class="topsytap-setting-text"><span class="topsytap-setting-label">' + escHtml(label) + '</span>'
				+ (desc ? '<span class="topsytap-setting-desc">' + escHtml(desc) + '</span>' : '')
				+ '</div><label class="topsytap-switch"><input type="checkbox" id="' + id + '"' + (checked ? ' checked' : '') + '><span class="topsytap-switch-track"></span></label></div>';
		}

		function rangeRowHtml(id, label, desc, min, max, value) {
			return '<div class="topsytap-setting-block"><span class="topsytap-setting-label">' + escHtml(label) + '</span>'
				+ '<div class="topsytap-range-row"><input type="range" class="topsytap-range" data-num="' + id + '" min="' + min + '" max="' + max + '" value="' + value + '">'
				+ '<span class="topsytap-range-val"><input type="number" id="' + id + '" min="' + min + '" max="' + max + '" value="' + value + '"> px</span></div>'
				+ (desc ? '<span class="topsytap-setting-desc">' + escHtml(desc) + '</span>' : '') + '</div>';
		}

		function bindModalControls(modal) {
			modal.querySelectorAll('.topsytap-seg-btn').forEach(function (btn) {
				btn.addEventListener('click', function () {
					const hidden = modal.querySelector('#' + btn.getAttribute('data-seg'));
					modal.querySelectorAll('.topsytap-seg-btn[data-seg="' + btn.getAttribute('data-seg') + '"]').forEach(function (b) { b.classList.toggle('is-active', b === btn); });
					if (hidden) {
						hidden.value = btn.getAttribute('data-val');
						hidden.dispatchEvent(new Event('change'));
					}
				});
			});
			modal.querySelectorAll('.topsytap-range').forEach(function (range) {
				const num = modal.querySelector('#' + range.getAttribute('data-num'));
				if (!num) return;
				range.addEventListener('input', function () { num.value = range.value; });
				num.addEventListener('input', function () { range.value = num.value; });
			});
			modal.querySelectorAll('.topsytap-tab-btn').forEach(function (btn) {
				btn.addEventListener('click', function () {
					modal.querySelectorAll('.topsytap-tab-btn').forEach(function (b) { b.classList.toggle('is-active', b === btn); });
					modal.querySelectorAll('.topsytap-tab-pane').forEach(function (p) { p.hidden = p.getAttribute('data-pane') !== btn.getAttribute('data-tab'); });
				});
			});
		}

		function openSettingsModal(title, tabs, onSave) {
			const modal = document.createElement('div');
			modal.className = 'topsytap-modal-backdrop';
			let tabsHtml = '<div class="topsytap-modal-tabs">';
			let panesHtml = '';
			tabs.forEach(function (tab, i) {
				tabsHtml += '<button type="button" class="topsytap-tab-btn' + (i === 0 ? ' is-active' : '') + '" data-tab="' + tab.id + '">' + escHtml(tab.label) + '</button>';
				panesHtml += '<div class="topsytap-tab-pane" data-pane="' + tab.id + '"' + (i === 0 ? '' : ' hidden') + '>' + tab.html + '</div>';
			});
			tabsHtml += '</div>';
			modal.innerHTML = '<div class="topsytap-modal-card topsytap-modal-settings">'
				+ '<div class="topsytap-modal-head"><h3>' + escHtml(title) + '</h3><button type="button" class="topsytap-modal-close">&times;</button></div>'
				+ tabsHtml
				+ '<div class="topsytap-modal-body">' + panesHtml + '</div>'
				+ '<div class="topsytap-modal-foot"><button type="button" class="topsytap-save-btn topsytap-modal-save">Save</button></div></div>';
			document.body.appendChild(modal);
			modal.querySelector('.topsytap-modal-close').addEventListener('click', function () { modal.remove(); });
			modal.addEventListener('click', function (e) { if (e.target === modal) modal.remove(); });
			bindModalControls(modal);
			modal.querySelector('.topsytap-modal-save').addEventListener('click', function () {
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
			const general = '<div class="topsytap-section-card">'
				+ rangeRowHtml('rs-height', 'Row height on ' + DEVICE_LABELS[activeDevice], 'This height applies to the ' + DEVICE_LABELS[activeDevice] + ' layout only. Switch device above to set a different height there.', 32, 220, row.height)
				+ '</div>'
				+ '<p class="topsytap-form-hint">To hide this row on one device, untick its checkbox while that device is selected. The other devices keep their own row.</p>';
			const scheme = (row.text_color || '').toLowerCase() === '#f8fafc' ? 'light' : 'dark';
			const style = '<h4 class="topsytap-section-title">Colors</h4><div class="topsytap-section-card">'
				+ '<div class="topsytap-setting-block"><span class="topsytap-setting-label">Text color scheme</span>'
				+ segHtml('rs-scheme', [['dark', 'Dark'], ['light', 'Light']], scheme)
				+ '<span class="topsytap-setting-desc">Select different text color scheme depending on your background.</span></div>'
				+ colorFieldHtml('rs-bg', 'Background color', row.bg_color || '#ffffff', false)
				+ '<div class="topsytap-form-row"><label>Background image URL</label><input type="url" id="rs-bg-image" value="' + escHtml(row.bg_image || '') + '"></div>'
				+ '<div class="topsytap-form-row"><button type="button" id="rs-bg-upload" class="button">Upload an image</button></div>'
				+ colorFieldHtml('rs-text', 'Text color', row.text_color || '#0f172a', false)
				+ colorFieldHtml('rs-accent', 'Accent color', row.accent_color || '#2563eb', false)
				+ colorFieldHtml('rs-border', 'Border color', (row.border_color && row.border_color.toLowerCase() !== '#e2e8f0') ? row.border_color : '', true)
				+ '<p class="topsytap-form-hint">Automatic matches the row background on dark or colored headers, so no white line shows under the header. Pick a color only if the border should differ.</p>'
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
						const field = t.closest('.topsytap-color-field');
						if (field) {
							field.querySelector('.topsytap-color-swatch').style.background = t.value;
							field.querySelector('.topsytap-color-value').textContent = t.value;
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
			const general = '<div class="topsytap-section-card">'
				+ switchHtml('hs-overlap', g.overlap, 'Make it overlap', 'Make the header overlap the content.')
				+ switchHtml('hs-boxed', g.boxed, 'Make it boxed', 'The header will be boxed instead of full width.')
				+ switchHtml('hs-fullwidth', g.full_width, 'Full width header', 'Full width layout for the header container.')
				+ switchHtml('hs-dark', g.dropdowns_dark, 'Header dropdowns dark', 'Make all menu, shopping cart, search, mobile menu dropdowns in dark color scheme.')
				+ switchHtml('hs-transparent', g.transparent_header, 'Transparent Header', 'The header blends transparently over the hero at the top of the page. On scroll it becomes solid and sticky; back at the top it turns transparent again.')
				+ colorFieldHtml('hs-transparent-text', 'Transparent header text color', g.transparent_text_color || '#ffffff', false)
				+ '<div class="topsytap-setting-block"><span class="topsytap-setting-label">Mobile Menu Style</span>'
				+ segHtml('hs-mobile-menu-style', [['right', 'From Right'], ['left', 'From Left'], ['bottom', 'From Bottom'], ['dropdown', 'Slide Down'], ['popup', 'Popup']], g.mobile_menu_style || 'right')
				+ '<span class="topsytap-setting-desc">How the mobile burger menu opens: off-canvas from the right or left, a drawer sliding up from the bottom, a panel sliding down from under the header, or a popup panel below the header with the page still visible underneath.</span></div>'
				+ '</div>';
			const stickySettings = deviceSticky();
			const stickyAnim = stickySettings.animation || 'slide';
			const otherDevices = ['desktop', 'tablet', 'mobile'].filter(function (d) { return d !== activeDevice; })
				.map(function (d) { return DEVICE_LABELS[d]; }).join(' and ');
			const sticky = '<p class="topsytap-form-hint"><strong>Sticky header (' + DEVICE_LABELS[activeDevice] + ').</strong> These settings apply to the ' + DEVICE_LABELS[activeDevice] + ' layout only, like the widget settings. Switch device above to design the sticky header for the other devices separately; changing it here never changes them.</p>'
				+ '<div class="topsytap-section-card">'
				+ switchHtml('hs-sticky-enabled', stickySettings.enabled, 'Enable sticky header on ' + DEVICE_LABELS[activeDevice], 'The main header row sticks to the top while the page scrolls, on ' + DEVICE_LABELS[activeDevice] + ' only.')
				+ '<div class="topsytap-form-row"><label>Sticky animation</label><select id="hs-sticky-animation">'
				+ '<option value="slide"' + (stickyAnim === 'slide' ? ' selected' : '') + '>Slide down</option>'
				+ '<option value="smart"' + (stickyAnim === 'smart' ? ' selected' : '') + '>Hide on scroll down, show on scroll up</option>'
				+ '<option value="shrink"' + (stickyAnim === 'shrink' ? ' selected' : '') + '>Shrink smoothly</option>'
				+ '<option value="fade"' + (stickyAnim === 'fade' ? ' selected' : '') + '>Fade in</option>'
				+ '</select></div>'
				+ '<div class="topsytap-setting-block"><span class="topsytap-setting-label">Animation Speed</span>'
				+ segHtml('hs-sticky-speed', [['smooth', 'Smooth'], ['normal', 'Normal'], ['fast', 'Fast']], stickySettings.animation_speed || 'smooth')
				+ '<span class="topsytap-setting-desc">Smooth drops in slowly and gently. Normal is a little quicker, Fast is snappy.</span></div>'
				+ '<p class="topsytap-form-hint">How the header behaves when it becomes sticky. Slide down is the classic drop-in, the hide and show option keeps the header out of the way while reading, shrink keeps it visible and slims it down, fade in appears softly.</p>'
				+ '<div class="topsytap-setting-block"><span class="topsytap-setting-label">Sticky Header Height</span>'
				+ segHtml('hs-sticky-height-mode', [['auto', 'Same as header'], ['custom', 'Custom size']], stickySettings.height_mode === 'custom' ? 'custom' : 'auto')
				+ '<span class="topsytap-setting-desc">Same as header keeps the sticky header exactly the same size as the normal header. Custom size lets you make the sticky header smaller or bigger with the height below. With the Shrink animation, it shrinks smoothly to the custom height.</span></div>'
				+ '<div class="topsytap-form-row"><label>Custom sticky height (px)</label><input type="number" id="hs-sticky-height" min="40" max="200" value="' + escHtml(stickySettings.height || 68) + '"></div>'
				+ colorFieldHtml('hs-sticky-bg', 'Sticky background (' + DEVICE_LABELS[activeDevice] + ')', stickySettings.bg_color || '#ffffff', false)
				+ colorFieldHtml('hs-sticky-text', 'Sticky text color (' + DEVICE_LABELS[activeDevice] + ')', stickySettings.text_color || '', true)
				+ '<p class="topsytap-form-hint">Automatic text color keeps the ' + DEVICE_LABELS[activeDevice] + ' row text color when stuck. Pick a color only if the sticky text should differ on this device.</p>'
				+ switchHtml('hs-sticky-blur', stickySettings.blur, 'Blur background', 'Frosted glass effect behind the sticky header on ' + DEVICE_LABELS[activeDevice] + '.')
				+ '<div class="topsytap-setting-block"><span class="topsytap-setting-label">Sticky shadow</span>'
				+ segHtml('hs-sticky-shadow', [['none', 'None'], ['soft', 'Soft'], ['medium', 'Medium'], ['strong', 'Strong']], stickySettings.shadow || 'soft')
				+ '<span class="topsytap-setting-desc">Shadow under the sticky header on ' + DEVICE_LABELS[activeDevice] + '.</span></div>'
				+ switchHtml('hs-sticky-copy-others', false, 'Also apply to ' + otherDevices, 'Copy these sticky settings to the other two devices when you save. Leave off to keep each device separate.')
				+ '</div>';
			openSettingsModal('Configure Header settings', [
				{ id: 'general', label: 'General', html: general },
				{ id: 'sticky', label: 'Sticky header (' + DEVICE_LABELS[activeDevice] + ')', html: sticky }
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
				const editedSticky = deviceSticky();
				editedSticky.enabled = c('hs-sticky-enabled');
				editedSticky.animation = v('hs-sticky-animation') || 'slide';
				editedSticky.animation_speed = v('hs-sticky-speed') || 'smooth';
				editedSticky.height_mode = v('hs-sticky-height-mode') === 'custom' ? 'custom' : 'auto';
				editedSticky.height = Math.max(40, Math.min(200, Number(v('hs-sticky-height')) || 68));
				editedSticky.bg_color = v('hs-sticky-bg');
				editedSticky.text_color = v('hs-sticky-text');
				editedSticky.blur = c('hs-sticky-blur');
				editedSticky.shadow = v('hs-sticky-shadow') || 'soft';
				if (c('hs-sticky-copy-others')) {
					['desktop', 'tablet', 'mobile'].forEach(function (device) {
						if (device !== activeDevice) {
							state.devices[device].sticky = JSON.parse(JSON.stringify(editedSticky));
						}
					});
				}
				state.sticky = state.devices.desktop.sticky;
			});
		}

		function openAddModal(rowKey, zoneKey) {
			const modal = document.createElement('div');
			modal.className = 'topsytap-modal-backdrop';
			let gridHtml = '<div class="topsytap-catalog-grid">';
			Object.keys(ELEMENT_CATALOG).forEach(function (type) {
				gridHtml += '<button type="button" class="topsytap-catalog-item" data-type="' + type + '" data-search="' + escHtml((ELEMENT_CATALOG[type].name + ' ' + ELEMENT_CATALOG[type].desc).toLowerCase()) + '">'
					+ '<span class="topsytap-catalog-icon">' + (ELEMENT_ICONS[type] || '\u25a3') + '</span>'
					+ '<span class="topsytap-catalog-text"><span class="topsytap-catalog-name">' + escHtml(ELEMENT_CATALOG[type].name) + '</span>'
					+ '<span class="topsytap-catalog-desc">' + escHtml(ELEMENT_CATALOG[type].desc) + '</span></span>'
					+ '</button>';
			});
			gridHtml += '</div>';

			modal.innerHTML = '<div class="topsytap-modal-card topsytap-modal-wide">' +
				'<div class="topsytap-modal-head"><h3>Add element to this section</h3><button type="button" class="topsytap-modal-close">&times;</button></div>' +
				'<div class="topsytap-modal-body"><div class="topsytap-catalog-search"><input type="search" id="topsytap-catalog-search-input" placeholder="Start typing to find elements..." autocomplete="off"></div>' + gridHtml + '</div>' +
				'</div>';

			document.body.appendChild(modal);

			modal.querySelector('.topsytap-modal-close').addEventListener('click', function () { modal.remove(); });
			modal.addEventListener('click', function (e) { if (e.target === modal) modal.remove(); });

			const searchInput = modal.querySelector('#topsytap-catalog-search-input');
			if (searchInput) {
				searchInput.addEventListener('input', function () {
					const q = searchInput.value.trim().toLowerCase();
					modal.querySelectorAll('.topsytap-catalog-item').forEach(function (item) {
						item.style.display = !q || item.getAttribute('data-search').indexOf(q) !== -1 ? '' : 'none';
					});
				});
				searchInput.focus();
			}

			modal.querySelectorAll('.topsytap-catalog-item').forEach(function (btn) {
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
			let f = '<div class="topsytap-form-section">Icon style</div>';
			f += '<div class="topsytap-setting-block"><span class="topsytap-setting-label">Shape</span>'
				+ segHtml('f-icon-style', [['plain', 'Plain'], ['circle', 'Circle filled'], ['ring', 'Ring outline'], ['rounded', 'Rounded square']], s.icon_style || defaultStyle)
				+ '<span class="topsytap-setting-desc">Plain shows just the icon, the others put it inside a shape.</span></div>';
			f += colorFieldHtml('f-icon-color', 'Icon Color', s.icon_color || '', true);
			f += colorFieldHtml('f-icon-hover-color', 'Icon Hover Color', s.icon_hover_color || '', true);
			f += '<div class="topsytap-setting-block"><span class="topsytap-setting-label">Hover animation</span>'
				+ segHtml('f-icon-hover-anim', [['none', 'None'], ['lift', 'Float'], ['sink', 'Sink'], ['zoom', 'Grow'], ['shrink', 'Shrink'], ['pulse', 'Pulse'], ['bounce', 'Bounce'], ['wobble', 'Wobble'], ['rotate', 'Rotate'], ['fill', 'Fill']], s.icon_hover_anim || 'none')
				+ '<span class="topsytap-setting-desc">The popular hover effects, the same family Elementor offers. Fill paints the background with the hover color.</span></div>';
			return f;
		}


		// Widget settings completeness (0.0.45). New fields carry an
		// f-set-{key} id and are read back generically on save, so a
		// setting needs no bespoke apply code. Defaults all match the
		// pre-0.0.45 rendering.
		function setTextHtml(key, label, value, placeholder, type) {
			return '<div class="topsytap-form-row"><label>' + escHtml(label) + '</label><input type="' + (type || 'text') + '" id="f-set-' + key + '" value="' + escHtml(value || '') + '"' + (placeholder ? ' placeholder="' + escHtml(placeholder) + '"' : '') + '></div>';
		}
		function setNumHtml(key, label, value, min, max) {
			return '<div class="topsytap-form-row"><label>' + escHtml(label) + '</label><input type="number" id="f-set-' + key + '" min="' + min + '" max="' + max + '" value="' + escHtml(value || 0) + '"></div>';
		}
		function setSegHtml(key, label, options, current, desc) {
			return '<div class="topsytap-setting-block"><span class="topsytap-setting-label">' + escHtml(label) + '</span>'
				+ segHtml('f-set-' + key, options, current || '')
				+ (desc ? '<span class="topsytap-setting-desc">' + escHtml(desc) + '</span>' : '') + '</div>';
		}
		function setSwitchHtml(key, checked, label, desc) {
			return switchHtml('f-set-' + key, !!checked, label, desc);
		}
		function setColorHtml(key, label, value) {
			return colorFieldHtml('f-set-' + key, label, value || '', true);
		}
		function toggleOn(s, key) {
			return !(key in s) || !!s[key];
		}
		function typographyFields(s) {
			let f = '<div class="topsytap-form-section">Typography</div>';
			f += setSegHtml('font_weight', 'Font Weight', [['', 'Inherit'], ['400', '400'], ['500', '500'], ['600', '600'], ['700', '700'], ['800', '800']], String(s.font_weight || ''));
			f += setNumHtml('letter_spacing', 'Letter Spacing (px, 0 = inherit)', s.letter_spacing, 0, 10);
			f += setSegHtml('text_transform', 'Text Transform', [['', 'Inherit'], ['none', 'None'], ['uppercase', 'UPPERCASE'], ['lowercase', 'lowercase'], ['capitalize', 'Capitalize']], s.text_transform || '');
			return f;
		}
		function effectFields(s) {
			let f = '<div class="topsytap-form-section">Animation & effects</div>';
			f += setSegHtml('hover_effect', 'Hover Effect', [['', 'None'], ['lift', 'Lift'], ['grow', 'Grow'], ['shrink', 'Shrink'], ['fade', 'Fade']], s.hover_effect || '', 'What happens when the cursor is over this widget.');
			f += setSegHtml('entrance_anim', 'Entrance Animation', [['', 'None'], ['fade', 'Fade in'], ['slide-up', 'Slide up'], ['zoom', 'Zoom in']], s.entrance_anim || '', 'Plays once when the page loads.');
			f += setSegHtml('shadow', 'Shadow', [['', 'None'], ['soft', 'Soft'], ['medium', 'Medium'], ['strong', 'Strong']], s.shadow || '');
			f += setSegHtml('transition_speed', 'Transition Speed', [['', 'Normal'], ['slow', 'Slow'], ['fast', 'Fast']], s.transition_speed || '', 'How smooth and slow the hover changes feel.');
			return f;
		}
		function boxFields(s, labels) {
			const l = labels || {};
			let f = '<div class="topsytap-form-section">' + escHtml(l.title || 'Background, border & padding') + '</div>';
			f += setColorHtml('bg_color', l.bg || 'Background Color', s.bg_color);
			if (!l.noHover) f += setColorHtml('bg_hover_color', l.bgHover || 'Hover Background Color', s.bg_hover_color);
			if (!l.noBorder) {
				f += setColorHtml('border_color', 'Border Color', s.border_color);
				f += setNumHtml('border_width', 'Border Width (px, 0 = inherit)', s.border_width, 0, 6);
			}
			f += setNumHtml('border_radius', 'Corner Radius (px, 0 = inherit)', s.border_radius, 0, 60);
			if (!l.noPad) {
				f += setNumHtml('pad_x', 'Side Padding (px, 0 = inherit)', s.pad_x, 0, 60);
				f += setNumHtml('pad_y', 'Top/Bottom Padding (px, 0 = inherit)', s.pad_y, 0, 40);
			}
			return f;
		}
		function dropdownFields(s, withWidth) {
			let f = '<div class="topsytap-form-section">Dropdown panel</div>';
			f += setColorHtml('dropdown_bg', 'Dropdown Background', s.dropdown_bg);
			f += setColorHtml('dropdown_hover_bg', 'Dropdown Hover Background', s.dropdown_hover_bg);
			if (withWidth) f += setNumHtml('dropdown_width', 'Dropdown Width (px, 0 = inherit)', s.dropdown_width, 0, 600);
			return f;
		}
		function badgeFields(s) {
			let f = '<div class="topsytap-form-section">Count badge & spacing</div>';
			f += setColorHtml('badge_bg', 'Badge Background', s.badge_bg);
			f += setColorHtml('badge_color', 'Badge Text Color', s.badge_color);
			f += setNumHtml('badge_size', 'Badge Size (px, 0 = inherit)', s.badge_size, 0, 40);
			f += setNumHtml('gap_size', 'Icon to Label Gap (px, 0 = inherit)', s.gap_size, 0, 40);
			return f;
		}

		function styleFields(s, type) {
			let f = '<div class="topsytap-form-section">Colors and sizes (optional, Automatic = inherit)</div>';
			f += colorFieldHtml('f-text-color', 'Text Color', s.text_color || '', true);
			f += colorFieldHtml('f-hover-color', 'Hover Color', s.hover_color || '', true);
			if (type === 'main_menu' || type === 'categories_menu') {
				f += setColorHtml('dropdown_color', 'Submenu Text Color', s.dropdown_color);
				f += '<span class="topsytap-setting-desc">Color of the submenu and dropdown items, at every level. Automatic (empty) picks a readable color for the dropdown background: the same color as the main menu when it reads well there, otherwise a strong dark or white so submenu text never disappears, for example white menu text on a blue bar over the white dropdown.</span>';
			}
			f += '<div class="topsytap-form-row"><label>Font Size (px, 0 = inherit)</label><input type="number" id="f-font-size" min="0" max="60" value="' + escHtml(s.font_size || 0) + '"></div>';
			f += '<div class="topsytap-form-row"><label>Icon Size (px, 0 = inherit)</label><input type="number" id="f-icon-size" min="0" max="64" value="' + escHtml(s.icon_size || 0) + '"></div>';
			f += '<div class="topsytap-form-row"><label>Side Spacing (px, margin on both sides)</label><input type="number" id="f-spacing" min="0" max="80" value="' + escHtml(s.spacing || 0) + '"></div>';
			if (type !== 'socials') f += typographyFields(s);
			f += effectFields(s);
			return f;
		}

		function openEditModal(rowKey, zoneKey, idx) {
			const el = deviceRows()[rowKey].layout[zoneKey][idx];
			if (!el) return;
			const s = el.settings || {};

			const withStyle = ['logo', 'main_menu', 'categories_menu', 'call_button', 'search', 'socials', 'cta_button', 'mobile_burger', 'cart', 'wishlist', 'compare', 'account', 'text'];
			let extraStyle = '';

			let fields = '';
			let menuStyle = '';
			if (el.type === 'logo') {
				fields += '<div class="topsytap-form-row"><label>Logo Image URL</label><input type="url" id="f-logo-url" value="' + escHtml(s.logo_url || '') + '"></div>';
				fields += '<div class="topsytap-form-row"><button type="button" id="f-media-btn" class="button">Select From Media Library</button></div>';
				fields += '<div class="topsytap-form-row"><label>Logo Width on ' + DEVICE_LABELS[activeDevice] + ' (px)</label><input type="number" id="f-logo-w" value="' + escHtml(s.logo_width || 150) + '"></div>';
				fields += '<p class="topsytap-form-hint">Each device has its own logo element. Switch to Tablet or Mobile above to use a different logo image or width there.</p>';
				fields += '<div class="topsytap-form-row"><label>Logo Link URL (blank = homepage)</label><input type="url" id="f-url" value="' + escHtml(s.url || '') + '"></div>';
				fields += setSwitchHtml('link_new_tab', s.link_new_tab, 'Open link in new tab', '');
				fields += setTextHtml('alt_text', 'Image Alt Text (blank = site name)', s.alt_text);
				fields += setTextHtml('sticky_logo_url', 'Sticky Logo Image URL (optional)', s.sticky_logo_url, 'Shown while the header is stuck', 'url');
				fields += setTextHtml('transparent_logo_url', 'Transparent Header Logo URL (optional)', s.transparent_logo_url, 'Shown over the hero before scrolling', 'url');
				extraStyle += '<div class="topsytap-form-section">Logo size & alignment</div>'
					+ setNumHtml('max_height', 'Max Height (px, 0 = inherit)', s.max_height, 0, 220)
					+ setNumHtml('border_radius', 'Image Corner Radius (px)', s.border_radius, 0, 60)
					+ setSegHtml('align', 'Alignment', [['', 'Inherit'], ['left', 'Left'], ['center', 'Center'], ['right', 'Right']], s.align || '');
			} else if (el.type === 'main_menu' || el.type === 'categories_menu' || el.type === 'mobile_burger') {
				if (el.type === 'categories_menu') {
					fields += '<div class="topsytap-form-row"><label>Categories Button Label</label><input type="text" id="f-label" value="' + escHtml(s.label || 'Browse Categories') + '"></div>';
					fields += setSwitchHtml('show_icon', toggleOn(s, 'show_icon'), 'Show button icon', '');
					fields += setSwitchHtml('show_chevron', toggleOn(s, 'show_chevron'), 'Show dropdown arrow', '');
					extraStyle += boxFields(s, { title: 'Button background, border & padding' }) + dropdownFields(s, true);
				}
				if (el.type === 'main_menu') {
					menuStyle = '<h4 class="topsytap-section-title">Items</h4><div class="topsytap-section-card">'
						+ '<div class="topsytap-setting-block"><span class="topsytap-setting-label">Style</span>' + segHtml('f-hover-style', [['none', 'Default'], ['underline', 'Underline'], ['pill', 'Background']], s.hover_style || 'underline') + '<span class="topsytap-setting-desc">You can change menu style in the header.</span></div>'
						+ '<div class="topsytap-setting-block"><span class="topsytap-setting-label">Alignment</span>' + segHtml('f-menu-align', [['left', 'Left'], ['center', 'Center'], ['right', 'Right']], s.menu_align || 'left') + '<span class="topsytap-setting-desc">Set the menu items text align.</span></div>'
						+ '<div class="topsytap-setting-block"><span class="topsytap-setting-label">Gap</span>' + segHtml('f-menu-gap', [['small', 'Small'], ['medium', 'Medium'], ['large', 'Large'], ['custom', 'Custom']], s.menu_gap || 'medium') + '<span class="topsytap-setting-desc">Set the items gap.</span></div>'
						+ '<div class="topsytap-form-row"><label>Custom gap (px)</label><input type="number" id="f-gap-custom" min="0" max="80" value="' + escHtml(s.menu_gap_custom || 20) + '"></div>'
						+ '</div>';
					extraStyle += '<div class="topsytap-form-section">Active item & submenu</div>'
						+ setColorHtml('active_color', 'Active Item Color', s.active_color)
						+ setNumHtml('submenu_font_size', 'Submenu Font Size (px, 0 = inherit)', s.submenu_font_size, 0, 30)
						+ setNumHtml('border_radius', 'Dropdown Corner Radius (px, 0 = inherit)', s.border_radius, 0, 60)
						+ dropdownFields(s, false);
				}
				fields += '<div class="topsytap-form-row"><label>Select WordPress Menu</label><select id="f-menu">';
				TopsyTapBuilderData.menus.forEach(function (m) {
					fields += '<option value="' + escHtml(m.slug) + '"' + (s.menu_slug === m.slug ? ' selected' : '') + '>' + escHtml(m.name) + '</option>';
				});
				fields += '</select></div>';
				if (el.type === 'mobile_burger') {
					// Mobile Menu Style also lives here, where owners look
					// for it (0.0.43). It is the same single header setting
					// as Header Settings > General (state.general
					// .mobile_menu_style), surfaced in both places, so the
					// two controls can never disagree.
					fields += '<div class="topsytap-setting-block"><span class="topsytap-setting-label">Mobile Menu Style</span>'
						+ segHtml('f-mobile-menu-style', [['right', 'From Right'], ['left', 'From Left'], ['bottom', 'From Bottom'], ['dropdown', 'Slide Down'], ['popup', 'Popup']], state.general.mobile_menu_style || 'right')
						+ '<span class="topsytap-setting-desc">How this burger menu opens: off-canvas from the right or left, a drawer sliding up from the bottom, a panel sliding down from under the header, or a popup panel below the header with the page still visible underneath. Same setting as in Header Settings.</span></div>';
					fields += '<div class="topsytap-form-row"><label>Button Label (blank = icon only)</label><input type="text" id="f-label" value="' + escHtml(s.label || '') + '"></div>';
					fields += setSegHtml('burger_icon', 'Burger Icon Style', [['', 'Three lines'], ['two-lines', 'Two lines'], ['dots', 'Dots']], s.burger_icon || '');
					fields += setTextHtml('drawer_title', 'Drawer Title', s.drawer_title, 'Menu');
					extraStyle += boxFields(s, { title: 'Toggle button background & border', noPad: true })
						+ '<div class="topsytap-form-section">Drawer panel</div>'
						+ setColorHtml('drawer_bg', 'Drawer Background', s.drawer_bg)
						+ setColorHtml('drawer_color', 'Drawer & Submenu Text Color', s.drawer_color)
						+ '<span class="topsytap-setting-desc">Color of the drawer menu and submenu items. Automatic (empty) picks a readable color for the drawer background, so white menu text never disappears on the white drawer.</span>'
						+ setNumHtml('drawer_width', 'Drawer Width (px, 0 = inherit)', s.drawer_width, 0, 600);
				}
			} else if (el.type === 'call_button') {
				fields += '<div class="topsytap-form-row"><label>Phone Number</label><input type="text" id="f-phone" value="' + escHtml(s.phone || '+1 (800) 555-0199') + '"></div>';
				fields += '<div class="topsytap-setting-block"><span class="topsytap-setting-label">Button Style</span>' + segHtml('f-btn-style', [['solid', 'Solid'], ['outline', 'Outline'], ['soft', 'Soft']], s.button_style || 'solid') + '</div>';
				fields += setTextHtml('call_label', 'Label Before Number (optional)', s.call_label, 'e.g. Call Us');
				fields += setSwitchHtml('show_icon', toggleOn(s, 'show_icon'), 'Show phone icon', '');
				extraStyle += boxFields(s);
				fields += '<div class="topsytap-setting-block"><span class="topsytap-setting-label">Display</span>' + segHtml('f-call-display', [['icon', 'Only Icon'], ['icon_number', 'Icon with Number']], s.call_display || (activeDevice === 'desktop' ? 'icon_number' : 'icon')) + '<span class="topsytap-setting-desc">Your choice for the ' + DEVICE_LABELS[activeDevice] + ' layout. Switch device above to set Tablet or Mobile differently.</span></div>';
			} else if (el.type === 'cta_button') {
				fields += '<div class="topsytap-form-row"><label>Button Text</label><input type="text" id="f-label" value="' + escHtml(s.label || 'Get Started') + '"></div>';
				fields += '<div class="topsytap-form-row"><label>Button Link URL</label><input type="url" id="f-url" value="' + escHtml(s.url || '#') + '"></div>';
				fields += '<div class="topsytap-setting-block"><span class="topsytap-setting-label">Button Style</span>' + segHtml('f-btn-style', [['solid', 'Solid'], ['outline', 'Outline'], ['soft', 'Soft']], s.button_style || 'solid') + '</div>';
				fields += setSegHtml('cta_icon', 'Button Icon', [['', 'None'], ['arrow', 'Arrow'], ['phone', 'Phone'], ['cart', 'Cart'], ['check', 'Check']], s.cta_icon || '');
				fields += setSegHtml('icon_position', 'Icon Position', [['right', 'After text'], ['left', 'Before text']], s.icon_position || 'right');
				fields += setSwitchHtml('link_new_tab', s.link_new_tab, 'Open link in new tab', '');
				extraStyle += boxFields(s);
			} else if (el.type === 'socials') {
				fields += socialFieldsHtml(s);
				fields += setSwitchHtml('social_new_tab', toggleOn(s, 'social_new_tab'), 'Open links in new tab', '');
				fields += iconStyleFields(s, 'circle');
				extraStyle += '<div class="topsytap-form-section">Icon spacing & alignment</div>'
					+ setNumHtml('gap_size', 'Icon Gap (px, 0 = inherit)', s.gap_size, 0, 40)
					+ setNumHtml('icon_box_size', 'Icon Box Size (px, 0 = inherit)', s.icon_box_size, 0, 80)
					+ setSegHtml('align', 'Alignment', [['', 'Inherit'], ['left', 'Left'], ['center', 'Center'], ['right', 'Right']], s.align || '');
			} else if (el.type === 'search') {
				fields += '<div class="topsytap-form-row"><label>Search Placeholder</label><input type="text" id="f-label" value="' + escHtml(s.label || 'Search...') + '"></div>';
				fields += setSegHtml('icon_position', 'Search Icon Position', [['right', 'Right'], ['left', 'Left']], s.icon_position || 'right');
				fields += setSwitchHtml('show_search_button', toggleOn(s, 'show_search_button'), 'Show search button', 'Off hides the icon button; pressing Enter still searches.');
				extraStyle += '<div class="topsytap-form-section">Search box</div>'
					+ setNumHtml('search_width', 'Input Width (px, 0 = inherit)', s.search_width, 0, 800)
					+ setColorHtml('placeholder_color', 'Placeholder Color', s.placeholder_color)
					+ boxFields(s, { title: 'Form background & border', bg: 'Form Background', bgHover: 'Button Hover Background', noPad: true });
			} else if (el.type === 'elementor_block') {
				fields += '<div class="topsytap-form-row"><label>Select Elementor Saved Template</label><select id="f-tpl">';
				TopsyTapBuilderData.templates.forEach(function (t) {
					fields += '<option value="' + escHtml(t.id) + '"' + (Number(s.template_id) === Number(t.id) ? ' selected' : '') + '>' + escHtml(t.title) + '</option>';
				});
				fields += '</select></div>';
				fields += setSegHtml('align', 'Alignment', [['', 'Inherit'], ['left', 'Left'], ['center', 'Center'], ['right', 'Right']], s.align || '');
				fields += setNumHtml('max_width', 'Max Width (px, 0 = inherit)', s.max_width, 0, 1200);
				extraStyle += boxFields(s, { title: 'Wrapper background & padding', noHover: true, noBorder: true })
					+ '<div class="topsytap-form-row"><label>Side Spacing (px, margin on both sides)</label><input type="number" id="f-spacing" min="0" max="80" value="' + escHtml(s.spacing || 0) + '"></div>'
					+ effectFields(s);
			} else if (el.type === 'spacer') {
				const w = Number(s.width || 24);
				fields += '<div class="topsytap-form-row"><label>Spacer Width: <strong id="f-spacer-width-val">' + w + 'px</strong> (0 to 200)</label><input type="range" id="f-spacer-width" min="0" max="200" step="1" value="' + w + '"></div>';
				fields += '<p class="topsytap-form-hint">This spacer belongs to the ' + DEVICE_LABELS[activeDevice] + ' layout. The other devices have their own spacers.</p>';
				fields += setSwitchHtml('flex_grow', s.flex_grow, 'Flexible spacer', 'Fills all available space instead of the fixed width above.');
				extraStyle += '<div class="topsytap-form-section">Spacing</div>'
					+ '<div class="topsytap-form-row"><label>Side Spacing (px, margin on both sides)</label><input type="number" id="f-spacing" min="0" max="80" value="' + escHtml(s.spacing || 0) + '"></div>';
			} else if (el.type === 'divider') {
				fields += '<div class="topsytap-form-row"><label>Divider Height (px)</label><input type="number" id="f-divider-height" min="8" max="120" value="' + escHtml(s.divider_height || 24) + '"></div>';
				fields += colorFieldHtml('f-divider-color', 'Divider Color', s.divider_color || '', true);
				fields += setNumHtml('divider_thickness', 'Thickness (px, 0 = inherit)', s.divider_thickness, 0, 10);
				fields += setSegHtml('divider_style', 'Line Style', [['', 'Solid'], ['dashed', 'Dashed'], ['dotted', 'Dotted']], s.divider_style || '');
				fields += setNumHtml('opacity', 'Opacity (%, 0 = inherit)', s.opacity, 0, 100);
				extraStyle += '<div class="topsytap-form-section">Spacing</div>'
					+ '<div class="topsytap-form-row"><label>Side Spacing (px, margin on both sides)</label><input type="number" id="f-spacing" min="0" max="80" value="' + escHtml(s.spacing || 0) + '"></div>';
			} else if (el.type === 'cart') {
				fields += '<div class="topsytap-form-row"><label>Label (blank hides the text)</label><input type="text" id="f-label" value="' + escHtml(s.label || 'Cart') + '"></div>';
				fields += '<div class="topsytap-setting-block"><span class="topsytap-setting-label">Display</span>' + segHtml('f-display-mode', [['text', 'Text'], ['text_subtotal', 'Text with subtotal'], ['icon', 'Icon'], ['icon_subtotal', 'Icon with subtotal'], ['icon_text', 'Icon with text']], s.display_mode || 'icon_text') + '<span class="topsytap-setting-desc">Select whether to display the text, the icon, or include both along with the cart subtotal.</span></div>';
				fields += switchHtml('f-show-count', !!s.show_count, 'Show count badge', 'Show the live item count badge.');
				fields += '<p class="topsytap-form-hint">The cart element only appears when WooCommerce is active. The count and subtotal refresh automatically after AJAX add to cart.</p>';
				fields += setSwitchHtml('link_new_tab', s.link_new_tab, 'Open link in new tab', '');
				fields += iconStyleFields(s, 'plain');
				extraStyle += badgeFields(s);
			} else if (el.type === 'wishlist' || el.type === 'compare') {
				fields += '<div class="topsytap-form-row"><label>Label (blank hides the text)</label><input type="text" id="f-label" value="' + escHtml(s.label || '') + '"></div>';
				fields += '<div class="topsytap-setting-block"><span class="topsytap-setting-label">Display</span>' + segHtml('f-display-mode', [['text', 'Text'], ['icon', 'Icon'], ['icon_text', 'Icon with text']], s.display_mode || 'icon_text') + '<span class="topsytap-setting-desc">Select whether to display the text, the icon, or both.</span></div>';
				fields += '<div class="topsytap-form-row"><label>Link URL (e.g. your wishlist or compare page)</label><input type="url" id="f-url" value="' + escHtml(s.url || '#') + '"></div>';
				fields += switchHtml('f-show-count', !!s.show_count, 'Show count badge', 'Starts at 0, your wishlist or compare plugin can update it.');
				fields += setSwitchHtml('link_new_tab', s.link_new_tab, 'Open link in new tab', '');
				fields += iconStyleFields(s, 'plain');
				extraStyle += badgeFields(s);
			} else if (el.type === 'account') {
				fields += '<div class="topsytap-form-row"><label>Label (blank hides the text)</label><input type="text" id="f-label" value="' + escHtml(s.label || 'My Account') + '"></div>';
				fields += '<div class="topsytap-setting-block"><span class="topsytap-setting-label">Display</span>' + segHtml('f-display-mode', [['text', 'Text'], ['icon', 'Icon'], ['icon_text', 'Icon with text']], s.display_mode || 'icon_text') + '<span class="topsytap-setting-desc">Select whether to display the text, the icon, or both.</span></div>';
				fields += '<p class="topsytap-form-hint">Links to the WooCommerce My Account page when WooCommerce is active, otherwise to the WordPress profile or login page.</p>';
				fields += setTextHtml('label_logged_out', 'Label When Logged Out (blank = label above)', s.label_logged_out, 'e.g. Login');
				fields += setTextHtml('label_logged_in', 'Label When Logged In (blank = label above)', s.label_logged_in, 'e.g. My Account');
				fields += setSwitchHtml('link_new_tab', s.link_new_tab, 'Open link in new tab', '');
				fields += iconStyleFields(s, 'plain');
				extraStyle += '<div class="topsytap-form-section">Spacing</div>'
					+ setNumHtml('gap_size', 'Icon to Label Gap (px, 0 = inherit)', s.gap_size, 0, 40);
			} else if (el.type === 'text') {
				fields += '<div class="topsytap-form-row"><label>Text (basic formatting tags allowed)</label><textarea id="f-text-content" rows="3">' + escHtml(s.text || '') + '</textarea></div>';
				fields += '<div class="topsytap-form-row"><label>Link URL (optional, makes the whole text a link)</label><input type="url" id="f-url" value="' + escHtml(s.url || '') + '"></div>';
				fields += setSwitchHtml('link_new_tab', s.link_new_tab, 'Open link in new tab', '');
				fields += setSegHtml('align', 'Alignment', [['', 'Inherit'], ['left', 'Left'], ['center', 'Center'], ['right', 'Right']], s.align || '');
				extraStyle += '<div class="topsytap-form-section">Text box</div>'
					+ setNumHtml('line_height', 'Line Height (x10, 0 = inherit, 15 = 1.5)', s.line_height, 0, 30)
					+ boxFields(s, { title: 'Background & padding', noHover: true, noBorder: true });
			}

			let stylePart = menuStyle;
			if (withStyle.indexOf(el.type) !== -1) {
				stylePart += styleFields(s, el.type);
			}
			stylePart += extraStyle;

			const hasStyleTab = stylePart.trim() !== '';
			let tabsHtml = '';
			let panesHtml = '<div class="topsytap-tab-pane" data-pane="general">' + fields + '</div>';
			if (hasStyleTab) {
				tabsHtml = '<div class="topsytap-modal-tabs"><button type="button" class="topsytap-tab-btn is-active" data-tab="general">General</button><button type="button" class="topsytap-tab-btn" data-tab="style">Style</button></div>';
				panesHtml += '<div class="topsytap-tab-pane" data-pane="style" hidden>' + stylePart + '</div>';
			}

			const modal = document.createElement('div');
			modal.className = 'topsytap-modal-backdrop';
			modal.innerHTML = '<div class="topsytap-modal-card topsytap-modal-settings">' +
				'<div class="topsytap-modal-head"><h3>Configure ' + escHtml(elName(el.type)) + ' settings</h3><button type="button" class="topsytap-modal-close">&times;</button></div>' +
				tabsHtml +
				'<div class="topsytap-modal-body">' + panesHtml + '</div>' +
				'<div class="topsytap-modal-foot"><button type="button" id="f-apply-btn" class="topsytap-save-btn">Save</button></div>' +
				'</div>';

			document.body.appendChild(modal);
			bindModalControls(modal);

			modal.querySelector('.topsytap-modal-close').addEventListener('click', function () { modal.remove(); });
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

			const socialMoreBtn = modal.querySelector('#f-social-view-more');
			if (socialMoreBtn) {
				socialMoreBtn.addEventListener('click', function () {
					const more = modal.querySelector('#f-social-more');
					const open = more.hidden;
					more.hidden = !open;
					socialMoreBtn.textContent = open ? 'View less' : 'View more networks';
				});
				modal.querySelectorAll('.topsytap-social-toggle').forEach(function (chk) {
					chk.addEventListener('change', function () {
						const row = chk.closest('.topsytap-social-row');
						if (row) {
							row.classList.toggle('is-enabled', chk.checked);
							row.classList.toggle('is-disabled', !chk.checked);
						}
						updateSocialHint(modal);
					});
				});
				updateSocialHint(modal);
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
				modal.querySelectorAll('.topsytap-social-toggle').forEach(function (chk) {
					s[chk.getAttribute('data-network') + '_enabled'] = chk.checked;
				});
				modal.querySelectorAll('.topsytap-social-url').forEach(function (inp) {
					s[inp.getAttribute('data-network') + '_url'] = inp.value;
				});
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
				// Widget settings completeness fields (0.0.45).
				modal.querySelectorAll('[id^="f-set-"]').forEach(function (node) {
					const key = node.id.slice(6);
					if (node.type === 'checkbox') {
						s[key] = node.checked;
					} else if (node.type === 'number') {
						s[key] = Number(node.value) || 0;
					} else {
						s[key] = node.value;
					}
				});

				el.settings = s;
				modal.remove();
				render();
			});
		}

		function bindEvents() {
			const nameInput = app.querySelector('#topsytap-header-name');
			if (nameInput) {
				nameInput.addEventListener('input', function () {
					TopsyTapBuilderData.headerName = nameInput.value;
					notifyChange();
				});
			}

			const copyDesktopBtn = app.querySelector('#topsytap-copy-desktop-btn');
			if (copyDesktopBtn) {
				copyDesktopBtn.addEventListener('click', function () {
					if (!window.confirm('Replace the ' + DEVICE_LABELS[activeDevice] + ' layout with a copy of the Desktop layout? Your current ' + DEVICE_LABELS[activeDevice] + ' elements and row settings will be overwritten.')) return;
					state.devices[activeDevice].rows = JSON.parse(JSON.stringify(state.devices.desktop.rows));
					render();
					showToast(DEVICE_LABELS[activeDevice] + ' layout copied from Desktop. Remember to save.');
				});
			}

			app.querySelectorAll('.topsytap-device-btn').forEach(function (btn) {
				btn.addEventListener('click', function () {
					activeDevice = btn.getAttribute('data-device');
					render();
				});
			});

			app.querySelectorAll('.topsytap-row-gear').forEach(function (btn) {
				btn.addEventListener('click', function () {
					openRowSettingsModal(btn.getAttribute('data-row'));
				});
			});

			const setDefaultBtn = app.querySelector('#topsytap-set-default-btn');
			if (setDefaultBtn) {
				setDefaultBtn.addEventListener('click', function () {
					const fd = new FormData();
					fd.append('action', 'topsytap_header_action');
					fd.append('nonce', TopsyTapBuilderData.nonce);
					fd.append('header_action', 'set_default');
					fd.append('header_id', TopsyTapBuilderData.headerId || '');
					fetch(TopsyTapBuilderData.ajaxUrl, { method: 'POST', body: fd })
						.then(function (r) { return r.json(); })
						.then(function (res) {
							if (res && res.success) {
								TopsyTapBuilderData.isDefault = true;
								render();
							}
						});
				});
			}

			const headerSettingsBtn = app.querySelector('#topsytap-header-settings-btn');
			if (headerSettingsBtn) {
				headerSettingsBtn.addEventListener('click', function () { openHeaderSettingsModal(); });
			}

			app.querySelectorAll('.topsytap-row-toggle').forEach(function (chk) {
				chk.addEventListener('change', function () {
					const r = chk.getAttribute('data-row');
					deviceRows()[r].enabled = chk.checked;
					render();
				});
			});

			app.querySelectorAll('.topsytap-row-prop').forEach(function (inp) {
				inp.addEventListener('change', function () {
					const r = inp.getAttribute('data-row');
					const p = inp.getAttribute('data-prop');
					deviceRows()[r][p] = inp.type === 'number' ? Number(inp.value) : inp.value;
					notifyChange();
				});
			});

			app.querySelectorAll('.topsytap-zone-empty-add').forEach(function (btn) {
				btn.addEventListener('click', function () {
					openAddModal(btn.getAttribute('data-row'), btn.getAttribute('data-zone'));
				});
			});

			app.querySelectorAll('.topsytap-add-el-btn').forEach(function (btn) {
				btn.addEventListener('click', function () {
					openAddModal(btn.getAttribute('data-row'), btn.getAttribute('data-zone'));
				});
			});

			app.querySelectorAll('.topsytap-edit-el').forEach(function (btn) {
				btn.addEventListener('click', function () {
					openEditModal(btn.getAttribute('data-row'), btn.getAttribute('data-zone'), Number(btn.getAttribute('data-idx')));
				});
			});

			// Clicking anywhere on an element box (except its buttons)
			// opens the settings popup for that element.
			app.querySelectorAll('.topsytap-el-chip').forEach(function (chip) {
				chip.addEventListener('click', function (e) {
					if (e.target.closest('button')) return;
					if (Date.now() - lastDragEnd < 250) return;
					openEditModal(chip.getAttribute('data-row'), chip.getAttribute('data-zone'), Number(chip.getAttribute('data-idx')));
				});
			});

			// Drag and drop: drag an element box beside another one, in
			// the same zone or into a different zone or row.
			app.querySelectorAll('.topsytap-el-chip').forEach(function (chip) {
				chip.addEventListener('dragstart', function (e) {
					dragSrc = {
						row: chip.getAttribute('data-row'),
						zone: chip.getAttribute('data-zone'),
						idx: Number(chip.getAttribute('data-idx'))
					};
					chip.classList.add('is-dragging');
					if (e.dataTransfer) {
						e.dataTransfer.effectAllowed = 'move';
						try { e.dataTransfer.setData('text/plain', 'topsytap-element'); } catch (err) {}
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
			app.querySelectorAll('.topsytap-elements-list').forEach(function (list) {
				list.addEventListener('dragover', function (e) {
					if (!dragSrc) return;
					e.preventDefault();
				});
				list.addEventListener('drop', function (e) {
					if (!dragSrc) return;
					e.preventDefault();
					const zoneBox = list.closest('.topsytap-zone-box');
					const addBtn = zoneBox ? zoneBox.querySelector('.topsytap-add-el-btn') : null;
					if (!addBtn) return;
					const dst = {
						row: addBtn.getAttribute('data-row'),
						zone: addBtn.getAttribute('data-zone'),
						idx: deviceRows()[addBtn.getAttribute('data-row')].layout[addBtn.getAttribute('data-zone')].length
					};
					moveElement(dragSrc, dst);
				});
			});

			app.querySelectorAll('.topsytap-dup-el').forEach(function (btn) {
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

			app.querySelectorAll('.topsytap-del-el').forEach(function (btn) {
				btn.addEventListener('click', function () {
					const r = btn.getAttribute('data-row');
					const z = btn.getAttribute('data-zone');
					const i = Number(btn.getAttribute('data-idx'));
					deviceRows()[r].layout[z].splice(i, 1);
					render();
				});
			});

			app.querySelectorAll('.topsytap-move-el').forEach(function (btn) {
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

			app.querySelector('#topsytap-save-builder-btn').addEventListener('click', function () {
				const saveBtn = app.querySelector('#topsytap-save-builder-btn');
				const formData = new FormData();
				formData.append('action', 'topsytap_save_header_builder');
				formData.append('nonce', TopsyTapBuilderData.nonce);
				// Keep the legacy top level rows mirroring desktop.
				state.rows = state.devices.desktop.rows;
				formData.append('config', JSON.stringify(state));
				formData.append('header_id', TopsyTapBuilderData.headerId || '');
				const nameInput = app.querySelector('#topsytap-header-name');
				formData.append('header_name', nameInput ? nameInput.value : (TopsyTapBuilderData.headerName || ''));

				saveBtn.disabled = true;
				showSaveOverlay('saving');
				fetch(TopsyTapBuilderData.ajaxUrl, {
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
						savedName = TopsyTapBuilderData.headerName || '';
						showSaveOverlay('success', 'Header saved and published');
						document.dispatchEvent(new CustomEvent('topsytap-builder-saved', {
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
