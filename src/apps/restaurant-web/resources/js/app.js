import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm.js';

window.Alpine = Alpine;

document.addEventListener('alpine:init', () => {
    // Selector de clientes con búsqueda en servidor para "Nuevo pedido".
    Alpine.data('customerPicker', ({ searchUrl, initial = null }) => ({
        searchUrl,
        query: initial?.name ?? '',
        selected: initial,
        results: [],
        open: false,
        loading: false,
        activeIndex: null,
        controller: null,

        async search() {
            const term = this.query.trim();

            if (this.selected && term !== this.selected.name) {
                this.selected = null;
            }

            if (term.length < 2) {
                this.results = [];
                this.open = term.length > 0;

                return;
            }

            this.controller?.abort();
            this.controller = new AbortController();
            this.loading = true;
            this.open = true;

            try {
                const response = await fetch(`${this.searchUrl}?q=${encodeURIComponent(term)}`, {
                    headers: { Accept: 'application/json' },
                    signal: this.controller.signal,
                });

                if (!response.ok) {
                    throw new Error(`Search failed: ${response.status}`);
                }

                this.results = await response.json();
                this.activeIndex = this.results.length ? 0 : null;
            } catch (error) {
                if (error.name !== 'AbortError') {
                    this.results = [];
                    this.activeIndex = null;
                }
            } finally {
                this.loading = false;
            }
        },

        openIfNeeded() {
            if (this.open) {
                return;
            }

            this.open = true;

            if (! this.results.length) {
                this.search();
            }
        },

        move(delta) {
            if (! this.open) {
                this.openIfNeeded();

                return;
            }

            if (! this.results.length) {
                return;
            }

            const current = this.activeIndex ?? (delta > 0 ? -1 : 0);
            this.activeIndex = (current + delta + this.results.length) % this.results.length;
        },

        choose(index = this.activeIndex) {
            if (index === null || ! this.results[index]) {
                return;
            }

            this.selected = this.results[index];
            this.query = this.selected.name;
            this.open = false;
        },

        chooseActive() {
            this.choose();
        },

        clear() {
            this.selected = null;
            this.query = '';
            this.results = [];
            this.open = false;
            this.$nextTick(() => this.$refs.search.focus());
        },

        close() {
            this.open = false;
        },
    }));
});

Livewire.start();
