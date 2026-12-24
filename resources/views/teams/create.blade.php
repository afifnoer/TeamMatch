@extends('layouts.app')

@section('title', 'Buat Tim Baru — TeamMatch')
@section('breadcrumb', 'Tim Saya / Buat Tim')

@section('content')
    @php
        use App\Support\DateTimeHelper;

        $initialCompetitionId = (string) old('competition_id', $selectedCompetitionId ?? '');
        $initialMaxMembers = max(2, min(20, (int) old('max_members', 4)));
        $initialStatus = (string) old('initial_status', 'OPEN');
        $initialInterests = array_values(array_unique(array_map(
            'intval',
            is_array(old('interest_ids')) ? old('interest_ids') : []
        )));
        $initialCustomInterests = is_array(old('custom_interests'))
            ? array_values(array_filter(array_map(
                static fn ($v): string => is_string($v) ? trim($v) : '',
                old('custom_interests')
            )))
            : [];
        $initialInterestCount = count($initialInterests) + count($initialCustomInterests);

        $oldAvailabilities = old('availabilities');
        $initialAvailabilities = is_array($oldAvailabilities)
            ? array_values($oldAvailabilities)
            : [];

        $oldRequirements = old('requirements');
        $initialRequirements = is_array($oldRequirements)
            ? collect($oldRequirements)->map(static fn ($item): array => [
                'role_name' => (string) ($item['role_name'] ?? ''),
                'quota' => max(1, (int) ($item['quota'] ?? 1)),
                'description' => (string) ($item['description'] ?? ''),
                'skill_ids' => array_map('intval', is_array($item['skill_ids'] ?? null) ? $item['skill_ids'] : []),
                'skill_search' => '',
            ])->values()->all()
            : [];

        $hasStep2ErrorsOnly = $errors->isNotEmpty()
            && collect($errors->keys())->every(static fn (string $key): bool => str_starts_with($key, 'requirements'));
        $initialStep = $hasStep2ErrorsOnly ? 2 : 1;

        $competitionsMeta = $competitions->mapWithKeys(static fn ($comp): array => [
            (string) $comp->id => [
                'name' => $comp->name,
                'organizer' => $comp->organizer,
                'type' => $comp->competition_type,
                'deadline' => DateTimeHelper::formatDateTimeWib($comp->registration_end),
                'is_verified' => (bool) $comp->is_verified,
                'already_joined' => in_array($comp->id, $joinedCompetitionIds, true),
            ],
        ]);

        $competitionSelectOptions = $competitions->map(static fn ($comp): array => [
            'value' => (string) $comp->id,
            'label' => (string) $comp->name,
            'description' => (string) $comp->organizer,
            'badge' => in_array($comp->id, $joinedCompetitionIds, true) ? 'Sudah Tergabung' : '',
            'badgeVariant' => 'warning',
            'keywords' => (string) ($comp->competition_type ?? ''),
        ])->values()->all();

        $daySelectOptions = collect($daysOfWeek)->map(static fn ($day): array => [
            'value' => $day->value,
            'label' => $day->label(),
        ])->values()->all();

        $skillsCatalog = $skills->map(static fn ($skill): array => [
            'id' => (int) $skill->id,
            'name' => (string) $skill->name,
            'category' => (string) ($skill->category ?: 'Lainnya'),
        ])->values()->all();

        $rolePresets = [
            'Frontend Developer',
            'Backend Developer',
            'UI/UX Designer',
            'Data / AI Engineer',
            'Mobile Developer',
            'Business & Pitching',
        ];
    @endphp

    <div
        x-data="{
            step: {{ $initialStep }},
            competitionId: '',
            competitionsMeta: {},
            skillsCatalog: [],
            maxMembers: {{ $initialMaxMembers }},
            initialStatus: 'OPEN',
            selectedInterestTotal: {{ $initialInterestCount }},
            availabilities: [],
            requirements: [],
            submitting: false,
            clientAlert: {
                show: false,
                type: 'warning',
                title: '',
                message: '',
            },
            alertTimeout: null,
            init() {
                this.competitionId = this.$el.dataset.initialCompetitionId || '';
                this.initialStatus = this.$el.dataset.initialStatus || 'OPEN';
                try { this.competitionsMeta = JSON.parse(this.$el.dataset.competitionsMeta || '{}'); } catch {}
                try { this.skillsCatalog = JSON.parse(this.$el.dataset.skillsCatalog || '[]'); } catch {}
                try { this.availabilities = JSON.parse(this.$el.dataset.initialAvailabilities || '[]'); } catch {}
                try { this.requirements = JSON.parse(this.$el.dataset.initialRequirements || '[]'); } catch {}
            },
            get safeMaxMembers() {
                const parsed = parseInt(this.maxMembers, 10);
                if (Number.isNaN(parsed)) return 2;
                return Math.max(2, Math.min(20, parsed));
            },
            get maxNonLeaderSlots() {
                return Math.max(1, this.safeMaxMembers - 1);
            },
            get totalRequirementQuota() {
                return this.requirements.reduce((sum, item) => sum + Math.max(0, parseInt(item.quota, 10) || 0), 0);
            },
            get remainingSlots() {
                return Math.max(0, this.maxNonLeaderSlots - this.totalRequirementQuota);
            },
            get isQuotaExceeded() {
                return this.totalRequirementQuota > this.maxNonLeaderSlots;
            },
            get isQuotaIncomplete() {
                return this.requirements.length > 0 && this.totalRequirementQuota < this.maxNonLeaderSlots;
            },
            get isQuotaComplete() {
                return this.requirements.length > 0 && this.totalRequirementQuota === this.maxNonLeaderSlots;
            },
            get slotProgressPercent() {
                if (this.maxNonLeaderSlots <= 0) return 0;
                return Math.min(100, Math.round((this.totalRequirementQuota / this.maxNonLeaderSlots) * 100));
            },
            get selectedCompetition() {
                return this.competitionsMeta[String(this.competitionId)] || null;
            },
            clampMaxMembers() {
                this.maxMembers = this.safeMaxMembers;
            },
            adjustMaxMembers(delta) {
                this.maxMembers = Math.max(2, Math.min(20, this.safeMaxMembers + delta));
            },
            showClientAlert(type, title, message) {
                if (this.alertTimeout) {
                    clearTimeout(this.alertTimeout);
                }
                this.clientAlert = { show: true, type, title, message };
                this.alertTimeout = setTimeout(() => {
                    this.clientAlert.show = false;
                }, 5500);
            },
            dismissClientAlert() {
                if (this.alertTimeout) {
                    clearTimeout(this.alertTimeout);
                }
                this.clientAlert.show = false;
            },
            addAvailability() {
                this.availabilities.push({ day: 'MONDAY', start_time: '19:00', end_time: '21:00' });
            },
            removeAvailability(index) {
                this.availabilities.splice(index, 1);
            },
            presetUsageCount(presetName) {
                const target = String(presetName || '').trim().toLowerCase();
                return this.requirements.filter((item) => String(item.role_name || '').trim().toLowerCase() === target).length;
            },
            addRequirement(presetName = '') {
                if (this.remainingSlots === 0 && this.maxNonLeaderSlots > 0) {
                    this.showClientAlert(
                        'info',
                        'Semua Slot Sudah Teralokasi',
                        'Seluruh ' + this.maxNonLeaderSlots + ' slot anggota non-ketua sudah terisi. Naikkan Jumlah Anggota di Langkah 1 jika ingin menambah posisi baru.'
                    );
                    return;
                }
                this.requirements.push({
                    role_name: presetName,
                    quota: 1,
                    description: '',
                    skill_ids: [],
                    skill_search: '',
                });
                const newIndex = this.requirements.length - 1;
                if (presetName === '') {
                    this.$nextTick(() => {
                        const input = document.getElementById('req-role-name-' + newIndex);
                        if (input) input.focus();
                    });
                }
            },
            removeRequirement(index) {
                this.requirements.splice(index, 1);
            },
            adjustRequirementQuota(reqIndex, delta) {
                const req = this.requirements[reqIndex];
                if (!req) return;
                const current = Math.max(1, parseInt(req.quota, 10) || 1);
                const next = Math.max(1, Math.min(this.maxNonLeaderSlots, current + delta));
                if (delta > 0 && current >= this.maxNonLeaderSlots) {
                    this.showClientAlert(
                        'info',
                        'Batas Slot Tercapai',
                        'Kuota satu posisi tidak dapat melebihi total ' + this.maxNonLeaderSlots + ' slot anggota non-ketua.'
                    );
                    return;
                }
                req.quota = next;
            },
            toggleRequirementSkill(reqIndex, skillId) {
                const list = this.requirements[reqIndex].skill_ids;
                const idx = list.indexOf(skillId);
                if (idx >= 0) {
                    list.splice(idx, 1);
                } else {
                    list.push(skillId);
                }
            },
            filteredSkillGroups(query) {
                const q = String(query || '').trim().toLowerCase();
                const filtered = this.skillsCatalog.filter((skill) => {
                    if (!q) return true;
                    return skill.name.toLowerCase().includes(q) || skill.category.toLowerCase().includes(q);
                });
                const groups = {};
                for (const skill of filtered) {
                    if (!groups[skill.category]) groups[skill.category] = [];
                    groups[skill.category].push(skill);
                }
                return Object.entries(groups).map(([category, items]) => ({ category, items }));
            },
            scrollToSlotAlert() {
                this.$nextTick(() => {
                    const el = document.getElementById('slot-allocation-alert');
                    if (el) {
                        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        el.focus({ preventScroll: true });
                    }
                });
            },
            handleFormSubmit(event) {
                this.clampMaxMembers();

                const nameEl = document.getElementById('team_name');
                const descEl = document.getElementById('team_description');
                const teamName = nameEl ? nameEl.value.trim() : '';
                const teamDesc = descEl ? descEl.value.trim() : '';

                if (!this.competitionId) {
                    event.preventDefault();
                    this.step = 1;
                    this.showClientAlert('warning', 'Kompetisi Belum Dipilih', 'Pilih kompetisi tujuan terlebih dahulu pada Langkah 1.');
                    this.$nextTick(() => window.scrollTo({ top: 0, behavior: 'smooth' }));
                    return;
                }

                if (teamName.length < 3) {
                    event.preventDefault();
                    this.step = 1;
                    this.showClientAlert('warning', 'Nama Tim Belum Lengkap', 'Isi Nama Tim minimal 3 karakter pada Langkah 1.');
                    this.$nextTick(() => { if (nameEl) nameEl.focus(); });
                    return;
                }

                if (teamDesc.length < 10) {
                    event.preventDefault();
                    this.step = 1;
                    this.showClientAlert('warning', 'Deskripsi Tim Belum Lengkap', 'Isi Deskripsi Ide & Target Tim minimal 10 karakter pada Langkah 1.');
                    this.$nextTick(() => { if (descEl) descEl.focus(); });
                    return;
                }

                if (this.isQuotaIncomplete) {
                    event.preventDefault();
                    this.step = 2;
                    this.showClientAlert(
                        'warning',
                        'Alokasi Slot Belum Lengkap',
                        'Baru terisi ' + this.totalRequirementQuota + ' dari ' + this.maxNonLeaderSlots + ' slot anggota. Lengkapi ' + this.remainingSlots + ' slot lagi atau kosongkan semua posisi untuk Anggota Umum.'
                    );
                    this.scrollToSlotAlert();
                    return;
                }

                if (this.isQuotaExceeded) {
                    event.preventDefault();
                    this.step = 2;
                    this.showClientAlert(
                        'error',
                        'Kuota Posisi Melebihi Batas',
                        'Total kuota posisi (' + this.totalRequirementQuota + ') melebihi ' + this.maxNonLeaderSlots + ' slot anggota non-ketua. Kurangi kuota posisi atau naikkan Jumlah Anggota di Langkah 1.'
                    );
                    this.scrollToSlotAlert();
                    return;
                }

                for (let i = 0; i < this.requirements.length; i++) {
                    if (!String(this.requirements[i].role_name || '').trim()) {
                        event.preventDefault();
                        this.step = 2;
                        this.showClientAlert(
                            'warning',
                            'Nama Posisi Wajib Diisi',
                            'Lengkapi Nama Posisi pada Posisi #' + (i + 1) + ' sebelum membuat tim.'
                        );
                        this.$nextTick(() => {
                            const input = document.getElementById('req-role-name-' + i);
                            if (input) input.focus();
                        });
                        return;
                    }
                }

                this.submitting = true;
            }
        }"
        data-initial-competition-id="{{ $initialCompetitionId }}"
        data-initial-status="{{ $initialStatus }}"
        data-competitions-meta="{{ json_encode($competitionsMeta, JSON_UNESCAPED_UNICODE) }}"
        data-skills-catalog="{{ json_encode($skillsCatalog, JSON_UNESCAPED_UNICODE) }}"
        data-initial-availabilities="{{ json_encode($initialAvailabilities, JSON_UNESCAPED_UNICODE) }}"
        data-initial-requirements="{{ json_encode($initialRequirements, JSON_UNESCAPED_UNICODE) }}"
        class="mx-auto max-w-3xl space-y-6"
    >
        <!-- Client-Side Floating Alert Toast (Konsisten dengan components/toast.blade.php) -->
        <div
            x-show="clientAlert.show"
            x-cloak
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 translate-y-1.5"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-1.5"
            role="alert"
            aria-live="assertive"
            :class="{
                'border-l-amber-500': clientAlert.type === 'warning',
                'border-l-red-500': clientAlert.type === 'error',
                'border-l-blue-500': clientAlert.type === 'info'
            }"
            class="fixed top-20 right-4 z-50 w-[calc(100%-2rem)] max-w-sm rounded-xl border border-border-subtle border-l-4 bg-white p-4 shadow-lg"
        >
            <div class="flex items-start gap-3">
                <div
                    class="mt-0.5 shrink-0"
                    :class="{
                        'text-amber-600': clientAlert.type === 'warning',
                        'text-red-600': clientAlert.type === 'error',
                        'text-blue-600': clientAlert.type === 'info'
                    }"
                >
                    <svg x-show="clientAlert.type === 'warning'" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 5a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 5Zm0 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
                    </svg>
                    <svg x-show="clientAlert.type === 'error'" x-cloak class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16ZM8.28 7.22a.75.75 0 0 0-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06L10 11.06l1.72 1.72a.75.75 0 1 0 1.06-1.06L11.06 10l1.72-1.72a.75.75 0 0 0-1.06-1.06L10 8.94 8.28 7.22Z" clip-rule="evenodd" />
                    </svg>
                    <svg x-show="clientAlert.type === 'info'" x-cloak class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-7-4a1 1 0 1 1-2 0 1 1 0 0 1 2 0ZM9 9a.75.75 0 0 0 0 1.5h.253a.25.25 0 0 1 .244.304l-.459 2.066A1.75 1.75 0 0 0 10.747 15H11a.75.75 0 0 0 0-1.5h-.253a.25.25 0 0 1-.244-.304l.459-2.066A1.75 1.75 0 0 0 9.253 9H9Z" clip-rule="evenodd" />
                    </svg>
                </div>

                <div class="min-w-0 flex-1 text-xs">
                    <p class="font-semibold text-ink-primary" x-text="clientAlert.title"></p>
                    <p class="mt-0.5 leading-relaxed text-ink-secondary" x-text="clientAlert.message"></p>
                </div>

                <button
                    type="button"
                    @click="dismissClientAlert()"
                    class="cursor-pointer rounded-md p-1 text-slate-400 transition-colors hover:bg-slate-100 hover:text-ink-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                    aria-label="Tutup peringatan"
                >
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Editorial Clean Header + Minimal 2-Step Progress -->
        <header class="flex flex-col gap-4 border-b border-border-subtle pb-5 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <a
                    href="{{ route('teams.my') }}"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-secondary transition-colors hover:text-brand-dark"
                >
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    <span>Kembali ke Tim Saya</span>
                </a>
                <h1 class="mt-2 text-xl font-bold tracking-tight text-ink-primary sm:text-2xl">
                    Buat Tim Kompetisi Baru
                </h1>
                <p class="mt-1 text-sm text-ink-secondary">
                    Kamu otomatis tercatat sebagai Ketua Tim dan ruang chat tim akan langsung dibuat.
                </p>
            </div>

            <!-- Minimal Stepper -->
            <div class="flex shrink-0 items-center gap-2.5">
                <button
                    type="button"
                    @click="step = 1"
                    class="inline-flex cursor-pointer items-center gap-2 whitespace-nowrap text-xs font-semibold transition-colors focus-visible:outline-none"
                    :class="step === 1 ? 'text-ink-primary' : 'text-brand-dark'"
                >
                    <span
                        class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold transition-colors"
                        :class="step === 1 ? 'bg-brand-primary text-white' : 'bg-brand-mint text-brand-dark'"
                    >
                        <span x-show="step === 1">1</span>
                        <svg x-show="step !== 1" x-cloak class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                        </svg>
                    </span>
                    <span>Detail Tim</span>
                </button>

                <span class="h-px w-6 shrink-0 bg-slate-300" aria-hidden="true"></span>

                <button
                    type="button"
                    @click="step = 2"
                    class="inline-flex cursor-pointer items-center gap-2 whitespace-nowrap text-xs font-semibold transition-colors focus-visible:outline-none"
                    :class="step === 2 ? 'text-ink-primary' : 'text-ink-secondary hover:text-ink-primary'"
                >
                    <span
                        class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold transition-colors"
                        :class="step === 2 ? 'bg-brand-primary text-white' : 'border border-slate-300 bg-white text-ink-secondary'"
                    >
                        2
                    </span>
                    <span>Posisi &amp; Skill</span>
                </button>
            </div>
        </header>

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 border-l-4 border-l-red-500 bg-red-50 px-4 py-3 text-xs text-red-700" role="alert">
                <p class="font-bold">Periksa kembali isian formulir berikut:</p>
                <ul class="mt-1.5 list-disc space-y-0.5 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($competitions->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8">
                <x-empty-state
                    title="Belum ada kompetisi aktif"
                    description="Tim hanya dapat dibentuk untuk kompetisi yang masih membuka pendaftaran. Unggah kompetisi baru terlebih dahulu untuk mulai membentuk tim."
                >
                    <x-button :href="route('competitions.create')" variant="primary" size="md">
                        + Unggah Kompetisi Baru
                    </x-button>
                </x-empty-state>
            </div>
        @else
            <form
                method="POST"
                action="{{ route('teams.store') }}"
                novalidate
                @submit="handleFormSubmit($event)"
            >
                @csrf

                <!-- ========================================================= -->
                <!-- LANGKAH 1: Unified Clean Workspace Card                   -->
                <!-- ========================================================= -->
                <div
                    x-show="step === 1"
                    class="overflow-hidden rounded-2xl border border-border-subtle bg-white shadow-xs divide-y divide-border-subtle"
                >
                    <!-- Bagian A: Informasi Dasar -->
                    <section class="space-y-5 p-5 sm:p-6">
                        <div>
                            <h2 class="text-sm font-bold text-ink-primary">Informasi Dasar</h2>
                            <p class="mt-0.5 text-xs text-ink-secondary">
                                Pilih lomba tujuan, beri nama tim yang jelas, serta tentukan jumlah anggota dan status awal rekrutmen.
                            </p>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <!-- Pilih Kompetisi -->
                            <div>
                                <label for="competition_id" class="block text-xs font-semibold text-ink-primary">
                                    Kompetisi Tujuan <span class="text-red-600">*</span>
                                </label>
                                <x-select
                                    id="competition_id"
                                    name="competition_id"
                                    model="competitionId"
                                    :options="$competitionSelectOptions"
                                    :value="$initialCompetitionId"
                                    placeholder="Pilih atau cari kompetisi aktif..."
                                    :searchable="true"
                                    search-placeholder="Cari nama lomba, penyelenggara, atau kategori..."
                                    empty-text="Kompetisi tidak ditemukan."
                                    :required="true"
                                    :has-error="$errors->has('competition_id')"
                                    surface="white"
                                    class="mt-1.5"
                                />
                                @error('competition_id')
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Nama Tim -->
                            <div>
                                <label for="team_name" class="block text-xs font-semibold text-ink-primary">
                                    Nama Tim <span class="text-red-600">*</span>
                                </label>
                                <input
                                    id="team_name"
                                    name="name"
                                    type="text"
                                    required
                                    minlength="3"
                                    maxlength="120"
                                    value="{{ old('name') }}"
                                    placeholder="Contoh: Tim Garuda AI"
                                    class="mt-1.5 block w-full rounded-xl border {{ $errors->has('name') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm text-ink-primary placeholder:text-slate-400 focus:outline-none focus:ring-2"
                                >
                                @error('name')
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <!-- Selected Competition Quick Info Strip -->
                        <template x-if="selectedCompetition">
                            <div
                                class="flex flex-wrap items-center justify-between gap-2 rounded-xl border px-3.5 py-2.5 text-xs"
                                :class="selectedCompetition.already_joined ? 'border-amber-200 bg-amber-50/80 text-amber-900' : 'border-brand-light bg-brand-mint/35 text-brand-dark'"
                            >
                                <div class="min-w-0">
                                    <p class="truncate font-semibold" x-text="selectedCompetition.name + ' · ' + selectedCompetition.organizer"></p>
                                    <p class="mt-0.5 text-[11px] opacity-85" x-text="'Batas pendaftaran: ' + selectedCompetition.deadline"></p>
                                </div>
                                <template x-if="selectedCompetition.already_joined">
                                    <span class="shrink-0 rounded-full bg-amber-200/80 px-2.5 py-0.5 text-[11px] font-semibold text-amber-950">
                                        Kamu sudah aktif di lomba ini
                                    </span>
                                </template>
                            </div>
                        </template>

                        <!-- Deskripsi Tim -->
                        <div>
                            <label for="team_description" class="block text-xs font-semibold text-ink-primary">
                                Deskripsi Ide &amp; Target Tim <span class="text-red-600">*</span>
                            </label>
                            <textarea
                                id="team_description"
                                name="description"
                                rows="4"
                                required
                                minlength="10"
                                placeholder="Jelaskan ide proyek, ruang lingkup pengerjaan, ekspektasi kolaborasi, serta target tim pada kompetisi ini..."
                                class="mt-1.5 block w-full rounded-xl border {{ $errors->has('description') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm leading-relaxed text-ink-primary placeholder:text-slate-400 focus:outline-none focus:ring-2"
                            >{{ old('description') }}</textarea>
                            @error('description')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Jumlah Anggota (Input Tunggal Clean + Penjelasan Komposisi Real-Time) -->
                        <div class="rounded-xl border border-border-subtle bg-surface-canvas/65 p-4">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <label for="max_members" class="block text-xs font-bold text-ink-primary">
                                        Jumlah Anggota <span class="text-red-600">*</span>
                                    </label>
                                    <p class="mt-0.5 text-[11px] leading-relaxed text-ink-secondary">
                                        Total kapasitas tim <strong class="font-semibold text-ink-primary">termasuk kamu sebagai Ketua Tim</strong> (2&ndash;20 orang).
                                    </p>
                                </div>

                                <div class="flex shrink-0 items-center gap-2 self-start sm:self-auto">
                                    <div class="inline-flex items-center overflow-hidden rounded-xl border {{ $errors->has('max_members') ? 'border-red-400' : 'border-border-subtle' }} bg-white shadow-2xs">
                                        <button
                                            type="button"
                                            @click="adjustMaxMembers(-1)"
                                            :disabled="safeMaxMembers <= 2"
                                            aria-label="Kurangi jumlah anggota"
                                            class="flex h-10 w-10 cursor-pointer items-center justify-center text-base font-semibold text-ink-secondary transition-colors hover:bg-slate-50 hover:text-ink-primary disabled:cursor-not-allowed disabled:opacity-40"
                                        >
                                            &minus;
                                        </button>
                                        <input
                                            id="max_members"
                                            name="max_members"
                                            type="number"
                                            min="2"
                                            max="20"
                                            required
                                            x-model.number="maxMembers"
                                            @blur="clampMaxMembers()"
                                            class="h-10 w-14 border-x border-border-subtle bg-white text-center text-sm font-bold tabular-nums text-ink-primary focus:outline-none"
                                        >
                                        <button
                                            type="button"
                                            @click="adjustMaxMembers(1)"
                                            :disabled="safeMaxMembers >= 20"
                                            aria-label="Tambah jumlah anggota"
                                            class="flex h-10 w-10 cursor-pointer items-center justify-center text-base font-semibold text-ink-secondary transition-colors hover:bg-slate-50 hover:text-ink-primary disabled:cursor-not-allowed disabled:opacity-40"
                                        >
                                            +
                                        </button>
                                    </div>
                                    <span class="text-xs font-medium text-ink-secondary">orang</span>
                                </div>
                            </div>

                            <!-- Ringkasan Komposisi & Aturan Tim -->
                            <div class="mt-3.5 flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-border-subtle/80 pt-3 text-[11px]">
                                <span class="inline-flex items-center gap-1.5 font-semibold text-brand-dark">
                                    <span class="h-1.5 w-1.5 rounded-full bg-brand-primary" aria-hidden="true"></span>
                                    <span>
                                        Komposisi: <span class="tabular-nums">1 Ketua + <span x-text="maxNonLeaderSlots"></span> Slot Anggota</span>
                                    </span>
                                </span>
                                <span class="text-ink-secondary">
                                    Status otomatis <strong>Penuh</strong> saat <span class="tabular-nums" x-text="safeMaxMembers"></span> anggota tercapai.
                                </span>
                                <span class="text-ink-secondary">
                                    Pengajuan <strong>Dosen Pembimbing</strong> aktif mulai minimal 2 anggota aktif.
                                </span>
                            </div>

                            @error('max_members')
                                <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                            @error('min_members')
                                <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Status Awal Rekrutmen -->
                        <div class="pt-1">
                            <span class="block text-xs font-semibold text-ink-primary">
                                Status Awal Rekrutmen <span class="text-red-600">*</span>
                            </span>
                            <div class="mt-2 grid gap-3 sm:grid-cols-2">
                                <label
                                    class="flex cursor-pointer items-start justify-between gap-3 rounded-xl border p-3.5 transition-colors"
                                    :class="initialStatus === 'OPEN' ? 'border-brand-primary bg-brand-mint/35' : 'border-border-subtle bg-white hover:border-slate-300'"
                                >
                                    <input type="radio" name="initial_status" value="OPEN" x-model="initialStatus" class="sr-only">
                                    <div>
                                        <p class="text-xs font-bold text-ink-primary">Terbuka</p>
                                        <p class="mt-0.5 text-[11px] leading-relaxed text-ink-secondary">
                                            Tim langsung tampil di katalog lomba dan rekomendasi pencocokan mahasiswa.
                                        </p>
                                    </div>
                                    <span
                                        :class="initialStatus === 'OPEN' ? 'border-brand-primary bg-brand-primary text-white' : 'border-slate-300 bg-white'"
                                        class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full border transition-colors"
                                        aria-hidden="true"
                                    >
                                        <svg x-show="initialStatus === 'OPEN'" x-cloak class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                        </svg>
                                    </span>
                                </label>

                                <label
                                    class="flex cursor-pointer items-start justify-between gap-3 rounded-xl border p-3.5 transition-colors"
                                    :class="initialStatus === 'CLOSED' ? 'border-brand-primary bg-brand-mint/35' : 'border-border-subtle bg-white hover:border-slate-300'"
                                >
                                    <input type="radio" name="initial_status" value="CLOSED" x-model="initialStatus" class="sr-only">
                                    <div>
                                        <p class="text-xs font-bold text-ink-primary">Tertutup Sementara</p>
                                        <p class="mt-0.5 text-[11px] leading-relaxed text-ink-secondary">
                                            Siapkan detail tim terlebih dulu; belum menerima lamaran atau undangan baru.
                                        </p>
                                    </div>
                                    <span
                                        :class="initialStatus === 'CLOSED' ? 'border-brand-primary bg-brand-primary text-white' : 'border-slate-300 bg-white'"
                                        class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full border transition-colors"
                                        aria-hidden="true"
                                    >
                                        <svg x-show="initialStatus === 'CLOSED'" x-cloak class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                        </svg>
                                    </span>
                                </label>
                            </div>
                            @error('initial_status')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </section>

                    <!-- Bagian B: Bidang Minat Tim (Konsisten dengan Profil Saya + Tambah Minat Baru) -->
                    <section
                        @interest-picker-change="selectedInterestTotal = $event.detail.total"
                        class="space-y-4 p-5 sm:p-6"
                    >
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <h2 class="text-sm font-bold text-ink-primary">
                                    Bidang Minat Tim <span class="font-normal text-ink-secondary">(Opsional)</span>
                                </h2>
                                <p class="mt-0.5 text-xs text-ink-secondary">
                                    Pilih minat yang tersedia atau tambahkan bidang minat baru bila belum ada di daftar.
                                </p>
                            </div>
                            <x-badge variant="success" class="tabular-nums">
                                <span x-text="selectedInterestTotal"></span> Dipilih
                            </x-badge>
                        </div>

                        @if ($errors->hasAny(['interest_ids', 'interest_ids.*', 'custom_interests', 'custom_interests.*']))
                            <div class="rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700">
                                {{ $errors->first('interest_ids') ?: $errors->first('interest_ids.*') ?: $errors->first('custom_interests') ?: $errors->first('custom_interests.*') }}
                            </div>
                        @endif

                        <x-interest-picker
                            :catalog="$interests"
                            :selected-ids="$initialInterests"
                            :custom-interests="$initialCustomInterests"
                            :open-custom="$errors->hasAny(['custom_interests', 'custom_interests.*'])"
                        />
                    </section>

                    <!-- Bagian C: Jadwal Diskusi Tim -->
                    <section class="space-y-4 p-5 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="text-sm font-bold text-ink-primary">
                                    Jadwal Diskusi Tim <span class="font-normal text-ink-secondary">(Opsional &middot; WIB)</span>
                                </h2>
                                <p class="mt-0.5 text-xs text-ink-secondary">
                                    Tambahkan waktu luang rutin tim untuk koordinasi. Slot pada hari sama tidak boleh bertumpuk.
                                </p>
                            </div>
                            <x-button type="button" variant="secondary" size="sm" @click="addAvailability()" class="rounded-xl">
                                + Tambah Slot
                            </x-button>
                        </div>

                        <div class="space-y-2.5">
                            <template x-if="availabilities.length === 0">
                                <p class="rounded-xl border border-dashed border-border-subtle bg-surface-canvas/70 px-4 py-4 text-center text-xs text-ink-secondary">
                                    Belum ada slot jadwal ditambahkan. Klik <strong>+ Tambah Slot</strong> bila ingin menetapkan jadwal rutin tim.
                                </p>
                            </template>

                            <template x-for="(slot, index) in availabilities" :key="'slot-' + index">
                                <div class="grid items-end gap-3 rounded-xl border border-border-subtle bg-surface-canvas/70 p-3.5 sm:grid-cols-12">
                                    <div class="sm:col-span-4">
                                        <label class="block text-[11px] font-semibold text-ink-secondary">Hari</label>
                                        <x-select
                                            name-expr="'availabilities[' + index + '][day]'"
                                            model="slot.day"
                                            :options="$daySelectOptions"
                                            value="MONDAY"
                                            placeholder="Pilih hari"
                                            size="sm"
                                            rounded="lg"
                                            class="mt-1"
                                        />
                                    </div>

                                    <div class="sm:col-span-3">
                                        <label class="block text-[11px] font-semibold text-ink-secondary">Mulai (WIB)</label>
                                        <input
                                            type="time"
                                            :name="`availabilities[${index}][start_time]`"
                                            x-model="slot.start_time"
                                            class="mt-1 block h-9 w-full rounded-lg border border-border-subtle bg-white px-3 text-xs tabular-nums text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                        >
                                    </div>

                                    <div class="sm:col-span-3">
                                        <label class="block text-[11px] font-semibold text-ink-secondary">Selesai (WIB)</label>
                                        <input
                                            type="time"
                                            :name="`availabilities[${index}][end_time]`"
                                            x-model="slot.end_time"
                                            class="mt-1 block h-9 w-full rounded-lg border border-border-subtle bg-white px-3 text-xs tabular-nums text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                        >
                                    </div>

                                    <div class="flex justify-end sm:col-span-2">
                                        <button
                                            type="button"
                                            @click="removeAvailability(index)"
                                            class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg border border-red-200 bg-white px-3 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>

                        @error('availabilities')
                            <p class="text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </section>

                    <!-- Step 1 Unified Footer -->
                    <div class="flex flex-wrap items-center justify-between gap-3 bg-surface-canvas/70 px-5 py-4 sm:px-6">
                        <x-button :href="route('teams.my')" variant="secondary" size="md" class="rounded-xl">
                            Batal
                        </x-button>

                        <x-button
                            type="button"
                            variant="primary"
                            size="md"
                            class="rounded-xl"
                            @click="clampMaxMembers(); step = 2; window.scrollTo({ top: 0, behavior: 'smooth' })"
                        >
                            <span>Lanjut ke Posisi &amp; Skill</span>
                            <span aria-hidden="true">&rarr;</span>
                        </x-button>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- LANGKAH 2: Unified Clean Workspace Card (Posisi & Skill)  -->
                <!-- ========================================================= -->
                <div
                    x-show="step === 2"
                    x-cloak
                    class="overflow-hidden rounded-2xl border border-border-subtle bg-white shadow-xs divide-y divide-border-subtle"
                >
                    <!-- Step 2 Header & Semantic Slot Allocation Status -->
                    <section class="space-y-4 p-5 sm:p-6">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-sm font-bold text-ink-primary">
                                        Posisi &amp; Keahlian Dibutuhkan
                                    </h2>
                                    <x-badge variant="neutral">Opsional</x-badge>
                                </div>
                                <p class="mt-1 text-xs leading-relaxed text-ink-secondary">
                                    Isi seluruh <strong class="font-semibold text-ink-primary"><span x-text="maxNonLeaderSlots"></span> slot anggota</strong> untuk rekomendasi kandidat yang lebih akurat, atau kosongkan semua posisi jika menerima <strong>Anggota Umum</strong>.
                                </p>
                            </div>

                            <!-- Compact Semantic Quota Pill -->
                            <div
                                class="inline-flex shrink-0 items-center gap-2 self-start rounded-xl border px-3 py-2 text-xs transition-colors sm:self-auto"
                                :class="{
                                    'border-red-200 bg-red-50 text-red-700': isQuotaExceeded,
                                    'border-amber-200 bg-amber-50 text-amber-900': isQuotaIncomplete,
                                    'border-brand-light bg-brand-mint/55 text-brand-dark': isQuotaComplete,
                                    'border-border-subtle bg-surface-canvas text-ink-secondary': requirements.length === 0
                                }"
                            >
                                <span>Alokasi Slot:</span>
                                <strong class="font-bold tabular-nums">
                                    <span x-text="totalRequirementQuota"></span> / <span x-text="maxNonLeaderSlots"></span>
                                </strong>
                                <span
                                    class="rounded-md px-1.5 py-0.5 text-[10px] font-bold"
                                    :class="{
                                        'bg-red-100 text-red-700': isQuotaExceeded,
                                        'bg-amber-100 text-amber-800': isQuotaIncomplete,
                                        'bg-white/90 text-brand-dark': isQuotaComplete,
                                        'bg-white text-ink-secondary': requirements.length === 0
                                    }"
                                    x-text="isQuotaExceeded ? 'Berlebih' : (isQuotaIncomplete ? 'Kurang ' + remainingSlots : (isQuotaComplete ? 'Lengkap' : 'Kosong'))"
                                ></span>
                            </div>
                        </div>

                        <!-- Thin Visual Progress Bar -->
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                            <div
                                class="h-full rounded-full transition-all duration-200"
                                :class="{
                                    'bg-red-500': isQuotaExceeded,
                                    'bg-amber-500': isQuotaIncomplete,
                                    'bg-brand-primary': isQuotaComplete,
                                    'bg-slate-300': requirements.length === 0
                                }"
                                :style="'width: ' + slotProgressPercent + '%'"
                            ></div>
                        </div>

                        <!-- Inline Alert Banner (Incomplete / Exceeded / Complete) -->
                        <div
                            id="slot-allocation-alert"
                            tabindex="-1"
                            class="focus:outline-none"
                        >
                            <template x-if="isQuotaIncomplete">
                                <div
                                    role="alert"
                                    class="flex items-start gap-3 rounded-xl border border-amber-200 border-l-4 border-l-amber-500 bg-amber-50/85 px-4 py-3 text-xs text-amber-950"
                                >
                                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 5a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 5Zm0 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
                                    </svg>
                                    <div class="min-w-0 flex-1 space-y-0.5">
                                        <p class="font-bold text-amber-950">Alokasi slot posisi belum lengkap</p>
                                        <p class="leading-relaxed text-amber-900">
                                            Baru terisi <strong class="tabular-nums" x-text="totalRequirementQuota"></strong> dari <strong class="tabular-nums" x-text="maxNonLeaderSlots"></strong> slot anggota non-ketua (masih kurang <strong class="tabular-nums" x-text="remainingSlots"></strong> slot). Lengkapi sisa slot dengan menambah posisi atau menaikkan kuota, ubah Jumlah Anggota di Langkah 1, atau hapus semua posisi untuk membuka <strong>Anggota Umum</strong>.
                                        </p>
                                    </div>
                                </div>
                            </template>

                            <template x-if="isQuotaExceeded">
                                <div
                                    role="alert"
                                    class="flex items-start gap-3 rounded-xl border border-red-200 border-l-4 border-l-red-500 bg-red-50/85 px-4 py-3 text-xs text-red-900"
                                >
                                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16ZM8.28 7.22a.75.75 0 0 0-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06L10 11.06l1.72 1.72a.75.75 0 1 0 1.06-1.06L11.06 10l1.72-1.72a.75.75 0 0 0-1.06-1.06L10 8.94 8.28 7.22Z" clip-rule="evenodd" />
                                    </svg>
                                    <div class="min-w-0 flex-1 space-y-0.5">
                                        <p class="font-bold text-red-900">Total kuota posisi melebihi kapasitas tim</p>
                                        <p class="leading-relaxed text-red-800">
                                            Total kuota posisi saat ini (<strong class="tabular-nums" x-text="totalRequirementQuota"></strong>) melebihi batas anggota non-ketua (maksimal <strong class="tabular-nums" x-text="maxNonLeaderSlots"></strong> slot). Kurangi kuota posisi atau naikkan Jumlah Anggota di Langkah 1.
                                        </p>
                                    </div>
                                </div>
                            </template>

                            <template x-if="isQuotaComplete">
                                <div class="flex items-center gap-2.5 rounded-xl border border-brand-light bg-brand-mint/35 px-4 py-2.5 text-xs font-medium text-brand-dark">
                                    <svg class="h-4 w-4 shrink-0 text-brand-primary" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                                    </svg>
                                    <span>
                                        Seluruh <strong class="tabular-nums" x-text="maxNonLeaderSlots"></strong> slot anggota non-ketua sudah teralokasi. Kamu siap membuat tim sekarang.
                                    </span>
                                </div>
                            </template>
                        </div>
                    </section>

                    <!-- Clean Panel: Tambah Cepat Posisi Populer & Posisi Kustom -->
                    <section class="space-y-5 p-5 sm:p-6">
                        <div class="space-y-3.5 rounded-xl border border-border-subtle bg-surface-canvas/70 p-4">
                            <!-- Header Toolbar: Judul di kiri, Tombol + Posisi Kustom terpisah rapi di kanan -->
                            <div class="flex flex-col gap-3 border-b border-border-subtle/80 pb-3.5 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <h3 class="text-xs font-bold text-ink-primary">Tambah Cepat Posisi Populer</h3>
                                    <p class="mt-0.5 text-[11px] leading-relaxed text-ink-secondary">
                                        Klik peran di bawah untuk langsung mengisi slot, atau buat nama posisi sendiri lewat tombol di kanan.
                                    </p>
                                </div>

                                <button
                                    type="button"
                                    @click="addRequirement('')"
                                    :class="remainingSlots === 0 && maxNonLeaderSlots > 0
                                        ? 'border-border-subtle bg-white text-ink-secondary hover:bg-slate-50'
                                        : 'border-brand-primary/80 bg-white text-brand-dark shadow-2xs hover:bg-brand-mint/50'"
                                    class="inline-flex h-9 shrink-0 cursor-pointer items-center justify-center gap-1.5 rounded-xl border px-3.5 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                                >
                                    <svg
                                        class="h-3.5 w-3.5"
                                        :class="remainingSlots === 0 && maxNonLeaderSlots > 0 ? 'text-slate-400' : 'text-brand-primary'"
                                        viewBox="0 0 20 20"
                                        fill="currentColor"
                                        aria-hidden="true"
                                    >
                                        <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
                                    </svg>
                                    <span>Posisi Kustom</span>
                                </button>
                            </div>

                            <!-- Grid 3 Kolom Preset Populer (2 Baris Simetris & Lega) -->
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach ($rolePresets as $preset)
                                    <button
                                        type="button"
                                        @click="addRequirement('{{ $preset }}')"
                                        :class="presetUsageCount('{{ $preset }}') > 0
                                            ? 'border-brand-primary/60 bg-brand-mint/35 text-brand-dark'
                                            : (remainingSlots === 0 && maxNonLeaderSlots > 0
                                                ? 'border-border-subtle bg-white/65 text-ink-secondary hover:bg-white'
                                                : 'border-border-subtle bg-white text-ink-primary hover:border-brand-primary hover:bg-brand-mint/30 hover:text-brand-dark')"
                                        class="group flex cursor-pointer items-center justify-between gap-2 rounded-xl border px-3 py-2.5 text-left text-xs font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                                    >
                                        <span class="flex min-w-0 items-center gap-2">
                                            <span
                                                class="flex h-5 w-5 shrink-0 items-center justify-center rounded-md text-xs font-bold transition-colors"
                                                :class="presetUsageCount('{{ $preset }}') > 0 ? 'bg-brand-primary text-white' : (remainingSlots === 0 && maxNonLeaderSlots > 0 ? 'bg-slate-100 text-slate-400' : 'bg-brand-mint/75 text-brand-dark group-hover:bg-brand-primary group-hover:text-white')"
                                                aria-hidden="true"
                                            >+</span>
                                            <span class="truncate">{{ $preset }}</span>
                                        </span>
                                        <span
                                            x-show="presetUsageCount('{{ $preset }}') > 0"
                                            x-cloak
                                            class="shrink-0 rounded-full bg-white px-1.5 py-0.5 text-[10px] font-bold tabular-nums text-brand-dark ring-1 ring-brand-primary/25"
                                            x-text="'×' + presetUsageCount('{{ $preset }}')"
                                        ></span>
                                    </button>
                                @endforeach
                            </div>

                            <!-- Info Sisa Slot + Aksi Reset Ringkas -->
                            <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5 text-[11px]">
                                <span class="text-ink-secondary">
                                    <template x-if="remainingSlots > 0">
                                        <span>
                                            Tersisa <strong class="font-semibold tabular-nums text-ink-primary" x-text="remainingSlots"></strong> dari <strong class="font-semibold tabular-nums text-ink-primary" x-text="maxNonLeaderSlots"></strong> slot anggota untuk dialokasikan.
                                        </span>
                                    </template>
                                    <template x-if="remainingSlots === 0 && !isQuotaExceeded">
                                        <span class="font-medium text-brand-dark">Semua slot anggota telah teralokasi.</span>
                                    </template>
                                    <template x-if="isQuotaExceeded">
                                        <span class="font-medium text-red-600">Kuota melebihi batas — kurangi kuota atau hapus salah satu posisi.</span>
                                    </template>
                                </span>

                                <button
                                    type="button"
                                    x-show="requirements.length > 0"
                                    x-cloak
                                    @click="requirements = []"
                                    class="cursor-pointer font-semibold text-ink-secondary transition-colors hover:text-red-600"
                                >
                                    Kosongkan Semua Posisi
                                </button>
                            </div>
                        </div>

                        <!-- Daftar Kartu Posisi -->
                        <div class="space-y-4">
                            <template x-if="requirements.length === 0">
                                <div class="rounded-xl border border-dashed border-border-subtle bg-surface-canvas/55 px-5 py-7 text-center">
                                    <p class="text-sm font-bold text-ink-primary">Belum ada posisi spesifik ditambahkan</p>
                                    <p class="mx-auto mt-1 max-w-lg text-xs leading-relaxed text-ink-secondary">
                                        Pilih peran dari <strong>Tambah Cepat Posisi Populer</strong> atau klik <strong>+ Posisi Kustom</strong> di atas untuk mengisi <strong class="tabular-nums" x-text="maxNonLeaderSlots"></strong> slot anggota. Atau biarkan kosong untuk membuka pendaftaran <strong>Anggota Umum</strong> (rekomendasi skill bersifat netral).
                                    </p>
                                </div>
                            </template>

                            <template x-for="(req, reqIndex) in requirements" :key="'req-' + reqIndex">
                                <div class="space-y-4 rounded-xl border border-border-subtle bg-surface-canvas/55 p-4 sm:p-5">
                                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border-subtle pb-3">
                                        <div class="flex min-w-0 items-center gap-2">
                                            <span
                                                class="inline-flex shrink-0 items-center rounded-md bg-brand-mint/75 px-2 py-0.5 text-[11px] font-bold text-brand-dark"
                                                x-text="'Posisi #' + (reqIndex + 1)"
                                            ></span>
                                            <span
                                                class="truncate text-xs font-semibold text-ink-primary"
                                                x-text="req.role_name.trim() !== '' ? req.role_name : 'Posisi Kustom'"
                                            ></span>
                                            <span
                                                class="shrink-0 rounded-full bg-white px-2 py-0.5 text-[11px] font-semibold tabular-nums text-ink-secondary ring-1 ring-border-subtle"
                                                x-text="(parseInt(req.quota, 10) || 1) + ' slot'"
                                            ></span>
                                        </div>
                                        <button
                                            type="button"
                                            @click="removeRequirement(reqIndex)"
                                            class="inline-flex cursor-pointer items-center gap-1 rounded-lg px-2 py-1 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50 hover:text-red-700"
                                        >
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd" />
                                            </svg>
                                            <span>Hapus</span>
                                        </button>
                                    </div>

                                    <div class="grid gap-3.5 sm:grid-cols-12">
                                        <div class="sm:col-span-8">
                                            <label :for="'req-role-name-' + reqIndex" class="block text-xs font-semibold text-ink-primary">
                                                Nama Posisi <span class="text-red-600">*</span>
                                            </label>
                                            <input
                                                :id="'req-role-name-' + reqIndex"
                                                type="text"
                                                :name="`requirements[${reqIndex}][role_name]`"
                                                x-model="req.role_name"
                                                required
                                                maxlength="100"
                                                placeholder="Contoh: Frontend Developer"
                                                class="mt-1 block h-10 w-full rounded-xl border border-border-subtle bg-white px-3.5 text-sm text-ink-primary placeholder:text-slate-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                            >
                                        </div>

                                        <div class="sm:col-span-4">
                                            <label :for="'req-quota-' + reqIndex" class="block text-xs font-semibold text-ink-primary">
                                                Kuota Orang <span class="text-red-600">*</span>
                                            </label>
                                            <div class="mt-1 flex h-10 w-full items-center overflow-hidden rounded-xl border border-border-subtle bg-white">
                                                <button
                                                    type="button"
                                                    @click="adjustRequirementQuota(reqIndex, -1)"
                                                    :disabled="(parseInt(req.quota, 10) || 1) <= 1"
                                                    aria-label="Kurangi kuota posisi"
                                                    class="flex h-full w-10 shrink-0 cursor-pointer items-center justify-center text-sm font-semibold text-ink-secondary transition-colors hover:bg-slate-50 hover:text-ink-primary disabled:cursor-not-allowed disabled:opacity-40"
                                                >
                                                    &minus;
                                                </button>
                                                <input
                                                    :id="'req-quota-' + reqIndex"
                                                    type="number"
                                                    min="1"
                                                    :max="Math.max(1, maxNonLeaderSlots)"
                                                    :name="`requirements[${reqIndex}][quota]`"
                                                    x-model.number="req.quota"
                                                    required
                                                    class="h-full min-w-0 flex-1 border-x border-border-subtle bg-white text-center text-sm font-semibold tabular-nums text-ink-primary focus:outline-none"
                                                >
                                                <button
                                                    type="button"
                                                    @click="adjustRequirementQuota(reqIndex, 1)"
                                                    aria-label="Tambah kuota posisi"
                                                    class="flex h-full w-10 shrink-0 cursor-pointer items-center justify-center text-sm font-semibold text-ink-secondary transition-colors hover:bg-slate-50 hover:text-ink-primary"
                                                >
                                                    +
                                                </button>
                                            </div>
                                        </div>

                                        <div class="sm:col-span-12">
                                            <label :for="'req-desc-' + reqIndex" class="block text-xs font-semibold text-ink-primary">
                                                Deskripsi Tugas Singkat <span class="font-normal text-ink-secondary">(Opsional)</span>
                                            </label>
                                            <input
                                                :id="'req-desc-' + reqIndex"
                                                type="text"
                                                :name="`requirements[${reqIndex}][description]`"
                                                x-model="req.description"
                                                maxlength="500"
                                                placeholder="Contoh: Membangun antarmuka responsif dan integrasi API"
                                                class="mt-1 block h-10 w-full rounded-xl border border-border-subtle bg-white px-3.5 text-sm text-ink-primary placeholder:text-slate-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                            >
                                        </div>

                                        <!-- Searchable Skill Picker Per Position -->
                                        <div class="space-y-2 sm:col-span-12">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-xs font-semibold text-ink-primary">Keahlian Dibutuhkan</span>
                                                <span class="text-[11px] font-semibold tabular-nums text-brand-dark" x-text="req.skill_ids.length + ' skill dipilih'"></span>
                                            </div>

                                            <div class="relative">
                                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                                                    </svg>
                                                </span>
                                                <input
                                                    type="text"
                                                    x-model="req.skill_search"
                                                    @keydown.escape.stop="req.skill_search = ''"
                                                    placeholder="Cari keahlian untuk posisi ini (mis. Laravel, Figma, Python)..."
                                                    class="block h-9 w-full rounded-lg border border-border-subtle bg-white py-1.5 pr-8 pl-8 text-xs text-ink-primary placeholder:text-slate-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                                >
                                                <button
                                                    type="button"
                                                    x-show="req.skill_search && req.skill_search.length > 0"
                                                    x-cloak
                                                    @click="req.skill_search = ''"
                                                    aria-label="Hapus pencarian keahlian"
                                                    class="absolute inset-y-0 right-0 flex cursor-pointer items-center pr-2.5 text-slate-400 hover:text-ink-primary"
                                                >
                                                    &times;
                                                </button>
                                            </div>

                                            <div class="scrollbar-thin max-h-44 space-y-2.5 overflow-y-auto rounded-xl border border-border-subtle bg-white p-3">
                                                <template x-if="filteredSkillGroups(req.skill_search).length === 0">
                                                    <p class="py-2 text-center text-xs text-ink-secondary">
                                                        Tidak ada keahlian yang cocok dengan &ldquo;<span x-text="req.skill_search"></span>&rdquo;.
                                                    </p>
                                                </template>

                                                <template x-for="group in filteredSkillGroups(req.skill_search)" :key="group.category">
                                                    <div>
                                                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400" x-text="group.category"></p>
                                                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                                                            <template x-for="skill in group.items" :key="skill.id">
                                                                <button
                                                                    type="button"
                                                                    @click="toggleRequirementSkill(reqIndex, skill.id)"
                                                                    class="inline-flex cursor-pointer items-center gap-1 rounded-lg border px-2.5 py-1 text-xs font-medium transition-colors"
                                                                    :class="req.skill_ids.includes(skill.id) ? 'border-brand-primary bg-brand-mint/75 font-semibold text-brand-dark' : 'border-border-subtle bg-surface-canvas text-ink-secondary hover:border-slate-300 hover:text-ink-primary'"
                                                                >
                                                                    <span x-show="req.skill_ids.includes(skill.id)" aria-hidden="true">&#10003;</span>
                                                                    <span x-text="skill.name"></span>
                                                                </button>
                                                            </template>
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>

                                            <template x-for="sid in req.skill_ids" :key="'rs-' + reqIndex + '-' + sid">
                                                <input type="hidden" :name="`requirements[${reqIndex}][skill_ids][]`" :value="sid">
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>

                        @error('requirements')
                            <p class="text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </section>

                    <!-- Step 2 Unified Footer -->
                    <div class="flex flex-wrap items-center justify-between gap-3 bg-surface-canvas/70 px-5 py-4 sm:px-6">
                        <x-button
                            type="button"
                            variant="secondary"
                            size="md"
                            class="rounded-xl"
                            @click="step = 1; window.scrollTo({ top: 0, behavior: 'smooth' })"
                        >
                            <span aria-hidden="true">&larr;</span>
                            <span>Kembali ke Langkah 1</span>
                        </x-button>

                        <div class="flex flex-wrap items-center gap-3">
                            <span
                                x-show="isQuotaIncomplete"
                                x-cloak
                                class="text-xs font-semibold tabular-nums text-amber-700"
                                x-text="'Kurang ' + remainingSlots + ' slot lagi'"
                            ></span>
                            <span
                                x-show="isQuotaExceeded"
                                x-cloak
                                class="text-xs font-semibold text-red-600"
                            >
                                Kuota melebihi batas
                            </span>

                            <x-button
                                type="submit"
                                variant="primary"
                                size="md"
                                class="rounded-xl"
                                x-bind:disabled="submitting"
                                x-bind:aria-disabled="isQuotaIncomplete || isQuotaExceeded ? 'true' : 'false'"
                                x-bind:class="(isQuotaIncomplete || isQuotaExceeded) ? 'opacity-75 hover:bg-brand-primary' : ''"
                            >
                                <span x-show="!submitting">Buat Tim Sekarang</span>
                                <span x-show="submitting" x-cloak>Menyimpan Tim...</span>
                            </x-button>
                        </div>
                    </div>
                </div>
            </form>
        @endif
    </div>
@endsection
