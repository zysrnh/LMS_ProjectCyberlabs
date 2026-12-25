export default function materialWordEditor(config = {}) {
    return {
        initialHtml: config.initialHtml || '',
        uploadImageUrl: config.uploadImageUrl || '',
        importWordUrl: config.importWordUrl || '',
        fullscreen: false,
        busy: false,
        notice: '',
        noticeType: 'info',
        openMenu: null,
        savedRange: null,
        currentBlock: 'P',
        currentFontSize: '15px',
        activeStates: {
            bold: false,
            italic: false,
            underline: false,
            strikeThrough: false,
            subscript: false,
            superscript: false,
            insertUnorderedList: false,
            insertOrderedList: false,
            justifyLeft: false,
            justifyCenter: false,
            justifyRight: false,
            justifyFull: false,
        },
        inTable: false,
        selectedImage: null,
        linkUrl: '',
        linkText: '',
        hoverTableRows: 3,
        hoverTableCols: 3,
        wordCount: 0,
        charCount: 0,
        readMinutes: 0,
        blockOptions: [
            { tag: 'P', label: 'Paragraf Normal' },
            { tag: 'H1', label: 'Judul Bab (H1)' },
            { tag: 'H2', label: 'Subbab (H2)' },
            { tag: 'H3', label: 'Sub-subbab (H3)' },
            { tag: 'BLOCKQUOTE', label: 'Kutipan / Catatan' },
            { tag: 'PRE', label: 'Blok Kode / Rumus' },
        ],
        fontSizes: [
            { value: '13px', label: 'Kecil (13px)' },
            { value: '15px', label: 'Normal (15px)' },
            { value: '18px', label: 'Sedang (18px)' },
            { value: '22px', label: 'Besar (22px)' },
            { value: '26px', label: 'Judul (26px)' },
        ],
        textColors: [
            '#192957', '#1860C3', '#0F766E', '#B45309', '#B91C1C', '#6D28D9', '#334155', '#000000',
        ],
        highlightColors: [
            'transparent', '#FEF08A', '#DCFCE7', '#E0F2FE', '#FCE7F3', '#FFEDD5', '#EDE9FE', '#F1F5F9',
        ],
        mathSymbols: ['×', '÷', '±', '≈', '≠', '≤', '≥', '√', 'π', 'α', 'β', 'θ', '°', '→', '²', '³', '½', '¼', '¾', '∑'],

        init() {
            const surface = this.$refs.surface;
            if (!surface) return;

            surface.innerHTML = this.initialHtml || '';
            this.syncToInput();

            document.addEventListener('selectionchange', () => {
                if (this.isSelectionInsideEditor()) {
                    this.saveSelection();
                    this.refreshToolbarState();
                }
            });

            const form = this.$el.closest('form');
            if (form) {
                form.addEventListener('submit', () => {
                    this.syncToInput();
                });
            }
        },

        isSelectionInsideEditor() {
            const sel = window.getSelection();
            if (!sel || !sel.rangeCount) return false;
            return this.$refs.surface && this.$refs.surface.contains(sel.anchorNode);
        },

        saveSelection() {
            const sel = window.getSelection();
            if (sel && sel.rangeCount && this.$refs.surface?.contains(sel.anchorNode)) {
                this.savedRange = sel.getRangeAt(0).cloneRange();
            }
        },

        restoreSelection() {
            const surface = this.$refs.surface;
            if (!surface) return;
            surface.focus();
            if (!this.savedRange) return;
            const sel = window.getSelection();
            if (!sel) return;
            sel.removeAllRanges();
            sel.addRange(this.savedRange);
        },

        onEditorInput() {
            this.syncToInput();
            this.refreshToolbarState();
        },

        onEditorClick(event) {
            const img = event.target.closest('img');
            this.selectedImage = img && this.$refs.surface.contains(img) ? img : null;
            this.saveSelection();
            this.refreshToolbarState();
        },

        onEditorKeydown(event) {
            if (event.key === 'Escape' && this.fullscreen) {
                event.preventDefault();
                this.fullscreen = false;
                return;
            }
            if (event.key === 'Tab') {
                const cell = this.closestElement('TD, TH');
                if (cell) {
                    event.preventDefault();
                    const table = cell.closest('table');
                    const cells = Array.from(table.querySelectorAll('th, td'));
                    const idx = cells.indexOf(cell);
                    const next = cells[event.shiftKey ? idx - 1 : idx + 1];
                    if (next) {
                        this.placeCaretInside(next);
                    } else if (!event.shiftKey) {
                        this.tableAddRow();
                    }
                    return;
                }
            }
        },

        async onEditorPaste(event) {
            const items = Array.from(event.clipboardData?.items || []);
            const imageItem = items.find(item => item.type && item.type.startsWith('image/'));
            if (imageItem) {
                event.preventDefault();
                const file = imageItem.getAsFile();
                if (file) await this.uploadAndInsertImage(file);
            }
        },

        async onEditorDrop(event) {
            const file = Array.from(event.dataTransfer?.files || []).find(f => f.type?.startsWith('image/'));
            if (!file) return;
            event.preventDefault();
            await this.uploadAndInsertImage(file);
        },

        toggleMenu(name) {
            this.saveSelection();
            if (name === 'link') {
                const sel = window.getSelection();
                const existingAnchor = this.closestElement('A');
                this.linkUrl = existingAnchor?.getAttribute('href') || 'https://';
                this.linkText = existingAnchor ? existingAnchor.textContent : (sel ? sel.toString() : '');
            }
            this.openMenu = this.openMenu === name ? null : name;
        },

        closeMenus() {
            this.openMenu = null;
        },

        exec(command, value = null) {
            this.restoreSelection();
            try {
                document.execCommand('styleWithCSS', false, false);
            } catch {}
            document.execCommand(command, false, value);
            this.closeMenus();
            this.saveSelection();
            this.syncToInput();
            this.refreshToolbarState();
        },

        setBlock(tag) {
            this.restoreSelection();
            document.execCommand('formatBlock', false, `<${tag}>`);
            this.currentBlock = tag;
            this.closeMenus();
            this.saveSelection();
            this.syncToInput();
            this.refreshToolbarState();
        },

        setFontSize(size) {
            this.restoreSelection();
            const sel = window.getSelection();
            if (sel && sel.rangeCount) {
                const range = sel.getRangeAt(0);
                if (range.collapsed) {
                    const span = document.createElement('span');
                    span.style.fontSize = size;
                    span.innerHTML = '&#8203;';
                    range.insertNode(span);
                    range.selectNodeContents(span);
                    range.collapse(false);
                    sel.removeAllRanges();
                    sel.addRange(range);
                } else {
                    const span = document.createElement('span');
                    span.style.fontSize = size;
                    try {
                        span.appendChild(range.extractContents());
                        range.insertNode(span);
                        range.selectNodeContents(span);
                        sel.removeAllRanges();
                        sel.addRange(range);
                    } catch {}
                }
            }
            this.currentFontSize = size;
            this.closeMenus();
            this.saveSelection();
            this.syncToInput();
        },

        applyTextColor(color) {
            this.exec('foreColor', color);
        },

        applyHighlight(color) {
            this.restoreSelection();
            try {
                document.execCommand('styleWithCSS', false, true);
            } catch {}
            const ok = document.execCommand('hiliteColor', false, color);
            if (!ok) {
                document.execCommand('backColor', false, color);
            }
            this.closeMenus();
            this.saveSelection();
            this.syncToInput();
            this.refreshToolbarState();
        },

        applyLink() {
            const url = (this.linkUrl || '').trim();
            if (!url || (!/^https?:\/\//i.test(url) && !/^mailto:/i.test(url) && !url.startsWith('/'))) {
                this.showNotice('Gunakan tautan yang diawali https:// atau http://.', 'error');
                return;
            }
            this.restoreSelection();
            const existingAnchor = this.closestElement('A');
            if (existingAnchor) {
                existingAnchor.setAttribute('href', url);
                if (this.linkText.trim()) existingAnchor.textContent = this.linkText.trim();
                existingAnchor.setAttribute('target', '_blank');
                existingAnchor.setAttribute('rel', 'noopener noreferrer');
            } else {
                const sel = window.getSelection();
                const text = (this.linkText || '').trim() || (sel && sel.toString().trim()) || url;
                const safeHtml = `<a href="${this.escapeAttr(url)}" target="_blank" rel="noopener noreferrer">${this.escapeHtml(text)}</a> `;
                document.execCommand('insertHTML', false, safeHtml);
            }
            this.closeMenus();
            this.saveSelection();
            this.syncToInput();
        },

        unlinkSelection() {
            this.exec('unlink');
        },

        insertTable(rows, cols) {
            const rCount = Math.min(8, Math.max(1, Number(rows) || 3));
            const cCount = Math.min(8, Math.max(1, Number(cols) || 3));
            let html = '<table class="csbi-table"><thead><tr>';
            for (let c = 0; c < cCount; c++) {
                html += `<th>Kolom ${c + 1}</th>`;
            }
            html += '</tr></thead><tbody>';
            for (let r = 1; r < rCount; r++) {
                html += '<tr>';
                for (let c = 0; c < cCount; c++) {
                    html += '<td><br></td>';
                }
                html += '</tr>';
            }
            html += '</tbody></table><p><br></p>';
            this.restoreSelection();
            document.execCommand('insertHTML', false, html);
            this.closeMenus();
            this.saveSelection();
            this.syncToInput();
            this.refreshToolbarState();
        },

        tableAddRow() {
            const cell = this.closestElement('TD, TH');
            const row = cell?.closest('tr');
            const table = cell?.closest('table');
            if (!row || !table) return;
            const tbody = table.querySelector('tbody') || table;
            const colCount = row.children.length || 1;
            const newRow = document.createElement('tr');
            for (let i = 0; i < colCount; i++) {
                const td = document.createElement('td');
                td.innerHTML = '<br>';
                newRow.appendChild(td);
            }
            if (row.parentElement?.tagName === 'THEAD') {
                tbody.prepend(newRow);
            } else {
                row.after(newRow);
            }
            this.placeCaretInside(newRow.firstElementChild);
            this.syncToInput();
        },

        tableRemoveRow() {
            const row = this.closestElement('TR');
            const table = row?.closest('table');
            if (!row || !table) return;
            if (table.querySelectorAll('tr').length <= 1) {
                table.remove();
            } else {
                row.remove();
            }
            this.refreshToolbarState();
            this.syncToInput();
        },

        tableAddCol() {
            const cell = this.closestElement('TD, TH');
            const table = cell?.closest('table');
            if (!cell || !table) return;
            const colIndex = Array.from(cell.parentElement.children).indexOf(cell);
            table.querySelectorAll('tr').forEach((tr, rowIdx) => {
                const el = document.createElement(tr.parentElement?.tagName === 'THEAD' || rowIdx === 0 ? 'th' : 'td');
                el.innerHTML = el.tagName === 'TH' ? 'Kolom' : '<br>';
                const ref = tr.children[colIndex];
                if (ref) ref.after(el);
                else tr.appendChild(el);
            });
            this.syncToInput();
        },

        tableRemoveCol() {
            const cell = this.closestElement('TD, TH');
            const table = cell?.closest('table');
            if (!cell || !table) return;
            const colIndex = Array.from(cell.parentElement.children).indexOf(cell);
            if (cell.parentElement.children.length <= 1) {
                table.remove();
            } else {
                table.querySelectorAll('tr').forEach(tr => tr.children[colIndex]?.remove());
            }
            this.refreshToolbarState();
            this.syncToInput();
        },

        tableDelete() {
            const table = this.closestElement('TABLE');
            if (!table) return;
            table.remove();
            this.inTable = false;
            this.syncToInput();
        },

        insertCallout(variant = 'info') {
            const labels = {
                info: { title: 'Catatan Materi', cls: 'csbi-callout csbi-callout-info' },
                tip: { title: 'Ringkasan / Tips', cls: 'csbi-callout csbi-callout-tip' },
                warn: { title: 'Rumus / Perhatian', cls: 'csbi-callout csbi-callout-warn' },
            };
            const item = labels[variant] || labels.info;
            const html = `<div class="${item.cls}"><p><strong class="csbi-callout-title">${item.title}:</strong> Tulis penjelasan penting di sini…</p></div><p><br></p>`;
            this.restoreSelection();
            document.execCommand('insertHTML', false, html);
            this.closeMenus();
            this.saveSelection();
            this.syncToInput();
        },

        insertDivider() {
            this.restoreSelection();
            document.execCommand('insertHTML', false, '<hr><p><br></p>');
            this.closeMenus();
            this.syncToInput();
        },

        insertSymbol(symbol) {
            this.restoreSelection();
            document.execCommand('insertText', false, symbol);
            this.closeMenus();
            this.saveSelection();
            this.syncToInput();
        },

        async handleImagePick(event) {
            const file = event.target.files?.[0];
            event.target.value = '';
            if (!file) return;
            await this.uploadAndInsertImage(file);
        },

        async uploadAndInsertImage(file) {
            if (!this.uploadImageUrl) return;
            if (file.size > 3 * 1024 * 1024) {
                this.showNotice('Ukuran gambar maksimal 3 MB.', 'error');
                return;
            }
            this.busy = true;
            this.showNotice('Mengunggah gambar…', 'info');
            try {
                const body = new FormData();
                body.append('image', file);
                const response = await fetch(this.uploadImageUrl, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                    },
                    body,
                });
                const payload = await response.json();
                if (!response.ok || !payload.url) {
                    const firstErr = payload.errors ? Object.values(payload.errors).flat()[0] : payload.message;
                    throw new Error(firstErr || 'Gambar gagal diunggah.');
                }
                this.restoreSelection();
                document.execCommand('insertHTML', false, `<p style="text-align: center"><img src="${this.escapeAttr(payload.url)}" alt="" class="csbi-editor-img" style="width: 75%"></p><p><br></p>`);
                this.syncToInput();
                this.showNotice('Gambar berhasil disisipkan.', 'success');
            } catch (error) {
                this.showNotice(error.message || 'Gagal menyisipkan gambar.', 'error');
            } finally {
                this.busy = false;
            }
        },

        async handleDocxImport(event) {
            const file = event.target.files?.[0];
            event.target.value = '';
            if (!file || !this.importWordUrl) return;
            if (file.size > 10 * 1024 * 1024) {
                this.showNotice('Ukuran file Word maksimal 10 MB.', 'error');
                return;
            }
            this.busy = true;
            this.showNotice('Mengimpor isi dokumen Word ke editor…', 'info');
            try {
                const body = new FormData();
                body.append('document', file);
                const response = await fetch(this.importWordUrl, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                    },
                    body,
                });
                const payload = await response.json();
                if (!response.ok || !payload.html) {
                    const firstErr = payload.errors ? Object.values(payload.errors).flat()[0] : payload.message;
                    throw new Error(firstErr || 'Dokumen Word gagal diimpor.');
                }
                const surface = this.$refs.surface;
                const currentText = (surface.textContent || '').trim();
                if (!currentText && !surface.querySelector('img, table')) {
                    surface.innerHTML = payload.html;
                } else {
                    surface.insertAdjacentHTML('beforeend', `<hr>${payload.html}`);
                }
                this.syncToInput();
                this.showNotice('Isi file Word berhasil dimuat ke editor. Silakan rapikan atau simpan.', 'success');
            } catch (error) {
                this.showNotice(error.message || 'Gagal mengimpor dokumen Word.', 'error');
            } finally {
                this.busy = false;
            }
        },

        setImageWidth(width) {
            if (!this.selectedImage) return;
            this.selectedImage.style.width = width;
            this.syncToInput();
        },

        alignSelectedImage(align) {
            if (!this.selectedImage) return;
            const parent = this.selectedImage.parentElement;
            if (parent && parent !== this.$refs.surface && ['P', 'DIV', 'FIGURE'].includes(parent.tagName)) {
                parent.style.textAlign = align;
            }
            this.syncToInput();
        },

        removeSelectedImage() {
            if (!this.selectedImage) return;
            this.selectedImage.remove();
            this.selectedImage = null;
            this.syncToInput();
        },

        refreshToolbarState() {
            for (const cmd of Object.keys(this.activeStates)) {
                try {
                    this.activeStates[cmd] = document.queryCommandState(cmd);
                } catch {
                    this.activeStates[cmd] = false;
                }
            }
            try {
                const block = (document.queryCommandValue('formatBlock') || 'p').replace(/[<>]/g, '').toUpperCase();
                this.currentBlock = this.blockOptions.some(o => o.tag === block) ? block : 'P';
            } catch {
                this.currentBlock = 'P';
            }
            this.inTable = Boolean(this.closestElement('TABLE'));
        },

        syncToInput() {
            const surface = this.$refs.surface;
            const hidden = this.$refs.hiddenInput;
            if (!surface || !hidden) return;
            const html = surface.innerHTML.trim();
            const text = (surface.textContent || '').replace(/\u00a0/g, ' ').trim();
            const hasMedia = Boolean(surface.querySelector('img, table, hr'));
            hidden.value = text || hasMedia ? html : '';
            this.charCount = text.length;
            this.wordCount = text ? text.split(/\s+/).filter(Boolean).length : 0;
            this.readMinutes = this.wordCount ? Math.max(1, Math.ceil(this.wordCount / 180)) : 0;
            this.$dispatch('material-editor-updated', { filled: Boolean(hidden.value), words: this.wordCount });
        },

        closestElement(selector) {
            const sel = window.getSelection();
            if (!sel || !sel.rangeCount) return null;
            const node = sel.anchorNode;
            if (!node || !this.$refs.surface?.contains(node)) return null;
            const el = node.nodeType === 1 ? node : node.parentElement;
            const match = el?.closest(selector);
            return match && this.$refs.surface.contains(match) ? match : null;
        },

        placeCaretInside(el) {
            if (!el) return;
            this.$refs.surface.focus();
            const range = document.createRange();
            range.selectNodeContents(el);
            range.collapse(true);
            const sel = window.getSelection();
            sel.removeAllRanges();
            sel.addRange(range);
            this.saveSelection();
        },

        showNotice(message, type = 'info') {
            this.notice = message;
            this.noticeType = type;
            clearTimeout(this._noticeTimer);
            this._noticeTimer = setTimeout(() => {
                this.notice = '';
            }, 4500);
        },

        blockLabel() {
            return this.blockOptions.find(o => o.tag === this.currentBlock)?.label || 'Paragraf Normal';
        },

        escapeHtml(str) {
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
        },

        escapeAttr(str) {
            return this.escapeHtml(str).replace(/"/g, '&quot;');
        },
    };
}
