document.querySelectorAll('[data-release-footer] button[data-release-copy]').forEach(button => {
	const status = button.closest('[data-release-footer]').querySelector('[data-release-copy-status]');
	const label = button.textContent;
	let resetLabel;

	button.addEventListener('click', async () => {
		status.textContent = '';
		try {
			await navigator.clipboard.writeText(button.dataset.releaseCopy);
			clearTimeout(resetLabel);
			button.textContent = status.textContent = 'Copied to clipboard';
			resetLabel = setTimeout(() => {
				button.textContent = label;
			}, 2000);
		} catch {
			status.textContent = 'Unable to copy to clipboard. Please try again.';
		}
	});
});
