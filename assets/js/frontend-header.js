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
			const triggerOffset = siteHeader.classList.contains('ahf-transparent-header') ? 24 : 90;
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

		// 3. "Image with Mega Menu" hover crossfade (0.0.33).
		// Hovering or focusing a category (or a link inheriting its
		// category image) crossfades the slim right-side image to
		// that category image, with caption and link target.
		// Leaving the panel fades back to the resting image.
		document.querySelectorAll('.ahf-mega-panel-columns').forEach(function (panel) {
			if (panel.dataset.ahfBound) return;
			panel.dataset.ahfBound = '1';
			const featured = panel.querySelector('.ahf-mega-featured');
			if (!featured) return;
			const layers = featured.querySelectorAll('.ahf-mega-featured-img');
			const caption = featured.querySelector('.ahf-mega-featured-caption');
			if (!layers.length) return;
			const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
			let currentSrc = featured.getAttribute('data-ahf-default-image') || '';

			function show(src, title, url) {
				if (!src || src === currentSrc) {
					if (url) featured.href = url;
					return;
				}
				currentSrc = src;
				const active = featured.querySelector('.ahf-mega-featured-img.is-active') || layers[0];
				const next = layers[0] === active && layers[1] ? layers[1] : layers[0];
				function activate() {
					next.alt = title || '';
					next.classList.add('is-active');
					active.classList.remove('is-active');
				}
				if (reduced || layers.length < 2) {
					active.src = src;
					active.alt = title || '';
				} else if (next.src === src || next.getAttribute('src') === src) {
					activate();
				} else {
					next.onload = activate;
					next.src = src;
					if (next.complete && next.naturalWidth) activate();
				}
				if (caption && caption.textContent !== (title || '')) {
					if (reduced) {
						caption.textContent = title || '';
					} else {
						caption.classList.add('is-fading');
						setTimeout(function () {
							caption.textContent = title || '';
							caption.classList.remove('is-fading');
						}, 160);
					}
				}
				if (url) featured.href = url;
			}

			panel.querySelectorAll('[data-ahf-mega-image]').forEach(function (link) {
				const src = link.getAttribute('data-ahf-mega-image');
				if (src) {
					const preload = new Image();
					preload.src = src;
				}
				function swap() {
					show(src, link.getAttribute('data-ahf-mega-title') || '', link.getAttribute('data-ahf-mega-url') || link.href);
				}
				link.addEventListener('mouseenter', swap);
				link.addEventListener('focus', swap);
			});

			panel.addEventListener('mouseleave', function () {
				show(
					featured.getAttribute('data-ahf-default-image'),
					featured.getAttribute('data-ahf-default-title') || '',
					featured.getAttribute('data-ahf-default-url')
				);
			});
		});

		// 4. Tap/click caret on the desktop and tablet menu opens the
		// dropdown or mega panel without hover (touch tablets). The
		// caret points down (0.0.38): pressing it opens the nested
		// items below inside the panel, pressing again closes them.
		document.querySelectorAll('.ahf-nav-menu .ahf-submenu-toggle, .ahf-cat-list .ahf-submenu-toggle').forEach(function (btn) {
			if (btn.closest('.ahf-mobile-drawer') || btn.dataset.ahfBound) return;
			btn.dataset.ahfBound = '1';
			btn.addEventListener('click', function (e) {
				e.preventDefault();
				e.stopPropagation();
				const li = btn.closest('li');
				if (!li) return;
				const open = li.classList.toggle('is-submenu-open');
				btn.setAttribute('aria-expanded', open ? 'true' : 'false');
			});
		});

		// 4b. Inside a dropdown, pressing a submenu item's row first
		// expands its nested items below; pressing it again while
		// open follows the item's own page. Same behavior as the
		// mobile drawer. Top-level items keep navigating on click
		// (hover already opens their panel).
		document.querySelectorAll('.ahf-nav-menu ul.sub-menu li.ahf-has-dropdown > .ahf-link-row > a, .ahf-cat-list li.ahf-has-dropdown > .ahf-link-row > a').forEach(function (link) {
			if (link.closest('.ahf-mobile-drawer') || link.dataset.ahfBound) return;
			link.dataset.ahfBound = '1';
			link.addEventListener('click', function (e) {
				const li = link.closest('li');
				if (!li || li.classList.contains('is-submenu-open')) return;
				e.preventDefault();
				e.stopPropagation();
				li.classList.add('is-submenu-open');
				const btn = li.querySelector(':scope > .ahf-link-row > .ahf-submenu-toggle');
				if (btn) btn.setAttribute('aria-expanded', 'true');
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
				if (drawer.classList.contains('ahf-drawer-dropdown') || drawer.classList.contains('ahf-drawer-popup')) {
					const header = drawer.closest('#ahf-site-header');
					if (header) {
						const gap = drawer.classList.contains('ahf-drawer-popup') ? 8 : 0;
						const top = Math.max(0, header.getBoundingClientRect().bottom) + gap;
						drawer.style.top = top + 'px';
						drawer.style.maxHeight = Math.max(160, window.innerHeight - top - 12) + 'px';
					}
				}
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

			drawer.querySelectorAll('li.ahf-has-dropdown > .ahf-link-row > a').forEach(function (link) {
				if (link.dataset.ahfBound) return;
				link.dataset.ahfBound = '1';
				link.addEventListener('click', function (e) {
					const li = link.closest('li');
					if (!li || li.classList.contains('is-submenu-open')) return;
					e.preventDefault();
					li.classList.add('is-submenu-open');
					const btn = li.querySelector(':scope > .ahf-link-row > .ahf-submenu-toggle');
					if (btn) btn.setAttribute('aria-expanded', 'true');
				});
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
