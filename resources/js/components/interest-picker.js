export default function interestPicker() {
    return {
        catalog: [],
        selectedIds: [],
        customInterests: [],
        disabled: false,
        searchQuery: '',
        showCustomForm: false,
        newInterestInput: '',
        customFeedback: '',
        customFeedbackType: 'info',

        init() {
            try {
                const parsedCatalog = JSON.parse(this.$el.dataset.catalog || '[]');
                this.catalog = Array.isArray(parsedCatalog)
                    ? parsedCatalog.map((item) => ({
                        id: Number(item.id),
                        name: String(item.name || '').trim(),
                    })).filter((item) => item.id > 0 && item.name !== '')
                    : [];
            } catch {
                this.catalog = [];
            }

            try {
                const parsedIds = JSON.parse(this.$el.dataset.selectedIds || '[]');
                this.selectedIds = Array.isArray(parsedIds)
                    ? [...new Set(parsedIds.map((id) => Number(id)).filter((id) => id > 0))]
                    : [];
            } catch {
                this.selectedIds = [];
            }

            try {
                const parsedCustom = JSON.parse(this.$el.dataset.customInterests || '[]');
                this.customInterests = Array.isArray(parsedCustom)
                    ? parsedCustom.map((name) => this.normalize(name)).filter(Boolean)
                    : [];
            } catch {
                this.customInterests = [];
            }

            this.disabled = this.$el.dataset.disabled === '1';
            this.showCustomForm = this.$el.dataset.openCustom === '1';

            this.notifyParent();
        },

        normalize(raw) {
            return String(raw ?? '').trim().replace(/\s+/g, ' ');
        },

        notifyParent() {
            this.$dispatch('interest-picker-change', {
                total: this.totalSelected(),
                selectedIds: [...this.selectedIds],
                customInterests: [...this.customInterests],
            });
        },

        isSelected(id) {
            return this.selectedIds.includes(Number(id));
        },

        toggle(id) {
            if (this.disabled) {
                return;
            }
            const numId = Number(id);
            if (this.isSelected(numId)) {
                this.selectedIds = this.selectedIds.filter((item) => item !== numId);
            } else {
                this.selectedIds = [...this.selectedIds, numId];
            }
            this.notifyParent();
        },

        removeCustomInterest(index) {
            if (this.disabled) {
                return;
            }
            this.customInterests.splice(index, 1);
            this.notifyParent();
        },

        clearAll() {
            if (this.disabled) {
                return;
            }
            this.selectedIds = [];
            this.customInterests = [];
            this.customFeedback = '';
            this.notifyParent();
        },

        totalSelected() {
            return this.selectedIds.length + this.customInterests.length;
        },

        toggleCustomForm() {
            if (this.disabled) {
                return;
            }
            this.showCustomForm = !this.showCustomForm;
            if (this.showCustomForm) {
                this.$nextTick(() => this.$refs.customInterestInput?.focus());
            }
        },

        filteredCatalog() {
            const q = this.normalize(this.searchQuery).toLowerCase();
            if (!q) {
                return this.catalog;
            }
            return this.catalog.filter((item) => item.name.toLowerCase().includes(q));
        },

        filteredCustom() {
            const q = this.normalize(this.searchQuery).toLowerCase();
            if (!q) {
                return this.customInterests;
            }
            return this.customInterests.filter((name) => name.toLowerCase().includes(q));
        },

        exactInterestExists(raw) {
            const q = this.normalize(raw).toLowerCase();
            if (!q) {
                return true;
            }
            return this.catalog.some((item) => item.name.toLowerCase() === q)
                || this.customInterests.some((name) => name.toLowerCase() === q);
        },

        addCustomInterest(rawName) {
            if (this.disabled) {
                return;
            }

            const clean = this.normalize(rawName);
            this.customFeedback = '';

            if (clean.length < 2) {
                this.customFeedback = 'Nama bidang minat minimal 2 karakter.';
                this.customFeedbackType = 'warning';
                return;
            }

            if (clean.length > 80) {
                this.customFeedback = 'Nama bidang minat maksimal 80 karakter.';
                this.customFeedbackType = 'warning';
                return;
            }

            const existingMaster = this.catalog.find(
                (item) => item.name.toLowerCase() === clean.toLowerCase()
            );

            if (existingMaster) {
                if (!this.isSelected(existingMaster.id)) {
                    this.selectedIds = [...this.selectedIds, existingMaster.id];
                }
                this.customFeedback = `Bidang minat "${existingMaster.name}" sudah ada di daftar dan langsung dipilih.`;
                this.customFeedbackType = 'info';
            } else if (!this.customInterests.some((name) => name.toLowerCase() === clean.toLowerCase())) {
                if (this.customInterests.length >= 20) {
                    this.customFeedback = 'Maksimal 20 bidang minat tambahan dalam satu kali penyimpanan.';
                    this.customFeedbackType = 'warning';
                    return;
                }
                this.customInterests = [...this.customInterests, clean];
                this.customFeedback = `"${clean}" ditambahkan ke bidang minat tim.`;
                this.customFeedbackType = 'success';
            }

            this.newInterestInput = '';
            this.searchQuery = '';
            this.showCustomForm = false;
            this.notifyParent();
        },
    };
}
