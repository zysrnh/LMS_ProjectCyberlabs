const boundLists = new WeakSet();

function animatePage(list, direction) {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const rows = list.querySelectorAll('tbody tr, .activity-row, :scope > .approval-row, :scope > .reading-details, :scope > .study-empty, :scope > .grid > a:not(.book-card)');
    rows.forEach((row, index) => {
        row.animate([
            { opacity: 0.4, transform: 'translateY(5px)' },
            { opacity: 1, transform: 'translateY(0)' },
        ], { duration: 180, delay: index * 18, easing: 'ease-out', fill: 'backwards' });
    });
    list.querySelector('[aria-current="page"]')?.animate([
        { opacity: 0.65, transform: `translateX(${direction * -8}px) scale(.9)` },
        { opacity: 1, transform: 'translateX(0) scale(1)' },
    ], { duration: 210, easing: 'ease-out' });
}

async function changePage(event) {
    const link = event.target.closest('.admin-pagination a');
    if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

    event.preventDefault();
    const list = event.currentTarget;
    if (list.getAttribute('aria-busy') === 'true') return;

    const url = new URL(link.href);
    const pageName = link.closest('nav').dataset.pageName;
    const direction = Math.sign(Number(url.searchParams.get(pageName)) - Number(list.querySelector('[aria-current="page"]').textContent));
    const activity = list.id === 'activity-list';
    list.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch(url, {
            headers: activity ? { 'X-Dashboard-Activity': '1' } : {},
            cache: 'no-store',
        });
        if (!response.ok || response.redirected) throw new Error('Halaman tidak tersedia');

        const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
        const next = activity ? doc.body : doc.getElementById(list.id);
        if (!next) throw new Error('Daftar tidak ditemukan');

        const restoreFocus = list.contains(document.activeElement);
        const table = list.querySelector('table');
        const height = table?.parentElement.offsetHeight;
        const left = table?.parentElement.scrollLeft;
        list.replaceChildren(...next.childNodes);
        if (table) {
            const container = list.querySelector('table').parentElement;
            container.style.minHeight = height + 'px';
            container.scrollLeft = left;
        }

        // Keep the independent student and registration paginators in sync.
        const pagedLists = document.querySelectorAll('[data-paged-list]');
        if (pagedLists.length > 1) {
            const current = new URL(location.href);
            current.searchParams.set(pageName, url.searchParams.get(pageName));
            history.replaceState(history.state, '', current);
            for (const other of pagedLists) {
                if (other === list) continue;
                other.querySelectorAll('.admin-pagination a').forEach(anchor => {
                    const target = new URL(anchor.href);
                    target.searchParams.set(pageName, url.searchParams.get(pageName));
                    anchor.href = target.href;
                });
            }
        } else {
            history.replaceState(history.state, '', url);
        }
        animatePage(list, direction);
        const current = list.querySelector('[aria-current="page"]');
        if (restoreFocus && current) {
            current.tabIndex = -1;
            current.focus({ preventScroll: true });
        }
    } catch {
        window.location.assign(url);
    } finally {
        list.removeAttribute('aria-busy');
    }
}

export function bindPagedLists(root = document) {
    root.querySelectorAll('[data-paged-list]').forEach(list => {
        if (boundLists.has(list)) return;
        boundLists.add(list);
        list.addEventListener('click', changePage);
    });
}

bindPagedLists();
