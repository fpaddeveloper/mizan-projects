// The dashboard picker (components/dashboard-picker): every place that picks a dashboard opens the same list,
// grouped by category in the app's order, with a search box on top. Bound to a Livewire property with entangle.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('dashboardPicker', ({ value, groups, placeholder, numeric }) => ({
        value,
        groups,
        placeholder,
        open: false,
        query: '',
        cursor: '',

        get shown() {
            const term = this.query.trim().toLowerCase();
            if (term === '') {
                return this.groups;
            }

            return this.groups
                .map((g) => ({
                    ...g,
                    items: g.name.toLowerCase().includes(term) ? g.items : g.items.filter((d) => d.title.toLowerCase().includes(term)),
                }))
                .filter((g) => g.items.length > 0);
        },

        // Rows the arrow keys walk through: the empty choice first, then every shown dashboard
        get ids() {
            return [...(this.placeholder !== null && this.query === '' ? [''] : []), ...this.shown.flatMap((g) => g.items.map((d) => d.id))];
        },

        get picked() {
            const id = this.value === null || this.value === undefined ? '' : String(this.value);
            for (const g of this.groups) {
                const d = g.items.find((item) => item.id === id);
                if (d) {
                    return { ...d, color: g.color, group: g.name };
                }
            }

            return null;
        },

        isPicked(id) {
            return (this.value === null || this.value === undefined ? '' : String(this.value)) === id;
        },

        toggle() {
            this.open ? this.close() : this.show();
        },

        show() {
            this.open = true;
            this.query = '';
            this.cursor = this.picked ? this.picked.id : (this.ids[0] ?? '');
            this.$nextTick(() => {
                this.$refs.search?.focus();
                this.$refs.list?.querySelector('[aria-selected="true"]')?.scrollIntoView({ block: 'nearest' });
            });
        },

        close(refocus = true) {
            if (!this.open) {
                return;
            }
            this.open = false;
            if (refocus) {
                this.$refs.button?.focus();
            }
        },

        choose(id) {
            this.value = numeric ? (id === '' ? null : Number(id)) : id;
            this.close();
        },

        move(step) {
            const ids = this.ids;
            if (ids.length === 0) {
                return;
            }
            const at = ids.indexOf(this.cursor);
            this.cursor = ids[(at + step + ids.length) % ids.length];
            this.$nextTick(() => this.$refs.list?.querySelector(`[data-id="${CSS.escape(this.cursor)}"]`)?.scrollIntoView({ block: 'nearest' }));
        },

        enter() {
            if (this.ids.includes(this.cursor)) {
                this.choose(this.cursor);
            }
        },
    }));
});
