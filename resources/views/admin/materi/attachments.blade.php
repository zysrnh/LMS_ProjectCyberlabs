<section data-material-files data-stored="{{ json_encode($attachments ?? []) }}" class="space-y-3">
    <div class="flex items-center justify-between gap-2">
        <h3 class="font-semibold">Lampiran materi</h3>
        <span data-count class="text-xs font-medium tabular-nums text-slate-600" aria-live="polite"></span>
    </div>
    <div data-list class="grid gap-3"></div>
    <label for="uploads" data-picker class="cursor-pointer rounded-xl border border-dashed border-blue-300 bg-blue-50/50 px-3 py-4 text-center text-blue-700 transition hover:bg-blue-50 focus-within:ring-2">
        <span class="inline-flex items-center gap-2 font-semibold">
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V3M6 9l6-6 6 6M4 15v5h16v-5"/></svg>
            <span data-prompt>Pilih lampiran</span>
        </span>
        <input class="sr-only" type="file" multiple id="uploads" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.ppt,.pptx,.xls,.xlsx">
        <input type="file" hidden multiple name="uploads[]" data-submit-files>
        <span class="mt-1 block text-xs font-normal text-slate-600">PDF, JPG, PNG, WebP, Word, Excel, PowerPoint · Maks. 10 MB per file</span>
    </label>
    <p data-warning role="alert" class="text-sm text-red-700 empty:hidden"></p>
    <p class="text-xs text-slate-600">Saat disimpan, Word otomatis diubah ke PDF. File asli tetap tersedia.</p>
    <template data-entry>
        <div class="attachment-row">
            <div data-thumb class="grid h-24 w-[4.5rem] place-items-center overflow-hidden rounded-md border border-slate-200 bg-white text-xs font-bold text-blue-700 shadow-sm"></div>
            <div class="min-w-0">
                <p data-name class="text-sm font-semibold leading-snug [overflow-wrap:anywhere]"></p>
                <p data-meta class="mt-1 text-xs text-slate-600"></p>
                <p data-state class="mt-1 text-xs font-medium"></p>
            </div>
            <div class="attachment-actions flex flex-wrap items-center gap-2">
                <button type="button" data-preview class="lesson-btn !px-3"><x-admin-icon name="paket" class="h-4 w-4"/> Pratinjau</button>
                <button type="button" data-remove class="min-h-11 px-2 font-medium text-red-600 transition hover:text-red-800">Hapus</button>
            </div>
        </div>
    </template>
    <template data-dialog>
        <x-pdf-dialog url="" :item="$item" file-id="" :admin="true"/>
    </template>
</section>
