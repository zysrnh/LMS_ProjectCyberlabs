<x-admin-layout>
    <x-slot:title>Jadwal & Kalender</x-slot:title>
    <div class="overview space-y-4">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold">Jadwal akademik</h1>
                <p class="mt-1 text-sm text-slate-600">Atur jadwal pertemuan melalui kalender.</p>
            </div>
            <a class="academic-control" href="{{ route('admin.jadwal.export') }}">Export XLSX</a>
        </header>
        @include('admin.jadwal.meeting-calendar')
        @if($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif
        @if(auth()->user()->isAdmin())
            <details id="impor-sesi-absensi" class="admin-card">
                <summary class="cursor-pointer font-semibold">Import jadwal sesi XLSX</summary>
                <p class="mt-1 text-sm text-slate-600">Impor jadwal berdasarkan tanggal, kelas, mapel, guru, dan jam. Sesi muncul di halaman Absensi pada tanggal tersebut.</p>
                <div class="mt-3 flex flex-wrap items-center gap-3">
                    <a class="academic-control" href="{{ route('admin.jadwal.sessions.template') }}">Unduh template jadwal sesi</a>
                    <form method="POST" enctype="multipart/form-data" action="{{ route('admin.jadwal.sessions.import') }}"
                          class="attendance-import-form" x-data="{ filename: '' }">
                        @csrf
                        <label class="attendance-file-picker">
                            <input class="sr-only" type="file" name="file" accept=".xlsx" required @change="filename = $el.files[0]?.name ?? ''">
                            <span class="attendance-file-button">Pilih file</span>
                            <span class="attendance-file-name" x-text="filename || 'Belum ada file dipilih'">Pilih XLSX</span>
                        </label>
                        <button class="staff-save">Import jadwal sesi</button>
                    </form>
                </div>
            </details>
            <section class="admin-card">
                <h2>Import jadwal</h2>
                <p class="mt-1 text-sm text-slate-600">Gunakan template CSBI. Baris dengan kelas, hari, dan jam mulai yang sama akan diperbarui.</p>
                <div class="mt-3 flex flex-wrap items-center gap-3">
                    <a class="academic-control" href="{{ route('admin.jadwal.template') }}">Unduh template XLSX</a>
                    <form method="POST" enctype="multipart/form-data" action="{{ route('admin.jadwal.import') }}" class="flex flex-wrap items-center gap-3">
                        @csrf
                        <input type="file" name="file" accept=".xlsx" required aria-label="File jadwal XLSX" class="overview-input max-w-full">
                        <button class="staff-save">Import XLSX</button>
                    </form>
                </div>
            </section>
            <details class="admin-card" @if($editing || $errors->any()) open @endif>
                <summary class="cursor-pointer font-semibold">{{ $editing ? 'Ubah jadwal' : 'Tambah jadwal manual' }}</summary>
                <form method="POST" action="{{ $editing ? route('admin.jadwal.update', $editing) : route('admin.jadwal.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    @csrf
                    @if($editing) @method('PATCH') @endif
                    <label class="grid gap-1 text-sm font-semibold">Kelas
                        <select name="kelas_id" required class="overview-input">
                            <option value="">Pilih kelas</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}" @selected(old('kelas_id', $editing?->kelas_id) == $class->id)>{{ $class->paket->nama }} · {{ $class->nama }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="grid gap-1 text-sm font-semibold">Mata pelajaran
                        <select name="mata_pelajaran_id" required class="overview-input">
                            <option value="">Pilih mapel</option>
                            @foreach($subjects as $subject)
                                <option value="{{ $subject->id }}" @selected(old('mata_pelajaran_id', $editing?->mata_pelajaran_id) == $subject->id)>{{ $subject->nama }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="grid gap-1 text-sm font-semibold">Guru
                        <select name="teacher_id" required class="overview-input">
                            <option value="">Pilih guru</option>
                            @foreach($teachers as $teacher)
                                <option value="{{ $teacher->id }}" @selected(old('teacher_id', $editing?->teacher_id) == $teacher->id)>{{ $teacher->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="grid gap-1 text-sm font-semibold">Hari
                        <select name="day" required class="overview-input">
                            @foreach(\App\Models\AcademicSchedule::DAYS as $number => $day)
                                <option value="{{ $number }}" @selected(old('day', $editing?->day) == $number)>{{ $day }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="grid gap-1 text-sm font-semibold">Mulai (WIB)
                        <input type="time" name="starts_at" required class="overview-input" value="{{ old('starts_at', $editing ? substr($editing->starts_at, 0, 5) : '') }}">
                    </label>
                    <label class="grid gap-1 text-sm font-semibold">Selesai (WIB)
                        <input type="time" name="ends_at" required class="overview-input" value="{{ old('ends_at', $editing ? substr($editing->ends_at, 0, 5) : '') }}">
                    </label>
                    <div class="flex items-center gap-3 sm:col-span-2 xl:col-span-3">
                        <button class="staff-save">Simpan jadwal</button>
                        @if($editing)<a class="academic-control" href="{{ route('admin.jadwal.index') }}">Batal</a>@endif
                    </div>
                </form>
            </details>
        @endif
        <details class="admin-card">
            <summary class="cursor-pointer font-semibold">Daftar sesi bertanggal</summary>
            @forelse($sessions as $session)
                <div class="academic-schedule-row">
                    <div>
                        <strong>{{ $session->subject->nama }}</strong>
                        <p class="text-sm text-slate-600">{{ $session->kelas->paket->nama }} · {{ $session->kelas->nama }} · {{ $session->teacher->name }}</p>
                    </div>
                    <span class="text-sm">{{ $session->scheduled_on->locale('id')->translatedFormat('j F Y') }} · {{ substr($session->starts_at, 0, 5) }}–{{ substr($session->ends_at, 0, 5) }} WIB</span>
                </div>
            @empty
                <p class="mt-2 text-sm text-slate-600">Belum ada sesi bertanggal.</p>
            @endforelse
            {{ $sessions->links() }}
        </details>
        <section class="admin-card">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2>Jadwal pelajaran</h2>
                <form method="GET" action="{{ route('admin.jadwal.index') }}">
                    <label class="sr-only" for="schedule-class">Filter kelas</label>
                    <select id="schedule-class" name="kelas_id" class="overview-input" onchange="this.form.requestSubmit()">
                        <option value="">Semua kelas</option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}" @selected($classId === $class->id)>{{ $class->paket->nama }} · {{ $class->nama }}</option>
                        @endforeach
                    </select>
                    <noscript><button class="academic-control">Tampilkan</button></noscript>
                </form>
            </div>
            @forelse($entries->groupBy('day') as $day => $items)
                <h3 class="academic-day-heading">{{ \App\Models\AcademicSchedule::DAYS[$day] }}</h3>
                @foreach($items as $entry)
                    <div class="academic-schedule-row">
                        <div>
                            <strong>{{ $entry->subject->nama }}</strong>
                            <p class="text-sm text-slate-600">{{ $entry->kelas->paket->nama }} · {{ $entry->kelas->nama }} · {{ $entry->teacher->name }}</p>
                        </div>
                        <span class="text-sm font-medium">{{ substr($entry->starts_at, 0, 5) }}–{{ substr($entry->ends_at, 0, 5) }} WIB</span>
                        @if(auth()->user()->isAdmin())
                            <div class="flex items-center gap-2">
                                <a class="academic-control" href="{{ route('admin.jadwal.index', ['ubah' => $entry->id]) }}">Ubah</a>
                                <form method="POST" action="{{ route('admin.jadwal.destroy', $entry) }}" onsubmit="return confirm('Hapus jadwal ini?')">
                                    @csrf @method('DELETE')
                                    <button class="academic-danger">Hapus</button>
                                </form>
                            </div>
                        @endif
                    </div>
                @endforeach
            @empty
                <p class="text-sm text-slate-500">Belum ada jadwal pelajaran.</p>
            @endforelse
        </section>
        @include('admin.jadwal.calendar')
        @if(auth()->user()->isAdmin())
            <details class="admin-card" @if($errors->has('title') || $errors->has('starts_on') || $errors->has('ends_on')) open @endif>
                <summary class="cursor-pointer font-semibold">Tambah agenda akademik</summary>
                <form method="POST" action="{{ route('admin.agenda.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                    @csrf
                    <label class="grid gap-1 text-sm font-semibold sm:col-span-2">Nama agenda
                        <input class="overview-input" name="title" value="{{ old('title') }}" maxlength="255" required>
                    </label>
                    <label class="grid gap-1 text-sm font-semibold">Tanggal mulai
                        <input class="overview-input" type="date" name="starts_on" value="{{ old('starts_on') }}" required>
                    </label>
                    <label class="grid gap-1 text-sm font-semibold">Tanggal selesai
                        <input class="overview-input" type="date" name="ends_on" value="{{ old('ends_on') }}" required>
                    </label>
                    <label class="grid gap-1 text-sm font-semibold sm:col-span-2">Keterangan
                        <textarea class="overview-input" name="description" maxlength="2000">{{ old('description') }}</textarea>
                    </label>
                    <div><button class="staff-save">Simpan agenda</button></div>
                </form>
            </details>
        @endif
    </div>
</x-admin-layout>
