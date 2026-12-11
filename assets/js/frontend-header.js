(function () {
	'use strict';

	let docBound = false;

	// Named so the frontend editor can re-bind the header it swaps
	// into the preview after every change (0.0.32). Element guards
	// keep a second call from binding anything twice.
	function initHeader() {
		// 1. Sticky Header Observer
		const siteHeader = document.querySelector('.ahf-site-header.ahf-is-sticky-enabled');
		if (siteHeader && !siteHeader.dataset.ahfStickyBound) {
			siteHeader.dataset.ahfStickyBound = '1';
			const triggerOffset = 90;
			const smart = siteHeader.classList.contains('ahf-sticky-anim-smart');
			let lastY = window.scrollY;
			window.addEventListener('scroll', function () {
				const y = window.scrollY;
				if (y > triggerOffset) {
					siteHeader.classList.add('is-stuck');
					if (smart) {
						// Hide while scrolling down to give the content room,
						// slide back in as soon as the visitor scrolls up.
						if (y > lastY + 4 && y > triggerOffset + 160) {
							siteHeader.classList.add('is-hidden');
						} else if (y < lastY - 4) {
							siteHeader.classList.remove('is-hidden');
						}
					}
				} else {
					siteHeader.classList.remove('is-stuck');
					siteHeader.classList.remove('is-hidden');
				}
				lastY = y;
			}, { passive: true });
		}

		// 2. Categories Dropdown Toggle
		document.querySelectorAll('.ahf-categories-menu').forEach(function (catBox) {
			const btn = catBox.querySelector('.ahf-categories-trigger');
			if (!btn || catBox.dataset.ahfBound) return;
			catBox.dataset.ahfBound = '1';
			btn.addEventListener('click', function (e) {
				e.stopPropagation();
				const open = catBox.classList.toggle('is-open');
				btn.setAttribute('aria-expanded', open ? 'true' : 'false');
			});
		});

		if (!docBound) {
			docBound = true;
			document.addEventListener('click', function () {
				document.querySelectorAll('.ahf-categories-menu.is-open').forEach(function (el) {
					el.classList.remove('is-open');
				});
			});
		}

		// 3. Mega menu hover-synced featured image (0.0.31).
		// Hovering or focusing a panel link that carries an image
		// swaps the featured image, caption and link target on the
		// right of the Built-in columns panel. Leaving the panel
		// restores the side image (or the first hover image).
		document.querySelectorAll('.ahf-mega-panel-columns').forEach(function (panel) {
			if (panel.dataset.ahfBound) return;
			panel.dataset.ahfBound = '1';
			const featured = panel.querySelector('.ahf-mega-featured');
			if (!featured) return;
			const img = featured.querySelector('.ahf-mega-featured-img');
			const caption = featured.querySelector('.ahf-mega-featured-caption');
			if (!img) return;

			const links = panel.querySelectorAll('[data-ahf-mega-image]');
			links.forEach(function (link) {
				const src = link.getAttribute('data-ahf-mega-image');
				if (src) {
					const preload = new Image();
					preload.src = src;
				}
				function swap() {
					if (!src) return;
					img.src = src;
					const title = link.getAttribute('data-ahf-mega-title') || '';
					img.alt = title;
					if (caption) caption.textContent = title;
					featured.href = link.href;
				}
				link.addEventListener('mouseenter', swap);
				link.addEventListener('focus', swap);
			});

			panel.addEventListener('mouseleave', function () {
				const src = featured.getAttribute('data-ahf-default-image');
				if (src) img.src = src;
				const title = featured.getAttribute('data-ahf-default-title') || '';
				img.alt = title;
				if (caption) caption.textContent = title;
				const url = featured.getAttribute('data-ahf-default-url');
				if (url) featured.href = url;
			});
		});

		// 4. Tap/click caret on the desktop and tablet menu opens the
		// dropdown or mega panel without hover (touch tablets).
		document.querySelectorAll('.ahf-nav-menu .ahf-submenu-toggle').forEach(function (btn) {
			if (btn.closest('.ahf-mobile-drawer') || btn.dataset.ahfBound) return;
			btn.dataset.ahfBound = '1';
			btn.addEventListener('click', function (e) {
				e.preventDefault();
				const li = btn.closest('li');
				if (!li) return;
				const open = li.classList.toggle('is-submenu-open');
				btn.setAttribute('aria-expanded', open ? 'true' : 'false');
			});
		});

		// 5. Mobile Off-Canvas Hamburger Drawer
		document.querySelectorAll('.ahf-mobile-toggle').forEach(function (toggleBtn) {
			if (toggleBtn.dataset.ahfBound) return;
			toggleBtn.dataset.ahfBound = '1';
			const drawerId = toggleBtn.getAttribute('aria-controls');
			const drawer   = drawerId ? document.getElementById(drawerId) : null;
			const overlay  = drawerId ? document.querySelector('.ahf-drawer-overlay[data-drawer="' + drawerId + '"]') : null;
			const closeBtn = drawer ? drawer.querySelector('.ahf-drawer-close') : null;

			if (!drawer) return;

			function openDrawer() {
				drawer.classList.add('is-open');
				if (overlay) overlay.classList.add('is-active');
				toggleBtn.setAttribute('aria-expanded', 'true');
				document.body.style.overflow = 'hidden';
			}

			function closeDrawer() {
				drawer.classList.remove('is-open');
				if (overlay) overlay.classList.remove('is-active');
				toggleBtn.setAttribute('aria-expanded', 'false');
				document.body.style.overflow = '';
			}

			toggleBtn.addEventListener('click', openDrawer);
			if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
			if (overlay) overlay.addEventListener('click', closeDrawer);

			document.addEventListener('keydown', function (e) {
				if (e.key === 'Escape' && drawer.classList.contains('is-open')) {
					closeDrawer();
				}
			});

			drawer.querySelectorAll('.ahf-submenu-toggle').forEach(function (subBtn) {
				if (subBtn.dataset.ahfBound) return;
				subBtn.dataset.ahfBound = '1';
				subBtn.addEventListener('click', function (e) {
					e.preventDefault();
					const li = subBtn.closest('li');
					if (!li) return;
					const expanded = li.classList.toggle('is-submenu-open');
					subBtn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
				});
			});
		});
	}

	window.AuraHFInitHeader = initHeader;
	document.addEventListener('DOMContentLoaded', initHeader);
})();
