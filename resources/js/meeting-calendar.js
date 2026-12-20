export default (data) => ({
    date: data.initialDate,
    formDate: data.initialDate,
    editing: null,
    confirmDelete: null,
    store: data.store,
    rows: [],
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
                start: row.starts_at, end: row.ends_at,
            }));
        } else {
            this.rows = [this.makeRow({
                classId: old.kelas_id, subjectId: old.mata_pelajaran_id, teacherId: old.teacher_id,
                start: old.starts_at, end: old.ends_at,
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
        return {
            key: this.nextKey++,
            classId: String(values.classId || data.filterClass || ''),
            subjectId: String(values.subjectId || ''),
            teacherId: String(values.teacherId || ''),
            start: values.start || '',
            end: values.end || '',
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
        this.editing = null;
        this.confirmDelete = null;
        this.formDate = this.date;
        this.rows = [this.makeRow()];
    },
    addRow() {
        if (this.rows.length >= 50) return;
        const previous = this.rows[this.rows.length - 1];
        this.rows.push(this.makeRow({ classId: previous.classId, start: previous.end }));
    },
    startAdding() {
        this.reset();
        this.$nextTick(() => {
            this.$refs.editor.scrollIntoView({ block: 'nearest' });
            this.$refs.editor.querySelector('select')?.focus({ preventScroll: true });
        });
    },
    removeRow(index) {
        if (this.rows.length > 1) this.rows.splice(index, 1);
    },
    edit(item) {
        this.editing = item;
        this.confirmDelete = null;
        this.formDate = item.date;
        this.rows = [this.makeRow({
            classId: item.classId, subjectId: item.subjectId, teacherId: item.teacherId,
            start: item.start, end: item.end,
        })];
        if (window.matchMedia('(max-width: 1023px)').matches) {
            this.$nextTick(() => this.$refs.panel.scrollIntoView({ block: 'start' }));
        }
    },
});
