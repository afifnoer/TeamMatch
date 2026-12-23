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
        $initialInterests = array_map('intval', is_array(old('interest_ids')) ? old('interest_ids') : []);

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

        $skillsGrouped = $skills->groupBy(static fn ($s): string => $s->category ?: 'Lainnya');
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
            competitionsMeta: @js($competitionsMeta),
            minMembers: {{ $initialMinMembers }},
            maxMembers: {{ $initialMaxMembers }},
            initialStatus: @js($initialStatus),
            selectedInterests: @js($initialInterests),
            availabilities: @js($initialAvailabilities),
            requirements: @js($initialRequirements),
            submitting: false,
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
            toggleInterest(id) {
                const idx = this.selectedInterests.indexOf(id);
                if (idx >= 0) {
                    this.selectedInterests.splice(idx, 1);
                } else {
                    this.selectedInterests.push(id);
                }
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
            }
        }"
        class="mx-auto max-w-4xl space-y-6"
    >
        <!-- Back Link -->
        <div>
            <a
                href="{{ route('teams.my') }}"
                class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-secondary transition hover:text-brand-dark"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                </svg>
                <span>Kembali ke Tim Saya</span>
            </a>
        </div>

        <!-- Header & 2-Step Wizard Stepper -->
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl font-bold tracking-tight text-ink-primary lg:text-2xl">
                        Buat Tim Kompetisi Baru
                    </h1>
                    <p class="mt-1 text-sm text-ink-secondary">
                        Kamu otomatis tercatat sebagai Ketua Tim dan ruang chat tim akan langsung dibuat.
                    </p>
                </div>

                <!-- Step Indicator -->
                <div class="flex shrink-0 items-center gap-2">
                    <button
                        type="button"
                        @click="step = 1"
                        class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-xl border px-3 py-2 text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                        :class="step === 1 ? 'border-brand-primary bg-brand-mint/70 text-brand-dark' : 'border-border-subtle bg-surface-canvas text-ink-secondary hover:text-ink-primary'"
                    >
                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold" :class="step === 1 ? 'bg-brand-primary text-white' : 'bg-white text-ink-secondary'">1</span>
                        <span>Info & Jadwal</span>
                    </button>

                    <span class="h-px w-4 shrink-0 bg-border-subtle" aria-hidden="true"></span>

                    <button
                        type="button"
                        @click="step = 2"
                        class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-xl border px-3 py-2 text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                        :class="step === 2 ? 'border-brand-primary bg-brand-mint/70 text-brand-dark' : 'border-border-subtle bg-surface-canvas text-ink-secondary hover:text-ink-primary'"
                    >
                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold" :class="step === 2 ? 'bg-brand-primary text-white' : 'bg-white text-ink-secondary'">2</span>
                        <span>Posisi & Skill</span>
                    </button>
                </div>
            </div>

            @if ($errors->any())
                <div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700" role="alert">
                    <p class="font-bold">Periksa kembali isian formulir berikut:</p>
                    <ul class="mt-1.5 list-disc space-y-0.5 pl-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>

        @if ($competitions->isEmpty())
            <div class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                <x-empty-state
                    title="Belum ada kompetisi aktif (OPEN)"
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
                class="space-y-6"
            >
                @csrf

                <!-- ========================================================= -->
                <!-- LANGKAH 1: Informasi Tim, Minat, Jadwal & Status Awal     -->
                <!-- ========================================================= -->
                <div x-show="step === 1" x-cloak class="space-y-6">
                    <!-- Informasi Dasar -->
                    <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                        <div class="border-b border-border-subtle pb-4">
                            <h2 class="text-base font-bold text-ink-primary">1. Informasi Dasar Tim</h2>
                            <p class="mt-0.5 text-xs text-ink-secondary">
                                Pilih lomba aktif, beri nama tim yang jelas, dan jelaskan ide atau arah proyek tim.
                            </p>
                        </div>

                        <div class="mt-5 space-y-4">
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
                                    placeholder="Pilih atau cari kompetisi yang sedang terbuka..."
                                    :searchable="true"
                                    search-placeholder="Cari nama lomba, penyelenggara, atau kategori..."
                                    empty-text="Kompetisi tidak ditemukan."
                                    :required="true"
                                    :has-error="$errors->has('competition_id')"
                                    surface="canvas"
                                    class="mt-1.5"
                                />
                                @error('competition_id')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror

                                <!-- Selected Competition Quick Preview -->
                                <template x-if="selectedCompetition">
                                    <div
                                        class="mt-2.5 flex flex-wrap items-center justify-between gap-2 rounded-xl border px-3.5 py-2.5 text-xs"
                                        :class="selectedCompetition.already_joined ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-brand-light bg-brand-mint/40 text-brand-dark'"
                                    >
                                        <div class="space-y-0.5">
                                            <p class="font-semibold" x-text="selectedCompetition.name + ' · ' + selectedCompetition.organizer"></p>
                                            <p class="text-[11px] opacity-85" x-text="'Batas pendaftaran: ' + selectedCompetition.deadline"></p>
                                        </div>
                                        <template x-if="selectedCompetition.already_joined">
                                            <span class="rounded-full bg-amber-200/80 px-2.5 py-0.5 text-[11px] font-bold text-amber-900">
                                                Kamu sudah aktif di lomba ini (BR-01)
                                            </span>
                                        </template>
                                    </div>
                                </template>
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
                                    class="mt-1.5 block w-full rounded-xl border border-border-subtle bg-surface-canvas px-3.5 py-2.5 text-sm text-ink-primary transition focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                >
                                @error('name')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Deskripsi Tim -->
                            <div>
                                <label for="team_description" class="block text-xs font-semibold text-ink-primary">
                                    Deskripsi Ide & Target Tim <span class="text-red-600">*</span>
                                </label>
                                <textarea
                                    id="team_description"
                                    name="description"
                                    rows="4"
                                    required
                                    minlength="10"
                                    placeholder="Jelaskan ide proyek, ruang lingkup pengerjaan, ekspektasi kolaborasi, serta target tim pada kompetisi ini..."
                                    class="mt-1.5 block w-full rounded-xl border border-border-subtle bg-surface-canvas px-3.5 py-2.5 text-sm leading-relaxed text-ink-primary transition focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                >{{ old('description') }}</textarea>
                                @error('description')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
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
                                        class="mt-1.5 block w-full rounded-xl border border-border-subtle bg-surface-canvas px-3.5 py-2.5 text-sm tabular-nums text-ink-primary focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                    >
                                    <p class="mt-1 text-[11px] text-ink-secondary">Minimal 2 orang (syarat pengajuan Dosen Pembimbing).</p>
                                    @error('min_members')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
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
                                        class="mt-1.5 block w-full rounded-xl border border-border-subtle bg-surface-canvas px-3.5 py-2.5 text-sm tabular-nums text-ink-primary focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                    >
                                    <p class="mt-1 text-[11px] text-brand-dark font-medium tabular-nums">
                                        Tersedia <span x-text="maxNonLeaderSlots"></span> slot anggota non-ketua.
                                    </p>
                                    @error('max_members')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <!-- Status Awal Tim -->
                            <div class="pt-1">
                                <span class="block text-xs font-semibold text-ink-primary">
                                    Status Awal Rekrutmen <span class="text-red-600">*</span>
                                </span>
                                <div class="mt-2 grid gap-3 sm:grid-cols-2">
                                    <label
                                        class="flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 transition"
                                        :class="initialStatus === 'OPEN' ? 'border-brand-primary bg-brand-mint/40 ring-1 ring-brand-primary/30' : 'border-border-subtle bg-surface-canvas hover:bg-white'"
                                    >
                                        <input
                                            type="radio"
                                            name="initial_status"
                                            value="OPEN"
                                            x-model="initialStatus"
                                            class="mt-0.5 h-4 w-4 border-border-subtle text-brand-primary focus:ring-brand-primary"
                                        >
                                        <div>
                                            <p class="text-sm font-bold text-ink-primary">Terbuka (OPEN)</p>
                                            <p class="mt-0.5 text-xs leading-relaxed text-ink-secondary">
                                                Tim langsung tampil di katalog lomba dan rekomendasi pencocokan mahasiswa.
                                            </p>
                                        </div>
                                    </label>

                                    <label
                                        class="flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 transition"
                                        :class="initialStatus === 'CLOSED' ? 'border-brand-primary bg-brand-mint/40 ring-1 ring-brand-primary/30' : 'border-border-subtle bg-surface-canvas hover:bg-white'"
                                    >
                                        <input
                                            type="radio"
                                            name="initial_status"
                                            value="CLOSED"
                                            x-model="initialStatus"
                                            class="mt-0.5 h-4 w-4 border-border-subtle text-brand-primary focus:ring-brand-primary"
                                        >
                                        <div>
                                            <p class="text-sm font-bold text-ink-primary">Tertutup Sementara (CLOSED)</p>
                                            <p class="mt-0.5 text-xs leading-relaxed text-ink-secondary">
                                                Cocok untuk tim yang sudah terbentuk internal atau belum ingin menerima lamaran.
                                            </p>
                                        </div>
                                    </label>
                                </div>
                                @error('initial_status')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </section>

                    <!-- Bidang Minat Tim -->
                    <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border-subtle pb-4">
                            <div>
                                <h2 class="text-base font-bold text-ink-primary">Bidang Minat Tim (Opsional)</h2>
                                <p class="mt-0.5 text-xs text-ink-secondary">
                                    Membantu mesin rekomendasi mencocokkan kandidat dengan minat topik yang sejalan.
                                </p>
                            </div>
                            <span class="rounded-full bg-brand-mint px-2.5 py-0.5 text-xs font-semibold tabular-nums text-brand-dark" x-text="selectedInterests.length + ' dipilih'"></span>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-2">
                            @foreach ($interests as $interest)
                                <button
                                    type="button"
                                    @click="toggleInterest({{ $interest->id }})"
                                    class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-1.5 text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                                    :class="selectedInterests.includes({{ $interest->id }}) ? 'border-brand-primary bg-brand-mint text-brand-dark' : 'border-border-subtle bg-surface-canvas text-ink-secondary hover:border-brand-primary/40 hover:text-ink-primary'"
                                >
                                    <span x-show="selectedInterests.includes({{ $interest->id }})" aria-hidden="true">&#10003;</span>
                                    <span>{{ $interest->name }}</span>
                                </button>
                            @endforeach
                        </div>

                        <template x-for="interestId in selectedInterests" :key="'int-' + interestId">
                            <input type="hidden" name="interest_ids[]" :value="interestId">
                        </template>
                    </section>

                    <!-- Jadwal Diskusi Tim -->
                    <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border-subtle pb-4">
                            <div>
                                <h2 class="text-base font-bold text-ink-primary">Jadwal Diskusi Tim (WIB — Opsional)</h2>
                                <p class="mt-0.5 text-xs text-ink-secondary">
                                    Tambahkan waktu luang utama tim untuk koordinasi. Jadwal pada hari yang sama tidak boleh bertumpuk.
                                </p>
                            </div>
                            <x-button type="button" variant="outline" size="sm" @click="addAvailability()">
                                + Tambah Slot Jadwal
                            </x-button>
                        </div>

                        <div class="mt-4 space-y-3">
                            <template x-if="availabilities.length === 0">
                                <p class="rounded-xl border border-dashed border-border-subtle bg-surface-canvas px-4 py-4 text-center text-xs text-ink-secondary">
                                    Belum ada slot jadwal ditambahkan. Klik <strong>+ Tambah Slot Jadwal</strong> bila ingin menetapkan jadwal rutin tim.
                                </p>
                            </template>

                            <template x-for="(slot, index) in availabilities" :key="'slot-' + index">
                                <div class="grid items-end gap-3 rounded-xl border border-border-subtle bg-surface-canvas/80 p-3.5 sm:grid-cols-12">
                                    <div class="sm:col-span-4">
                                        <label class="block text-[11px] font-semibold text-ink-secondary">Hari</label>
                                        <x-select
                                            name-expr="'availabilities[' + index + '][day]'"
                                            model="slot.day"
                                            :options="$daySelectOptions"
                                            value="MONDAY"
                                            placeholder="Pilih hari"
                                            size="md-compact"
                                            rounded="xl"
                                            class="mt-1"
                                        />
                                    </div>

                                    <div class="sm:col-span-3">
                                        <label class="block text-[11px] font-semibold text-ink-secondary">Mulai (WIB)</label>
                                        <input
                                            type="time"
                                            :name="`availabilities[${index}][start_time]`"
                                            x-model="slot.start_time"
                                            class="mt-1 block w-full rounded-xl border border-border-subtle bg-white px-3 py-2 text-sm tabular-nums text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                        >
                                    </div>

                                    <div class="sm:col-span-3">
                                        <label class="block text-[11px] font-semibold text-ink-secondary">Selesai (WIB)</label>
                                        <input
                                            type="time"
                                            :name="`availabilities[${index}][end_time]`"
                                            x-model="slot.end_time"
                                            class="mt-1 block w-full rounded-xl border border-border-subtle bg-white px-3 py-2 text-sm tabular-nums text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                        >
                                    </div>

                                    <div class="flex justify-end sm:col-span-2">
                                        <button
                                            type="button"
                                            @click="removeAvailability(index)"
                                            class="inline-flex items-center justify-center rounded-xl border border-red-200 bg-white px-3 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-50"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>

                        @error('availabilities')
                            <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </section>

                    <!-- Step 1 Actions -->
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <x-button :href="route('teams.my')" variant="secondary" size="md">
                            Batal
                        </x-button>

                        <x-button type="button" variant="primary" size="md" @click="step = 2; window.scrollTo({ top: 0, behavior: 'smooth' })">
                            <span>Lanjut ke Langkah 2: Posisi & Skill</span>
                            <span aria-hidden="true">&rarr;</span>
                        </x-button>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- LANGKAH 2: Posisi Kebutuhan (FE/BE) + Kuota + Multi-Skill -->
                <!-- ========================================================= -->
                <div x-show="step === 2" x-cloak class="space-y-6">
                    <!-- Live Quota Meter (DEC-13) -->
                    <section
                        class="rounded-2xl border p-5 shadow-xs transition"
                        :class="isQuotaExceeded ? 'border-red-200 bg-red-50/70' : 'border-brand-light bg-gradient-to-r from-brand-mint/60 to-white'"
                    >
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h2 class="text-base font-bold text-ink-primary">2. Posisi & Keahlian yang Dibutuhkan</h2>
                                <p class="mt-0.5 text-xs text-ink-secondary">
                                    Tentukan posisi spesifik (mis. Frontend, Backend, UI/UX) beserta kuota dan keahliannya.
                                </p>
                            </div>

                            <div class="rounded-xl border border-border-subtle bg-white px-4 py-2.5 text-right shadow-2xs">
                                <p class="text-[11px] font-semibold text-ink-secondary">Alokasi Kuota Non-Ketua</p>
                                <p
                                    class="text-base font-extrabold tabular-nums"
                                    :class="isQuotaExceeded ? 'text-red-600' : 'text-brand-dark'"
                                >
                                    <span x-text="totalRequirementQuota"></span> / <span x-text="maxNonLeaderSlots"></span> Slot
                                </p>
                            </div>
                        </div>

                        <template x-if="isQuotaExceeded">
                            <p class="mt-3 text-xs font-semibold text-red-700">
                                Total kuota posisi melebihi batas anggota non-ketua (maksimal <span x-text="maxNonLeaderSlots"></span> slot). Kurangi kuota posisi atau naikkan batas anggota maksimal di Langkah 1.
                            </p>
                        </template>
                    </section>

                    <!-- Role Presets & Dynamic Rows -->
                    <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border-subtle pb-4">
                            <div>
                                <h3 class="text-sm font-bold text-ink-primary">Tambah Cepat Posisi Populer</h3>
                                <p class="mt-0.5 text-xs text-ink-secondary">Klik preset di bawah atau tambahkan posisi kustom sesuai kebutuhan tim.</p>
                            </div>
                            <x-button type="button" variant="outline" size="sm" @click="addRequirement('')">
                                + Tambah Posisi Kustom
                            </x-button>
                        </div>

                        <div class="mt-3.5 flex flex-wrap gap-2">
                            @foreach ($rolePresets as $preset)
                                <button
                                    type="button"
                                    @click="addRequirement(@js($preset))"
                                    class="inline-flex items-center gap-1 rounded-xl border border-border-subtle bg-surface-canvas px-3 py-1.5 text-xs font-semibold text-ink-primary transition hover:border-brand-primary hover:bg-brand-mint/50 hover:text-brand-dark"
                                >
                                    <span class="text-brand-primary">+</span>
                                    <span>{{ $preset }}</span>
                                </button>
                            @endforeach
                        </div>

                        <!-- Dynamic Requirement Cards -->
                        <div class="mt-5 space-y-4">
                            <template x-if="requirements.length === 0">
                                <div class="rounded-2xl border border-dashed border-border-subtle bg-surface-canvas px-5 py-8 text-center">
                                    <p class="text-sm font-bold text-ink-primary">Belum ada posisi spesifik ditambahkan</p>
                                    <p class="mt-1 text-xs leading-relaxed text-ink-secondary">
                                        Opsional — kamu tetap dapat membuat tim tanpa posisi spesifik (mahasiswa dapat melamar sebagai <strong>Anggota Umum</strong>) dan menambah posisi kapan saja nanti.
                                    </p>
                                </div>
                            </template>

                            <template x-for="(req, reqIndex) in requirements" :key="'req-' + reqIndex">
                                <div class="rounded-2xl border border-border-subtle bg-surface-canvas/60 p-5">
                                    <div class="flex items-center justify-between gap-2 border-b border-border-subtle pb-3">
                                        <span class="text-xs font-bold uppercase tracking-wider text-brand-dark" x-text="'Posisi #' + (reqIndex + 1)"></span>
                                        <button
                                            type="button"
                                            @click="removeRequirement(reqIndex)"
                                            class="text-xs font-semibold text-red-600 transition hover:text-red-700"
                                        >
                                            Hapus Posisi
                                        </button>
                                    </div>

                                    <div class="mt-4 grid gap-4 sm:grid-cols-12">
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
                                                class="mt-1 block w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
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
                                                Deskripsi Tugas Singkat (Opsional)
                                            </label>
                                            <input
                                                type="text"
                                                :name="`requirements[${reqIndex}][description]`"
                                                x-model="req.description"
                                                maxlength="500"
                                                placeholder="Contoh: Membangun antarmuka responsif dan integrasi API"
                                                class="mt-1 block w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                            >
                                        </div>

                                        <div class="sm:col-span-12">
                                            <div class="flex items-center justify-between">
                                                <span class="text-xs font-semibold text-ink-primary">Keahlian Dibutuhkan</span>
                                                <span class="text-[11px] font-semibold tabular-nums text-brand-dark" x-text="req.skill_ids.length + ' skill dipilih'"></span>
                                            </div>

                                            <div class="mt-2 max-h-48 space-y-2.5 overflow-y-auto rounded-xl border border-border-subtle bg-white p-3">
                                                @foreach ($skillsGrouped as $category => $categorySkills)
                                                    <div>
                                                        <p class="text-[10px] font-bold uppercase tracking-wider text-ink-secondary">{{ $category }}</p>
                                                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                                                            @foreach ($categorySkills as $skill)
                                                                <button
                                                                    type="button"
                                                                    @click="toggleRequirementSkill(reqIndex, {{ $skill->id }})"
                                                                    class="rounded-lg border px-2.5 py-1 text-xs font-medium transition"
                                                                    :class="req.skill_ids.includes({{ $skill->id }}) ? 'border-brand-primary bg-brand-mint font-semibold text-brand-dark' : 'border-border-subtle bg-surface-canvas text-ink-secondary hover:border-brand-primary/40 hover:text-ink-primary'"
                                                                >
                                                                    {{ $skill->name }}
                                                                </button>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                @endforeach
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
                            <p class="mt-3 text-xs font-semibold text-red-600">{{ $message }}</p>
                        @enderror
                    </section>

                    <!-- Step 2 Actions -->
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <x-button type="button" variant="secondary" size="md" @click="step = 1; window.scrollTo({ top: 0, behavior: 'smooth' })">
                            <span aria-hidden="true">&larr;</span>
                            <span>Kembali ke Langkah 1</span>
                        </x-button>

                        <x-button
                            type="submit"
                            variant="primary"
                            size="md"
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
