const LEVEL_OPTIONS = new Set([
    'nasional',
    'internasional',
    'regional',
    'internal kampus',
]);

const FIELD_OPTIONS = new Set([
    'hackathon',
    'riset & karya ilmiah',
    'bisnis & startup',
    'desain & multimedia',
]);

export default function competitionTypeCombobox() {
    return {
        open: false,
        options: [],
        value: '',
        placeholder: 'Pilih atau cari kategori lomba...',
        search: '',
        highlightedIndex: 0,
        clientError: '',
        panelStyle: '',
        _onDocPointerDown: null,
        _onViewportChange: null,

        init() {
            try {
                const parsed = JSON.parse(this.$el.dataset.options || '[]');
                this.options = Array.isArray(parsed)
                    ? parsed.map((item) => this.normalize(item)).filter(Boolean)
                    : [];
            } catch {
                this.options = [];
            }

            this.value = this.normalize(this.$el.dataset.initial || '');
            if (this.$el.dataset.placeholder) {
                this.placeholder = this.$el.dataset.placeholder;
            }

            this._onDocPointerDown = (event) => {
                if (!this.open) {
                    return;
                }
                const root = this.$el;
                const panel = this.$refs.panel;
                if (root?.contains(event.target) || panel?.contains(event.target)) {
                    return;
                }
                this.close(false);
            };

            this._onViewportChange = (event) => {
                if (!this.open) {
                    return;
                }
                const panel = this.$refs.panel;
                if (event?.type === 'scroll' && panel && event.target instanceof Node && panel.contains(event.target)) {
                    return;
                }
                this.updatePosition();
            };

            document.addEventListener('pointerdown', this._onDocPointerDown, true);
            window.addEventListener('resize', this._onViewportChange, { passive: true });
            window.addEventListener('scroll', this._onViewportChange, true);
        },

        destroy() {
            if (this._onDocPointerDown) {
                document.removeEventListener('pointerdown', this._onDocPointerDown, true);
            }
            if (this._onViewportChange) {
                window.removeEventListener('resize', this._onViewportChange);
                window.removeEventListener('scroll', this._onViewportChange, true);
            }
        },

        updatePosition() {
            const trigger = this.$refs.trigger;
            if (!trigger) {
                return;
            }

            const rect = trigger.getBoundingClientRect();
            if (rect.width === 0 && rect.height === 0) {
                this.close(false);
                return;
            }

            if (rect.bottom < 0 || rect.top > window.innerHeight) {
                this.close(false);
                return;
            }

            const gap = 6;
            const width = Math.min(Math.max(rect.width, 220), window.innerWidth - 16);
            const left = Math.max(8, Math.min(rect.left, window.innerWidth - width - 8));
            const spaceBelow = window.innerHeight - rect.bottom - gap;
            const spaceAbove = rect.top - gap;
            const flipUp = spaceBelow < 240 && spaceAbove > spaceBelow;

            if (flipUp) {
                const bottom = Math.max(8, window.innerHeight - rect.top + gap);
                this.panelStyle = `position:fixed; left:${Math.round(left)}px; bottom:${Math.round(bottom)}px; width:${Math.round(width)}px; z-index:70;`;
            } else {
                const top = Math.max(8, rect.bottom + gap);
                this.panelStyle = `position:fixed; left:${Math.round(left)}px; top:${Math.round(top)}px; width:${Math.round(width)}px; z-index:70;`;
            }
        },

        normalize(raw) {
            return String(raw ?? '').trim().replace(/\s+/g, ' ');
        },

        get normalizedSearch() {
            return this.normalize(this.search);
        },

        get exactOptionMatch() {
            const q = this.normalizedSearch.toLowerCase();
            if (!q) {
                return null;
            }

            return this.options.find((opt) => opt.toLowerCase() === q) || null;
        },

        get isCustomValue() {
            if (!this.value) {
                return false;
            }

            const current = this.value.toLowerCase();
            return !this.options.some((opt) => opt.toLowerCase() === current);
        },

        get filteredGroups() {
            const q = this.normalizedSearch.toLowerCase();
            const matched = this.options.filter(
                (opt) => !q || opt.toLowerCase().includes(q)
            );

            const levelItems = [];
            const fieldItems = [];
            const otherItems = [];

            for (const item of matched) {
                const lower = item.toLowerCase();
                if (LEVEL_OPTIONS.has(lower)) {
                    levelItems.push(item);
                } else if (FIELD_OPTIONS.has(lower)) {
                    fieldItems.push(item);
                } else {
                    otherItems.push(item);
                }
            }

            const groups = [];
            if (levelItems.length > 0) {
                groups.push({ label: 'Tingkat Lomba', items: levelItems });
            }
            if (fieldItems.length > 0) {
                groups.push({ label: 'Bidang / Kategori', items: fieldItems });
            }
            if (otherItems.length > 0) {
                groups.push({ label: 'Lainnya', items: otherItems });
            }

            return groups;
        },

        get flatFilteredOptions() {
            return this.filteredGroups.flatMap((group) => group.items);
        },

        get canCreateCustom() {
            const q = this.normalizedSearch;
            return q.length >= 2 && q.length <= 80 && this.exactOptionMatch === null;
        },

        get navigableCount() {
            return this.flatFilteredOptions.length + (this.canCreateCustom ? 1 : 0);
        },

        optionIndex(option) {
            return this.flatFilteredOptions.indexOf(option);
        },

        isSelected(option) {
            return this.value.toLowerCase() === option.toLowerCase();
        },

        toggle() {
            if (this.open) {
                this.close();
            } else {
                this.openPopover();
            }
        },

        openPopover() {
            this.open = true;
            this.highlightedIndex = 0;
            this.updatePosition();
            this.$nextTick(() => {
                this.updatePosition();
                this.$refs.searchInput?.focus();
            });
        },

        openAndPrompt() {
            this.clientError = 'Kategori kompetisi wajib dipilih.';
            this.openPopover();
        },

        close(focusTrigger = false) {
            this.open = false;
            this.search = '';
            this.highlightedIndex = 0;
            if (focusTrigger) {
                this.$nextTick(() => {
                    this.$refs.trigger?.focus();
                });
            }
        },

        onSearchInput() {
            this.highlightedIndex = 0;
            this.clientError = '';
        },

        selectOption(option) {
            this.value = this.normalize(option);
            this.clientError = '';
            this.close(true);
        },

        useCustom() {
            const clean = this.normalizedSearch;
            if (clean.length < 2 || clean.length > 80) {
                this.clientError = 'Nama kategori minimal 2 karakter dan maksimal 80 karakter.';
                return;
            }

            this.value = this.exactOptionMatch || clean;
            this.clientError = '';
            this.close(true);
        },

        clearValue() {
            this.value = '';
            this.search = '';
            this.clientError = '';
            this.openPopover();
        },

        moveHighlight(step) {
            const total = this.navigableCount;
            if (total === 0) {
                return;
            }

            this.highlightedIndex = (this.highlightedIndex + step + total) % total;
        },

        confirmHighlighted() {
            const options = this.flatFilteredOptions;
            if (options.length === 0) {
                if (this.canCreateCustom) {
                    this.useCustom();
                }
                return;
            }

            if (this.highlightedIndex < options.length) {
                this.selectOption(options[this.highlightedIndex]);
                return;
            }

            if (this.canCreateCustom) {
                this.useCustom();
            }
        },
    };
}
