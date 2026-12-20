export default function attendanceSelect(options, value, submit) {
    return {
        options: options.map(option => ({ ...option, value: String(option.value) })),
        selected: value,
        open: false,
        opensUp: false,
        active: 0,
        id: '',
        init() {
            this.id = 'attendance-select-' + (++attendanceSelect.sequence);
        },
        get currentLabel() {
            return this.options.find(option => option.value === this.selected)?.label ?? '';
        },
        show() {
            this.active = Math.max(0, this.options.findIndex(option => option.value === this.selected));
            const rect = this.$refs.trigger.getBoundingClientRect();
            const menuHeight = Math.min(240, this.options.length * 38 + 12);
            this.opensUp = window.innerHeight - rect.bottom < menuHeight + 8 && rect.top > window.innerHeight - rect.bottom;
            this.open = true;
        },
        close() {
            this.open = false;
        },
        choose(index) {
            if (!this.options[index]) return;
            const changed = this.selected !== this.options[index].value;
            this.selected = this.options[index].value;
            const select = this.$root.querySelector('select');
            select.value = this.selected;
            this.close();
            this.$refs.trigger.focus();
            if (changed && submit) select.form.requestSubmit();
        },
        handleKey(event) {
            if (event.key === 'Escape') {
                if (this.open) event.preventDefault();
                this.close();
            } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                if (!this.open) this.show();
                else this.active = (this.active + (event.key === 'ArrowDown' ? 1 : -1) + this.options.length) % this.options.length;
                this.scrollActive();
            } else if (event.key === 'Home' || event.key === 'End') {
                if (!this.open) return;
                event.preventDefault();
                this.active = event.key === 'Home' ? 0 : this.options.length - 1;
                this.scrollActive();
            } else if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                if (this.open) this.choose(this.active);
                else this.show();
            } else if (event.key === 'Tab') {
                this.close();
            }
        },
        scrollActive() {
            this.$nextTick(() => this.$root.querySelector('#' + this.id + '-option-' + this.active)?.scrollIntoView({ block: 'nearest' }));
        },
    };
}

attendanceSelect.sequence = 0;
