<x-admin-layout>
    <x-slot:title>Absensi</x-slot:title>
    <div class="overview attendance-page">
        <header class="attendance-header">
            <div>
                <h1 class="text-2xl font-bold">Absensi</h1>
                <p class="mt-1 text-sm text-slate-600">Kehadiran harian guru dan siswa.</p>
            </div>
            <a class="academic-control" href="{{ route('admin.jadwal.index', ['bulan' => substr($date, 0, 7), 'tanggal' => $date]) }}">
                <x-admin-icon name="calendar" class="h-4 w-4"/> Jadwal & Kalender
            </a>
        </header>
        <div class="material-tabs" aria-label="Jenis absensi">
            @foreach(['siswa' => 'Siswa', 'guru' => 'Guru'] as $value => $label)
                <a class="staff-choice {{ $tab === $value ? 'is-active' : '' }}" href="{{ route('admin.absensi.index', ['tab' => $value, 'tanggal' => $date]) }}" @if($tab === $value) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </div>
        <form class="admin-card attendance-recap-form" method="get" action="{{ route('admin.absensi.recap') }}">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div>
                <label for="rekap-mulai">Mulai</label>
                <x-admin-calendar name="mulai" label="Tanggal mulai rekap" :value="$date" :max="$today" :marked-dates="[]"/>
            </div>
            <div>
                <label for="rekap-sampai">Sampai</label>
                <x-admin-calendar name="sampai" label="Tanggal akhir rekap" :value="$date" :max="$today" :marked-dates="[]"/>
            </div>
            @if($tab === 'siswa')
                <div>
                    <label for="rekap-kelas">Kelas</label>
                    <select id="rekap-kelas" name="kelas_id">
                        <option value="">Semua kelas</option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}" @selected((int) $classId === (int) $class->id)>{{ $class->paket->nama }} · {{ $class->nama }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <button class="staff-save" type="submit">Unduh rekap XLSX</button>
        </form>
        @if($errors->any())
            <p role="alert" class="rounded-xl bg-red-50 p-4 text-sm text-red-700">{{ $errors->first() }}</p>
        @endif
        @if(auth()->user()->isGuru() && $tab === 'guru')
            <section class="admin-card attendance-check-card">
                <div>
                    <h2>Absensi saya hari ini</h2>
                    <p class="text-sm text-slate-600">{{ $today }} · {{ $own ? (\App\Models\Attendance::STATUSES[$own->status] ?? $own->status) : 'Belum dicatat' }}</p>
                    @if($own?->checked_in_at)
                        <p class="text-sm text-slate-600">Masuk {{ $own->checked_in_at->timezone('Asia/Jakarta')->format('H:i') }} WIB
                            @if($own->checked_out_at) · Pulang {{ $own->checked_out_at->timezone('Asia/Jakarta')->format('H:i') }} WIB @endif
                        </p>
                    @endif
                </div>
                <form method="post" action="{{ route('admin.absensi.check') }}">
                    @csrf
                    @if(!$own?->checked_in_at)
                        <button class="staff-save" name="action" value="in">Catat masuk</button>
                    @elseif(!$own->checked_out_at)
                        <button class="staff-save" name="action" value="out">Catat pulang</button>
                    @else
                        <button class="staff-save" disabled>Sudah pulang</button>
                    @endif
                </form>
            </section>
            <section class="admin-card attendance-meetings">
                <h2>Pertemuan hari ini</h2>
                @forelse($todayMeetings as $meeting)
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-blue-100 pt-3">
                        <div>
                            <p class="font-semibold">{{ $meeting->subject->nama }}</p>
                            <p class="text-sm text-slate-600">{{ $meeting->kelas->paket->nama }} · {{ $meeting->kelas->nama }} · {{ substr($meeting->starts_at, 0, 5) }}–{{ substr($meeting->ends_at, 0, 5) }} WIB</p>
                            <p class="text-sm text-slate-600">{{ $meeting->records_count ? 'Absensi sudah dicatat' : 'Belum dicatat' }}</p>
                        </div>
                        <a class="staff-save" href="{{ route('admin.absensi.index', ['tab' => 'siswa', 'tanggal' => $today, 'kelas_id' => $meeting->kelas_id, 'sesi_id' => $meeting->id, 'mulai' => $meeting->records_count ? null : 1]) }}">
                            {{ $meeting->records_count ? 'Lihat absensi' : 'Mulai absensi' }}
                        </a>
                    </div>
                @empty
                    <p class="text-sm text-slate-600">Belum ada pertemuan yang dijadwalkan untukmu hari ini.</p>
                @endforelse
            </section>
        @endif
        <div class="attendance-workspace">
        <div class="admin-card attendance-filter-card">
        <form method="get" action="{{ route('admin.absensi.index') }}" class="attendance-filters" @date-selected="$el.requestSubmit()">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="grid gap-1 text-sm font-semibold">
                <span>Tanggal</span>
                <x-admin-calendar name="tanggal" label="Tanggal absensi" :value="$date" max="9999-12-31" :marked-dates="$markedDates"/>
            </div>
            @if($tab === 'siswa')
                <div class="attendance-class-field">Kelas
                    @php
                        $classOptions = $classes->map(fn ($class) => ['value' => (string) $class->id, 'label' => $class->paket->nama.' · '.$class->nama])->all();
                        if ($classOptions === []) {
                            $classOptions = [['value' => '', 'label' => 'Belum ada kelas']];
                        }
                    @endphp
                    <x-attendance-select name="kelas_id" label="Pilih kelas" :options="$classOptions" :value="$classId ?? ''" :submit="true"/>
                </div>
            @endif
            <noscript><button class="staff-save">Tampilkan</button></noscript>
        </form>
        @if($tab === 'siswa' && $classId)
            <section class="attendance-sessions">
                <div class="attendance-session-heading">
                    <div>
                        <h2>Sesi pada tanggal ini</h2>
                    </div>
                    @if(auth()->user()->isAdmin())
                        <a class="academic-control" href="{{ route('admin.jadwal.index', ['bulan' => substr($date, 0, 7), 'tanggal' => $date]) }}">Atur jadwal</a>
                    @endif
                </div>
                <div class="attendance-session-options">
                    <a class="academic-control {{ !$session ? 'is-current' : '' }}"
                       href="{{ route('admin.absensi.index', ['tab' => 'siswa', 'tanggal' => $date, 'kelas_id' => $classId]) }}">Harian</a>
                    @foreach($sessions as $item)
                        <a class="academic-control {{ $session?->id === $item->id ? 'is-current' : '' }}"
                           href="{{ route('admin.absensi.index', ['tab' => 'siswa', 'tanggal' => $date, 'kelas_id' => $classId, 'sesi_id' => $item->id]) }}">
                            {{ substr($item->starts_at, 0, 5) }} · {{ $item->subject->nama }}
                        </a>
                    @endforeach
                </div>
                @if($sessions->isEmpty())
                    <p class="mt-2 text-sm text-slate-600">Belum ada sesi terjadwal untuk kelas dan tanggal ini.</p>
                @endif
            </section>
        @endif
        </div>
        <section class="admin-card attendance-roster" x-data="{ editingAttendance: {{ $errors->any() || ($session && request()->boolean('mulai')) ? 'true' : 'false' }} }">
            <div class="attendance-roster-heading">
                <h2>{{ $session ? 'Absensi sesi · '.$session->subject->nama : ($tab === 'siswa' ? 'Daftar siswa' : 'Daftar guru') }}</h2>
                <span class="attendance-count">{{ $records->count() }} dari {{ $people->count() }} tercatat</span>
            </div>
            <div class="attendance-summary">
                <div class="attendance-percentage">
                    <span>Kehadiran</span>
                    <strong>{{ $attendancePercentage }}%</strong>
                </div>
                <div class="attendance-progress" role="progressbar" aria-label="Persentase kehadiran" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $attendancePercentage }}">
                    <span style="width: {{ $attendancePercentage }}%"></span>
                </div>
                <div class="attendance-status-totals">
                    @foreach(\App\Models\Attendance::STATUSES as $status => $label)
                        <div class="attendance-status-total is-{{ $status }}">
                            <span>{{ $label }}</span>
                            <strong>{{ $statusTotals[$status] }}</strong>
                        </div>
                    @endforeach
                </div>
            </div>
            @php
                $canEdit = $date <= $today && !auth()->user()->isPengawas()
                    && ($date === $today || auth()->user()->isAdmin())
                    && ($tab === 'siswa' || auth()->user()->isAdmin())
                    && ($session || $hasDailySchedule);
            @endphp
            @if($tab === 'siswa' && !$session && !$hasDailySchedule)
                <p class="mb-4 text-sm text-slate-600">Absensi Harian tersedia setelah ada jadwal pertemuan pada tanggal ini.</p>
            @endif
            @if($session && $canEdit)
                <button type="button" class="staff-save" x-show="!editingAttendance" @click="editingAttendance = true">
                    {{ $records->isEmpty() ? 'Mulai absensi' : 'Ubah absensi' }}
                </button>
                @if($records->isEmpty())
                    <p class="mt-2 text-sm text-slate-600" x-show="!editingAttendance">Semua siswa akan dipilih Hadir sebagai draft. Ubah status yang diperlukan sebelum menyimpan.</p>
                @endif
            @endif
            <form class="attendance-roster-form" method="post" action="{{ $session ? route('admin.absensi.sessions.store', $session) : route('admin.absensi.store') }}"
                  @if($session && $canEdit) x-show="editingAttendance" x-cloak @endif>
                @csrf
                <input type="hidden" name="tab" value="{{ $tab }}">
                <input type="hidden" name="tanggal" value="{{ $date }}">
                @if($tab === 'siswa' && $classId)
                    <input type="hidden" name="kelas_id" value="{{ $classId }}">
                @endif
                @forelse($people as $person)
                    @php
                        $record = $records->get($person->id);
                    @endphp
                    <div class="attendance-row">
                        <div class="attendance-person">
                            <span class="attendance-avatar" aria-hidden="true">
                                @if($tab === 'siswa' && filled($person->registration?->profile['photo_path'] ?? null))
                                    <img src="{{ route('admin.siswa.photo', $person->id) }}" alt="" loading="lazy">
                                @else
                                    {{ mb_strtoupper(mb_substr($person->name, 0, 1)) }}
                                @endif
                            </span>
                            <div class="min-w-0">
                            <p class="font-semibold">{{ $person->name }}</p>
                            @if($record?->checked_in_at)
                                <p class="text-xs text-slate-600">Masuk {{ $record->checked_in_at->timezone('Asia/Jakarta')->format('H:i') }} WIB
                                    @if($record->checked_out_at) · Pulang {{ $record->checked_out_at->timezone('Asia/Jakarta')->format('H:i') }} WIB @endif
                                </p>
                            @endif
                            </div>
                        </div>
                        @if($canEdit)
                            @php
                                $statusOptions = [['value' => '', 'label' => 'Belum dicatat']];
                                foreach (\App\Models\Attendance::STATUSES as $value => $label) {
                                    $statusOptions[] = compact('value', 'label');
                                }
                            @endphp
                            <x-attendance-select name="records[{{ $person->id }}]" label="Status {{ $person->name }}"
                                :options="$statusOptions" :value="old('records.'.$person->id, $record?->status ?? ($session && $records->isEmpty() ? 'hadir' : ''))" :status-colors="true"/>
                        @else
                            <span class="attendance-readonly-status {{ $record ? 'is-'.$record->status : '' }}">{{ $record ? (\App\Models\Attendance::STATUSES[$record->status] ?? $record->status) : 'Belum dicatat' }}</span>
                        @endif
                    </div>
                @empty
                    <p class="py-4 text-sm text-slate-600">Belum ada data untuk ditampilkan.</p>
                @endforelse
                @if($canEdit && $people->isNotEmpty())
                    <div class="attendance-actions">
                        @if($session)<button type="button" class="academic-control" @click="editingAttendance = false">Batal</button>@endif
                        <button class="staff-save">Simpan absensi</button>
                    </div>
                @endif
            </form>
        </section>
        </div>
    </div>
</x-admin-layout>
