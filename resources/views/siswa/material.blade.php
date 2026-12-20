<x-siswa-dashboard :siswa="$siswa" title="Materi belajar" :exams-open="$examsOpen">
    <div class="lesson-space space-y-4 break-words">
        <a class="inline-flex items-center gap-2 font-semibold text-blue-700 transition hover:-translate-x-1" href="{{ route('student.materials') }}"><x-admin-icon name="next" class="rotate-180"/> Semua materi</a>
        <article class="lesson-card space-y-4">
            <div class="flex items-center gap-4">
                @if($item->cover)
                    <img class="w-20 shrink-0 rounded-lg shadow-md" alt="Sampul materi" src="{{ route('student.materials.file',[$item,'cover']) }}">
                @endif
                <div class="min-w-0">
                <p class="font-medium text-blue-700">{{ $item->subject->nama }} · {{ $item->chapter }} @if($item->subchapter) · {{ $item->subchapter }} @endif</p>
                <h1 class="mt-2 text-2xl font-bold">{{ $item->title }}</h1>
                </div>
            </div>
            @if($item->body !== null)<p class="max-w-3xl whitespace-pre-wrap text-base leading-7 text-slate-700">{{ $item->body }}</p>@endif
            @if($item->youtube_id)
                <iframe class="aspect-video w-full max-w-3xl rounded-2xl" title="{{ $item->title }}" src="https://www.youtube-nocookie.com/embed/{{ $item->youtube_id }}" allowfullscreen></iframe>
            @endif
            @foreach($item->files as $key => $file)
                @php($url = route('student.materials.file', [$item,$key]))
                @if($file['type'] === 'application/pdf')
                    <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-blue-100 bg-blue-50/60 p-4">
                        <span class="rounded-lg bg-white px-3 py-4 text-xs font-bold text-red-600 shadow-sm">PDF</span>
                        <div class="min-w-[9rem] flex-1">
                            <p class="font-semibold">{{ $file['name'] }}</p>
                            <p class="text-xs text-slate-600" data-position>{{ $progress->file_id === $key ? 'Terakhir di halaman '.$progress->page.' dari '.$progress->pages : 'Baca langsung di LMS' }}</p>
                        </div>
                        <button type="button" class="lesson-btn primary" data-open-reader><x-admin-icon name="paket"/> Baca PDF</button>
                        <dialog aria-label="Pembaca PDF" class="pdf-room" data-pdf="{{ $url }}" data-file="{{ $key }}" data-start="{{ $progress->file_id === $key ? $progress->page : 1 }}" data-save="{{ route('student.materials.page',$item) }}">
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
                                <div class="mx-auto mb-2 grid max-w-md grid-cols-4 gap-1 text-center text-xs font-semibold text-slate-400">
                                    @foreach([25,50,75,100] as $step)
                                        <span class="border-t-4 pt-1 transition-colors" data-step="{{ $step }}">{{ $step }}%</span>
                                    @endforeach
                                </div>
                                <div class="flex items-center justify-center gap-3">
                                    <button disabled data-prev aria-label="Halaman sebelumnya"><x-admin-icon name="next" class="rotate-180"/></button>
                                    <span>Halaman <input aria-label="Ke halaman" inputmode="numeric" class="w-14 rounded-lg border-blue-100 text-center text-sm" value="1"> / <output>…</output></span>
                                    <button disabled data-next aria-label="Halaman berikutnya"><x-admin-icon name="next"/></button>
                                </div>
                            </div>
                        </dialog>
                    </div>
                @elseif(str_starts_with($file['type'],'image/'))
                    <img src="{{ $url }}" alt="{{ $file['name'] }}" class="max-h-96 rounded-xl object-contain">
                @endif
                <a href="{{ $url }}" download class="block font-medium text-blue-700 hover:underline">↓ Unduh {{ $file['name'] }}</a>
            @endforeach
            <form action="{{ route('student.materials.complete',$item) }}" method="post" class="border-t border-blue-100 pt-4">
                @csrf
                @if($progress->completed_at)
                    <p class="flex items-center gap-2 font-semibold text-teal-700"><x-admin-icon name="checked"/> Materi selesai</p>
                @else
                    <button class="lesson-btn primary"><x-admin-icon name="checked"/> Tandai selesai</button>
                @endif
            </form>
        </article>
    </div>
</x-siswa-dashboard>
