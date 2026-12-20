<x-siswa-dashboard :siswa="$siswa" title="Materi belajar" :exams-open="$examsOpen">
    <div class="lesson-space space-y-6">
        <header>
            <h1 class="text-2xl font-bold">Materi belajar</h1>
            <p class="mt-1 text-slate-500">{{ $siswa->kelas->paket->nama }} · {{ $siswa->kelas->nama }} · {{ $lessons->filter(fn ($lesson) => $lesson->progress->first()?->completed_at)->count() }} dari {{ $lessons->count() }} materi selesai</p>
        </header>
        @forelse($lessons->groupBy('mata_pelajaran_id') as $group)
            <section class="break-words">
                <h2 class="mb-3 flex items-center gap-2 text-lg font-bold"><x-admin-icon name="paket" class="text-blue-600"/>{{ $group->first()->subject->nama }}</h2>
                <div class="grid gap-4 xl:grid-cols-2">
                    @foreach($group as $row)
                        @php
                            $progress = $row->progress->first();
                            $percent = $progress?->pages ? floor(100*$progress->visits_count/$progress->pages) : null;
                        @endphp
                        <a href="{{ route('student.materials.show',$row) }}" class="book-card group">
                            @if($row->cover)
                                <img src="{{ route('student.materials.file',[$row,'cover']) }}" class="book-art object-cover" loading="lazy" alt="">
                            @else
                                <div aria-hidden="true" class="book-art book-auto" style="--book: {{ ['#185fc3','#0b827e','#6851ba'][($loop->index)%3] }}">
                                    <span class="line-clamp-3">{{ $row->subject->nama }}</span>
                                    <svg viewBox="0 0 120 86" fill="none" stroke="white" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="60" cy="48" r="33" fill="#fff" opacity=".13"/>
                                        <path d="M25 32Q41 25 60 37Q79 25 95 32V68Q78 61 60 73Q42 61 25 68Z" fill="white" stroke-width="2"/>
                                        <path d="M60 37V73M34 41L49 43M34 49L49 51M71 43L86 41M71 51L86 49" stroke="var(--book)" stroke-width="2.5"/>
                                        <path d="M60 6V22M40 11L46 21M80 11L74 21" stroke="#ffd087" stroke-width="4"/>
                                    </svg>
                                </div>
                            @endif
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-semibold text-blue-700">{{ $row->chapter }} @if($row->subchapter) · {{ $row->subchapter }} @endif</p>
                                <h3 class="mt-1 text-base font-bold sm:text-lg">{{ $row->title }}</h3>
                                @if($percent !== null)
                                    <div class="mt-3 flex flex-wrap justify-between gap-1 text-xs text-slate-600"><span>{{ $progress->visits_count }}/{{ $progress->pages }} halaman dibuka</span><strong class="text-blue-700">{{ $percent }}%</strong></div>
                                    <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-blue-50"><div class="h-full rounded-full bg-blue-600" style="width: {{ $percent }}%"></div></div>
                                @else
                                    <p class="mt-2 text-xs text-slate-500">{{ $progress?->status() ?? 'Belum dibuka' }}</p>
                                @endif
                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    <span class="inline-flex min-h-10 items-center gap-1 rounded-xl bg-blue-50 px-3 text-xs font-semibold text-blue-700 transition group-hover:bg-blue-700 group-hover:text-white">
                                        {{ $progress?->completed_at ? 'Baca lagi' : ($progress?->page ? 'Lanjut halaman '.$progress->page : ($progress ? 'Lanjut belajar' : 'Mulai belajar')) }}
                                        <x-admin-icon name="next" class="h-4 w-4 transition motion-safe:group-hover:translate-x-0.5"/>
                                    </span>
                                    @if($progress?->completed_at && $percent !== null)<span class="text-xs font-medium text-teal-700">✓ Selesai</span>@endif
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @empty
            <p class="lesson-card">Belum ada materi yang diterbitkan untuk kelasmu.</p>
        @endforelse
    </div>
</x-siswa-dashboard>
