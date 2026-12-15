/**
 * TopsyTap footer preset accordion, mobile only (0.0.52).
 *
 * Ready made footer presets mark link and contact columns with
 * the topsytap-footer-accordion class and their heading widget with
 * topsytap-footer-accordion-title. On desktop and tablet nothing here
 * runs: every column stays open and the headings are plain
 * headings. At 767px and below each marked column becomes an
 * accordion: the heading turns into a press-to-open button and
 * the widgets under it fold into a panel, collapsed by default.
 * Resizing back above the breakpoint restores the original
 * Elementor markup untouched. Without JavaScript the columns
 * simply stay open, so no content is ever trapped.
 */
(function () {
	'use strict';

	var mq = window.matchMedia('(max-width: 767px)');
	var built = [];
	var uid = 0;

	function reducedMotion() {
		return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	}

	function buildColumn(column) {
		if (column.getAttribute('data-topsytap-accordion-built') === '1') return;
		var wrap = column.querySelector(':scope > .elementor-widget-wrap') || column;
		var heading = wrap.querySelector(':scope > .topsytap-footer-accordion-title');
		if (!heading) return;

		var titleEl = heading.querySelector('.elementor-heading-title') || heading;
		var title = (titleEl.textContent || '').trim();
		if (!title) return;

		uid++;
		var panelId = 'topsytap-footer-panel-' + uid;
		var buttonId = 'topsytap-footer-toggle-' + uid;

		var panel = document.createElement('div');
		panel.className = 'topsytap-footer-accordion-panel';
		panel.id = panelId;
		panel.setAttribute('role', 'region');
		panel.setAttribute('aria-labelledby', buttonId);
		panel.hidden = true;

		var inner = document.createElement('div');
		inner.className = 'topsytap-footer-accordion-panel-inner';
		panel.appendChild(inner);

		// Everything after the heading widget folds into the panel.
		var node = heading.nextElementSibling;
		while (node) {
			var next = node.nextElementSibling;
			inner.appendChild(node);
			node = next;
		}
		wrap.appendChild(panel);

		var button = document.createElement('button');
		button.type = 'button';
		button.className = 'topsytap-footer-accordion-toggle';
		button.id = buttonId;
		button.setAttribute('aria-expanded', 'false');
		button.setAttribute('aria-controls', panelId);

		var label = document.createElement('span');
		label.textContent = title;
		var chevron = document.createElement('span');
		chevron.className = 'topsytap-footer-accordion-chevron';
		chevron.setAttribute('aria-hidden', 'true');
		button.appendChild(label);
		button.appendChild(chevron);

		if (heading.classList.contains('elementor-align-center')) {
			column.classList.add('topsytap-footer-accordion--center');
		}
		heading.classList.add('topsytap-footer-accordion-heading-hidden');
		wrap.insertBefore(button, heading);

		button.addEventListener('click', function () {
			toggle(button, panel);
		});

		column.setAttribute('data-topsytap-accordion-built', '1');
		built.push({ column: column, wrap: wrap, heading: heading, button: button, panel: panel, inner: inner });
	}

	function toggle(button, panel) {
		var open = button.getAttribute('aria-expanded') === 'true';
		if (reducedMotion()) {
			button.setAttribute('aria-expanded', open ? 'false' : 'true');
			panel.hidden = open;
			panel.style.height = '';
			return;
		}
		if (open) {
			button.setAttribute('aria-expanded', 'false');
			panel.style.height = panel.scrollHeight + 'px';
			// Force reflow so the height transition runs.
			void panel.offsetHeight;
			panel.style.height = '0px';
			window.setTimeout(function () {
				if (button.getAttribute('aria-expanded') === 'false') {
					panel.hidden = true;
					panel.style.height = '';
				}
			}, 380);
		} else {
			button.setAttribute('aria-expanded', 'true');
			panel.hidden = false;
			panel.style.height = '0px';
			void panel.offsetHeight;
			panel.style.height = panel.scrollHeight + 'px';
			window.setTimeout(function () {
				if (button.getAttribute('aria-expanded') === 'true') {
					panel.style.height = '';
				}
			}, 380);
		}
	}

	function destroyAll() {
		built.forEach(function (item) {
			// Move the folded widgets back out, in order, then
			// remove the panel and button and unhide the heading.
			while (item.inner.firstChild) {
				item.wrap.insertBefore(item.inner.firstChild, item.panel);
			}
			item.panel.remove();
			item.button.remove();
			item.heading.classList.remove('topsytap-footer-accordion-heading-hidden');
			item.column.classList.remove('topsytap-footer-accordion--center');
			item.column.removeAttribute('data-topsytap-accordion-built');
		});
		built = [];
	}

	function sync() {
		if (mq.matches) {
			document.querySelectorAll('.topsytap-site-footer .topsytap-footer-accordion').forEach(buildColumn);
		} else if (built.length) {
			destroyAll();
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', sync);
	} else {
		sync();
	}
	if (mq.addEventListener) {
		mq.addEventListener('change', sync);
	} else if (mq.addListener) {
		mq.addListener(sync);
	}

	window.TopsyTapFooterAccordion = { refresh: sync };
})();
