@php
    $month = $calendar['month'];
    $calendarQuery = ['sesi_kelas' => $sessionClassId];
    $meetings = $calendarSessions->map(fn ($items) => $items->map(fn ($item) => [
        'id' => $item->id, 'date' => $item->scheduled_on->toDateString(),
        'classId' => $item->kelas_id, 'subjectId' => $item->mata_pelajaran_id, 'teacherId' => $item->teacher_id,
        'title' => $item->subject->nama, 'className' => $item->kelas->paket->nama.' · '.$item->kelas->nama,
        'teacher' => $item->teacher->name, 'start' => substr($item->starts_at, 0, 5), 'end' => substr($item->ends_at, 0, 5),
        'meetingUrl' => $item->meeting_url ?? '', 'meetingNotes' => $item->meeting_notes ?? '',
        'linkAction' => route('admin.jadwal.sessions.link', $item),
        'update' => route('admin.jadwal.sessions.update', $item), 'delete' => route('admin.jadwal.sessions.destroy', $item),
        'attendance' => route('admin.absensi.index', ['tanggal' => $item->scheduled_on->toDateString(), 'kelas_id' => $item->kelas_id, 'tab' => 'siswa', 'sesi_id' => $item->id]),
    ])->values())->all();
    $calendarData = ['meetings' => $meetings, 'store' => route('admin.jadwal.sessions.batch'),
        'initialDate' => $selectedDate, 'filterClass' => $sessionClassId,
        'old' => $errors->any() ? old() : null];
    $classOptions = $classes->map(fn ($class) => ['value' => (string) $class->id, 'label' => $class->paket->nama.' · '.$class->nama])->all();
    $subjectOptions = $subjects->map(fn ($subject) => ['value' => (string) $subject->id, 'label' => $subject->nama])->all();
    $teacherOptions = $teachers->map(fn ($teacher) => ['value' => (string) $teacher->id, 'label' => $teacher->name])->all();
    $classFilterOptions = array_merge([['value' => '', 'label' => 'Semua kelas']], $classOptions);
    $classOptions = array_merge([['value' => '', 'label' => 'Pilih kelas']], $classOptions);
    $subjectOptions = array_merge([['value' => '', 'label' => 'Pilih mapel']], $subjectOptions);
    $teacherOptions = array_merge([['value' => '', 'label' => 'Pilih guru']], $teacherOptions);
    $hourOptions = array_merge([['value' => '', 'label' => 'Jam']], array_map(fn ($hour) => ['value' => sprintf('%02d', $hour), 'label' => sprintf('%02d', $hour)], range(0, 23)));
    $minuteOptions = array_map(fn ($minute) => ['value' => sprintf('%02d', $minute), 'label' => sprintf('%02d', $minute)], range(0, 59));
@endphp
<section class="admin-card meeting-calendar" x-data="meetingCalendar(@js($calendarData))">
    <div class="meeting-calendar-toolbar">
        <div>
            <h1>Kalender pertemuan</h1>
            <p>{{ $month->locale('id')->translatedFormat('F Y') }}</p>
        </div>
        <div class="meeting-navigation">
            <a class="academic-control" aria-label="Bulan sebelumnya" href="{{ route('admin.jadwal.index', $calendarQuery + ['bulan' => $month->subMonthNoOverflow()->format('Y-m')]) }}"><x-admin-icon name="next" class="h-4 w-4 rotate-180"/></a>
            <a class="academic-control" href="{{ route('admin.jadwal.index', $calendarQuery + ['bulan' => now('Asia/Jakarta')->format('Y-m')]) }}">Hari ini</a>
            <a class="academic-control" aria-label="Bulan berikutnya" href="{{ route('admin.jadwal.index', $calendarQuery + ['bulan' => $month->addMonthNoOverflow()->format('Y-m')]) }}"><x-admin-icon name="next" class="h-4 w-4"/></a>
        </div>
        <form method="GET" action="{{ route('admin.jadwal.index') }}" class="meeting-filter">
            <input type="hidden" name="bulan" value="{{ $month->format('Y-m') }}">
            <x-attendance-select name="sesi_kelas" label="Filter kelas" :options="$classFilterOptions" :value="$sessionClassId ?? ''" :submit="true"/>
            <noscript><button class="academic-control">Tampilkan</button></noscript>
        </form>
    </div>
    <div class="meeting-planner">
        <div class="meeting-month-grid" style="--weeks: {{ count($calendar['days']) / 7 }}">
            @foreach(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $label)
                <div class="meeting-weekday">{{ $label }}</div>
            @endforeach
            @foreach($calendar['days'] as $day)
                @php $daySessions = $calendarSessions->get($day['date'], collect()); @endphp
                <button type="button" @class(['meeting-day', 'is-outside' => !$day['current'], 'is-today' => $day['today']])
                        :class="{ 'is-selected': date === '{{ $day['date'] }}' }"
                        :aria-pressed="date === '{{ $day['date'] }}'"
                        @click="selectDay('{{ $day['date'] }}')" aria-label="Pertemuan {{ $day['date'] }}">
                    <span class="meeting-day-number">{{ $day['day'] }}</span>
                    <span class="meeting-day-content">
                        @foreach($daySessions->take(3) as $item)
                            <span class="meeting-entry meeting-color-{{ $item->kelas_id % 5 }}">
                                <strong>{{ substr($item->starts_at, 0, 5) }} · {{ $item->subject->nama }}</strong>
                                <span>{{ $item->kelas->paket->nama }} · {{ $item->kelas->nama }}</span>
                            </span>
                        @endforeach
                        @if($daySessions->count() > 3)<span class="meeting-more">+{{ $daySessions->count() - 3 }} lainnya</span>@endif
                        @foreach($day['events']->take(1) as $event)<span class="meeting-agenda">{{ $event->title }}</span>@endforeach
                    </span>
                    <span class="meeting-mobile-count">{{ $daySessions->count() ?: '' }}</span>
                </button>
            @endforeach
        </div>
        <aside class="meeting-panel" x-ref="panel" aria-label="Jadwal tanggal terpilih">
            <div class="meeting-panel-heading">
                <span class="meeting-panel-caption">Jadwal tanggal</span>
                <h2 x-text="dateLabel"></h2>
                <p x-text="dayMeetings.length + ' pertemuan'"></p>
                @if(auth()->user()->isAdmin())
                    <button type="button" class="meeting-panel-add" x-show="dayMeetings.length" @click="startAdding()">+ Tambah</button>
                @endif
            </div>
            <div class="meeting-panel-content">
                <div class="meeting-list">
                    <template x-for="item in dayMeetings" :key="item.id">
                        <article class="meeting-list-item" :class="'meeting-color-' + (item.classId % 5)">
                            <strong x-text="item.title"></strong>
                            <span x-text="item.className"></span>
                            <span x-text="item.start + '–' + item.end + ' WIB · ' + item.teacher"></span>
                            <p x-show="item.meetingNotes" class="mt-1 text-xs text-slate-600" x-text="item.meetingNotes"></p>
                            <div class="meeting-item-actions">
                                <a :href="item.attendance">Absensi</a>
                                <a x-show="item.meetingUrl" :href="item.meetingUrl" target="_blank" rel="noopener noreferrer" class="text-[#1860C3]">Buka Link</a>
                                @if(auth()->user()->isAdmin() || auth()->user()->isGuru())
                                    <button type="button" x-show="{{ auth()->user()->isAdmin() ? 'true' : 'item.teacherId === ' . auth()->id() }}" @click="editingLink = (editingLink === item.id ? null : item.id); confirmDelete = null">
                                        <span x-text="item.meetingUrl ? 'Ubah Link' : '+ Link Zoom/Meet'"></span>
                                    </button>
                                @endif
                                @if(auth()->user()->isAdmin())
                                    <button type="button" @click="edit(item)">Ubah</button>
                                    <button type="button" @click="confirmDelete = item.id">Hapus</button>
                                    <form x-show="confirmDelete === item.id" x-cloak method="POST" :action="item.delete" class="meeting-delete-confirm">
                                        @csrf @method('DELETE')
                                        <span>Hapus pertemuan?</span>
                                        <button type="submit">Ya, hapus</button>
                                        <button type="button" @click="confirmDelete = null">Batal</button>
                                    </form>
                                @endif
                            </div>
                            @if(auth()->user()->isAdmin() || auth()->user()->isGuru())
                                <form x-show="editingLink === item.id" x-cloak method="POST" :action="item.linkAction" class="mt-3 space-y-2 rounded-xl border border-[#E5ECF6] bg-white p-3">
                                    @csrf
                                    @method('PATCH')
                                    <label class="block text-xs font-semibold text-slate-700">
                                        Link Zoom / Google Meet
                                        <input type="url" name="meeting_url" :value="item.meetingUrl" placeholder="https://zoom.us/j/... atau https://meet.google.com/..." class="meeting-field mt-1 w-full">
                                    </label>
                                    <label class="block text-xs font-semibold text-slate-700">
                                        Topik / Catatan Pertemuan
                                        <input type="text" name="meeting_notes" :value="item.meetingNotes" maxlength="500" placeholder="Contoh: Bahas Bab 3 & persiapan tugas" class="meeting-field mt-1 w-full">
                                    </label>
                                    <div class="flex items-center gap-2 pt-1">
                                        <button type="submit" class="rounded-lg bg-[#1860C3] px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-800">Simpan Link</button>
                                        <button type="button" @click="editingLink = null" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50">Batal</button>
                                    </div>
                                </form>
                            @endif
                        </article>
                    </template>
                    <p class="meeting-empty" x-show="!dayMeetings.length">Belum ada pertemuan pada tanggal ini.</p>
                </div>
                @if(auth()->user()->isAdmin())
                    <form class="meeting-editor" x-ref="editor" method="POST" :action="editing ? editing.update : store" @submit="if (!validateRows()) $event.preventDefault()">
                        @csrf
                        <input type="hidden" name="_method" :value="editing ? 'PATCH' : 'POST'">
                        <input type="hidden" name="session_id" :value="editing?.id || ''">
                        <input type="hidden" name="scheduled_on" :value="formDate">
                        <div class="meeting-editor-heading">
                            <h3 x-text="editing ? 'Ubah pertemuan' : 'Tambah pertemuan'"></h3>
                            <button type="button" x-show="editing" @click="reset()">Batal</button>
                        </div>
                        <label class="meeting-label" x-show="editing">Tanggal
                            <input class="meeting-field" type="date" x-model="formDate">
                        </label>
                        <template x-for="(row, index) in rows" :key="row.key">
                            <fieldset class="meeting-editor-row">
                                <legend x-text="'Mapel ' + (index + 1)"></legend>
                                <div class="meeting-label">Kelas / Paket
                                    <x-attendance-select label="Kelas atau paket" :options="$classOptions" model="row.classId"
                                        name-expression="editing ? 'kelas_id' : 'meetings[' + index + '][kelas_id]'"/>
                                </div>
                                <div class="meeting-label">Mata pelajaran
                                    <x-attendance-select label="Mata pelajaran" :options="$subjectOptions" model="row.subjectId"
                                        name-expression="editing ? 'mata_pelajaran_id' : 'meetings[' + index + '][mata_pelajaran_id]'"/>
                                </div>
                                <div class="meeting-label">Guru
                                    <x-attendance-select label="Guru" :options="$teacherOptions" model="row.teacherId"
                                        name-expression="editing ? 'teacher_id' : 'meetings[' + index + '][teacher_id]'"/>
                                </div>
                                <div class="meeting-time-fields">
                                    <div class="meeting-label">Mulai (WIB)
                                        <div class="meeting-clock-fields">
                                            <x-attendance-select label="Jam mulai" :options="$hourOptions" model="row.startHour"/>
                                            <x-attendance-select label="Menit mulai" :options="$minuteOptions" model="row.startMinute"/>
                                        </div>
                                        <input type="hidden" :name="editing ? 'starts_at' : 'meetings[' + index + '][starts_at]'" :value="row.startHour ? row.startHour + ':' + row.startMinute : ''">
                                    </div>
                                    <div class="meeting-label">Selesai (WIB)
                                        <div class="meeting-clock-fields">
                                            <x-attendance-select label="Jam selesai" :options="$hourOptions" model="row.endHour"/>
                                            <x-attendance-select label="Menit selesai" :options="$minuteOptions" model="row.endMinute"/>
                                        </div>
                                        <input type="hidden" :name="editing ? 'ends_at' : 'meetings[' + index + '][ends_at]'" :value="row.endHour ? row.endHour + ':' + row.endMinute : ''">
                                    </div>
                                </div>
                                <label class="meeting-label">Link Zoom / Meet (opsional)
                                    <input class="meeting-field" type="url" :name="editing ? 'meeting_url' : 'meetings[' + index + '][meeting_url]'" x-model="row.meetingUrl" placeholder="https://zoom.us/j/... atau https://meet.google.com/...">
                                </label>
                                <label class="meeting-label">Topik / Catatan (opsional)
                                    <input class="meeting-field" type="text" maxlength="500" :name="editing ? 'meeting_notes' : 'meetings[' + index + '][meeting_notes]'" x-model="row.meetingNotes" placeholder="Contoh: Pembahasan materi Bab 2">
                                </label>
                                <button type="button" class="meeting-remove" x-show="!editing && rows.length > 1" @click="removeRow(index)">Hapus baris</button>
                            </fieldset>
                        </template>
                        <button type="button" class="meeting-add" x-show="!editing && rows.length < 50" @click="addRow()">+ Tambah mapel</button>
                        <p class="meeting-form-error" role="alert" x-show="formError" x-cloak x-text="formError"></p>
                        <button class="staff-save meeting-submit" x-text="editing ? 'Simpan perubahan' : 'Simpan pertemuan'"></button>
                    </form>
                @endif
            </div>
        </aside>
    </div>
</section>
