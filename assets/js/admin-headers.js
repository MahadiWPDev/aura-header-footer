/**
 * TopsyTap Headers manager: search filter and header actions.
 */
(function () {
	'use strict';

	function post(action, fields) {
		const fd = new FormData();
		fd.append('action', 'topsytap_header_action');
		fd.append('nonce', TopsyTapHeadersData.nonce);
		fd.append('header_action', action);
		Object.keys(fields || {}).forEach(function (k) { fd.append(k, fields[k]); });
		return fetch(TopsyTapHeadersData.ajaxUrl, { method: 'POST', body: fd }).then(function (r) { return r.json(); });
	}

	document.addEventListener('DOMContentLoaded', function () {
		const importFile = document.getElementById('topsytap-import-file');
		if (importFile) {
			importFile.addEventListener('change', function () {
				if (importFile.files && importFile.files.length && importFile.form) importFile.form.submit();
			});
		}

		const search = document.getElementById('topsytap-headers-search');
		if (search) {
			search.addEventListener('input', function () {
				const q = search.value.trim().toLowerCase();
				document.querySelectorAll('.topsytap-header-row-item').forEach(function (row) {
					row.style.display = !q || row.getAttribute('data-name').indexOf(q) !== -1 ? '' : 'none';
				});
			});
		}

		// Templates screen (0.0.30): a preset always creates a new
		// header and opens it in the builder. Nothing existing is
		// overwritten, so no confirmation is needed.
		document.querySelectorAll('.topsytap-preset-use').forEach(function (btn) {
			btn.addEventListener('click', function () {
				if (btn.disabled) return;
				const original = btn.textContent;
				btn.disabled = true;
				btn.textContent = 'Creating header...';
				post('create_from_preset', { preset: btn.getAttribute('data-preset') }).then(function (res) {
					if (res && res.success && res.data && res.data.edit_url) {
						window.location.href = res.data.edit_url;
					} else {
						btn.disabled = false;
						btn.textContent = original;
						window.alert((res && res.data && res.data.message) || 'Could not create the header. Please try again.');
					}
				}).catch(function () {
					btn.disabled = false;
					btn.textContent = original;
					window.alert('Could not create the header. Please try again.');
				});
			});
		});

		const addBtn = document.getElementById('topsytap-add-header');
		if (addBtn) {
			addBtn.addEventListener('click', function () {
				const name = window.prompt('Name for the new header:', 'New Header');
				if (name === null) return;
				post('create', { header_name: name }).then(function (res) {
					if (res && res.success && res.data && res.data.edit_url) {
						window.location.href = res.data.edit_url;
					} else {
						window.location.reload();
					}
				});
			});
		}

		document.querySelectorAll('[data-act]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				const act = btn.getAttribute('data-act');
				const id = btn.getAttribute('data-id');
				if (act === 'toggle_assign') {
					const panel = document.getElementById('assign-' + id);
					if (panel) panel.hidden = !panel.hidden;
					return;
				}
				if (act === 'delete' && !window.confirm('Delete this header? This cannot be undone.')) return;
				if (act === 'set_default' && !window.confirm('Make this the default header for the whole site?')) return;
				post(act, { header_id: id }).then(function (res) {
					if (res && res.success) {
						window.location.reload();
					} else if (res && res.data && res.data.message) {
						window.alert(res.data.message);
					}
				});
			});
		});

		// Back way out of the assign panel: the close button returns the
		// row to its initial state without saving.
		document.querySelectorAll('.topsytap-assign-close').forEach(function (btn) {
			btn.addEventListener('click', function () {
				const panel = document.getElementById('assign-' + btn.getAttribute('data-id'));
				if (panel) panel.hidden = true;
			});
		});

		document.querySelectorAll('.topsytap-assign-save').forEach(function (btn) {
			btn.addEventListener('click', function () {
				const id = btn.getAttribute('data-id');
				const panel = document.getElementById('assign-' + id);
				if (!panel) return;
				const items = Array.from(panel.querySelectorAll('.topsytap-assign-item:checked')).map(function (c) { return c.value; });
				const types = Array.from(panel.querySelectorAll('.topsytap-assign-type:checked')).map(function (c) { return c.value; });
				btn.disabled = true;
				post('save_assignments', {
					header_id: id,
					items: JSON.stringify(items),
					types: JSON.stringify(types)
				}).then(function (res) {
					btn.disabled = false;
					if (res && res.success) {
						btn.textContent = 'Saved';
						// Return to the previous state on its own: the panel
						// closes shortly after the save lands.
						setTimeout(function () {
							panel.hidden = true;
							btn.textContent = 'Save assignments';
						}, 900);
					}
				}).catch(function () { btn.disabled = false; });
			});
		});
	});
})();

/* Footer page (0.0.10, templates 0.0.52): create blank, use a
   ready made template, make live, disable, delete. */
document.addEventListener('DOMContentLoaded', function () {
	function footerPost(mode, fields) {
		const fd = new FormData();
		fd.append('action', 'topsytap_footer_action');
		fd.append('nonce', TopsyTapHeadersData.nonce);
		fd.append('footer_mode', mode);
		Object.keys(fields || {}).forEach(function (k) { fd.append(k, fields[k]); });
		return fetch(TopsyTapHeadersData.ajaxUrl, { method: 'POST', body: fd }).then(function (r) { return r.json(); });
	}

	const createBtn = document.getElementById('topsytap-footer-create');
	if (createBtn) {
		createBtn.addEventListener('click', function () {
			footerPost('create', {}).then(function (res) {
				if (res && res.success && res.data && res.data.edit_url) {
					window.location.href = res.data.edit_url;
				} else {
					window.location.reload();
				}
			});
		});
	}

	// A ready made template always creates a new switched-off
	// footer and opens it in Elementor. The live footer is never
	// changed by this, so no confirmation is needed.
	document.querySelectorAll('.topsytap-footer-preset-use').forEach(function (btn) {
		btn.addEventListener('click', function () {
			if (btn.disabled) return;
			const original = btn.textContent;
			btn.disabled = true;
			btn.textContent = 'Creating footer...';
			footerPost('create_from_preset', { preset: btn.getAttribute('data-preset') }).then(function (res) {
				if (res && res.success && res.data && res.data.edit_url) {
					window.location.href = res.data.edit_url;
				} else {
					btn.disabled = false;
					btn.textContent = original;
					window.alert((res && res.data && res.data.message) || 'Could not create the footer. Please try again.');
				}
			}).catch(function () {
				btn.disabled = false;
				btn.textContent = original;
				window.alert('Could not create the footer. Please try again.');
			});
		});
	});

	document.querySelectorAll('.topsytap-footer-toggle').forEach(function (btn) {
		btn.addEventListener('click', function () {
			const mode = btn.getAttribute('data-mode');
			if (mode === 'delete' && !window.confirm('Delete this footer design? This cannot be undone.')) return;
			if (mode === 'enable' && !window.confirm('Make this the live footer for the whole site?')) return;
			btn.disabled = true;
			footerPost(mode, { post_id: btn.getAttribute('data-id') }).then(function (res) {
				if (res && res.success) {
					window.location.reload();
				} else {
					btn.disabled = false;
					window.alert((res && res.data && res.data.message) || 'Something went wrong. Please try again.');
				}
			}).catch(function () {
				btn.disabled = false;
			});
		});
	});
});
