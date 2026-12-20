@props(['url','item','position'=>null,'fileId','admin'=>false,'completed'=>false])
<dialog aria-label="Pembaca PDF" class="pdf-room" data-pdf="{{ $url }}" data-file="{{ $fileId }}" data-start="{{ $position?->page ?? 1 }}" data-save="{{ $admin ? '' : route('student.materials.page',$item) }}">
    <div class="pdf-head">
        <button type="button" data-close aria-label="Tutup pembaca"><x-admin-icon name="next" class="rotate-180"/></button>
        <div class="min-w-0 flex-1">
            <strong class="block truncate">{{ $item->title }}</strong>
            <p class="text-xs text-slate-600" data-notice role="status">Memuat PDF…</p>
        </div>
        <button type="button" data-less aria-label="Perkecil">−</button>
        <button type="button" data-fit aria-label="Sesuaikan lebar" class="!text-sm">100%</button>
        <button type="button" data-more aria-label="Perbesar">+</button>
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
            <button type="button" disabled data-prev aria-label="Halaman sebelumnya"><x-admin-icon name="next" class="rotate-180"/></button>
            <span>Halaman <input aria-label="Ke halaman" inputmode="numeric" class="w-14 rounded-lg border-blue-100 text-center text-sm" value="1"> / <output>…</output></span>
            <button type="button" disabled data-next aria-label="Halaman berikutnya"><x-admin-icon name="next"/></button>
        </div>
        @unless($admin)
            <div hidden data-finish class="mx-auto mt-2 max-w-xs text-center">
                @if($item->quiz && $completed && ($item->quiz_access !== 'teacher' || $item->quiz_released_at))
                    <a href="#kuis" class="lesson-btn primary" onclick="this.closest('dialog').close()">Kerjakan kuis</a>
                @endif
                @if($completed)
                    <p class="text-sm font-semibold text-teal-700">✓ Materi selesai</p>
                @else
                    <form method="post" action="{{ route('student.materials.complete', $item) }}">
                        @csrf
                        <button type="submit" class="lesson-btn primary w-full !flex !text-sm !text-white">
                            <x-admin-icon name="checked"/> Selesaikan materi
                        </button>
                    </form>
                @endif
            </div>
        @endunless
    </div>
</dialog>
