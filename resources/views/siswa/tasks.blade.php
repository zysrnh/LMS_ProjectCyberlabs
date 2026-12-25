<x-siswa-dashboard :siswa="$siswa" :title="__('ui.tasks')" :exams-open="$examsOpen">
    <div class="lesson-space student-task-page space-y-6">
        <header>
            <h1 class="text-2xl font-bold">{{ __('ui.tasks') }}</h1>
            <p class="mt-1 text-slate-500">{{ __('ui.task_description') }}</p>
        </header>

        @if($tasks->isEmpty())
            <section class="lesson-card py-14 text-center text-slate-500">
                {{ __('ui.no_tasks') }}
            </section>
        @else
            <section class="student-task-grid">
                @foreach($tasks as $task)
                    @php($submission = $task->submissions->first())
                    @php($status = $submission?->score !== null ? 'Sudah dinilai' : ($submission ? 'Sudah dikumpulkan' : ($task->assignment_due_at?->isPast() ? 'Terlambat' : 'Belum dikumpulkan')))
                    @php($statusClass = $status === 'Sudah dinilai' ? 'bg-emerald-50 text-emerald-700' : ($status === 'Sudah dikumpulkan' ? 'bg-blue-50 text-blue-700' : ($status === 'Terlambat' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700')))
                    <a href="{{ route('student.materials.show', $task) }}" class="lesson-card student-task-card transition hover:-translate-y-0.5 hover:border-blue-200 hover:shadow-md motion-safe:active:scale-[.99]">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <p class="min-w-0 flex-1 break-words text-xs font-semibold uppercase tracking-wide text-blue-700">{{ $task->subject->nama }} · {{ $task->chapter }}</p>
                            <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClass }}">{{ __(match ($status) { 'Sudah dinilai' => 'ui.graded', 'Sudah dikumpulkan' => 'ui.submitted', 'Terlambat' => 'ui.late', default => 'ui.not_submitted' }) }}</span>
                        </div>
                        <h2 class="mt-3 break-words text-xl font-bold leading-snug text-navy-900">{{ $task->title }}</h2>
                        <p class="mt-3 line-clamp-3 text-sm leading-relaxed text-slate-600">{{ $task->assignment_instructions }}</p>
                        <p class="mt-auto border-t border-blue-100 pt-4 text-xs text-slate-500">
                            @if($task->assignment_due_at)
                                {{ __('ui.due') }} {{ $task->assignment_due_at->copy()->timezone('Asia/Jakarta')->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }} WIB
                            @else
                                {{ __('ui.no_due_date') }}
                            @endif
                            @if($submission?->score !== null)
                                <span class="float-right font-semibold text-emerald-700">{{ __('ui.score') }} {{ rtrim(rtrim(number_format((float) $submission->score, 2, ',', '.'), '0'), ',') }}</span>
                            @endif
                        </p>
                    </a>
                @endforeach
            </section>
        @endif
    </div>
</x-siswa-dashboard>
