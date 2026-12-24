@extends('layouts.app')

@section('title', 'Buat Tim Baru — TeamMatch')
@section('breadcrumb', 'Tim Saya / Buat Tim')

@section('content')
    @php
        use App\Support\DateTimeHelper;

        $initialCompetitionId = (string) old('competition_id', $selectedCompetitionId ?? '');
        $initialMinMembers = (int) old('min_members', 2);
        $initialMaxMembers = (int) old('max_members', 4);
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
                'quota' => (int) ($item['quota'] ?? 1),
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
            competitionId: @js($initialCompetitionId),
            competitionsMeta: {},
            skillsCatalog: [],
            minMembers: {{ $initialMinMembers }},
            maxMembers: {{ $initialMaxMembers }},
            initialStatus: @js($initialStatus),
            selectedInterestTotal: {{ $initialInterestCount }},
            availabilities: [],
            requirements: [],
            submitting: false,
            init() {
                try { this.competitionsMeta = JSON.parse(this.$el.dataset.competitionsMeta || '{}'); } catch {}
                try { this.skillsCatalog = JSON.parse(this.$el.dataset.skillsCatalog || '[]'); } catch {}
                try { this.availabilities = JSON.parse(this.$el.dataset.initialAvailabilities || '[]'); } catch {}
                try { this.requirements = JSON.parse(this.$el.dataset.initialRequirements || '[]'); } catch {}
            },
            get maxNonLeaderSlots() {
                return Math.max(0, (parseInt(this.maxMembers, 10) || 0) - 1);
            },
            get totalRequirementQuota() {
                return this.requirements.reduce((sum, item) => sum + (parseInt(item.quota, 10) || 0), 0);
            },
            get isQuotaExceeded() {
                return this.totalRequirementQuota > this.maxNonLeaderSlots;
            },
            get selectedCompetition() {
                return this.competitionsMeta[String(this.competitionId)] || null;
            },
            addAvailability() {
                this.availabilities.push({ day: 'MONDAY', start_time: '19:00', end_time: '21:00' });
            },
            removeAvailability(index) {
                this.availabilities.splice(index, 1);
            },
            addRequirement(presetName = '') {
                this.requirements.push({
                    role_name: presetName,
                    quota: 1,
                    description: '',
                    skill_ids: [],
                    skill_search: '',
                });
            },
            removeRequirement(index) {
                this.requirements.splice(index, 1);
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
            }
        }"
        data-competitions-meta="{{ json_encode($competitionsMeta, JSON_UNESCAPED_UNICODE) }}"
        data-skills-catalog="{{ json_encode($skillsCatalog, JSON_UNESCAPED_UNICODE) }}"
        data-initial-availabilities="{{ json_encode($initialAvailabilities, JSON_UNESCAPED_UNICODE) }}"
        data-initial-requirements="{{ json_encode($initialRequirements, JSON_UNESCAPED_UNICODE) }}"
        class="mx-auto max-w-3xl space-y-6"
    >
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
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700" role="alert">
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
                @submit="submitting = true"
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
                    <section class="space-y-4 p-5 sm:p-6">
                        <div>
                            <h2 class="text-sm font-bold text-ink-primary">Informasi Dasar</h2>
                            <p class="mt-0.5 text-xs text-ink-secondary">
                                Pilih lomba tujuan, beri nama tim yang jelas, serta tentukan kapasitas dan status awal rekrutmen.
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

                        <!-- Min & Max Members -->
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="min_members" class="block text-xs font-semibold text-ink-primary">
                                    Jumlah Anggota Minimal <span class="text-red-600">*</span>
                                </label>
                                <input
                                    id="min_members"
                                    name="min_members"
                                    type="number"
                                    min="2"
                                    max="20"
                                    required
                                    x-model.number="minMembers"
                                    class="mt-1.5 block w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2.5 text-sm tabular-nums text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                >
                                <p class="mt-1 text-[11px] text-ink-secondary">Minimal 2 orang untuk pengajuan Dosen Pembimbing.</p>
                                @error('min_members')
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="max_members" class="block text-xs font-semibold text-ink-primary">
                                    Jumlah Anggota Maksimal <span class="text-red-600">*</span>
                                </label>
                                <input
                                    id="max_members"
                                    name="max_members"
                                    type="number"
                                    :min="Math.max(2, minMembers || 2)"
                                    max="20"
                                    required
                                    x-model.number="maxMembers"
                                    class="mt-1.5 block w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2.5 text-sm tabular-nums text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                >
                                <p class="mt-1 text-[11px] font-medium tabular-nums text-brand-dark">
                                    Tersedia <span x-text="maxNonLeaderSlots"></span> slot anggota non-ketua.
                                </p>
                                @error('max_members')
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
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
                            @click="step = 2; window.scrollTo({ top: 0, behavior: 'smooth' })"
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
                    <!-- Step 2 Header & Compact Quota Pill -->
                    <section class="space-y-3 p-5 sm:p-6">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h2 class="text-sm font-bold text-ink-primary">
                                    Posisi &amp; Keahlian Dibutuhkan <span class="font-normal text-ink-secondary">(Opsional)</span>
                                </h2>
                                <p class="mt-0.5 text-xs text-ink-secondary">
                                    Tentukan posisi spesifik beserta kuota dan keahliannya, atau lewati jika menerima Anggota Umum.
                                </p>
                            </div>

                            <div
                                class="inline-flex shrink-0 items-center gap-2 self-start rounded-xl border px-3 py-2 text-xs sm:self-auto"
                                :class="isQuotaExceeded ? 'border-red-200 bg-red-50 text-red-700' : 'border-border-subtle bg-surface-canvas text-ink-secondary'"
                            >
                                <span>Alokasi Slot:</span>
                                <strong
                                    class="font-bold tabular-nums"
                                    :class="isQuotaExceeded ? 'text-red-700' : 'text-brand-dark'"
                                >
                                    <span x-text="totalRequirementQuota"></span> / <span x-text="maxNonLeaderSlots"></span> Slot
                                </strong>
                            </div>
                        </div>

                        <template x-if="isQuotaExceeded">
                            <p class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700">
                                Total kuota posisi melebihi batas anggota non-ketua (maksimal <span x-text="maxNonLeaderSlots"></span> slot). Kurangi kuota posisi atau naikkan batas anggota maksimal di Langkah 1.
                            </p>
                        </template>
                    </section>

                    <!-- Role Presets & Dynamic Position Cards -->
                    <section class="space-y-4 p-5 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="mr-1 text-xs font-semibold text-ink-secondary">Tambah cepat:</span>
                                @foreach ($rolePresets as $preset)
                                    <button
                                        type="button"
                                        @click="addRequirement(@js($preset))"
                                        class="inline-flex cursor-pointer items-center gap-1 rounded-lg border border-border-subtle bg-surface-canvas px-2.5 py-1 text-xs font-medium text-ink-primary transition-colors hover:border-brand-primary hover:bg-brand-mint/45 hover:text-brand-dark"
                                    >
                                        <span class="text-brand-primary">+</span>
                                        <span>{{ $preset }}</span>
                                    </button>
                                @endforeach
                            </div>

                            <x-button type="button" variant="secondary" size="sm" @click="addRequirement('')" class="rounded-xl">
                                + Posisi Kustom
                            </x-button>
                        </div>

                        <div class="space-y-4">
                            <template x-if="requirements.length === 0">
                                <div class="rounded-xl border border-dashed border-border-subtle bg-surface-canvas/70 px-5 py-8 text-center">
                                    <p class="text-sm font-bold text-ink-primary">Belum ada posisi spesifik ditambahkan</p>
                                    <p class="mt-1 text-xs leading-relaxed text-ink-secondary">
                                        Opsional — kamu tetap dapat membuat tim tanpa posisi spesifik (mahasiswa dapat melamar sebagai <strong>Anggota Umum</strong>) dan menambah posisi kapan saja nanti.
                                    </p>
                                </div>
                            </template>

                            <template x-for="(req, reqIndex) in requirements" :key="'req-' + reqIndex">
                                <div class="space-y-4 rounded-xl border border-border-subtle bg-surface-canvas/60 p-4 sm:p-5">
                                    <div class="flex items-center justify-between gap-2 border-b border-border-subtle pb-2.5">
                                        <span class="text-xs font-bold uppercase tracking-wider text-brand-dark" x-text="'Posisi #' + (reqIndex + 1)"></span>
                                        <button
                                            type="button"
                                            @click="removeRequirement(reqIndex)"
                                            class="cursor-pointer text-xs font-semibold text-red-600 transition-colors hover:text-red-700 hover:underline"
                                        >
                                            Hapus Posisi
                                        </button>
                                    </div>

                                    <div class="grid gap-3.5 sm:grid-cols-12">
                                        <div class="sm:col-span-8">
                                            <label class="block text-xs font-semibold text-ink-primary">
                                                Nama Posisi <span class="text-red-600">*</span>
                                            </label>
                                            <input
                                                type="text"
                                                :name="`requirements[${reqIndex}][role_name]`"
                                                x-model="req.role_name"
                                                required
                                                maxlength="100"
                                                placeholder="Contoh: Frontend Developer"
                                                class="mt-1 block w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2 text-sm text-ink-primary placeholder:text-slate-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                            >
                                        </div>

                                        <div class="sm:col-span-4">
                                            <label class="block text-xs font-semibold text-ink-primary">
                                                Kuota Orang <span class="text-red-600">*</span>
                                            </label>
                                            <input
                                                type="number"
                                                min="1"
                                                :max="Math.max(1, maxNonLeaderSlots)"
                                                :name="`requirements[${reqIndex}][quota]`"
                                                x-model.number="req.quota"
                                                required
                                                class="mt-1 block w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2 text-sm tabular-nums text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                            >
                                        </div>

                                        <div class="sm:col-span-12">
                                            <label class="block text-xs font-semibold text-ink-primary">
                                                Deskripsi Tugas Singkat <span class="font-normal text-ink-secondary">(Opsional)</span>
                                            </label>
                                            <input
                                                type="text"
                                                :name="`requirements[${reqIndex}][description]`"
                                                x-model="req.description"
                                                maxlength="500"
                                                placeholder="Contoh: Membangun antarmuka responsif dan integrasi API"
                                                class="mt-1 block w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2 text-sm text-ink-primary placeholder:text-slate-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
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

                        <x-button
                            type="submit"
                            variant="primary"
                            size="md"
                            class="rounded-xl"
                            x-bind:disabled="submitting || isQuotaExceeded"
                        >
                            <span x-show="!submitting">Buat Tim Sekarang</span>
                            <span x-show="submitting" x-cloak>Menyimpan Tim...</span>
                        </x-button>
                    </div>
                </div>
            </form>
        @endif
    </div>
@endsection
