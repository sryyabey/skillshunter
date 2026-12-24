const button = document.getElementById('copy-prompt');
const target = document.getElementById('prompt-text');
const status = document.getElementById('copy-status');
let timer;
let lastMessage = '';

async function copyPrompt() {
    let message;
    try {
        const licenseNotice = document.getElementById('prompt-license-notice');
        const text = target.innerText + (licenseNotice ? '\n\n' + licenseNotice.innerText : '');
        await navigator.clipboard.writeText(text);
        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push({ event: 'catalog_copy_success', record_kind: 'prompt', record_id: target.dataset.recordId });
        message = 'Copied';
    } catch {
        message = 'Copy failed. Select the prompt text and copy it manually.';
    }
    clearTimeout(timer);
    if (message === lastMessage) message += '\u00A0';
    lastMessage = message;
    status.textContent = message;
    timer = setTimeout(() => { status.textContent = ''; }, 5000);
}

if (button && target && status) {
    if ('CommandEvent' in window) {
        target.addEventListener('command', event => {
            if (event.command === '--copy' && event.source === button) copyPrompt();
        });
    } else {
        button.addEventListener('click', copyPrompt);
    }
}
