function updateSelection(list) {
    const toolbar = list.querySelector('[data-student-bulk]');
    if (!toolbar) return;
    const cards = [...list.querySelectorAll('[data-student-select]')];
    const count = cards.filter(card => card.checked).length;
    const all = toolbar.querySelector('[data-select-all]');
    all.checked = cards.length > 0 && count === cards.length;
    all.indeterminate = count > 0 && count < cards.length;
    toolbar.querySelector('[data-selection-count]').textContent = count + ' dipilih';
    toolbar.querySelector('[data-confirm-count]').textContent = count;
    toolbar.querySelector('[data-open-bulk]').disabled = count === 0;
}

document.addEventListener('change', event => {
    if (!event.target.matches('[data-select-all], [data-student-select]')) return;
    const list = event.target.closest('#student-list');
    if (!list) return;
    if (event.target.matches('[data-select-all]')) {
        list.querySelectorAll('[data-student-select]').forEach(card => { card.checked = event.target.checked; });
    }
    updateSelection(list);
});

document.addEventListener('click', event => {
    const open = event.target.closest('[data-open-bulk]');
    const close = event.target.closest('[data-close-bulk]');
    if (open && !open.disabled) {
        const list = open.closest('#student-list');
        updateSelection(list);
        list.querySelector('[data-bulk-dialog]').showModal();
    }
    if (close) close.closest('dialog').close();
});

window.addEventListener('pageshow', () => {
    document.querySelectorAll('#student-list').forEach(updateSelection);
});
