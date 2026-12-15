(function () {
	'use strict';

	// Frontend editor (0.0.32, full screen since 0.0.34): the screen
	// takes over the whole display, the real page shows at its exact
	// size, and the regular builder runs in a bottom off-canvas
	// drawer. This script owns the live preview above the drawer.
	// The iframe loads a real page of the site, and after every
	// builder change the unsaved header is rendered by the server
	// (authorized AJAX, nothing saved) and swapped into the preview,
	// so every move is visible live on the page. Visitors keep
	// seeing the published header until Save is pressed.
	document.addEventListener('DOMContentLoaded', function () {
		const frame = document.getElementById('topsytap-fe-frame');
		const wrap = document.getElementById('topsytap-fe-frame-wrap');
		const pageSelect = document.getElementById('topsytap-fe-page');
		const status = document.getElementById('topsytap-fe-status');
		const exitLink = document.getElementById('topsytap-fe-exit');
		if (!frame || !wrap || typeof TopsyTapFrontendEditorData === 'undefined') return;

		// Desktop uses the exact available width, never scaled.
		// Tablet and mobile keep their true widths, centered.
		const DEVICE_WIDTHS = { tablet: 900, mobile: 390 };
		let device = 'desktop';
		let frameLoaded = false;
		let refreshTimer = null;
		let refreshSeq = 0;

		// Preview page picker: homepage, pages, recent posts and
		// products. Switching page keeps editing the same header;
		// the unsaved header is re-injected once the page loads.
		(TopsyTapFrontendEditorData.previewPages || []).forEach(function (page) {
			const opt = document.createElement('option');
			opt.value = page.url;
			opt.textContent = page.label;
			pageSelect.appendChild(opt);
		});
		if (pageSelect.options.length) {
			pageSelect.value = TopsyTapFrontendEditorData.homeUrl;
		}
		pageSelect.addEventListener('change', function () {
			frameLoaded = false;
			setStatus('Loading preview page...');
			frame.src = pageSelect.value;
		});

		function setStatus(text) {
			if (status) status.textContent = text;
		}

		// Desktop preview is the exact full width above the drawer,
		// so the page and header render at true size. Tablet (900)
		// and mobile (390) keep their true widths centered, scaling
		// down only if the display itself is narrower than that.
		function fitFrame() {
			const preview = wrap.parentElement;
			if (!preview) return;
			const availW = Math.max(280, preview.clientWidth);
			const availH = Math.max(200, preview.clientHeight);
			const width = DEVICE_WIDTHS[device] || availW;
			const scale = Math.min(1, availW / width);
			frame.style.width = width + 'px';
			frame.style.height = Math.round(availH / scale) + 'px';
			frame.style.transform = scale === 1 ? 'none' : 'scale(' + scale + ')';
			wrap.style.width = Math.round(width * scale) + 'px';
			wrap.style.height = availH + 'px';
			wrap.setAttribute('data-device', device);
		}
		window.addEventListener('resize', fitFrame);
		if (typeof ResizeObserver !== 'undefined' && wrap.parentElement) {
			new ResizeObserver(fitFrame).observe(wrap.parentElement);
		}

		// Bottom drawer collapse/expand: collapsing reveals the
		// full page, expanding brings the editor back up.
		const drawer = document.getElementById('topsytap-fe-drawer');
		const drawerToggle = document.getElementById('topsytap-fe-drawer-toggle');
		if (drawer && drawerToggle) {
			drawerToggle.addEventListener('click', function () {
				const collapsed = drawer.classList.toggle('is-collapsed');
				drawerToggle.textContent = collapsed ? 'Expand editor' : 'Collapse editor';
				drawerToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
				window.setTimeout(fitFrame, 380);
			});
		}

		// Show the page as a visitor sees it, without the admin bar.
		function hideAdminBar() {
			const doc = frame.contentDocument;
			if (!doc || !doc.head) return;
			let chrome = doc.getElementById('topsytap-fe-chrome-css');
			if (!chrome) {
				chrome = doc.createElement('style');
				chrome.id = 'topsytap-fe-chrome-css';
				chrome.textContent = '#wpadminbar{display:none!important}html{margin-top:0!important}';
				doc.head.appendChild(chrome);
			}
		}

		function injectPreview(html, css) {
			const doc = frame.contentDocument;
			if (!doc || !doc.body || !doc.head) return;
			hideAdminBar();

			// Replace the published dynamic CSS with the unsaved one.
			const publishedCss = doc.getElementById('topsytap-frontend-header-inline-css');
			if (publishedCss) publishedCss.remove();
			let style = doc.getElementById('topsytap-fe-preview-css');
			if (!style) {
				style = doc.createElement('style');
				style.id = 'topsytap-fe-preview-css';
				doc.head.appendChild(style);
			}
			style.textContent = css || '';

			const holder = doc.createElement('div');
			holder.innerHTML = html;
			const newHeader = holder.firstElementChild;
			if (!newHeader) return;
			const oldHeader = doc.querySelector('#topsytap-site-header, .topsytap-site-header');
			if (oldHeader) {
				oldHeader.replaceWith(newHeader);
			} else {
				doc.body.insertBefore(newHeader, doc.body.firstChild);
			}

			// Re-bind sticky, drawer, dropdown and mega menu behavior
			// on the swapped-in header.
			if (frame.contentWindow && typeof frame.contentWindow.TopsyTapInitHeader === 'function') {
				frame.contentWindow.TopsyTapInitHeader();
			}
		}

		function refreshPreview() {
			if (!frameLoaded || !window.TopsyTapBuilder) return;
			const seq = ++refreshSeq;
			const fd = new FormData();
			fd.append('action', 'topsytap_preview_header');
			fd.append('nonce', TopsyTapFrontendEditorData.nonce);
			fd.append('config', JSON.stringify(window.TopsyTapBuilder.getState()));
			fetch(TopsyTapFrontendEditorData.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: fd
			})
			.then(function (res) { return res.json(); })
			.then(function (data) {
				if (seq !== refreshSeq) return;
				if (data && data.success) {
					injectPreview(data.data.html, data.data.css);
					setStatus(window.TopsyTapBuilder.isDirty()
						? 'Unsaved changes: preview only, visitors still see the published header.'
						: 'Live preview: changes show on the real page before you save.');
				} else {
					setStatus('Preview could not update. Your changes are still in the panel; try Save or reload.');
				}
			})
			.catch(function () {
				if (seq === refreshSeq) {
					setStatus('Preview could not update. Your changes are still in the panel; try Save or reload.');
				}
			});
		}

		function scheduleRefresh() {
			window.clearTimeout(refreshTimer);
			refreshTimer = window.setTimeout(refreshPreview, 250);
		}

		frame.addEventListener('load', function () {
			frameLoaded = true;
			hideAdminBar();
			fitFrame();
			refreshPreview();
		});

		document.addEventListener('topsytap-builder-change', function (e) {
			const next = (e.detail && e.detail.device) || 'desktop';
			if (next !== device) {
				device = next;
				fitFrame();
			}
			scheduleRefresh();
		});

		document.addEventListener('topsytap-builder-saved', function () {
			scheduleRefresh();
			window.setTimeout(function () {
				setStatus('Saved and published. The live site now shows this header.');
			}, 400);
		});

		// Leaving with unsaved changes discards them, but only after
		// an explicit confirm; the published header is untouched.
		if (exitLink) {
			exitLink.addEventListener('click', function (e) {
				if (window.TopsyTapBuilder && window.TopsyTapBuilder.isDirty()) {
					if (!window.confirm('You have unsaved changes. Leave the frontend editor and discard them? The published header stays as it is.')) {
						e.preventDefault();
						return;
					}
					window.TopsyTapBuilder.allowLeave();
				}
			});
		}

		fitFrame();
	});
})();
