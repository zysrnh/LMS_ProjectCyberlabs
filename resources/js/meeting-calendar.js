export default (data) => ({
    date: data.initialDate,
    editing: null,
    store: data.store,
    form: {},
    init() {
        this.reset();
        if (data.old?.scheduled_on) {
            this.openDay(data.old.scheduled_on);
            const item = Object.values(data.meetings).flat().find(meeting => String(meeting.id) === String(data.old.session_id));
            if (item) this.editing = item;
            this.form = {
                date: data.old.scheduled_on,
                classId: String(data.old.kelas_id || ''),
                subjectId: String(data.old.mata_pelajaran_id || ''),
                teacherId: String(data.old.teacher_id || ''),
                start: data.old.starts_at || '',
                end: data.old.ends_at || '',
            };
        }
    },
    get dateLabel() {
        return new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
            .format(new Date(this.date + 'T12:00:00'));
    },
    get dayMeetings() {
        return data.meetings[this.date] || [];
    },
    openDay(date) {
        this.date = date;
        this.reset();
        this.$refs.dialog.showModal();
    },
    reset() {
        this.editing = null;
        this.form = {
            date: this.date,
            classId: String(data.filterClass || ''),
            subjectId: '',
            teacherId: '',
            start: '',
            end: '',
        };
    },
    edit(item) {
        this.editing = item;
        this.form = {
            date: item.date,
            classId: String(item.classId),
            subjectId: String(item.subjectId),
            teacherId: String(item.teacherId),
            start: item.start,
            end: item.end,
        };
    },
});
