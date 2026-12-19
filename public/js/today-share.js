const shareButton = document.getElementById('share-today');
const shareStatus = document.getElementById('share-today-status');

if (shareButton && shareStatus) {
    shareButton.addEventListener('click', async () => {
        const { title, url } = shareButton.dataset;
        shareStatus.textContent = '';

        if (navigator.share) {
            try {
                await navigator.share({ title, url });
                return;
            } catch (error) {
                if (error.name === 'AbortError') return;
            }
        }

        try {
            await navigator.clipboard.writeText(url);
            shareStatus.textContent = 'Link copied.';
        } catch {
            shareStatus.textContent = 'Copy the link from your browser address bar.';
        }
    });
}
