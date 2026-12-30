export function trackCatalogAction(event, details = {}) {
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({
        event,
        record_kind: null,
        record_id: null,
        task_id: null,
        download_format: null,
        tool: null,
        outcome: null,
        has_search_term: null,
        has_category_filter: null,
        result_count: null,
        ...details,
    });
}

document.addEventListener('click', async (event) => {
    const link = event.target.closest('[data-catalog-action]');
    if (link) {
        trackCatalogAction(link.dataset.catalogAction, {
            record_kind: link.dataset.recordKind,
            record_id: link.dataset.recordId,
            task_id: link.dataset.taskId || null,
            download_format: link.dataset.downloadFormat || null,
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

const detail = document.querySelector('[data-catalog-detail]');
if (detail && !detail.dataset.preview) {
    trackCatalogAction('catalog_detail_view', {
        record_kind: detail.dataset.recordKind,
        record_id: detail.dataset.recordId,
    });
}

const receipt = document.getElementById('catalog-outcome-receipt');
if (receipt) {
    trackCatalogAction('catalog_outcome_recorded', {
        record_kind: receipt.dataset.kind, record_id: receipt.dataset.recordId,
        tool: receipt.dataset.tool, outcome: receipt.dataset.outcome,
    });
}
