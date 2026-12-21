const makeDate = (year, month, day) => new Date(year, month, day, 12);
const parseDate = value => {
    const [year, month, day] = value.split('-').map(Number);
    return makeDate(year, month - 1, day);
};
const key = date => [date.getFullYear(), date.getMonth() + 1, date.getDate()]
    .map(n => String(n).padStart(2, '0')).join('-');
const format = (date, options) => date.toLocaleDateString('id-ID', options);

export default (value, today, maximum, birthday = false, markedDates = [], placeholder = 'Pilih tanggal') => ({
    value, today, maximum, placeholder,
    markedDates: new Set(markedDates),
    open: false,
    above: false,
    cursor: parseDate(value || (birthday ? maximum : today)),
    years: false,
    get displayValue() {
        if (!this.value) return this.placeholder;
        return format(parseDate(this.value), { day: 'numeric', month: birthday ? 'long' : 'short', year: 'numeric' });
    },
    get lastYear() {
        const max = parseDate(maximum).getFullYear();
        return max - Math.floor((max - this.cursor.getFullYear()) / 20) * 20;
    },
    changeView() {
        if (this.years) return;
        if (this.months) this.years = true;
        else this.months = true;
        this.focusCell();
    },
    months: false,
    get title() {
        if (this.years) return '' + (this.lastYear - 19) + ' – ' + this.lastYear;
        return this.months ? this.cursor.getFullYear() : format(this.cursor, { month: 'long', year: 'numeric' });
    },
    get cells() {
        const year = this.cursor.getFullYear();
        if (this.years) {
            return Array.from({ length: 20 }, (_, index) => {
                const label = this.lastYear - 19 + index;
                return {
                    id: label + '-01-01', label, full: String(label), column: 'auto',
                    selected: this.value.startsWith(label + '-'), current: false,
                    focused: year === label, disabled: label < 1000,
                };
            });
        }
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
                full: format(date, this.months ? { month: 'long', year: 'numeric' } : { dateStyle: 'full' }) + (!this.months && this.markedDates.has(id) ? ', ada absensi' : ''),
                marked: !this.months && this.markedDates.has(id),
                column: index === 0 ? offset + 1 : 'auto',
                selected: id.slice(0, length) === this.value.slice(0, length),
                current: id.slice(0, length) === this.today.slice(0, length),
                disabled: id > this.maximum,
                focused: id.slice(0, length) === key(this.cursor).slice(0, length),
            };
        });
    },
    adjacent(direction) {
        if (this.years) return makeDate(this.cursor.getFullYear() + direction * 20, 0, 1);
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
        const width = this.years ? 4 : this.months ? 3 : 7;
        const step = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -width, ArrowDown: width }[event.key];
        if (!step) return;
        event.preventDefault();
        const date = new Date(this.cursor);
        if (this.years) date.setFullYear(date.getFullYear() + step, 0, 1);
        else if (this.months) date.setMonth(date.getMonth() + step, 1);
        else date.setDate(date.getDate() + step);
        if (date.getFullYear() >= 1000 && key(date) <= this.maximum) {
            this.cursor = date;
            this.focusCell();
        }
    },
    toggle() {
        this.open = !this.open;
        this.months = false;
        this.years = birthday && !this.value;
        this.cursor = parseDate(this.value || (birthday ? this.maximum : this.today));
        const rect = this.$refs.trigger.getBoundingClientRect();
        const below = window.innerHeight - rect.bottom;
        this.above = below < 420 && rect.top > below;
        if (this.open) this.focusCell();
    },
    close() {
        this.open = false;
        this.$refs.trigger.focus({ preventScroll: true });
    },
    select(id) {
        if (id > this.maximum) return;
        if (this.years) {
            this.cursor = parseDate(id);
            this.years = false;
            this.months = true;
            this.focusCell();
            return;
        }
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
