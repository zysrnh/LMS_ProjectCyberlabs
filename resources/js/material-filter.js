const form = document.querySelector('[data-material-filter]');
const list = document.getElementById('material-list');

if (form && list) {
    let timer;
    let controller;
    let sequence = 0;
    const status = form.querySelector('[data-filter-status]');

    async function refresh() {
        const current = ++sequence;
        controller?.abort();
        controller = new AbortController();
        const url = new URL(form.action);
        for (const [key, value] of new FormData(form)) {
            if (String(value).trim()) url.searchParams.set(key, String(value).trim());
        }
        list.setAttribute('aria-busy', 'true');
        status.textContent = 'Memperbarui hasil…';
        try {
            const response = await fetch(url, { signal: controller.signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok || response.redirected) throw new Error();
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            const results = doc.getElementById('material-list');
            if (!results) throw new Error();
            if (current !== sequence) return;
            list.replaceChildren(...results.childNodes);
            history.replaceState(history.state, '', url);
            status.textContent = 'Hasil diperbarui.';
        } catch (error) {
            if (error.name !== 'AbortError' && current === sequence) status.textContent = 'Hasil gagal dimuat. Coba ketik atau pilih filter lagi.';
        } finally {
            if (current === sequence) list.removeAttribute('aria-busy');
        }
    }

    function schedule(delay) {
        clearTimeout(timer);
        ++sequence;
        controller?.abort();
        timer = setTimeout(refresh, delay);
    }
    form.querySelector('[name="q"]').addEventListener('input', () => schedule(250));
    form.addEventListener('custom-select-changed', () => schedule(0));
    form.addEventListener('submit', event => {
        event.preventDefault();
        schedule(0);
    });
}
