@props(['url','file','item','position'=>null,'fileId','admin'=>false,'completed'=>false])
<div class="pdf-attachment flex flex-wrap items-center gap-3 rounded-2xl border border-blue-100 bg-blue-50/60 p-4">
    <span class="rounded-lg bg-white px-3 py-4 text-xs font-bold text-red-600 shadow-sm">PDF</span>
    <div class="pdf-attachment-name min-w-[9rem] flex-1">
        <p class="font-semibold">{{ $file['name'] }}</p>
        <p class="text-xs text-slate-600" data-position>{{ $position ? 'Terakhir di halaman '.$position->page.' dari '.$position->pages : 'Baca langsung di LMS' }}</p>
    </div>
    <button type="button" class="lesson-btn primary" data-open-reader><x-admin-icon name="paket"/> Baca PDF</button>
    <x-pdf-dialog :url="$url" :item="$item" :position="$position" :file-id="$fileId" :admin="$admin" :completed="$completed"/>
</div>
