export default (data) => ({
    date: data.initialDate,
    formDate: data.initialDate,
    editing: null,
    editingLink: null,
    confirmDelete: null,
    store: data.store,
    rows: [],
    formError: '',
    nextKey: 0,
    init() {
        this.reset();
        const old = data.old;
        if (!old?.scheduled_on) return;
        this.date = old.scheduled_on;
        this.formDate = old.scheduled_on;
        const item = Object.values(data.meetings).flat().find(meeting => String(meeting.id) === String(old.session_id));
        if (item) this.edit(item);
        if (old.meetings) {
            this.rows = Object.values(old.meetings).map(row => this.makeRow({
                classId: row.kelas_id, subjectId: row.mata_pelajaran_id, teacherId: row.teacher_id,
                start: row.starts_at, end: row.ends_at, meetingUrl: row.meeting_url, meetingNotes: row.meeting_notes,
            }));
        } else {
            this.rows = [this.makeRow({
                classId: old.kelas_id, subjectId: old.mata_pelajaran_id, teacherId: old.teacher_id,
                start: old.starts_at, end: old.ends_at, meetingUrl: old.meeting_url, meetingNotes: old.meeting_notes,
            })];
        }
    },
    get dateLabel() {
        return new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
            .format(new Date(this.date + 'T12:00:00'));
    },
    get dayMeetings() {
        return data.meetings[this.date] || [];
    },
    makeRow(values = {}) {
        const [startHour = '', startMinute = '00'] = (values.start || '').split(':');
        const [endHour = '', endMinute = '00'] = (values.end || '').split(':');
        return {
            key: this.nextKey++,
            classId: String(values.classId || data.filterClass || ''),
            subjectId: String(values.subjectId || ''),
            teacherId: String(values.teacherId || ''),
            startHour, startMinute, endHour, endMinute,
            meetingUrl: String(values.meetingUrl || ''),
            meetingNotes: String(values.meetingNotes || ''),
        };
    },
    selectDay(date) {
        this.date = date;
        this.reset();
        const url = new URL(window.location.href);
        url.searchParams.set('tanggal', date);
        window.history.replaceState({}, '', url);
        if (window.matchMedia('(max-width: 1023px)').matches) {
            this.$nextTick(() => this.$refs.panel.scrollIntoView({ block: 'start', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' }));
        }
    },
    reset() {
        this.formError = '';
        this.editing = null;
        this.editingLink = null;
        this.confirmDelete = null;
        this.formDate = this.date;
        this.rows = [this.makeRow()];
    },
    addRow() {
        if (this.rows.length >= 50) return;
        const previous = this.rows[this.rows.length - 1];
        this.rows.push(this.makeRow({ classId: previous.classId, start: previous.endHour ? previous.endHour + ':' + previous.endMinute : '' }));
    },
    startAdding() {
        this.reset();
        this.$nextTick(() => {
            this.$refs.editor.scrollIntoView({ block: 'nearest' });
            this.$refs.editor.querySelector('[role=combobox]')?.focus({ preventScroll: true });
        });
    },
    removeRow(index) {
        if (this.rows.length > 1) this.rows.splice(index, 1);
    },
    edit(item) {
        this.formError = '';
        this.editing = item;
        this.editingLink = null;
        this.confirmDelete = null;
        this.formDate = item.date;
        this.rows = [this.makeRow({
            classId: item.classId, subjectId: item.subjectId, teacherId: item.teacherId,
            start: item.start, end: item.end, meetingUrl: item.meetingUrl, meetingNotes: item.meetingNotes,
        })];
        if (window.matchMedia('(max-width: 1023px)').matches) {
            this.$nextTick(() => this.$refs.panel.scrollIntoView({ block: 'start' }));
        }
    },
    validateRows() {
        this.formError = '';
        for (const [index, row] of this.rows.entries()) {
            const fields = [row.classId, row.subjectId, row.teacherId, row.startHour, row.startMinute, row.endHour, row.endMinute];
            const missing = fields.findIndex(value => value === '');
            if (missing !== -1) {
                this.formError = 'Lengkapi semua pilihan pada Mapel ' + (index + 1) + '.';
                this.$refs.editor.querySelectorAll('[role=combobox]')[index * 7 + missing]?.focus();
                return false;
            }
            if (row.endHour + ':' + row.endMinute <= row.startHour + ':' + row.startMinute) {
                this.formError = 'Jam selesai harus setelah jam mulai pada Mapel ' + (index + 1) + '.';
                this.$refs.editor.querySelectorAll('[role=combobox]')[index * 7 + 5]?.focus();
                return false;
            }
        }
        return true;
    },
});
