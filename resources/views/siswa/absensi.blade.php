<x-siswa-dashboard :siswa="$siswa" title="Absensi" :exams-open="$examsOpen">
    <div class="lesson-space student-attendance-page">
        <header class="student-attendance-heading">
            <h1 class="text-2xl font-bold">Absensi saya</h1>
            <p class="text-sm text-slate-600">{{ $siswa->kelas->paket->nama }} · {{ $siswa->kelas->nama }}</p>
        </header>

        <div class="student-attendance-grid">
            <section class="lesson-card student-attendance-card student-attendance-history">
                <h2>Riwayat kehadiran</h2>
                <div class="student-attendance-summary" aria-label="Ringkasan kehadiran">
                    @foreach(\App\Models\Attendance::STATUSES as $status => $label)
                        <div><span>{{ $label }}</span><strong>{{ $statusTotals[$status] }}</strong></div>
                    @endforeach
                </div>
                @if($history->isNotEmpty())
                    <div class="student-attendance-table">
                        <div class="student-attendance-table-head" aria-hidden="true">
                            <span>Tanggal</span><span>Mapel</span><span>Jam</span><span>Status</span>
                        </div>
                        @foreach($history as $entry)
                            <div class="student-attendance-table-row">
                                <span>{{ \Illuminate\Support\Carbon::parse($entry['date'])->locale('id')->translatedFormat('j M Y') }}</span>
                                <strong>{{ $entry['subject'] }}</strong>
                                <span>{{ $entry['time'] ? $entry['time'].' WIB' : '—' }}</span>
                                <span class="student-attendance-status is-{{ $entry['status'] }}">{{ \App\Models\Attendance::STATUSES[$entry['status']] ?? $entry['status'] }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="student-attendance-pagination">{{ $history->links() }}</div>
                @else
                    <p class="student-attendance-empty">Belum ada absensi tercatat.</p>
                @endif
            </section>

            <div class="student-attendance-side">
                <section class="lesson-card student-attendance-card">
                    <h2>Jadwal pertemuan</h2>
                    @forelse($upcoming as $meeting)
                        <div class="student-attendance-row">
                            <div>
                                <strong>{{ $meeting->subject->nama }}</strong>
                                <p class="text-sm text-slate-600">{{ $meeting->teacher->name }}</p>
                                <p class="text-sm text-slate-600">{{ $meeting->scheduled_on->locale('id')->translatedFormat('j M Y') }} · {{ substr($meeting->starts_at, 0, 5) }} WIB</p>
                            </div>
                        </div>
                    @empty
                        <p class="student-attendance-empty">Belum ada jadwal pertemuan mendatang.</p>
                    @endforelse
                </section>

                <section class="lesson-card student-attendance-card">
                    <h2>Absensi pertemuan</h2>
                    @forelse($sessionRecords as $record)
                        <div class="student-attendance-row">
                            <div>
                                <strong>{{ $record->session->subject->nama }}</strong>
                                <p class="text-sm text-slate-600">{{ $record->session->scheduled_on->locale('id')->translatedFormat('j M Y') }} · {{ substr($record->session->starts_at, 0, 5) }} WIB</p>
                            </div>
                            <span class="student-attendance-status is-{{ $record->status }}">{{ \App\Models\Attendance::STATUSES[$record->status] ?? $record->status }}</span>
                        </div>
                    @empty
                        <p class="student-attendance-empty">Belum ada absensi pertemuan tercatat.</p>
                    @endforelse
                    <div class="student-attendance-pagination">{{ $sessionRecords->links() }}</div>
                </section>
            </div>
        </div>
    </div>
</x-siswa-dashboard>
