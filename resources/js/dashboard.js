const activity = document.querySelector('[data-activity-list]');

activity?.addEventListener('click', async event => {
    const link = event.target.closest('.admin-pagination a');
    if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

    event.preventDefault();
    if (activity.getAttribute('aria-busy') === 'true') return;

    activity.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch(link.href, {
            headers: { 'X-Dashboard-Activity': '1' },
            cache: 'no-store',
        });
        if (!response.ok || response.redirected) throw new Error('Aktivitas tidak tersedia');

        const html = await response.text();
        const restoreFocus = activity.contains(document.activeElement);
        activity.innerHTML = html;
        history.replaceState(history.state, '', link.href);
        if (restoreFocus) {
            const current = activity.querySelector('[aria-current="page"]');
            if (current) {
                current.tabIndex = -1;
                current.focus({ preventScroll: true });
            }
        }
    } catch {
        window.location.assign(link.href);
    } finally {
        activity.removeAttribute('aria-busy');
    }
});
