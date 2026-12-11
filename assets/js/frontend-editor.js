(function () {
	'use strict';

	// Frontend editor (0.0.32): the regular builder runs in the side
	// panel; this script owns the live preview beside it. The iframe
	// loads a real page of the site, and after every builder change
	// the unsaved header is rendered by the server (authorized AJAX,
	// nothing saved) and swapped into the preview. Visitors keep
	// seeing the published header until Save is pressed in the panel.
	document.addEventListener('DOMContentLoaded', function () {
		const frame = document.getElementById('ahf-fe-frame');
		const wrap = document.getElementById('ahf-fe-frame-wrap');
		const pageSelect = document.getElementById('ahf-fe-page');
		const status = document.getElementById('ahf-fe-status');
		const exitLink = document.getElementById('ahf-fe-exit');
		if (!frame || !wrap || typeof AuraHFFrontendEditorData === 'undefined') return;

		const DEVICE_WIDTHS = { desktop: 1280, tablet: 900, mobile: 390 };
		let device = 'desktop';
		let frameLoaded = false;
		let refreshTimer = null;
		let refreshSeq = 0;

		// Preview page picker: homepage, pages, recent posts and
		// products. Switching page keeps editing the same header;
		// the unsaved header is re-injected once the page loads.
		(AuraHFFrontendEditorData.previewPages || []).forEach(function (page) {
			const opt = document.createElement('option');
			opt.value = page.url;
			opt.textContent = page.label;
			pageSelect.appendChild(opt);
		});
		if (pageSelect.options.length) {
			pageSelect.value = AuraHFFrontendEditorData.homeUrl;
		}
		pageSelect.addEventListener('change', function () {
			frameLoaded = false;
			setStatus('Loading preview page...');
			frame.src = pageSelect.value;
		});

		function setStatus(text) {
			if (status) status.textContent = text;
		}

		// The preview keeps the real device width (1280 / 900 / 390)
		// so the correct device variant and breakpoints apply, and
		// scales down to fit the space beside the panel.
		function fitFrame() {
			const preview = wrap.parentElement;
			if (!preview) return;
			const availW = Math.max(280, preview.clientWidth - 32);
			const availH = Math.max(320, preview.clientHeight - 32);
			const width = DEVICE_WIDTHS[device] || 1280;
			const scale = Math.min(1, availW / width);
			frame.style.width = width + 'px';
			frame.style.height = Math.round(availH / scale) + 'px';
			frame.style.transform = 'scale(' + scale + ')';
			wrap.style.width = Math.round(width * scale) + 'px';
			wrap.style.height = availH + 'px';
			wrap.setAttribute('data-device', device);
		}
		window.addEventListener('resize', fitFrame);

		// Show the page as a visitor sees it, without the admin bar.
		function hideAdminBar() {
			const doc = frame.contentDocument;
			if (!doc || !doc.head) return;
			let chrome = doc.getElementById('ahf-fe-chrome-css');
			if (!chrome) {
				chrome = doc.createElement('style');
				chrome.id = 'ahf-fe-chrome-css';
				chrome.textContent = '#wpadminbar{display:none!important}html{margin-top:0!important}';
				doc.head.appendChild(chrome);
			}
		}

		function injectPreview(html, css) {
			const doc = frame.contentDocument;
			if (!doc || !doc.body || !doc.head) return;
			hideAdminBar();

			// Replace the published dynamic CSS with the unsaved one.
			const publishedCss = doc.getElementById('ahf-frontend-header-inline-css');
			if (publishedCss) publishedCss.remove();
			let style = doc.getElementById('ahf-fe-preview-css');
			if (!style) {
				style = doc.createElement('style');
				style.id = 'ahf-fe-preview-css';
				doc.head.appendChild(style);
			}
			style.textContent = css || '';

			const holder = doc.createElement('div');
			holder.innerHTML = html;
			const newHeader = holder.firstElementChild;
			if (!newHeader) return;
			const oldHeader = doc.querySelector('#ahf-site-header, .ahf-site-header');
			if (oldHeader) {
				oldHeader.replaceWith(newHeader);
			} else {
				doc.body.insertBefore(newHeader, doc.body.firstChild);
			}

			// Re-bind sticky, drawer, dropdown and mega menu behavior
			// on the swapped-in header.
			if (frame.contentWindow && typeof frame.contentWindow.AuraHFInitHeader === 'function') {
				frame.contentWindow.AuraHFInitHeader();
			}
		}

		function refreshPreview() {
			if (!frameLoaded || !window.AuraHFBuilder) return;
			const seq = ++refreshSeq;
			const fd = new FormData();
			fd.append('action', 'ahf_preview_header');
			fd.append('nonce', AuraHFFrontendEditorData.nonce);
			fd.append('config', JSON.stringify(window.AuraHFBuilder.getState()));
			fetch(AuraHFFrontendEditorData.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: fd
			})
			.then(function (res) { return res.json(); })
			.then(function (data) {
				if (seq !== refreshSeq) return;
				if (data && data.success) {
					injectPreview(data.data.html, data.data.css);
					setStatus(window.AuraHFBuilder.isDirty()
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

		document.addEventListener('ahf-builder-change', function (e) {
			const next = (e.detail && e.detail.device) || 'desktop';
			if (next !== device) {
				device = next;
				fitFrame();
			}
			scheduleRefresh();
		});

		document.addEventListener('ahf-builder-saved', function () {
			scheduleRefresh();
			window.setTimeout(function () {
				setStatus('Saved and published. The live site now shows this header.');
			}, 400);
		});

		// Leaving with unsaved changes discards them, but only after
		// an explicit confirm; the published header is untouched.
		if (exitLink) {
			exitLink.addEventListener('click', function (e) {
				if (window.AuraHFBuilder && window.AuraHFBuilder.isDirty()) {
					if (!window.confirm('You have unsaved changes. Leave the frontend editor and discard them? The published header stays as it is.')) {
						e.preventDefault();
						return;
					}
					window.AuraHFBuilder.allowLeave();
				}
			});
		}

		fitFrame();
	});
})();
