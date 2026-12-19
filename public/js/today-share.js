const shareButton = document.getElementById('share-today');
const shareStatus = document.getElementById('share-today-status');

async function copyTodayLink(url, message = 'Link copied.') {
    try {
        await navigator.clipboard.writeText(url);
        shareStatus.textContent = message;
    } catch {
        shareStatus.textContent = 'Copy the link from your browser address bar.';
    }
}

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

        await copyTodayLink(url);
    });

    document.querySelectorAll('[data-copy-today]').forEach((button) => {
        button.addEventListener('click', () => {
            copyTodayLink(button.dataset.url, `Link copied. Paste it into ${button.dataset.copyToday} where supported.`);
        });
    });
}
