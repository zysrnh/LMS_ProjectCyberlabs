import { bindPagedLists } from './dashboard';

document.querySelectorAll('[data-student-search]').forEach(form => {
    const input = form.querySelector('[name="q"]');
    const clear = form.querySelector('[data-clear-student-search]');
    const status = form.querySelector('[data-student-search-status]');
    const results = document.getElementById('student-search-results');
    if (!input || !clear || !results) return;

    let timer;
    let request;
    let composing = false;

    async function search() {
        clearTimeout(timer);
        request?.abort();
        const controller = new AbortController();
        request = controller;
        const url = new URL(form.action);
        const data = new FormData(form);
        for (const [key, value] of data) {
            if (String(value).trim()) url.searchParams.set(key, String(value).trim());
        }
        results.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, { signal: controller.signal, cache: 'no-store' });
            if (!response.ok || response.redirected) throw new Error('Search unavailable');
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const next = page.getElementById('student-search-results');
            if (!next || controller.signal.aborted) return;
            results.replaceChildren(...next.childNodes);
            bindPagedLists(results);
            history.replaceState(history.state, '', url);
            if (status) status.textContent = 'Hasil pencarian diperbarui.';
        } catch (error) {
            if (error.name !== 'AbortError') {
                if (status) status.textContent = 'Pencarian gagal dimuat. Coba ketik ulang.';
            }
        } finally {
            if (request === controller) results.removeAttribute('aria-busy');
        }
    }

    function schedule() {
        clear.hidden = !input.value;
        clearTimeout(timer);
        request?.abort();
        if (!composing) timer = setTimeout(search, 250);
    }

    input.addEventListener('compositionstart', () => { composing = true; });
    input.addEventListener('compositionend', () => { composing = false; schedule(); });
    input.addEventListener('input', schedule);
    form.addEventListener('submit', event => { event.preventDefault(); search(); });
    clear.addEventListener('click', () => {
        input.value = '';
        clear.hidden = true;
        input.focus();
        search();
    });
});
