/* TopsyTap mega menu fields on Appearance > Menus (0.0.31).
   Shows only the rows the chosen mode uses, and wires the media
   library picker for menu item images. Menu items are added and
   expanded by core AJAX, so everything is delegated. */
(function ($) {
	'use strict';

	function syncModeRows(select) {
		var mode = select.value;
		var box = select.closest('.menu-item-settings') || select.parentNode;
		if (!box) return;
		box.querySelectorAll('[data-topsytap-mega-row]').forEach(function (row) {
			var kind = row.getAttribute('data-topsytap-mega-row');
			var show = false;
			if (kind === 'template') show = mode === 'template';
			if (kind === 'width') show = mode === 'template' || mode === 'columns';
			if (kind === 'image-toggle') show = mode === 'columns';
			if (kind === 'image') {
				var toggle = box.querySelector('.topsytap-mega-image-enabled-toggle');
				show = mode === 'columns' && (!toggle || toggle.checked);
			}
			row.style.display = show ? '' : 'none';
		});
	}

	function syncAll() {
		document.querySelectorAll('.topsytap-mega-mode-select').forEach(syncModeRows);
	}

	$(document).on('change', '.topsytap-mega-mode-select', function () {
		syncModeRows(this);
	});

	// "Image with Mega Menu" switch shows/hides the resting image.
	$(document).on('change', '.topsytap-mega-image-enabled-toggle', function () {
		var box = this.closest('.menu-item-settings');
		var select = box ? box.querySelector('.topsytap-mega-mode-select') : null;
		if (select) syncModeRows(select);
	});

	// Core expands a menu item by toggling classes; resync after any
	// click inside the menu list so newly revealed fields match.
	$(document).on('click', '#menu-to-edit .item-edit, #menu-to-edit .topsytap-mega-mode-select', function () {
		setTimeout(syncAll, 50);
	});

	var frame = null;
	var activeInput = null;

	function pickerParts(input) {
		var wrap = input.closest('p') || input.parentNode;
		return {
			preview: wrap ? wrap.querySelector('.topsytap-mega-image-preview') : null,
			remove: wrap ? wrap.querySelector('.topsytap-mega-image-remove') : null
		};
	}

	$(document).on('click', '.topsytap-mega-image-choose', function (e) {
		e.preventDefault();
		activeInput = document.getElementById(this.getAttribute('data-target'));
		if (!activeInput || !window.wp || !wp.media) return;

		if (!frame) {
			frame = wp.media({
				title: 'Choose menu image',
				button: { text: 'Use this image' },
				library: { type: 'image' },
				multiple: false
			});
			frame.on('select', function () {
				var attachment = frame.state().get('selection').first().toJSON();
				if (!activeInput || !attachment) return;
				activeInput.value = attachment.id;
				var parts = pickerParts(activeInput);
				var url = (attachment.sizes && attachment.sizes.thumbnail)
					? attachment.sizes.thumbnail.url
					: attachment.url;
				if (parts.preview) {
					parts.preview.src = url;
					parts.preview.style.display = '';
				}
				if (parts.remove) parts.remove.style.display = '';
				$(activeInput).trigger('change');
			});
		}
		frame.open();
	});

	$(document).on('click', '.topsytap-mega-image-remove', function (e) {
		e.preventDefault();
		var input = document.getElementById(this.getAttribute('data-target'));
		if (!input) return;
		input.value = '0';
		var parts = pickerParts(input);
		if (parts.preview) {
			parts.preview.removeAttribute('src');
			parts.preview.style.display = 'none';
		}
		this.style.display = 'none';
		$(input).trigger('change');
	});

	$(syncAll);
})(jQuery);
