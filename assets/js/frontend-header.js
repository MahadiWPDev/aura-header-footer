(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		// 1. Sticky Header Observer
		const siteHeader = document.querySelector('.ahf-site-header.ahf-is-sticky-enabled');
		if (siteHeader) {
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
			if (!btn) return;
			btn.addEventListener('click', function (e) {
				e.stopPropagation();
				const open = catBox.classList.toggle('is-open');
				btn.setAttribute('aria-expanded', open ? 'true' : 'false');
			});
		});

		document.addEventListener('click', function () {
			document.querySelectorAll('.ahf-categories-menu.is-open').forEach(function (el) {
				el.classList.remove('is-open');
			});
		});

		// 3. Mobile Off-Canvas Hamburger Drawer
		document.querySelectorAll('.ahf-mobile-toggle').forEach(function (toggleBtn) {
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
				subBtn.addEventListener('click', function (e) {
					e.preventDefault();
					const li = subBtn.closest('li');
					if (!li) return;
					const expanded = li.classList.toggle('is-submenu-open');
					subBtn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
				});
			});
		});
	});
})();
