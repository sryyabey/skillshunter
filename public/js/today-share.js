const shareStatus = document.getElementById('share-today-status');

if (shareStatus) {
    document.querySelectorAll('[data-copy-today]').forEach((button) => {
        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(button.dataset.url);
                const platform = button.dataset.copyToday;
                shareStatus.textContent = platform
                    ? `Link copied. Paste it into ${platform} where supported.`
                    : 'Link copied.';
            } catch {
                shareStatus.textContent = 'Copy the link from your browser address bar.';
            }
        });
    });
}
