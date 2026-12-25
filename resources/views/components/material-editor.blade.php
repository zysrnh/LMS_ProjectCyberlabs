@props([
    'name' => 'body',
    'id' => 'body',
    'value' => '',
    'uploadImageUrl' => route('admin.materi.editor-image'),
    'importWordUrl' => route('admin.materi.editor-import-word'),
])

<div
    class="csbi-word-shell"
    :class="{ 'is-fullscreen': fullscreen }"
    x-data="materialWordEditor({
        initialHtml: @js($value),
        uploadImageUrl: @js($uploadImageUrl),
        importWordUrl: @js($importWordUrl),
    })"
    @click.outside="closeMenus()"
    @keydown.escape.window="if (openMenu) closeMenus()"
>
    <textarea class="sr-only" tabindex="-1" aria-hidden="true" name="{{ $name }}" id="{{ $id }}" x-ref="hiddenInput">{{ $value }}</textarea>

    <div class="csbi-word-toolbar" role="toolbar" aria-label="Editor materi ala Word">
        {{-- Undo / Redo --}}
        <div class="csbi-tool-group">
            <button type="button" class="csbi-tool-btn" title="Urungkan (Ctrl+Z)" aria-label="Urungkan" @mousedown.prevent @click="exec('undo')">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 5.5 5.5v0a5.5 5.5 0 0 1-5.5 5.5H11"/></svg>
            </button>
            <button type="button" class="csbi-tool-btn" title="Ulangi (Ctrl+Y)" aria-label="Ulangi" @mousedown.prevent @click="exec('redo')">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 14 5-5-5-5"/><path d="M20 9H9.5A5.5 5.5 0 0 0 4 14.5v0A5.5 5.5 0 0 0 9.5 20H13"/></svg>
            </button>
        </div>

        {{-- Custom Block Style Dropdown --}}
        <div class="csbi-tool-group relative">
            <button type="button" class="csbi-tool-select" @mousedown.prevent @click="toggleMenu('block')" :aria-expanded="(openMenu === 'block').toString()">
                <span class="truncate" x-text="blockLabel()">Paragraf Normal</span>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
            </button>
            <div x-show="openMenu === 'block'" x-cloak x-transition.opacity.duration.120ms class="csbi-tool-popover left-0 w-52 p-1.5">
                <template x-for="opt in blockOptions" :key="opt.tag">
                    <button type="button" class="csbi-popover-option" :class="{ 'is-selected': currentBlock === opt.tag }" @mousedown.prevent @click="setBlock(opt.tag)" x-text="opt.label"></button>
                </template>
            </div>
        </div>

        {{-- Custom Font Size Dropdown --}}
        <div class="csbi-tool-group relative">
            <button type="button" class="csbi-tool-select !min-w-[92px]" @mousedown.prevent @click="toggleMenu('size')" :aria-expanded="(openMenu === 'size').toString()">
                <span x-text="currentFontSize">15px</span>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
            </button>
            <div x-show="openMenu === 'size'" x-cloak x-transition.opacity.duration.120ms class="csbi-tool-popover left-0 w-44 p-1.5">
                <template x-for="fs in fontSizes" :key="fs.value">
                    <button type="button" class="csbi-popover-option" :class="{ 'is-selected': currentFontSize === fs.value }" @mousedown.prevent @click="setFontSize(fs.value)" x-text="fs.label"></button>
                </template>
            </div>
        </div>

        {{-- Text Style --}}
        <div class="csbi-tool-group">
            <button type="button" class="csbi-tool-btn font-bold" :class="{ 'is-active': activeStates.bold }" title="Tebal (Ctrl+B)" @mousedown.prevent @click="exec('bold')">B</button>
            <button type="button" class="csbi-tool-btn italic font-serif" :class="{ 'is-active': activeStates.italic }" title="Miring (Ctrl+I)" @mousedown.prevent @click="exec('italic')">I</button>
            <button type="button" class="csbi-tool-btn underline" :class="{ 'is-active': activeStates.underline }" title="Garis bawah (Ctrl+U)" @mousedown.prevent @click="exec('underline')">U</button>
            <button type="button" class="csbi-tool-btn line-through" :class="{ 'is-active': activeStates.strikeThrough }" title="Coret" @mousedown.prevent @click="exec('strikeThrough')">S</button>
            <button type="button" class="csbi-tool-btn text-xs" :class="{ 'is-active': activeStates.subscript }" title="Subskrip (H₂O)" @mousedown.prevent @click="exec('subscript')">X<sub>2</sub></button>
            <button type="button" class="csbi-tool-btn text-xs" :class="{ 'is-active': activeStates.superscript }" title="Superskrip (x²)" @mousedown.prevent @click="exec('superscript')">X<sup>2</sup></button>
        </div>

        {{-- Color & Highlight --}}
        <div class="csbi-tool-group relative">
            <button type="button" class="csbi-tool-btn" title="Warna teks" @mousedown.prevent @click="toggleMenu('color')">
                <span class="font-bold border-b-2 border-[#1860C3] leading-none px-0.5">A</span>
            </button>
            <div x-show="openMenu === 'color'" x-cloak x-transition.opacity.duration.120ms class="csbi-tool-popover left-0 w-44 p-2.5">
                <p class="mb-1.5 text-[11px] font-semibold uppercase tracking-wide text-slate-500">Warna Teks</p>
                <div class="grid grid-cols-4 gap-1.5">
                    <template x-for="c in textColors" :key="c">
                        <button type="button" class="h-7 w-7 rounded-md border border-slate-200 transition hover:scale-110" :style="{ backgroundColor: c }" @mousedown.prevent @click="applyTextColor(c)" :aria-label="'Warna ' + c"></button>
                    </template>
                </div>
            </div>

            <button type="button" class="csbi-tool-btn" title="Stabilo / Sorotan" @mousedown.prevent @click="toggleMenu('highlight')">
                <span class="rounded bg-yellow-200 px-1 text-xs font-bold text-slate-800">ab</span>
            </button>
            <div x-show="openMenu === 'highlight'" x-cloak x-transition.opacity.duration.120ms class="csbi-tool-popover left-0 w-44 p-2.5">
                <p class="mb-1.5 text-[11px] font-semibold uppercase tracking-wide text-slate-500">Sorotan Stabilo</p>
                <div class="grid grid-cols-4 gap-1.5">
                    <template x-for="c in highlightColors" :key="c">
                        <button type="button" class="h-7 w-7 rounded-md border border-slate-200 transition hover:scale-110" :style="{ backgroundColor: c === 'transparent' ? '#ffffff' : c }" @mousedown.prevent @click="applyHighlight(c)" :title="c === 'transparent' ? 'Tanpa sorotan' : c">
                            <span x-show="c === 'transparent'" class="text-[11px] font-bold text-slate-400">×</span>
                        </button>
                    </template>
                </div>
            </div>
        </div>

        {{-- Alignment --}}
        <div class="csbi-tool-group">
            <button type="button" class="csbi-tool-btn" :class="{ 'is-active': activeStates.justifyLeft }" title="Rata kiri" @mousedown.prevent @click="exec('justifyLeft')">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 6h18M3 12h12M3 18h16"/></svg>
            </button>
            <button type="button" class="csbi-tool-btn" :class="{ 'is-active': activeStates.justifyCenter }" title="Rata tengah" @mousedown.prevent @click="exec('justifyCenter')">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 6h18M6 12h12M4 18h16"/></svg>
            </button>
            <button type="button" class="csbi-tool-btn" :class="{ 'is-active': activeStates.justifyRight }" title="Rata kanan" @mousedown.prevent @click="exec('justifyRight')">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 6h18M9 12h12M5 18h16"/></svg>
            </button>
            <button type="button" class="csbi-tool-btn" :class="{ 'is-active': activeStates.justifyFull }" title="Rata kanan-kiri" @mousedown.prevent @click="exec('justifyFull')">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
            </button>
        </div>

        {{-- Lists & Indent --}}
        <div class="csbi-tool-group">
            <button type="button" class="csbi-tool-btn" :class="{ 'is-active': activeStates.insertUnorderedList }" title="Daftar poin" @mousedown.prevent @click="exec('insertUnorderedList')">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/></svg>
            </button>
            <button type="button" class="csbi-tool-btn" :class="{ 'is-active': activeStates.insertOrderedList }" title="Daftar bernomor" @mousedown.prevent @click="exec('insertOrderedList')">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10 6h11M10 12h11M10 18h11M4 6h1v4M4 10h2M4 15h2v2H4v2h2"/></svg>
            </button>
            <button type="button" class="csbi-tool-btn" title="Kurangi indentasi" @mousedown.prevent @click="exec('outdent')">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 6H11M21 12H11M21 18H11M7 8l-4 4 4 4"/></svg>
            </button>
            <button type="button" class="csbi-tool-btn" title="Tambah indentasi" @mousedown.prevent @click="exec('indent')">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 6H11M21 12H11M21 18H11M3 8l4 4-4 4"/></svg>
            </button>
        </div>

        {{-- Insert Objects: Image, Table, Link, Callout, Divider, Symbols --}}
        <div class="csbi-tool-group relative">
            <input type="file" hidden x-ref="imgInput" accept="image/jpeg,image/png,image/webp,image/gif" @change="handleImagePick($event)">
            <button type="button" class="csbi-tool-btn !w-auto !px-2 gap-1 text-xs font-semibold" :disabled="busy" title="Sisipkan gambar" @mousedown.prevent @click="saveSelection(); $refs.imgInput.click()">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                <span class="hidden sm:inline">Gambar</span>
            </button>

            <button type="button" class="csbi-tool-btn !w-auto !px-2 gap-1 text-xs font-semibold" title="Sisipkan tabel" @mousedown.prevent @click="toggleMenu('table')">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M9 3v18M15 3v18"/></svg>
                <span class="hidden sm:inline">Tabel</span>
            </button>
            <div x-show="openMenu === 'table'" x-cloak x-transition.opacity.duration.120ms class="csbi-tool-popover left-0 w-48 p-3">
                <p class="mb-2 text-xs font-semibold text-slate-700" x-text="`Sisip tabel ${hoverTableRows} × ${hoverTableCols}`"></p>
                <div class="grid grid-cols-6 gap-1">
                    <template x-for="idx in 36" :key="idx">
                        <button
                            type="button"
                            class="h-5 w-5 rounded border border-slate-200 transition"
                            :class="(Math.ceil(idx / 6) <= hoverTableRows && (((idx - 1) % 6) + 1) <= hoverTableCols) ? 'bg-blue-500 border-blue-600' : 'bg-slate-50'"
                            @mouseenter="hoverTableRows = Math.ceil(idx / 6); hoverTableCols = ((idx - 1) % 6) + 1"
                            @mousedown.prevent
                            @click="insertTable(Math.ceil(idx / 6), ((idx - 1) % 6) + 1)"
                        ></button>
                    </template>
                </div>
            </div>

            <button type="button" class="csbi-tool-btn !w-auto !px-2 gap-1 text-xs font-semibold" title="Sisipkan tautan" @mousedown.prevent @click="toggleMenu('link')">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                <span class="hidden sm:inline">Tautan</span>
            </button>
            <div x-show="openMenu === 'link'" x-cloak x-transition.opacity.duration.120ms class="csbi-tool-popover right-0 sm:left-0 w-72 p-3 space-y-2.5">
                <p class="text-xs font-semibold text-slate-700">Sisipkan tautan</p>
                <input type="url" x-model="linkUrl" placeholder="https://..." class="lesson-input !min-h-9 !py-1.5 text-xs">
                <input type="text" x-model="linkText" placeholder="Teks tautan (opsional)" class="lesson-input !min-h-9 !py-1.5 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <button type="button" class="text-xs font-medium text-red-600 hover:underline" @mousedown.prevent @click="unlinkSelection()">Hapus tautan</button>
                    <button type="button" class="lesson-btn primary !min-h-8 !px-3 !py-1 text-xs" @mousedown.prevent @click="applyLink()">Terapkan</button>
                </div>
            </div>

            <button type="button" class="csbi-tool-btn !w-auto !px-2 gap-1 text-xs font-semibold" title="Kotak catatan / rumus" @mousedown.prevent @click="toggleMenu('callout')">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M8 9h8M8 13h5"/></svg>
                <span class="hidden sm:inline">Kotak Info</span>
            </button>
            <div x-show="openMenu === 'callout'" x-cloak x-transition.opacity.duration.120ms class="csbi-tool-popover right-0 sm:left-0 w-52 p-1.5">
                <button type="button" class="csbi-popover-option" @mousedown.prevent @click="insertCallout('info')">Catatan Materi (Biru)</button>
                <button type="button" class="csbi-popover-option" @mousedown.prevent @click="insertCallout('tip')">Ringkasan / Tips (Hijau)</button>
                <button type="button" class="csbi-popover-option" @mousedown.prevent @click="insertCallout('warn')">Rumus / Perhatian (Kuning)</button>
                <hr class="my-1 border-slate-100">
                <button type="button" class="csbi-popover-option" @mousedown.prevent @click="insertDivider()">Garis Pembatas Subbab</button>
            </div>

            <button type="button" class="csbi-tool-btn !w-auto !px-2 text-xs font-semibold" title="Simbol matematika" @mousedown.prevent @click="toggleMenu('symbol')">Ω</button>
            <div x-show="openMenu === 'symbol'" x-cloak x-transition.opacity.duration.120ms class="csbi-tool-popover right-0 w-56 p-2">
                <p class="mb-1.5 text-[11px] font-semibold uppercase tracking-wide text-slate-500">Sisip Simbol</p>
                <div class="grid grid-cols-5 gap-1">
                    <template x-for="sym in mathSymbols" :key="sym">
                        <button type="button" class="h-8 rounded border border-slate-100 text-sm font-medium hover:bg-blue-50 hover:text-blue-700" @mousedown.prevent @click="insertSymbol(sym)" x-text="sym"></button>
                    </template>
                </div>
            </div>
        </div>

        {{-- Word Import + Clear Format + Fullscreen --}}
        <div class="csbi-tool-group ml-auto">
            <input type="file" hidden x-ref="docxInput" accept=".docx" @change="handleDocxImport($event)">
            <button type="button" class="csbi-tool-btn !w-auto !px-2.5 gap-1.5 text-xs font-semibold text-blue-700" :disabled="busy" title="Impor isi file Word (.docx) langsung ke editor" @mousedown.prevent @click="$refs.docxInput.click()">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M12 18v-6M9 15l3-3 3 3"/></svg>
                <span>Impor .docx</span>
            </button>
            <button type="button" class="csbi-tool-btn" title="Bersihkan format" @mousedown.prevent @click="exec('removeFormat')">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7V4h16v3M9 20h6M12 4l-3 16M18 14l4 4m0-4-4 4"/></svg>
            </button>
            <button type="button" class="csbi-tool-btn !w-auto !px-2.5 gap-1 text-xs font-semibold" :class="{ 'is-active': fullscreen }" title="Mode layar penuh" @mousedown.prevent @click="fullscreen = !fullscreen">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path x-show="!fullscreen" d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"/><path x-show="fullscreen" d="M4 14h6v6M20 10h-6V4M14 10l7-7M10 14l-7 7"/></svg>
                <span class="hidden md:inline" x-text="fullscreen ? 'Keluar Penuh' : 'Layar Penuh'"></span>
            </button>
        </div>
    </div>

    {{-- Contextual Table Bar --}}
    <div x-show="inTable" x-cloak class="csbi-context-bar">
        <span class="text-xs font-semibold text-blue-800">Tabel aktif:</span>
        <button type="button" class="csbi-context-btn" @mousedown.prevent @click="tableAddRow()">+ Baris</button>
        <button type="button" class="csbi-context-btn" @mousedown.prevent @click="tableRemoveRow()">− Baris</button>
        <button type="button" class="csbi-context-btn" @mousedown.prevent @click="tableAddCol()">+ Kolom</button>
        <button type="button" class="csbi-context-btn" @mousedown.prevent @click="tableRemoveCol()">− Kolom</button>
        <button type="button" class="csbi-context-btn !text-red-700" @mousedown.prevent @click="tableDelete()">Hapus Tabel</button>
    </div>

    {{-- Contextual Image Bar --}}
    <div x-show="selectedImage" x-cloak class="csbi-context-bar">
        <span class="text-xs font-semibold text-blue-800">Gambar dipilih:</span>
        <button type="button" class="csbi-context-btn" @mousedown.prevent @click="setImageWidth('35%')">Kecil</button>
        <button type="button" class="csbi-context-btn" @mousedown.prevent @click="setImageWidth('60%')">Sedang</button>
        <button type="button" class="csbi-context-btn" @mousedown.prevent @click="setImageWidth('85%')">Besar</button>
        <button type="button" class="csbi-context-btn" @mousedown.prevent @click="setImageWidth('100%')">Penuh</button>
        <button type="button" class="csbi-context-btn" @mousedown.prevent @click="alignSelectedImage('left')">Kiri</button>
        <button type="button" class="csbi-context-btn" @mousedown.prevent @click="alignSelectedImage('center')">Tengah</button>
        <button type="button" class="csbi-context-btn !text-red-700" @mousedown.prevent @click="removeSelectedImage()">Hapus</button>
    </div>

    {{-- Status / Notice --}}
    <div x-show="notice" x-cloak role="status" class="px-3.5 py-2 text-xs font-medium border-b border-slate-200" :class="noticeType === 'error' ? 'bg-red-50 text-red-700' : (noticeType === 'success' ? 'bg-teal-50 text-teal-800' : 'bg-blue-50 text-blue-800')" x-text="notice"></div>

    {{-- Document Writing Page --}}
    <div class="csbi-word-stage">
        <div
            x-ref="surface"
            class="csbi-word-page csbi-article-content"
            contenteditable="true"
            role="textbox"
            aria-multiline="true"
            aria-label="Isi materi"
            data-placeholder="Tulis materi pembelajaran di sini seperti dokumen Word… Bisa pakai Judul Bab, Subbab, tabel, rumus, dan gambar, atau impor file .docx."
            @input="onEditorInput()"
            @click="onEditorClick($event)"
            @keydown="onEditorKeydown($event)"
            @paste="onEditorPaste($event)"
            @drop="onEditorDrop($event)"
        ></div>
    </div>

    {{-- Footer Status Bar --}}
    <div class="csbi-word-footer">
        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600 tabular-nums">
            <span x-text="`${wordCount} kata`">0 kata</span>
            <span>·</span>
            <span x-text="`${charCount} karakter`">0 karakter</span>
            <template x-if="readMinutes > 0">
                <span>· <span x-text="`~${readMinutes} menit baca`"></span></span>
            </template>
        </div>
        <span class="text-xs text-slate-500">Tempel gambar (Ctrl+V) atau impor .docx langsung</span>
    </div>
</div>
