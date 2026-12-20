<x-admin-layout>
    <x-slot:title>Absensi</x-slot:title>
    <div class="overview attendance-page space-y-4">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold">Absensi</h1>
                <p class="mt-1 text-sm text-slate-600">Kehadiran harian guru dan siswa.</p>
            </div>
            @if(auth()->user()->isAdmin())
                <div class="flex flex-wrap gap-2">
                    <a class="academic-control" href="{{ route('admin.jadwal.sessions.template') }}">
                        <x-admin-icon name="calendar" class="h-4 w-4"/> Template jadwal sesi XLSX
                    </a>
            @if(($tab === 'guru' || $classId) && $date <= $today)
                <a class="academic-control" href="{{ route('admin.absensi.template', ['tab' => $tab, 'tanggal' => $date, 'kelas_id' => $tab === 'siswa' ? $classId : null]) }}">
                    Template status harian XLSX
                </a>
            @endif
                </div>
            @endif
        </header>
        <div class="material-tabs" aria-label="Jenis absensi">
            @foreach(['siswa' => 'Siswa', 'guru' => 'Guru'] as $value => $label)
                <a class="staff-choice {{ $tab === $value ? 'is-active' : '' }}" href="{{ route('admin.absensi.index', ['tab' => $value, 'tanggal' => $date]) }}" @if($tab === $value) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </div>
        @if($errors->any())
            <p role="alert" class="rounded-xl bg-red-50 p-4 text-sm text-red-700">{{ $errors->first() }}</p>
        @endif
        @if(auth()->user()->isGuru() && $tab === 'guru')
            <section class="admin-card flex flex-wrap items-center justify-between gap-4">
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
        @endif
        <form method="get" action="{{ route('admin.absensi.index') }}" class="admin-card flex flex-wrap items-end gap-4" @date-selected="$el.requestSubmit()">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="grid gap-1 text-sm font-semibold">
                <span>Tanggal</span>
                <x-admin-calendar name="tanggal" label="Tanggal absensi" :value="$date" max="9999-12-31"/>
            </div>
            @if($tab === 'siswa')
                <label class="grid min-w-0 flex-1 gap-1 text-sm font-semibold">Kelas
                    @php
                        $classOptions = $classes->map(fn ($class) => ['value' => (string) $class->id, 'label' => $class->paket->nama.' · '.$class->nama])->all();
                        if ($classOptions === []) {
                            $classOptions = [['value' => '', 'label' => 'Belum ada kelas']];
                        }
                    @endphp
                    <x-attendance-select name="kelas_id" label="Pilih kelas" :options="$classOptions" :value="$classId ?? ''" :submit="true"/>
                </label>
            @endif
            <noscript><button class="staff-save">Tampilkan</button></noscript>
        </form>
        @if($tab === 'siswa' && $classId)
            <section class="admin-card">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2>Sesi pada tanggal ini</h2>
                        <p class="text-sm text-slate-600">{{ $date }}</p>
                    </div>
                    @if(auth()->user()->isAdmin())
                        <a class="academic-control" href="{{ route('admin.jadwal.index') }}#impor-sesi-absensi">Import jadwal sesi</a>
                    @endif
                </div>
                <div class="mt-3 flex flex-wrap gap-2">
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
        @if(auth()->user()->isAdmin() && !$session && $date <= $today && ($tab === 'guru' || $classId))
            <details class="admin-card attendance-import">
                <summary>
                    <span class="attendance-import-icon"><x-admin-icon name="ujian"/></span>
                    <span class="flex-1">Import status absensi XLSX</span>
                    <x-admin-icon name="down" class="attendance-import-chevron h-4 w-4"/>
                </summary>
                <p class="mt-3 text-sm text-slate-600">Gunakan template untuk jenis, tanggal, dan kelas yang sedang dipilih. Status yang sudah tercatat akan diperbarui.</p>
                <form method="POST" enctype="multipart/form-data" action="{{ route('admin.absensi.import') }}" class="attendance-import-form" x-data="{ filename: '' }">
                    @csrf
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <input type="hidden" name="tanggal" value="{{ $date }}">
                    @if($tab === 'siswa')<input type="hidden" name="kelas_id" value="{{ $classId }}">@endif
                    <label class="attendance-file-picker">
                        <input class="sr-only" type="file" name="file" accept=".xlsx" required
                               @change="filename = $el.files[0]?.name ?? ''">
                        <span class="attendance-file-button">Pilih file</span>
                        <span class="attendance-file-name" x-text="filename || 'Belum ada file dipilih'">Pilih file XLSX</span>
                    </label>
                    <button class="staff-save">Import absensi</button>
                </form>
            </details>
        @endif
        <section class="admin-card">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <h2>{{ $session ? 'Absensi sesi · '.$session->subject->nama : ($tab === 'siswa' ? 'Daftar siswa' : 'Daftar guru') }}</h2>
                <span class="text-sm text-slate-600">{{ $records->count() }} dari {{ $people->count() }} tercatat</span>
            </div>
            @php
                $canEdit = $date <= $today && !auth()->user()->isPengawas() && ($tab === 'siswa' || auth()->user()->isAdmin());
            @endphp
            <form method="post" action="{{ $session ? route('admin.absensi.sessions.store', $session) : route('admin.absensi.store') }}">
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
                        <div class="min-w-0">
                            <p class="font-semibold">{{ $person->name }}</p>
                            @if($record?->checked_in_at)
                                <p class="text-xs text-slate-600">Masuk {{ $record->checked_in_at->timezone('Asia/Jakarta')->format('H:i') }} WIB
                                    @if($record->checked_out_at) · Pulang {{ $record->checked_out_at->timezone('Asia/Jakarta')->format('H:i') }} WIB @endif
                                </p>
                            @endif
                        </div>
                        @if($canEdit)
                            @php
                                $statusOptions = [['value' => '', 'label' => 'Belum dicatat']];
                                foreach (\App\Models\Attendance::STATUSES as $value => $label) {
                                    $statusOptions[] = compact('value', 'label');
                                }
                            @endphp
                            <x-attendance-select name="records[{{ $person->id }}]" label="Status {{ $person->name }}"
                                :options="$statusOptions" :value="old('records.'.$person->id, $record?->status ?? '')"/>
                        @else
                            <span class="text-sm text-slate-600">{{ $record ? (\App\Models\Attendance::STATUSES[$record->status] ?? $record->status) : 'Belum dicatat' }}</span>
                        @endif
                    </div>
                @empty
                    <p class="py-4 text-sm text-slate-600">Belum ada data untuk ditampilkan.</p>
                @endforelse
                @if($canEdit && $people->isNotEmpty())
                    <div class="mt-4 flex justify-end"><button class="staff-save">Simpan absensi</button></div>
                @endif
            </form>
        </section>
    </div>
</x-admin-layout>
