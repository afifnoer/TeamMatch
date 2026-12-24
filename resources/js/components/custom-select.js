export default function customSelect() {
    return {
        open: false,
        options: [],
        value: '',
        placeholder: 'Pilih opsi...',
        search: '',
        searchable: false,
        creatable: false,
        clearable: false,
        autoSubmit: false,
        emptyText: 'Tidak ada opsi yang cocok.',
        minPanelWidth: 180,
        highlightedIndex: 0,
        clientError: '',
        panelStyle: '',
        _onDocPointerDown: null,
        _onViewportChange: null,

        init() {
            try {
                const parsed = JSON.parse(this.$el.dataset.options || '[]');
                this.options = Array.isArray(parsed)
                    ? parsed.map((item) => this.normalizeOption(item)).filter(Boolean)
                    : [];
            } catch {
                this.options = [];
            }

            if (this.$el.dataset.hasModel !== '1') {
                this.value = String(this.$el.dataset.initial ?? '');
            } else if (this.value === undefined || this.value === null) {
                this.value = String(this.$el.dataset.initial ?? '');
            }

            if (this.$el.dataset.placeholder) {
                this.placeholder = this.$el.dataset.placeholder;
            }

            this.searchable = this.$el.dataset.searchable === '1';
            this.creatable = this.$el.dataset.creatable === '1';
            this.clearable = this.$el.dataset.clearable === '1';
            this.autoSubmit = this.$el.dataset.autoSubmit === '1';

            if (this.$el.dataset.emptyText) {
                this.emptyText = this.$el.dataset.emptyText;
            }

            const parsedMinWidth = parseInt(this.$el.dataset.minPanelWidth || '180', 10);
            if (!Number.isNaN(parsedMinWidth) && parsedMinWidth > 0) {
                this.minPanelWidth = parsedMinWidth;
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

        normalizeWhitespace(raw) {
            return String(raw ?? '').trim().replace(/\s+/g, ' ');
        },

        normalizeOption(item) {
            if (typeof item === 'string' || typeof item === 'number') {
                const str = String(item);
                return {
                    value: str,
                    label: str,
                    description: '',
                    badge: '',
                    badgeVariant: 'neutral',
                    group: '',
                    keywords: '',
                };
            }

            if (item && typeof item === 'object') {
                return {
                    value: String(item.value ?? ''),
                    label: String(item.label ?? item.value ?? ''),
                    description: String(item.description ?? ''),
                    badge: String(item.badge ?? ''),
                    badgeVariant: String(item.badgeVariant ?? 'neutral'),
                    group: String(item.group ?? ''),
                    keywords: String(item.keywords ?? ''),
                };
            }

            return null;
        },

        get normalizedSearch() {
            return this.normalizeWhitespace(this.search);
        },

        get currentValue() {
            return String(this.value ?? '');
        },

        get selectedOption() {
            const current = this.currentValue;
            return this.options.find((opt) => opt.value === current) || null;
        },

        get hasSelection() {
            if (this.selectedOption) {
                return true;
            }
            return this.currentValue !== '';
        },

        get displayLabel() {
            if (this.selectedOption) {
                return this.selectedOption.label;
            }
            if (this.currentValue !== '') {
                return this.currentValue;
            }
            return this.placeholder;
        },

        get isPlaceholderState() {
            if (this.selectedOption) {
                return false;
            }
            return this.currentValue === '';
        },

        get isCustomValue() {
            if (!this.creatable || this.currentValue === '') {
                return false;
            }
            const currentLower = this.currentValue.toLowerCase();
            return !this.options.some((opt) => opt.value.toLowerCase() === currentLower);
        },

        get filteredOptions() {
            const q = this.normalizedSearch.toLowerCase();
            if (!q) {
                return this.options;
            }

            return this.options.filter((opt) => {
                const haystack = `${opt.label} ${opt.description} ${opt.badge} ${opt.keywords} ${opt.group}`.toLowerCase();
                return haystack.includes(q);
            });
        },

        get filteredGroups() {
            const items = this.filteredOptions;
            const hasNamedGroup = items.some((opt) => opt.group !== '');

            if (!hasNamedGroup) {
                return items.length > 0 ? [{ label: '', items }] : [];
            }

            const map = new Map();
            for (const opt of items) {
                const groupName = opt.group || 'Lainnya';
                if (!map.has(groupName)) {
                    map.set(groupName, []);
                }
                map.get(groupName).push(opt);
            }

            return Array.from(map.entries()).map(([label, groupItems]) => ({
                label,
                items: groupItems,
            }));
        },

        get exactOptionMatch() {
            const q = this.normalizedSearch.toLowerCase();
            if (!q) {
                return null;
            }
            return this.options.find(
                (opt) => opt.value.toLowerCase() === q || opt.label.toLowerCase() === q
            ) || null;
        },

        get canCreateCustom() {
            if (!this.creatable) {
                return false;
            }
            const q = this.normalizedSearch;
            return q.length >= 2 && q.length <= 100 && this.exactOptionMatch === null;
        },

        get navigableCount() {
            return this.filteredOptions.length + (this.canCreateCustom ? 1 : 0);
        },

        optionIndex(opt) {
            return this.filteredOptions.indexOf(opt);
        },

        isSelected(opt) {
            return this.currentValue === opt.value;
        },

        badgeClasses(variant) {
            switch (variant) {
                case 'success':
                    return 'bg-brand-mint text-brand-dark';
                case 'warning':
                    return 'bg-amber-100 text-amber-800';
                default:
                    return 'bg-slate-100 text-slate-600';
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

            // Close cleanly if trigger scrolled completely outside viewport
            if (rect.bottom < 0 || rect.top > window.innerHeight) {
                this.close(false);
                return;
            }

            const gap = 6;
            const viewportWidth = window.innerWidth;
            const viewportHeight = window.innerHeight;
            const desiredWidth = Math.max(rect.width, this.minPanelWidth);
            const width = Math.min(desiredWidth, viewportWidth - 16);
            const left = Math.max(8, Math.min(rect.left, viewportWidth - width - 8));

            const estimatedHeight = this.searchable ? 310 : 240;
            const spaceBelow = viewportHeight - rect.bottom - gap;
            const spaceAbove = rect.top - gap;
            const flipUp = spaceBelow < Math.min(220, estimatedHeight) && spaceAbove > spaceBelow;

            if (flipUp) {
                const bottom = Math.max(8, viewportHeight - rect.top + gap);
                this.panelStyle = `position:fixed; left:${Math.round(left)}px; bottom:${Math.round(bottom)}px; width:${Math.round(width)}px; z-index:70;`;
            } else {
                const top = Math.max(8, rect.bottom + gap);
                this.panelStyle = `position:fixed; left:${Math.round(left)}px; top:${Math.round(top)}px; width:${Math.round(width)}px; z-index:70;`;
            }
        },

        toggle() {
            if (this.$refs.trigger?.disabled) {
                return;
            }

            if (this.open) {
                this.close(false);
            } else {
                this.openPopover();
            }
        },

        openPopover() {
            if (this.$refs.trigger?.disabled) {
                return;
            }

            this.open = true;
            const selectedIdx = this.filteredOptions.findIndex((opt) => this.isSelected(opt));
            this.highlightedIndex = selectedIdx >= 0 ? selectedIdx : 0;
            this.updatePosition();

            this.$nextTick(() => {
                this.updatePosition();
                if (this.searchable) {
                    this.$refs.searchInput?.focus();
                } else {
                    this.$refs.listbox?.focus();
                }
            });
        },

        openAndPrompt() {
            this.clientError = 'Pilihan ini wajib diisi.';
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

        selectOption(opt) {
            const nextVal = String(opt.value ?? '');
            const changed = this.currentValue !== nextVal;
            this.value = nextVal;
            this.clientError = '';
            this.close(!this.autoSubmit);

            if (this.autoSubmit && changed) {
                this.$nextTick(() => {
                    const form = this.$el.closest('form');
                    if (form) {
                        form.submit();
                    }
                });
            }
        },

        useCustom() {
            const clean = this.normalizedSearch;
            if (clean.length < 2 || clean.length > 100) {
                this.clientError = 'Minimal 2 karakter dan maksimal 100 karakter.';
                return;
            }

            const matched = this.exactOptionMatch;
            this.value = matched ? matched.value : clean;
            this.clientError = '';
            this.close(true);
        },

        clearValue() {
            const changed = this.currentValue !== '';
            this.value = '';
            this.search = '';
            this.clientError = '';

            if (this.autoSubmit && changed) {
                this.close(false);
                this.$nextTick(() => {
                    const form = this.$el.closest('form');
                    if (form) {
                        form.submit();
                    }
                });
                return;
            }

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
            const items = this.filteredOptions;
            if (items.length === 0) {
                if (this.canCreateCustom) {
                    this.useCustom();
                }
                return;
            }

            if (this.highlightedIndex < items.length) {
                this.selectOption(items[this.highlightedIndex]);
                return;
            }

            if (this.canCreateCustom) {
                this.useCustom();
            }
        },
    };
}
