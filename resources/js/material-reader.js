import { getDocument, GlobalWorkerOptions } from 'pdfjs-dist';
import worker from 'pdfjs-dist/build/pdf.worker.min.mjs?url';

GlobalWorkerOptions.workerSrc = worker;

export async function pdfThumbnail(url) {
    const task = getDocument(url);
    try {
        const pdf = await task.promise;
        const sheet = await pdf.getPage(1);
        const original = sheet.getViewport({ scale: 1 });
        const viewport = sheet.getViewport({ scale: Math.min(180 / original.width, 240 / original.height) });
        const canvas = document.createElement('canvas');
        canvas.width = viewport.width;
        canvas.height = viewport.height;
        canvas.className = 'h-full w-full object-contain';
        await sheet.render({ canvasContext: canvas.getContext('2d'), viewport }).promise;
        return { canvas, pages: pdf.numPages };
    } finally {
        await task.destroy();
    }
}

export async function readPdf(root) {
    const find = selector => root.querySelector(selector);
    const canvas = find('canvas');
    const area = find('.pdf-window');
    const back = find('[data-prev]');
    const next = find('[data-next]');
    const field = find('input[inputmode]');
    const finish = find('[data-finish]');
    const notice = find('[data-notice]');
    const pdf = await getDocument(root.dataset.pdf).promise;
    if (root.hasAttribute('data-preview-only')) {
        root.addEventListener('close', () => pdf.destroy(), { once: true });
        if (!root.open) return pdf.destroy();
    }
    let page = 0;
    let zoom = 100;
    let busy = false;
    find('output').textContent = pdf.numPages;

    function resize(value) {
        const x = (area.scrollLeft + area.clientWidth / 2) / area.scrollWidth;
        const y = area.scrollTop / area.scrollHeight;
        zoom = Math.min(300, Math.max(50, value));
        canvas.style.width = 'min(' + zoom + '%, ' + 11 * zoom + 'px)';
        area.scrollLeft = x * area.scrollWidth - area.clientWidth / 2;
        area.scrollTop = y * area.scrollHeight;
        find('[data-fit]').textContent = zoom + '%';
        find('[data-less]').disabled = zoom <= 50;
        find('[data-more]').disabled = zoom >= 300;
    }

    async function render(number) {
        if (busy || !Number.isInteger(number) || number < 1 || number > pdf.numPages || number === page) {
            field.value = page || 1;
            return;
        }
        busy = field.disabled = back.disabled = next.disabled = true;
        if (finish) finish.hidden = true;
        notice.textContent = 'Memuat halaman…';
        try {
            const sheet = await pdf.getPage(number);
            const original = sheet.getViewport({ scale: 1 });
            const viewport = sheet.getViewport({ scale: Math.min(2400 / original.width, 3300 / original.height) });
            canvas.width = viewport.width;
            canvas.height = viewport.height;
            await sheet.render({ canvasContext: canvas.getContext('2d'), viewport }).promise;
            page = number;
            field.value = page;
            area.scrollTo(0, 0);
            if (!root.open) {
                root.parentElement.querySelector('[data-open-reader]').addEventListener('click', () => {
                    page = 0;
                    render(number);
                }, { once: true });
                return;
            }
            if (!root.dataset.save) {
                notice.textContent = 'Pratinjau materi';
                return;
            }
            notice.textContent = 'Menyimpan…';
            const response = await fetch(root.dataset.save, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                body: JSON.stringify({ file_id: root.dataset.file, page, pages: pdf.numPages }),
                keepalive: true,
            });
            if (!response.ok) throw new Error();
            const result = await response.json();
            if (!result.saved) throw new Error();
            if (finish) finish.hidden = result.visited !== pdf.numPages;
            if (result.visited === pdf.numPages) {
                document.dispatchEvent(new CustomEvent('material-pdf-finished', { detail: root.dataset.file }));
            }
            const percentage = Math.floor(result.visited * 100 / pdf.numPages);
            root.querySelectorAll('[data-step]').forEach(step => {
                const achieved = percentage >= Number(step.dataset.step);
                step.classList.toggle('text-teal-700', achieved);
                step.classList.toggle('border-teal-500', achieved);
                step.textContent = (achieved ? '✓ ' : '') + step.dataset.step + '%';
            });
            notice.textContent = result.visited + '/' + pdf.numPages + ' dibuka · ' + percentage + '%';
            root.parentElement.querySelector('[data-position]').textContent = 'Terakhir di halaman ' + page + ' dari ' + pdf.numPages;
        } catch {
            notice.textContent = 'Gagal memuat atau menyimpan halaman. Coba lagi.';
        } finally {
            busy = field.disabled = false;
            back.disabled = page <= 1;
            next.disabled = page >= pdf.numPages;
        }
    }
    find('[data-less]').onclick = () => resize(zoom - 25);
    find('[data-more]').onclick = () => resize(zoom + 25);
    find('[data-fit]').onclick = () => resize(100);
    back.onclick = () => render(page - 1);
    next.onclick = () => render(page + 1);
    field.onfocus = () => field.select();
    field.onchange = () => render(Number(field.value));
    root.onkeydown = event => {
        if (event.target === field) {
            if (event.key === 'Enter') field.blur();
        } else if (['ArrowLeft','ArrowRight'].includes(event.key) && zoom <= 100) {
            event.preventDefault();
            render(page + (event.key === 'ArrowLeft' ? -1 : 1));
        }
    };
    resize(100);
    await render(Math.min(Number(root.dataset.start) || 1, pdf.numPages));
}
