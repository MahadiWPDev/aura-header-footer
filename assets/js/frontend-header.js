(function () {
	'use strict';

	let docBound = false;
	// How the visitor last interacted, so a panel opened by a mouse
	// click can be closed (and its focus released) when the mouse
	// leaves, while keyboard focus keeps its panel open (0.0.50).
	let lastInput = 'pointer';
	// Actual pointer type from real events wins over the media
	// query: some environments report hover:none while a mouse is
	// in use, and touch laptops report hover while being tapped.
	let pointerFine = null;
	const closeTimers = new WeakMap();

	function hoverCapable() {
		if (null !== pointerFine) return pointerFine;
		return window.matchMedia('(hover: hover) and (pointer: fine)').matches;
	}

	// Close one top-level menu item completely: no pinned open class
	// on it or its nested items, aria reset, and pointer focus
	// released so :focus-within cannot keep the panel stuck open
	// after the cursor has moved away (0.0.50).
	function closeMenuItem(li, blurPointerFocus) {
		if (!li) return;
		li.classList.remove('is-submenu-open');
		li.querySelectorAll('.is-submenu-open').forEach(function (el) {
			el.classList.remove('is-submenu-open');
		});
		li.querySelectorAll('.topsytap-submenu-toggle').forEach(function (btn) {
			btn.setAttribute('aria-expanded', 'false');
		});
		if (blurPointerFocus && lastInput === 'pointer' && li.contains(document.activeElement)) {
			document.activeElement.blur();
		}
	}

	function closeOtherMenuItems(current) {
		document.querySelectorAll('.topsytap-nav-menu > li.topsytap-has-dropdown').forEach(function (li) {
			if (li !== current && !li.closest('.topsytap-mobile-drawer')) {
				closeMenuItem(li, true);
				li.classList.remove('topsytap-panel-suppressed');
			}
		});
		document.querySelectorAll('.topsytap-categories-menu.is-open').forEach(function (el) {
			el.classList.remove('is-open');
			const btn = el.querySelector('.topsytap-categories-trigger');
			if (btn) btn.setAttribute('aria-expanded', 'false');
		});
	}

	function closeAllMenuPanels() {
		document.querySelectorAll('.topsytap-nav-menu > li.topsytap-has-dropdown').forEach(function (li) {
			if (!li.closest('.topsytap-mobile-drawer')) closeMenuItem(li, true);
		});
		document.querySelectorAll('.topsytap-categories-menu.is-open').forEach(function (el) {
			el.classList.remove('is-open');
			const btn = el.querySelector('.topsytap-categories-trigger');
			if (btn) btn.setAttribute('aria-expanded', 'false');
		});
	}

	// Named so the frontend editor can re-bind the header it swaps
	// into the preview after every change (0.0.32). Element guards
	// keep a second call from binding anything twice.
	function initHeader() {
		// 1. Sticky Header Observer
		const siteHeader = document.querySelector('.topsytap-site-header.topsytap-is-sticky-enabled');
		if (siteHeader && !siteHeader.dataset.topsytapStickyBound) {
			siteHeader.dataset.topsytapStickyBound = '1';
			const triggerOffset = siteHeader.classList.contains('topsytap-transparent-header') ? 24 : 90;
			// Per-device sticky (0.0.51): enabled and the smart
			// animation are decided by the device being viewed, so
			// a mobile-only sticky design never sticks on desktop.
			function currentDevice() {
				if (window.innerWidth >= 1025) return 'desktop';
				if (window.innerWidth >= 768) return 'tablet';
				return 'mobile';
			}
			let lastY = window.scrollY;
			function onScroll() {
				const device = currentDevice();
				const enabled = siteHeader.classList.contains('topsytap-sticky-' + device + '-enabled');
				const smart = siteHeader.classList.contains('topsytap-sticky-anim-' + device + '-smart');
				const y = window.scrollY;
				if (!enabled) {
					siteHeader.classList.remove('is-stuck');
					siteHeader.classList.remove('is-hidden');
				} else if (y > triggerOffset) {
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
			}
			// Coalesce scroll/resize bursts into one update per
			// animation frame (0.0.53); the listener stays passive.
			let ticking = false;
			function queueScroll() {
				if (ticking) return;
				ticking = true;
				window.requestAnimationFrame(function () {
					ticking = false;
					onScroll();
				});
			}
			window.addEventListener('scroll', queueScroll, { passive: true });
			window.addEventListener('resize', queueScroll, { passive: true });
			onScroll();
		}

		// 2. Categories Dropdown Toggle. Hover devices: the panel
		// closes when the cursor leaves, like the main menu (0.0.50).
		// Touch: tap toggles, tap elsewhere closes, one panel only.
		document.querySelectorAll('.topsytap-categories-menu').forEach(function (catBox) {
			const btn = catBox.querySelector('.topsytap-categories-trigger');
			if (!btn || catBox.dataset.topsytapBound) return;
			catBox.dataset.topsytapBound = '1';
			btn.addEventListener('click', function (e) {
				e.stopPropagation();
				const willOpen = !catBox.classList.contains('is-open');
				if (willOpen) closeOtherMenuItems(null);
				const open = catBox.classList.toggle('is-open');
				btn.setAttribute('aria-expanded', open ? 'true' : 'false');
			});
			catBox.addEventListener('mouseleave', function () {
				if (!hoverCapable()) return;
				catBox.classList.remove('is-open');
				btn.setAttribute('aria-expanded', 'false');
				catBox.querySelectorAll('.is-submenu-open').forEach(function (el) {
					el.classList.remove('is-submenu-open');
				});
				if (lastInput === 'pointer' && catBox.contains(document.activeElement)) {
					document.activeElement.blur();
				}
			});
		});

		if (!docBound) {
			docBound = true;
			document.addEventListener('pointerdown', function (e) {
				lastInput = 'pointer';
				pointerFine = ('mouse' === e.pointerType || 'pen' === e.pointerType);
			}, true);
			document.addEventListener('pointermove', function (e) {
				if ('mouse' === e.pointerType || 'pen' === e.pointerType) pointerFine = true;
			}, true);
			document.addEventListener('keydown', function (e) {
				lastInput = 'keyboard';
				if (e.key === 'Escape') {
					// Close every panel. If the mouse is still over an
					// item, suppress its hover panel until the cursor
					// leaves, so Escape does not instantly reopen it.
					document.querySelectorAll('.topsytap-nav-menu > li.topsytap-has-dropdown').forEach(function (li) {
						if (li.closest('.topsytap-mobile-drawer')) return;
						if (li.matches(':hover') || li.contains(document.activeElement)) {
							li.classList.add('topsytap-panel-suppressed');
						}
						closeMenuItem(li, false);
						if (li.contains(document.activeElement)) document.activeElement.blur();
					});
					document.querySelectorAll('.topsytap-categories-menu.is-open').forEach(function (el) {
						el.classList.remove('is-open');
					});
				}
			}, true);
			document.addEventListener('click', function (e) {
				// Tap/click outside any menu closes touch-opened
				// panels and releases pointer focus (0.0.50).
				if (!e.target.closest || !e.target.closest('.topsytap-nav-menu, .topsytap-categories-menu')) {
					closeAllMenuPanels();
				}
			});
		}

		// 3. "Image with Mega Menu" hover crossfade (0.0.33).
		// Hovering or focusing a category (or a link inheriting its
		// category image) crossfades the slim right-side image to
		// that category image, with caption and link target.
		// Leaving the panel fades back to the resting image.
		document.querySelectorAll('.topsytap-mega-panel-columns').forEach(function (panel) {
			if (panel.dataset.topsytapBound) return;
			panel.dataset.topsytapBound = '1';
			const featured = panel.querySelector('.topsytap-mega-featured');
			if (!featured) return;
			const layers = featured.querySelectorAll('.topsytap-mega-featured-img');
			const caption = featured.querySelector('.topsytap-mega-featured-caption');
			if (!layers.length) return;
			const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
			let currentSrc = featured.getAttribute('data-topsytap-default-image') || '';

			function show(src, title, url) {
				if (!src || src === currentSrc) {
					if (url) featured.href = url;
					return;
				}
				currentSrc = src;
				const active = featured.querySelector('.topsytap-mega-featured-img.is-active') || layers[0];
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

			panel.querySelectorAll('[data-topsytap-mega-image]').forEach(function (link) {
				const src = link.getAttribute('data-topsytap-mega-image');
				if (src) {
					const preload = new Image();
					preload.src = src;
				}
				function swap() {
					show(src, link.getAttribute('data-topsytap-mega-title') || '', link.getAttribute('data-topsytap-mega-url') || link.href);
				}
				link.addEventListener('mouseenter', swap);
				link.addEventListener('focus', swap);
			});

			panel.addEventListener('mouseleave', function () {
				show(
					featured.getAttribute('data-topsytap-default-image'),
					featured.getAttribute('data-topsytap-default-title') || '',
					featured.getAttribute('data-topsytap-default-url')
				);
			});
		});

		// 4. Hover-driven top-level panels (0.0.50, Mahadi's order):
		// while the cursor is inside the item or its panel the panel
		// stays open; when the cursor leaves, it closes. Nothing is
		// pinned by a click, panels never overlap, and moving to the
		// next item closes the previous one immediately. A short
		// close delay keeps diagonal cursor movement forgiving.
		document.querySelectorAll('.topsytap-nav-menu > li.topsytap-has-dropdown').forEach(function (li) {
			if (li.closest('.topsytap-mobile-drawer') || li.dataset.topsytapHoverBound) return;
			li.dataset.topsytapHoverBound = '1';
			li.addEventListener('mouseenter', function () {
				if (!hoverCapable()) return;
				const timer = closeTimers.get(li);
				if (timer) { clearTimeout(timer); closeTimers.delete(li); }
				li.classList.remove('topsytap-panel-suppressed');
				closeOtherMenuItems(li);
			});
			li.addEventListener('mouseleave', function () {
				if (!hoverCapable()) return;
				const timer = setTimeout(function () {
					closeTimers.delete(li);
					li.classList.remove('topsytap-panel-suppressed');
					closeMenuItem(li, true);
				}, 180);
				closeTimers.set(li, timer);
			});
			li.addEventListener('focusin', function () {
				if ('keyboard' === lastInput) li.classList.remove('topsytap-panel-suppressed');
			});
			li.addEventListener('focusout', function (e) {
				// Keyboard focus leaving the item resets any nested
				// expansion; :focus-within closing does the rest.
				if (!li.contains(e.relatedTarget)) {
					// Suppression is cleared by mouseleave/mouseenter,
					// not here: Escape blurs focus, and clearing it in
					// focusout would instantly reopen the panel.
					closeMenuItem(li, false);
				}
			});
		});

		// 4a. Caret behavior. Hover devices: a top-level caret click
		// never pins the panel; it toggles a suppression that closes
		// the panel while hovering, and mouseleave clears it, so the
		// next hover opens fresh. Nested carets keep the 0.0.38
		// press-to-expand-below behavior inside the open panel, and
		// the whole panel closing resets them. Touch devices: tap
		// toggles the panel, only one panel open at a time.
		document.querySelectorAll('.topsytap-nav-menu .topsytap-submenu-toggle, .topsytap-cat-list .topsytap-submenu-toggle').forEach(function (btn) {
			if (btn.closest('.topsytap-mobile-drawer') || btn.dataset.topsytapBound) return;
			btn.dataset.topsytapBound = '1';
			btn.addEventListener('click', function (e) {
				e.preventDefault();
				e.stopPropagation();
				const li = btn.closest('li');
				if (!li) return;
				const isTopLevel = li.parentElement && li.parentElement.classList.contains('topsytap-nav-menu');
				if (isTopLevel && hoverCapable()) {
					const suppressed = li.classList.toggle('topsytap-panel-suppressed');
					if (suppressed) closeMenuItem(li, false);
					btn.setAttribute('aria-expanded', suppressed ? 'false' : 'true');
					return;
				}
				const willOpen = !li.classList.contains('is-submenu-open');
				if (willOpen && isTopLevel) closeOtherMenuItems(li);
				const open = li.classList.toggle('is-submenu-open');
				btn.setAttribute('aria-expanded', open ? 'true' : 'false');
			});
		});

		// 4b. Inside a dropdown, pressing a submenu item's row first
		// expands its nested items below; pressing it again while
		// open follows the item's own page. Same behavior as the
		// mobile drawer. Top-level items keep navigating on click
		// (hover already opens their panel).
		document.querySelectorAll('.topsytap-nav-menu ul.sub-menu li.topsytap-has-dropdown > .topsytap-link-row > a, .topsytap-cat-list li.topsytap-has-dropdown > .topsytap-link-row > a').forEach(function (link) {
			if (link.closest('.topsytap-mobile-drawer') || link.dataset.topsytapBound) return;
			link.dataset.topsytapBound = '1';
			link.addEventListener('click', function (e) {
				const li = link.closest('li');
				if (!li || li.classList.contains('is-submenu-open')) return;
				e.preventDefault();
				e.stopPropagation();
				li.classList.add('is-submenu-open');
				const btn = li.querySelector(':scope > .topsytap-link-row > .topsytap-submenu-toggle');
				if (btn) btn.setAttribute('aria-expanded', 'true');
			});
		});

		// 5. Mobile Off-Canvas Hamburger Drawer
		document.querySelectorAll('.topsytap-mobile-toggle').forEach(function (toggleBtn) {
			if (toggleBtn.dataset.topsytapBound) return;
			toggleBtn.dataset.topsytapBound = '1';
			const drawerId = toggleBtn.getAttribute('aria-controls');
			const drawer   = drawerId ? document.getElementById(drawerId) : null;
			const overlay  = drawerId ? document.querySelector('.topsytap-drawer-overlay[data-drawer="' + drawerId + '"]') : null;
			const closeBtn = drawer ? drawer.querySelector('.topsytap-drawer-close') : null;

			if (!drawer) return;

			function openDrawer() {
				if (drawer.classList.contains('topsytap-drawer-dropdown') || drawer.classList.contains('topsytap-drawer-popup')) {
					const header = drawer.closest('#topsytap-site-header');
					if (header) {
						const gap = drawer.classList.contains('topsytap-drawer-popup') ? 8 : 0;
						const top = Math.max(0, header.getBoundingClientRect().bottom) + gap;
						drawer.style.top = top + 'px';
						drawer.style.maxHeight = Math.max(160, window.innerHeight - top - 12) + 'px';
					}
				}
				drawer.classList.add('is-open');
				if (overlay) overlay.classList.add('is-active');
				toggleBtn.setAttribute('aria-expanded', 'true');
				document.body.style.overflow = 'hidden';
				// Move keyboard focus into the drawer (0.0.53).
				if (closeBtn) closeBtn.focus();
			}

			function closeDrawer() {
				const wasOpen = drawer.classList.contains('is-open');
				drawer.classList.remove('is-open');
				if (overlay) overlay.classList.remove('is-active');
				toggleBtn.setAttribute('aria-expanded', 'false');
				document.body.style.overflow = '';
				// Return focus to the burger button (0.0.53).
				if (wasOpen) toggleBtn.focus();
			}

			toggleBtn.addEventListener('click', openDrawer);
			if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
			if (overlay) overlay.addEventListener('click', closeDrawer);

			document.addEventListener('keydown', function (e) {
				if (e.key === 'Escape' && drawer.classList.contains('is-open')) {
					closeDrawer();
				}
			});

			drawer.querySelectorAll('li.topsytap-has-dropdown > .topsytap-link-row > a').forEach(function (link) {
				if (link.dataset.topsytapBound) return;
				link.dataset.topsytapBound = '1';
				link.addEventListener('click', function (e) {
					const li = link.closest('li');
					if (!li || li.classList.contains('is-submenu-open')) return;
					e.preventDefault();
					li.classList.add('is-submenu-open');
					const btn = li.querySelector(':scope > .topsytap-link-row > .topsytap-submenu-toggle');
					if (btn) btn.setAttribute('aria-expanded', 'true');
				});
			});

			drawer.querySelectorAll('.topsytap-submenu-toggle').forEach(function (subBtn) {
				if (subBtn.dataset.topsytapBound) return;
				subBtn.dataset.topsytapBound = '1';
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

	window.TopsyTapInitHeader = initHeader;
	document.addEventListener('DOMContentLoaded', initHeader);
})();
