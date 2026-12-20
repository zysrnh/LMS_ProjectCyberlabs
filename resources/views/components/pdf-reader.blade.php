@props(['url','file','item','position'=>null,'fileId','admin'=>false])
<div class="flex flex-wrap items-center gap-3 rounded-2xl border border-blue-100 bg-blue-50/60 p-4">
    <span class="rounded-lg bg-white px-3 py-4 text-xs font-bold text-red-600 shadow-sm">PDF</span>
    <div class="min-w-[9rem] flex-1">
        <p class="font-semibold">{{ $file['name'] }}</p>
        <p class="text-xs text-slate-600" data-position>{{ $position ? 'Terakhir di halaman '.$position->page.' dari '.$position->pages : 'Baca langsung di LMS' }}</p>
    </div>
    <button type="button" class="lesson-btn primary" data-open-reader><x-admin-icon name="paket"/> Baca PDF</button>
    <dialog aria-label="Pembaca PDF" class="pdf-room" data-pdf="{{ $url }}" data-file="{{ $fileId }}" data-start="{{ $position?->page ?? 1 }}" data-save="{{ $admin ? '' : route('student.materials.page',$item) }}">
        <div class="pdf-head">
            <button data-close aria-label="Tutup pembaca"><x-admin-icon name="next" class="rotate-180"/></button>
            <div class="min-w-0 flex-1">
                <strong class="block truncate">{{ $item->title }}</strong>
                <p class="text-xs text-slate-600" data-notice role="status">Memuat PDF…</p>
            </div>
            <button data-less aria-label="Perkecil">−</button>
            <button data-fit aria-label="Sesuaikan lebar" class="!text-sm">100%</button>
            <button data-more aria-label="Perbesar">+</button>
        </div>
        <div class="pdf-window" tabindex="0" aria-label="Isi halaman PDF">
            <canvas class="mx-auto bg-white shadow-md"></canvas>
        </div>
        <div class="pdf-foot">
            @unless($admin)
            <div class="mx-auto mb-2 grid max-w-md grid-cols-4 gap-1 text-center text-xs font-semibold text-slate-400">
                @foreach([25,50,75,100] as $step)
                    <span class="border-t-4 pt-1 transition-colors" data-step="{{ $step }}">{{ $step }}%</span>
                @endforeach
            </div>
            @endunless
            <div class="flex items-center justify-center gap-3">
                <button disabled data-prev aria-label="Halaman sebelumnya"><x-admin-icon name="next" class="rotate-180"/></button>
                <span>Halaman <input aria-label="Ke halaman" inputmode="numeric" class="w-14 rounded-lg border-blue-100 text-center text-sm" value="1"> / <output>…</output></span>
                <button disabled data-next aria-label="Halaman berikutnya"><x-admin-icon name="next"/></button>
            </div>
        </div>
    </dialog>
</div>
