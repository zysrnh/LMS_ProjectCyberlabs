<x-siswa-dashboard :siswa="$siswa" :title="__('ui.dashboard')" :exams-open="$examsOpen">
    <div class="space-y-4 text-navy-900">
        @if ($availableClasses->isNotEmpty())
            <form method="POST" action="{{ route('student.class.switch') }}" class="flex flex-wrap items-end gap-3 rounded-2xl border border-blue-100 bg-white p-4">
                @csrf
                <label class="grid flex-1 gap-1 text-sm font-semibold text-navy-900">
                    {{ __('ui.learning_class') }}
                    <select name="kelas_id" class="rounded-xl border-blue-100 bg-slate-50 px-3 py-2.5 text-sm">
                        @foreach ($availableClasses->groupBy('paket_id') as $classes)
                            <optgroup label="{{ $classes->first()->paket->nama }}">
                                @foreach ($classes as $class)
                                    <option value="{{ $class->id }}" @selected($siswa->kelas_id === $class->id)>{{ $class->paket->nama }} · {{ $class->nama }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </label>
                <button class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 motion-safe:active:scale-95">{{ __('ui.open_class') }}</button>
            </form>
        @endif
        <header class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 pb-1">
            <div class="min-w-0">
                <h1 class="break-words text-2xl font-bold tracking-tight sm:text-[27px]">{{ __('ui.hello', ['name' => ($profileSummary['nickname'] ?? null) ?: str($siswa->name)->before(' ')]) }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $siswa->kelas->paket->nama }} · {{ $siswa->kelas->nama }}</p>
            </div>
            @if (!empty($profileSummary['missing']))
                <a href="{{ route('student.profile') }}" class="group inline-flex min-h-10 items-center gap-1.5 text-[13px] font-medium text-[#1860C3] transition hover:text-blue-900">
                    {{ __('ui.complete_profile') }}
                    <span class="font-semibold tabular-nums">{{ $profileSummary['filled'] }}/{{ $profileSummary['total'] }}</span>
                    <x-admin-icon name="next" class="h-4 w-4 transition motion-safe:group-hover:translate-x-0.5"/>
                </a>
            @endif
        </header>

        <x-pwa-install/>

        @foreach ($ongoing as $attempt)
            <a href="{{ route('ujian.kerjakan', $attempt) }}" class="flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm font-semibold text-amber-900 transition hover:bg-amber-100">
                <x-admin-icon name="clock"/> Lanjutkan ujian {{ $attempt->ujian->mataPelajaran->nama }}
                @if ($attempt->ends_at) · sampai {{ $attempt->ends_at->timezone('Asia/Jakarta')->format('H.i') }} WIB @endif
                <x-admin-icon name="next" class="ml-auto"/>
            </a>
        @endforeach

        @if (isset($pointSummary))
            <a href="{{ route('student.leaderboard') }}" class="group flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-blue-100 bg-white p-4 transition duration-150 hover:border-blue-300 motion-safe:hover:-translate-y-0.5">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('ui.learning_points') }}</p>
                    <div class="mt-1 flex flex-wrap items-baseline gap-x-4 gap-y-1">
                        <span class="text-2xl font-bold tabular-nums text-navy-900">{{ number_format($pointSummary['total_points']) }} <span class="text-sm font-semibold text-slate-500">{{ __('ui.points') }}</span></span>
                        @if ($pointSummary['rank'])
                            <span class="text-sm font-semibold text-[#1860C3]">{{ __('ui.class_rank') }} #{{ $pointSummary['rank'] }} / {{ $pointSummary['total_students'] }}</span>
                        @endif
                        @if (($pointSummary['current_streak'] ?? 0) > 0)
                            <span class="inline-flex items-center gap-1 rounded-lg bg-[#FEF1E8] px-2 py-0.5 text-xs font-bold tabular-nums text-[#C66A0A]">
                                <x-admin-icon name="flame" class="h-3.5 w-3.5"/>
                                {{ $pointSummary['current_streak'] }} {{ __('ui.days') }}
                            </span>
                        @endif
                    </div>
                </div>
                <span class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#1860C3] group-hover:text-blue-900">
                    {{ __('ui.view_leaderboard') }}
                    <x-admin-icon name="next" class="h-4 w-4 transition motion-safe:group-hover:translate-x-0.5"/>
                </span>
            </a>
        @endif

        @if (isset($upcomingMeetings) && $upcomingMeetings->isNotEmpty())
            <section class="rounded-2xl border border-[#E0EBF7] bg-white p-4 sm:p-5">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-navy-900">{{ __('ui.meeting_schedule') }}</h2>
                    <a href="{{ route('student.attendance') }}" class="text-xs font-semibold text-[#1860C3] hover:text-blue-900">{{ __('ui.view_all') }}</a>
                </div>
                <div class="space-y-2.5">
                    @foreach ($upcomingMeetings as $meeting)
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#E5ECF6] bg-[#F7FAFF] px-3.5 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-navy-900">{{ $meeting->subject->nama }}</p>
                                <p class="text-xs text-slate-600">
                                    {{ $meeting->scheduled_on->locale(app()->getLocale())->translatedFormat('d M Y') }} · {{ substr($meeting->starts_at, 0, 5) }}–{{ substr($meeting->ends_at, 0, 5) }} WIB · {{ $meeting->teacher->name }}
                                </p>
                                @if ($meeting->meeting_notes)
                                    <p class="mt-0.5 break-words text-xs text-slate-500">{{ $meeting->meeting_notes }}</p>
                                @endif
                            </div>
                            @if ($meeting->meeting_url)
                                <a
                                    href="{{ $meeting->meeting_url }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-xl bg-[#1860C3] px-3.5 text-xs font-semibold text-white transition duration-150 hover:bg-blue-800 motion-safe:active:scale-95"
                                >
                                    {{ __('ui.join_meeting') }}
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="grid gap-4 md:grid-cols-3">
            @php
                $done = $lessons->filter(fn ($row) => $row->progress->first()?->completed_at)->count();
            @endphp
            <a href="{{ route('student.materials') }}" class="flex items-center gap-4 rounded-2xl border border-[#E0EBF7] bg-white p-5 transition hover:border-blue-300 motion-safe:hover:-translate-y-0.5">
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-blue-50 text-blue-700"><x-admin-icon name="paket" class="h-6 w-6"/></span>
                <span><strong class="block">{{ __('ui.learning_materials') }}</strong><span class="text-[13px] text-slate-600">{{ $lessons->count() ? $done.' / '.$lessons->count().' '.strtolower(__('ui.completed')).' · '.floor(100*$done/$lessons->count()).'%' : __('ui.open_class_materials') }}</span></span>
                <x-admin-icon name="next" class="ml-auto text-blue-500"/>
            </a>
            <a @if ($examsOpen) href="{{ route('ujian.mapel') }}" @else role="link" aria-disabled="true" @endif
               class="flex items-center gap-4 rounded-2xl border border-[#E0EBF7] bg-white p-5 transition {{ $examsOpen ? 'hover:border-blue-300 motion-safe:hover:-translate-y-0.5' : 'cursor-not-allowed' }}">
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl {{ $examsOpen ? 'bg-violet-50 text-violet-600' : 'bg-amber-50 text-amber-700' }}">
                    <x-admin-icon :name="$examsOpen ? 'ujian' : 'lock'" class="h-6 w-6"/>
                </span>
                <span><strong class="block">{{ __('ui.student_exams_dashboard') }}</strong>
                    <span class="text-[13px] text-slate-600">{{ $examsOpen ? __('ui.view_class_exams') : __('ui.access_closed') }}</span>
                </span>
                @if ($examsOpen)<x-admin-icon name="next" class="ml-auto text-blue-500"/>@endif
            </a>
            <a href="{{ route('ujian.nilai') }}" class="flex items-center gap-4 rounded-2xl border border-[#E0EBF7] bg-white p-5 transition hover:border-teal-300 motion-safe:hover:-translate-y-0.5">
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-teal-50 text-teal-700"><x-admin-icon name="hasil" class="h-6 w-6"/></span>
                <span><strong class="block">{{ __('ui.my_grades') }}</strong><span class="text-[13px] text-slate-600">{{ $published ? __('ui.grades_published', ['count' => $published]) : __('ui.grade_unpublished') }}</span></span>
                <x-admin-icon name="next" class="ml-auto text-teal-600"/>
            </a>
        </div>
        @if($lessons->isNotEmpty())
            <section class="rounded-2xl border border-blue-100 bg-white p-5 sm:p-6">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-semibold">{{ __('ui.class_materials') }}</h2>
                        <p class="text-sm text-slate-500">{{ $siswa->kelas->paket->nama }} · {{ $siswa->kelas->nama }}</p>
                    </div>
                    <a href="{{ route('student.materials') }}" class="inline-flex min-h-10 items-center gap-1 text-sm font-semibold text-blue-700 transition hover:text-blue-900">
                        {{ __('ui.all_materials') }} <x-admin-icon name="next" class="h-4 w-4"/>
                    </a>
                </div>
                <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                    @php
                        $previewLessons = $lessons->sortByDesc(fn ($lesson) => $lesson->progress->first()?->last_opened_at?->timestamp ?? 0)->take(3);
                    @endphp
                    @foreach ($previewLessons as $lesson)
                        @php($progress = $lesson->progress->first())
                        <a href="{{ route('student.materials.show', $lesson) }}" class="group flex min-w-0 items-center gap-3 rounded-xl border border-blue-100 bg-slate-50 p-3 transition duration-200 hover:border-blue-300 hover:bg-blue-50 motion-safe:active:scale-[.99]">
                            <x-material-cover :row="$lesson" :compact="true"/>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs text-slate-500">{{ $lesson->subject->nama }} · {{ $lesson->chapter }}</p>
                                <strong class="mt-1 block break-words text-sm">{{ $lesson->title }}</strong>
                                <p class="mt-1 text-xs text-blue-700">{{ $progress?->completed_at ? __('ui.completed') : ($progress ? __('ui.continue_learning') : __('ui.start_learning')) }}</p>
                                @if($progress?->page && $progress->pages)
                                    <p class="text-xs text-slate-600">Terakhir di halaman {{ $progress->page }} dari {{ $progress->pages }} · {{ floor(100*$progress->visits_count/$progress->pages) }}% halaman dibuka</p>
                                @endif
                            </div>
                            <x-admin-icon name="next" class="h-4 w-4 shrink-0 text-blue-500 transition motion-safe:group-hover:translate-x-0.5"/>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
        <section class="rounded-2xl border border-[#E0EBF7] bg-white p-5 sm:p-6">
            <h2 class="mb-3 text-lg font-semibold">Riwayat ujian</h2>
            @forelse ($recent as $attempt)
                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 py-3 text-sm">
                    <div><p class="font-semibold">{{ $attempt->ujian->mataPelajaran->nama }}</p>
                        <p class="mt-1 text-xs text-slate-500">Dikumpulkan {{ $attempt->submitted_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H.i') }} WIB</p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold {{ $attempt->is_published ? 'bg-teal-50 text-teal-700' : 'bg-amber-50 text-amber-800' }}">
                        <x-admin-icon :name="$attempt->is_published ? 'checked' : 'clock'" class="h-4 w-4"/>
                        {{ $attempt->is_published ? 'Nilai terbit' : 'Menunggu nilai' }}
                    </span>
                </div>
            @empty
                <div class="flex flex-col items-center gap-2 py-5 text-center text-sm text-slate-500">
                    <x-admin-icon name="ujian" class="h-8 w-8 text-blue-400"/>
                    Riwayat ujianmu akan muncul di sini setelah kamu mengumpulkan jawaban.
                </div>
            @endforelse
        </section>
    </div>
</x-siswa-dashboard>
