export function trackCatalogAction(event, details = {}) {
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({ event, ...details });
}

document.addEventListener('click', async (event) => {
    const link = event.target.closest('[data-catalog-action]');
    if (link) {
        trackCatalogAction(link.dataset.catalogAction, {
            record_kind: link.dataset.recordKind,
            record_id: link.dataset.recordId,
            task_id: link.dataset.taskId || null,
        });
    }
    const button = event.target.closest('[data-copy-target]');
    if (!button) return;
    const target = document.getElementById(button.dataset.copyTarget);
    const status = button.parentElement.querySelector('[data-copy-status]');
    if (!target) return;
    try {
        await navigator.clipboard.writeText(target.textContent);
        if (status) status.textContent = 'Copied';
        trackCatalogAction('catalog_copy_success', { record_kind: button.dataset.recordKind, record_id: button.dataset.recordId });
    } catch {
        if (status) status.textContent = 'Copy failed. Select the text and copy it manually.';
    }
});

const receipt = document.getElementById('catalog-outcome-receipt');
if (receipt) {
    trackCatalogAction('catalog_outcome_recorded', {
        record_kind: receipt.dataset.kind, record_id: receipt.dataset.recordId,
        tool: receipt.dataset.tool, outcome: receipt.dataset.outcome,
    });
}
