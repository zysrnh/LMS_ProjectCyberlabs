export default function attendanceSelect(options, value, submit) {
    return {
        options: options.map(option => ({ ...option, value: String(option.value) })),
        selected: value,
        open: false,
        opensUp: false,
        menuStyle: {},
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
            this.positionMenu();
            this.open = true;
        },
        positionMenu() {
            const rect = this.$refs.trigger.getBoundingClientRect();
            const menuHeight = Math.min(240, this.options.length * 38 + 12);
            this.opensUp = window.innerHeight - rect.bottom < menuHeight + 8 && rect.top > window.innerHeight - rect.bottom;
            const available = this.opensUp ? rect.top - 8 : window.innerHeight - rect.bottom - 8;
            this.menuStyle = {
                left: Math.max(4, Math.min(rect.left, window.innerWidth - rect.width - 4)) + 'px',
                width: Math.min(rect.width, window.innerWidth - 8) + 'px',
                top: this.opensUp ? 'auto' : rect.bottom + 6 + 'px',
                bottom: this.opensUp ? window.innerHeight - rect.top + 6 + 'px' : 'auto',
                maxHeight: Math.max(40, Math.min(240, available)) + 'px',
            };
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
            this.$nextTick(() => document.getElementById(this.id + '-option-' + this.active)?.scrollIntoView({ block: 'nearest' }));
        },
    };
}

attendanceSelect.sequence = 0;
