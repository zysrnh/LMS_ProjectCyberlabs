<x-admin-layout>
    <x-slot:title>Pratinjau materi</x-slot:title>
    <div class="lesson-space space-y-5 break-words">
        <a class="inline-flex min-h-10 items-center gap-2 font-medium text-blue-700 transition hover:-translate-x-1" href="{{ route('admin.materi.index') }}"><x-admin-icon name="next" class="rotate-180"/> Semua materi</a>
        <article class="lesson-card">
            <header class="material-reading-header admin-material-header">
                <div class="reading-cover"><x-material-cover :row="$item" :admin="true"/></div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                        <span class="text-blue-700">{{ $item->kelas->paket->nama }} · {{ $item->kelas->nama }}</span>
                        @unless($item->published_at)<span class="text-amber-800">Draf</span>@endunless
                    </div>
                    <h1 class="my-1 text-lg font-bold leading-snug sm:text-2xl">{{ $item->title }}</h1>
                    <p class="text-sm text-slate-600">{{ $item->subject->nama }} · {{ $item->chapter }} @if($item->subchapter) · {{ $item->subchapter }} @endif</p>
                </div>
                @unless(auth()->user()->isPengawas())
                    <div class="flex w-full items-center gap-2 sm:w-auto" x-data>
                        <a class="lesson-btn primary flex-1" href="{{ route('admin.materi.edit',$item) }}">Edit materi</a>
                        <button class="lesson-btn !bg-red-50 !text-red-700" @click="$refs.remove.showModal()">Hapus</button>
                        <dialog x-ref="remove" class="m-auto w-[min(90vw,380px)] rounded-2xl p-6 shadow-xl backdrop:bg-slate-900/40">
                            <form action="{{ route('admin.materi.destroy',$item) }}" method="post">
                                @csrf @method('DELETE')
                                <h2 class="text-lg font-bold">Hapus materi?</h2>
                                <p class="my-4 text-slate-600">Semua lampiran dan progres siswa untuk materi ini juga akan dihapus.</p>
                                <div class="flex justify-end gap-3">
                                    <button type="button" class="lesson-btn" @click="$refs.remove.close()">Batal</button>
                                    <button class="lesson-btn !bg-red-600 !text-white">Ya, hapus</button>
                                </div>
                            </form>
                        </dialog>
                    </div>
                @endunless
            </header>
            @php($renderedBody = $item->renderedBody(false))
            @if($renderedBody !== '')
                <div class="csbi-article-content mt-5 max-w-4xl text-base leading-7 text-slate-700">{!! $renderedBody !!}</div>
            @endif
            @if($item->material_type === 'lkpd')
                <section class="mt-5 rounded-2xl border border-amber-100 bg-amber-50/50 p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-amber-800">Tugas</p>
                    <h2 class="mt-1 text-lg font-bold">Instruksi pengumpulan</h2>
                    <p class="mt-2 whitespace-pre-wrap text-sm leading-6 text-slate-700">{{ $item->assignment_instructions }}</p>
                    <p class="mt-3 text-sm text-slate-600">Nilai maksimal {{ $item->assignment_max_score ?? 100 }}@if($item->assignment_due_at) · Batas {{ $item->assignment_due_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB @endif</p>
                </section>
            @endif
            @if($item->youtube_id)
                <iframe class="mt-6 aspect-video w-full max-w-3xl rounded-2xl" title="{{ $item->title }}" src="https://www.youtube-nocookie.com/embed/{{ $item->youtube_id }}" allowfullscreen></iframe>
            @endif
            @if($item->files)
                <h2 class="mb-3 mt-6 border-t border-blue-100 pt-4 text-lg font-semibold">Lampiran</h2>
                <div class="grid gap-3 {{ count($item->files) > 1 ? 'sm:grid-cols-2' : '' }}">
                    @foreach($item->files as $id => $file)
                        @php($url = route('admin.materi.file', [$item,$id]))
                        @if($file['type'] === 'application/pdf')
                            <div class="min-w-0">
                                <x-pdf-reader :url="$url" :file="$file" :item="$item" :file-id="$id" :admin="true"/>
                                <a class="mt-1 inline-flex min-h-10 items-center text-sm font-medium text-blue-700 hover:underline" href="{{ $url }}" download>↓ Unduh PDF</a>
                                @isset($file['original'])
                                    <a class="ml-3 inline-flex min-h-10 items-center text-sm font-medium text-blue-700 hover:underline" href="{{ $url }}?original=1" download>↓ Unduh Word asli</a>
                                @endisset
                            </div>
                            @continue
                        @endif
                        <a href="{{ $url }}" class="flex min-w-0 items-center gap-3 rounded-xl bg-slate-50 p-3 font-medium transition hover:bg-blue-50" download>
                            @if(str_starts_with($file['type'],'image/'))
                                <img src="{{ $url }}" alt="" class="h-12 w-12 shrink-0 rounded-lg object-cover">
                            @else
                                <span class="rounded-lg bg-white px-2 py-3 text-xs font-bold text-blue-700 shadow-sm">{{ strtoupper(pathinfo($file['name'], PATHINFO_EXTENSION)) }}</span>
                            @endif
                            <span class="min-w-0 flex-1">{{ $file['name'] }}</span>
                            <svg width="20" height="20" class="shrink-0 text-blue-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-label="Unduh"><path d="M12 3v12m-5-5 5 5 5-5M4 16v4h16v-4"/></svg>
                        </a>
                    @endforeach
                </div>
            @endif
        </article>
        @if($item->material_type === 'lkpd' && !auth()->user()->isPengawas())
            <a class="lesson-btn primary self-start" href="{{ route('admin.materi.submissions', $item) }}">Lihat pengumpulan siswa</a>
        @endif
        @if($item->quiz)
            <section class="lesson-card quiz-access-panel">
                <div>
                    <p class="quiz-eyebrow">Kuis materi · {{ count($item->quiz) }} soal</p>
                    <h2 class="text-lg font-bold">{{ $item->quiz_access === 'teacher' ? ($item->quiz_released_at ? 'Kuis sudah dibuka' : 'Kuis menunggu guru') : 'Terbuka setelah materi selesai' }}</h2>
                    <p class="text-sm text-slate-600">{{ $item->quiz_access === 'teacher' ? 'Guru dapat membuka kuis untuk seluruh kelas kapan saja. Progres membaca tetap dicatat terpisah.' : 'Kuis otomatis tersedia setelah siswa selesai membaca. Guru juga dapat membukanya untuk seluruh kelas.' }}</p>
                </div>
                @if(!auth()->user()->isPengawas())
                    <form method="post" action="{{ route('admin.materi.quiz.release', $item) }}">
                        @csrf @method('PATCH')
                        <button name="action" value="{{ $item->quiz_access === 'teacher' && $item->quiz_released_at ? 'close' : 'open' }}" class="lesson-btn {{ $item->quiz_access === 'teacher' && $item->quiz_released_at ? '' : 'primary' }}">{{ $item->quiz_access === 'teacher' && $item->quiz_released_at ? 'Kunci kembali' : 'Buka kuis untuk kelas' }}</button>
                    </form>
                @endif
            </section>
        @endif
        @if($report)
            @include('admin.materi.progress', $report)
        @endif
    </div>
</x-admin-layout>
