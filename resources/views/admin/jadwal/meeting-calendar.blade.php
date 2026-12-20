@php
    $month = $calendar['month'];
    $calendarQuery = ['sesi_kelas' => $sessionClassId];
    $meetings = $calendarSessions->map(fn ($items) => $items->map(fn ($item) => [
        'id' => $item->id, 'date' => $item->scheduled_on->toDateString(),
        'classId' => $item->kelas_id, 'subjectId' => $item->mata_pelajaran_id, 'teacherId' => $item->teacher_id,
        'title' => $item->subject->nama, 'className' => $item->kelas->paket->nama.' · '.$item->kelas->nama,
        'teacher' => $item->teacher->name, 'start' => substr($item->starts_at, 0, 5), 'end' => substr($item->ends_at, 0, 5),
        'update' => route('admin.jadwal.sessions.update', $item), 'delete' => route('admin.jadwal.sessions.destroy', $item),
        'attendance' => route('admin.absensi.index', ['tanggal' => $item->scheduled_on->toDateString(), 'kelas_id' => $item->kelas_id, 'tab' => 'siswa', 'sesi_id' => $item->id]),
    ])->values())->all();
    $calendarData = ['meetings' => $meetings, 'store' => route('admin.jadwal.sessions.store'),
        'initialDate' => $selectedDate, 'filterClass' => $sessionClassId,
        'old' => $errors->any() ? old() : null, 'admin' => auth()->user()->isAdmin()];
@endphp
<section class="admin-card meeting-calendar" x-data="meetingCalendar(@js($calendarData))">
    <div class="meeting-calendar-toolbar">
        <div>
            <h1 class="text-xl font-bold">Kalender pertemuan</h1>
            <p class="text-sm text-slate-600">{{ $month->locale('id')->translatedFormat('F Y') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a class="academic-control" aria-label="Bulan sebelumnya" href="{{ route('admin.jadwal.index', $calendarQuery + ['bulan' => $month->subMonthNoOverflow()->format('Y-m')]) }}"><x-admin-icon name="next" class="h-4 w-4 rotate-180"/></a>
            <a class="academic-control" href="{{ route('admin.jadwal.index', $calendarQuery + ['bulan' => now('Asia/Jakarta')->format('Y-m')]) }}">Hari ini</a>
            <a class="academic-control" aria-label="Bulan berikutnya" href="{{ route('admin.jadwal.index', $calendarQuery + ['bulan' => $month->addMonthNoOverflow()->format('Y-m')]) }}"><x-admin-icon name="next" class="h-4 w-4"/></a>
        </div>
        <form method="GET" action="{{ route('admin.jadwal.index') }}" class="meeting-filter">
            <input type="hidden" name="bulan" value="{{ $month->format('Y-m') }}">
            <label class="sr-only" for="meeting-class">Filter kelas</label>
            <select id="meeting-class" name="sesi_kelas" class="overview-input" onchange="this.form.requestSubmit()">
                <option value="">Semua kelas</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected($sessionClassId == $class->id)>{{ $class->paket->nama }} · {{ $class->nama }}</option>
                @endforeach
            </select>
            <noscript><button class="academic-control">Tampilkan</button></noscript>
        </form>
    </div>
    <div class="meeting-month-grid" style="--weeks: {{ count($calendar['days']) / 7 }}">
        @foreach(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $label)
            <div class="meeting-weekday">{{ $label }}</div>
        @endforeach
        @foreach($calendar['days'] as $day)
            @php $daySessions = $calendarSessions->get($day['date'], collect()); @endphp
            <button type="button" @class(['meeting-day', 'is-outside' => !$day['current'], 'is-today' => $day['today']])
                    @click="openDay('{{ $day['date'] }}')" aria-label="Pertemuan {{ $day['date'] }}">
                <span class="meeting-day-number">{{ $day['day'] }}</span>
                <span class="meeting-day-content">
                    @foreach($daySessions->take(2) as $item)
                        <span class="meeting-entry"><strong>{{ substr($item->starts_at, 0, 5) }} · {{ $item->subject->nama }}</strong><span>{{ $item->kelas->paket->nama }} · {{ $item->kelas->nama }}</span></span>
                    @endforeach
                    @if($daySessions->count() > 2)<span class="meeting-more">+{{ $daySessions->count() - 2 }} pertemuan</span>@endif
                    @foreach($day['events']->take(1) as $event)<span class="meeting-agenda">{{ $event->title }}</span>@endforeach
                </span>
                <span class="meeting-mobile-count">{{ $daySessions->count() ?: '' }}</span>
            </button>
        @endforeach
    </div>
    <dialog class="meeting-dialog" x-ref="dialog" @close="editing = null">
        <div class="meeting-dialog-header">
            <h2 x-text="dateLabel"></h2>
            <button type="button" class="academic-control" @click="$refs.dialog.close()" aria-label="Tutup">Tutup</button>
        </div>
        <div class="meeting-dialog-body">
            <template x-for="item in dayMeetings" :key="item.id">
                <div class="academic-schedule-row">
                    <div class="min-w-0 flex-1"><strong x-text="item.title"></strong><p class="text-sm text-slate-600" x-text="item.start + '–' + item.end + ' WIB · ' + item.className + ' · ' + item.teacher"></p></div>
                    <a class="academic-control" :href="item.attendance">Absensi</a>
                    <template x-if="admin"><button type="button" class="academic-control" @click="edit(item)">Ubah</button></template>
                    <template x-if="admin">
                        <form method="POST" :action="item.delete" @submit="if (!confirm('Hapus pertemuan ini?')) $event.preventDefault()">
                            @csrf @method('DELETE')
                            <button class="academic-danger">Hapus</button>
                        </form>
                    </template>
                </div>
            </template>
            <p class="text-sm text-slate-600" x-show="!dayMeetings.length">Belum ada pertemuan.</p>
            @if(auth()->user()->isAdmin())
                <form class="meeting-form" method="POST" :action="editing ? editing.update : store">
                    @csrf
                    <input type="hidden" name="_method" :value="editing ? 'PATCH' : 'POST'">
                    <input type="hidden" name="session_id" :value="editing?.id || ''">
                    <h3 class="font-semibold sm:col-span-2" x-text="editing ? 'Ubah pertemuan' : 'Tambah pertemuan'"></h3>
                    <label>Tanggal<input class="overview-input" type="date" name="scheduled_on" x-model="form.date" required></label>
                    <label>Kelas / Paket
                        <select class="overview-input" name="kelas_id" x-model="form.classId" required>
                            <option value="">Pilih kelas</option>
                            @foreach($classes as $class)<option value="{{ $class->id }}">{{ $class->paket->nama }} · {{ $class->nama }}</option>@endforeach
                        </select>
                    </label>
                    <label>Mata pelajaran
                        <select class="overview-input" name="mata_pelajaran_id" x-model="form.subjectId" required>
                            <option value="">Pilih mapel</option>
                            @foreach($subjects as $subject)<option value="{{ $subject->id }}">{{ $subject->nama }}</option>@endforeach
                        </select>
                    </label>
                    <label>Guru
                        <select class="overview-input" name="teacher_id" x-model="form.teacherId" required>
                            <option value="">Pilih guru</option>
                            @foreach($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->name }}</option>@endforeach
                        </select>
                    </label>
                    <label>Mulai (WIB)<input class="overview-input" type="time" name="starts_at" x-model="form.start" required></label>
                    <label>Selesai (WIB)<input class="overview-input" type="time" name="ends_at" x-model="form.end" required></label>
                    <div class="flex gap-2"><button class="staff-save">Simpan pertemuan</button><button type="button" class="academic-control" x-show="editing" @click="reset()">Batal</button></div>
                </form>
            @endif
        </div>
    </dialog>
</section>
