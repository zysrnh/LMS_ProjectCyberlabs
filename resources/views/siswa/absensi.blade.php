<x-siswa-dashboard :siswa="$siswa" :title="__('ui.attendance')" :exams-open="$examsOpen">
    <div class="lesson-space student-attendance-page">
        <header class="student-attendance-heading">
            <h1 class="text-2xl font-bold">{{ __('ui.my_attendance') }}</h1>
            <p class="text-sm text-slate-600">{{ $siswa->kelas->paket->nama }} · {{ $siswa->kelas->nama }}</p>
        </header>

        <div class="student-attendance-grid">
            <section class="lesson-card student-attendance-card student-attendance-history">
                <h2>{{ __('ui.attendance_history') }}</h2>
                <div class="student-attendance-summary" aria-label="{{ __('ui.attendance_summary') }}">
                    @foreach(\App\Models\Attendance::STATUSES as $status => $label)
                        <div><span>{{ __(match ($status) { 'hadir' => 'ui.present', 'izin' => 'ui.excused', 'sakit' => 'ui.sick', default => 'ui.absent' }) }}</span><strong>{{ $statusTotals[$status] }}</strong></div>
                    @endforeach
                </div>
                @if($history->isNotEmpty())
                    <div class="student-attendance-table">
                        <div class="student-attendance-table-head" aria-hidden="true">
                            <span>{{ __('ui.date') }}</span><span>{{ __('ui.subject') }}</span><span>{{ __('ui.time') }}</span><span>{{ __('ui.status') }}</span>
                        </div>
                        @foreach($history as $entry)
                            <div class="student-attendance-table-row">
                                <span>{{ \Illuminate\Support\Carbon::parse($entry['date'])->locale(app()->getLocale())->translatedFormat('j M Y') }}</span>
                                <strong>{{ $entry['subject'] }}</strong>
                                <span>{{ $entry['time'] ? $entry['time'].' WIB' : '—' }}</span>
                                <span class="student-attendance-status is-{{ $entry['status'] }}">{{ __(match ($entry['status']) { 'hadir' => 'ui.present', 'izin' => 'ui.excused', 'sakit' => 'ui.sick', default => 'ui.absent' }) }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="student-attendance-pagination">{{ $history->links() }}</div>
                @else
                    <p class="student-attendance-empty">{{ __('ui.no_attendance') }}</p>
                @endif
            </section>

            <div class="student-attendance-side">
                <section class="lesson-card student-attendance-card">
                    <h2>{{ __('ui.meeting_schedule') }}</h2>
                    @forelse($upcoming as $meeting)
                        <div class="student-attendance-row">
                            <div class="min-w-0 flex-1">
                                <strong>{{ $meeting->subject->nama }}</strong>
                                <p class="text-sm text-slate-600">{{ $meeting->teacher->name }}</p>
                                <p class="text-sm text-slate-600">{{ $meeting->scheduled_on->locale(app()->getLocale())->translatedFormat('j M Y') }} · {{ substr($meeting->starts_at, 0, 5) }}–{{ substr($meeting->ends_at, 0, 5) }} WIB</p>
                                @if($meeting->meeting_notes)
                                    <p class="mt-0.5 break-words text-xs text-slate-500">{{ $meeting->meeting_notes }}</p>
                                @endif
                            </div>
                            @if($meeting->meeting_url)
                                <a href="{{ $meeting->meeting_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-9 shrink-0 items-center rounded-xl bg-[#1860C3] px-3 text-xs font-semibold text-white transition hover:bg-blue-800">{{ __('ui.join_meeting') }}</a>
                            @endif
                        </div>
                    @empty
                        <p class="student-attendance-empty">{{ __('ui.no_upcoming_meetings') }}</p>
                    @endforelse
                </section>

                <section class="lesson-card student-attendance-card">
                    <h2>{{ __('ui.meeting_attendance') }}</h2>
                    @forelse($sessionRecords as $record)
                        <div class="student-attendance-row">
                            <div>
                                <strong>{{ $record->session->subject->nama }}</strong>
                                <p class="text-sm text-slate-600">{{ $record->session->scheduled_on->locale(app()->getLocale())->translatedFormat('j M Y') }} · {{ substr($record->session->starts_at, 0, 5) }} WIB</p>
                            </div>
                            <span class="student-attendance-status is-{{ $record->status }}">{{ __(match ($record->status) { 'hadir' => 'ui.present', 'izin' => 'ui.excused', 'sakit' => 'ui.sick', default => 'ui.absent' }) }}</span>
                        </div>
                    @empty
                        <p class="student-attendance-empty">{{ __('ui.no_meeting_attendance') }}</p>
                    @endforelse
                    <div class="student-attendance-pagination">{{ $sessionRecords->links() }}</div>
                </section>
            </div>
        </div>
    </div>
</x-siswa-dashboard>
