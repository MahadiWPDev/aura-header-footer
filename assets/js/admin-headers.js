/**
 * AuraHF Headers manager: search filter and header actions.
 */
(function () {
	'use strict';

	function post(action, fields) {
		const fd = new FormData();
		fd.append('action', 'ahf_header_action');
		fd.append('nonce', AuraHFHeadersData.nonce);
		fd.append('header_action', action);
		Object.keys(fields || {}).forEach(function (k) { fd.append(k, fields[k]); });
		return fetch(AuraHFHeadersData.ajaxUrl, { method: 'POST', body: fd }).then(function (r) { return r.json(); });
	}

	document.addEventListener('DOMContentLoaded', function () {
		const search = document.getElementById('ahf-headers-search');
		if (search) {
			search.addEventListener('input', function () {
				const q = search.value.trim().toLowerCase();
				document.querySelectorAll('.ahf-header-row-item').forEach(function (row) {
					row.style.display = !q || row.getAttribute('data-name').indexOf(q) !== -1 ? '' : 'none';
				});
			});
		}

		// Templates screen (0.0.30): a preset always creates a new
		// header and opens it in the builder. Nothing existing is
		// overwritten, so no confirmation is needed.
		document.querySelectorAll('.ahf-preset-use').forEach(function (btn) {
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

		const addBtn = document.getElementById('ahf-add-header');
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
		document.querySelectorAll('.ahf-assign-close').forEach(function (btn) {
			btn.addEventListener('click', function () {
				const panel = document.getElementById('assign-' + btn.getAttribute('data-id'));
				if (panel) panel.hidden = true;
			});
		});

		document.querySelectorAll('.ahf-assign-save').forEach(function (btn) {
			btn.addEventListener('click', function () {
				const id = btn.getAttribute('data-id');
				const panel = document.getElementById('assign-' + id);
				if (!panel) return;
				const items = Array.from(panel.querySelectorAll('.ahf-assign-item:checked')).map(function (c) { return c.value; });
				const types = Array.from(panel.querySelectorAll('.ahf-assign-type:checked')).map(function (c) { return c.value; });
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

/* Footer page (0.0.10): create, enable, disable. */
document.addEventListener('DOMContentLoaded', function () {
	function footerPost(mode, postId) {
		const fd = new FormData();
		fd.append('action', 'ahf_footer_action');
		fd.append('nonce', AuraHFHeadersData.nonce);
		fd.append('footer_mode', mode);
		if (postId) fd.append('post_id', postId);
		return fetch(AuraHFHeadersData.ajaxUrl, { method: 'POST', body: fd }).then(function (r) { return r.json(); });
	}

	const createBtn = document.getElementById('ahf-footer-create');
	if (createBtn) {
		createBtn.addEventListener('click', function () {
			footerPost('create', 0).then(function (res) {
				if (res && res.success && res.data && res.data.edit_url) {
					window.location.href = res.data.edit_url;
				} else {
					window.location.reload();
				}
			});
		});
	}

	const toggleBtn = document.getElementById('ahf-footer-toggle');
	if (toggleBtn) {
		toggleBtn.addEventListener('click', function () {
			footerPost(toggleBtn.getAttribute('data-mode'), toggleBtn.getAttribute('data-id')).then(function () {
				window.location.reload();
			});
		});
	}
});
