const panel = document.querySelector('[data-material-files]');
if (panel) setupFiles(panel);

function setupFiles(panel) {
    const get = selector => panel.querySelector(selector);
    const picker = get('#uploads');
    const entries = [];
    const accepted = picker.accept.split(',');

    function sync() {
        const payload = new DataTransfer();
        for (const entry of entries) {
            if (entry.file) payload.items.add(entry.file);
        }
        get('[data-submit-files]').files = payload.files;
        const count = entries.filter(entry => !entry.removed).length;
        get('[data-count]').textContent = count + ' dari 8 file';
        get('[data-prompt]').textContent = count ? 'Tambah lampiran' : 'Pilih lampiran';
        get('[data-picker]').hidden = count >= 8;
        panel.dispatchEvent(new CustomEvent('material-attachments-updated', { bubbles: true, detail: { count } }));
    }

    function add(info, file = null) {
        const row = get('[data-entry]').content.firstElementChild.cloneNode(true);
        const find = selector => row.querySelector(selector);
        const thumb = find('[data-thumb]');
        const meta = find('[data-meta]');
        const state = find('[data-state]');
        const preview = find('[data-preview]');
        const remove = find('[data-remove]');
        const entry = { file, removed: false };
        entries.push(entry);
        const ext = info.name.split('.').pop().toUpperCase();
        const isPdf = info.type === 'application/pdf' || ext === 'PDF';
        const size = info.size;
        const units = size >= 1048576 ? (size / 1048576).toFixed(1) + ' MB' : Math.ceil(size / 1024) + ' KB';
        find('[data-name]').textContent = info.name;
        meta.textContent = [ext, size == null ? 'File tidak tersedia' : units, info.hasOriginal ? 'Word asli tersedia' : ''].filter(Boolean).join(' · ');
        state.textContent = file ? 'Dipilih · Belum disimpan' : 'Tersimpan';
        state.classList.add(file ? 'text-blue-700' : 'text-teal-700');
        remove.setAttribute('aria-label', 'Hapus ' + info.name);
        thumb.textContent = ext;
        if (isPdf && size != null) {
            thumbnail(info.url, thumb, meta);
            preview.onclick = () => openPdf(info);
        } else {
            preview.remove();
            if (info.type.startsWith('image/') && size != null) {
                const image = new Image();
                image.alt = '';
                image.className = 'h-full w-full object-contain';
                image.src = info.url;
                thumb.replaceChildren(image);
            }
        }
        remove.onclick = () => {
            const warning = get('[data-warning]');
            warning.textContent = '';
            if (file) {
                entries.splice(entries.indexOf(entry), 1);
                URL.revokeObjectURL(info.url);
                row.remove();
            } else {
                if (entry.removed && entries.filter(e => !e.removed).length >= 8) {
                    warning.textContent = 'Hapus satu lampiran dulu untuk mengembalikan file ini.';
                    return;
                }
                entry.removed = !entry.removed;
                if (entry.removed) {
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'remove[]';
                    hidden.value = info.id;
                    row.append(hidden);
                } else {
                    find('input').remove();
                }
                state.textContent = entry.removed ? (info.hasOriginal ? 'PDF dan Word asli akan dihapus saat disimpan' : 'Dihapus saat disimpan') : 'Tersimpan';
                state.classList.toggle('text-teal-700', !entry.removed);
                state.classList.toggle('text-red-700', entry.removed);
                remove.textContent = entry.removed ? 'Batalkan' : 'Hapus';
                remove.setAttribute('aria-label', remove.textContent + ' ' + info.name);
            }
            sync();
        };
        get('[data-list]').append(row);
    }

    function openPdf(info) {
        const dialog = get('[data-dialog]').content.firstElementChild.cloneNode(true);
        dialog.dataset.pdf = info.url;
        dialog.dataset.previewOnly = '';
        dialog.querySelector('strong').textContent = info.name;
        dialog.querySelector('[data-close]').onclick = () => dialog.close();
        dialog.onclose = () => dialog.remove();
        document.body.append(dialog);
        dialog.showModal();
        import('./material-reader').then(({ readPdf }) => readPdf(dialog)).catch(() => {
            dialog.querySelector('[data-notice]').textContent = 'PDF tidak bisa dibuka.';
        });
    }

    picker.onchange = () => {
        const errors = [];
        for (const file of picker.files) {
            if (entries.filter(e => !e.removed).length >= 8) {
                errors.push('Maksimal 8 lampiran.');
                break;
            }
            if (!accepted.some(ext => file.name.toLowerCase().endsWith(ext)) || file.size > 10485760 || !file.size) {
                errors.push(file.name + ' tidak ditambahkan. Periksa format dan ukuran file.');
                continue;
            }
            if (entries.some(e => e.file?.name === file.name && e.file.size === file.size && e.file.lastModified === file.lastModified)) {
                errors.push(file.name + ' sudah dipilih.');
                continue;
            }
            add({ name: file.name, size: file.size, type: file.type, url: URL.createObjectURL(file) }, file);
        }
        picker.value = '';
        get('[data-warning]').textContent = errors.join(' ');
        sync();
    };
    JSON.parse(panel.dataset.stored).forEach(info => add(info));
    sync();
}

async function thumbnail(url, thumb, meta) {
    try {
        const { pdfThumbnail } = await import('./material-reader');
        const { canvas, pages } = await pdfThumbnail(url);
        thumb.replaceChildren(canvas);
        meta.textContent += ' · ' + pages + ' halaman';
    } catch {
        meta.textContent += ' · Pratinjau tidak tersedia';
    }
}
