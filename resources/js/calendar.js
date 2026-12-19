const makeDate = (year, month, day) => new Date(year, month, day, 12);
const parseDate = value => {
    const [year, month, day] = value.split('-').map(Number);
    return makeDate(year, month - 1, day);
};
const key = date => [date.getFullYear(), date.getMonth() + 1, date.getDate()]
    .map(n => String(n).padStart(2, '0')).join('-');
const format = (date, options) => date.toLocaleDateString('id-ID', options);

export default (value, today, maximum) => ({
    value, today, maximum,
    open: false,
    cursor: parseDate(value),
    months: false,
    get title() {
        return this.months ? this.cursor.getFullYear() : format(this.cursor, { month: 'long', year: 'numeric' });
    },
    get cells() {
        const year = this.cursor.getFullYear();
        const month = this.cursor.getMonth();
        const first = makeDate(year, this.months ? 0 : month, 1);
        const offset = this.months ? 0 : (first.getDay() + 6) % 7;
        const count = this.months ? 12 : makeDate(year, month + 1, 0).getDate();
        const length = this.months ? 7 : 10;
        return Array.from({ length: count }, (_, index) => {
            const date = this.months ? makeDate(year, index, 1) : makeDate(year, month, index + 1);
            const id = key(date);
            return {
                id,
                label: this.months ? format(date, { month: 'short' }) : date.getDate(),
                full: format(date, this.months ? { month: 'long', year: 'numeric' } : { dateStyle: 'full' }),
                column: index === 0 ? offset + 1 : 'auto',
                selected: id.slice(0, length) === this.value.slice(0, length),
                current: id.slice(0, length) === this.today.slice(0, length),
                disabled: id > this.maximum,
                focused: id.slice(0, length) === key(this.cursor).slice(0, length),
            };
        });
    },
    adjacent(direction) {
        return makeDate(this.cursor.getFullYear(), this.months ? (direction * 12) : this.cursor.getMonth() + direction, 1);
    },
    canMove(direction) {
        const target = this.adjacent(direction);
        return target.getFullYear() >= 1000 && key(target) <= this.maximum;
    },
    move(direction) {
        if (this.canMove(direction)) this.cursor = this.adjacent(direction);
    },
    focusCell() {
        this.$nextTick(() => this.$refs.panel.querySelector('[tabindex="0"]')?.focus({ preventScroll: true }));
    },
    navigate(event) {
        const width = this.months ? 3 : 7;
        const step = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -width, ArrowDown: width }[event.key];
        if (!step) return;
        event.preventDefault();
        const date = new Date(this.cursor);
        if (this.months) date.setMonth(date.getMonth() + step, 1);
        else date.setDate(date.getDate() + step);
        if (date.getFullYear() >= 1000 && key(date) <= this.maximum) {
            this.cursor = date;
            this.focusCell();
        }
    },
    toggle() {
        this.open = !this.open;
        this.months = false;
        this.cursor = parseDate(this.value);
        if (this.open) this.focusCell();
    },
    close() {
        this.open = false;
        this.$refs.trigger.focus({ preventScroll: true });
    },
    select(id) {
        if (id > this.maximum) return;
        if (this.months) {
            this.cursor = parseDate(id);
            this.months = false;
            this.focusCell();
            return;
        }
        this.value = id;
        this.close();
        this.$nextTick(() => this.$dispatch('date-selected', id));
    },
});
