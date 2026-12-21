<x-siswa-dashboard :siswa="$siswa" title="Tugas" :exams-open="$examsOpen">
    <div class="lesson-space space-y-6">
        <header>
            <h1 class="text-2xl font-bold">Tugas</h1>
            <p class="mt-1 text-slate-500">Lihat instruksi, kumpulkan jawaban, dan cek nilai tugasmu.</p>
        </header>

        @if($tasks->isEmpty())
            <section class="lesson-card py-14 text-center text-slate-500">
                Belum ada tugas untuk kelasmu.
            </section>
        @else
            <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach($tasks as $task)
                    @php($submission = $task->submissions->first())
                    @php($status = $submission?->score !== null ? 'Sudah dinilai' : ($submission ? 'Sudah dikumpulkan' : ($task->assignment_due_at?->isPast() ? 'Terlambat' : 'Belum dikumpulkan')))
                    @php($statusClass = $status === 'Sudah dinilai' ? 'bg-emerald-50 text-emerald-700' : ($status === 'Sudah dikumpulkan' ? 'bg-blue-50 text-blue-700' : ($status === 'Terlambat' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700')))
                    <a href="{{ route('student.materials.show', $task) }}" class="lesson-card block transition hover:-translate-y-0.5 hover:border-blue-200 hover:shadow-md motion-safe:active:scale-[.99]">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">{{ $task->subject->nama }} · {{ $task->chapter }}</p>
                                <h2 class="mt-2 truncate text-lg font-bold text-navy-900">{{ $task->title }}</h2>
                            </div>
                            <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClass }}">{{ $status }}</span>
                        </div>
                        <p class="mt-3 line-clamp-2 text-sm text-slate-600">{{ $task->assignment_instructions }}</p>
                        <p class="mt-4 border-t border-blue-100 pt-3 text-xs text-slate-500">
                            @if($task->assignment_due_at)
                                Batas {{ $task->assignment_due_at->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                            @else
                                Tidak ada batas waktu
                            @endif
                            @if($submission?->score !== null)
                                <span class="float-right font-semibold text-emerald-700">Nilai {{ rtrim(rtrim(number_format((float) $submission->score, 2, ',', '.'), '0'), ',') }}</span>
                            @endif
                        </p>
                    </a>
                @endforeach
            </section>
        @endif
    </div>
</x-siswa-dashboard>
