document.querySelectorAll('.topsytap-copy-btn').forEach(function (btn) {
	btn.addEventListener('click', function () {
		var box = document.getElementById(btn.getAttribute('data-target'));
		var status = document.getElementById(btn.getAttribute('data-status'));
		if (!box || !status) return;
		box.select();
		navigator.clipboard.writeText(box.value).then(function () {
			status.textContent = 'Prompt copied to clipboard!';
			setTimeout(function () { status.textContent = ''; }, 3000);
		});
	});
});
