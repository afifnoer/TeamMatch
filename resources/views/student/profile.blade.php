@extends('layouts.app')

@section('title', 'Profil Saya — TeamMatch')

@section('breadcrumbs')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('student.dashboard')],
        ['label' => 'Profil Saya'],
    ]" />
@endsection

@section('content')
    @php
        $currentProdi = old('prodi', $profile?->prodi ?? '');
        $isStandardProdi = in_array($currentProdi, $prodiOptions, true);
        $selectedProdiOption = $currentProdi === '' ? '' : ($isStandardProdi ? $currentProdi : '__custom__');
        $customProdiInitial = $isStandardProdi ? '' : $currentProdi;

        $currentAvailabilityStatus = old(
            'availability_status',
            $profile?->availability_status?->value ?? 'AVAILABLE'
        );

        // State keahlian (prioritaskan old() saat validasi gagal)
        $oldSkills = old('skills');
        $initialSkillIds = is_array($oldSkills)
            ? collect($oldSkills)
                ->filter(fn ($entry): bool => is_array($entry) && ! empty($entry['skill_id']))
                ->map(fn ($entry): int => (int) $entry['skill_id'])
                ->unique()
                ->values()
                ->all()
            : array_values(array_map('intval', array_keys($userSkillLevels)));

        $oldCustomSkills = old('custom_skills');
        $initialCustomSkills = is_array($oldCustomSkills)
            ? array_values(array_filter(array_map(
                static fn ($v): string => is_string($v) ? trim($v) : '',
                $oldCustomSkills
            )))
            : [];

        $skillsCatalog = $skillsByCategory
            ->flatMap(fn ($group, $category) => $group->map(fn ($skill): array => [
                'id' => (int) $skill->id,
                'name' => (string) $skill->name,
                'category' => (string) $category,
            ]))
            ->values()
            ->all();

        $skillCategories = array_values(array_unique(array_merge(
            ['Semua'],
            $skillsByCategory->keys()->map(fn ($c): string => (string) $c)->all()
        )));

        // State bidang minat
        $oldInterests = old('interest_ids');
        $initialInterestIds = is_array($oldInterests)
            ? array_values(array_unique(array_map('intval', $oldInterests)))
            : array_values(array_unique(array_map('intval', $selectedInterestIds)));

        $oldCustomInterests = old('custom_interests');
        $initialCustomInterests = is_array($oldCustomInterests)
            ? array_values(array_filter(array_map(
                static fn ($v): string => is_string($v) ? trim($v) : '',
                $oldCustomInterests
            )))
            : [];

        $interestsCatalog = $interests
            ->map(fn ($interest): array => [
                'id' => (int) $interest->id,
                'name' => (string) $interest->name,
            ])
            ->values()
            ->all();

        // State jadwal ketersediaan
        $oldAvailabilities = old('availabilities');
        $initialAvailabilities = is_array($oldAvailabilities)
            ? array_values($oldAvailabilities)
            : $availabilities;

        $daysMeta = collect($daysOfWeek)->map(fn ($day): array => [
            'value' => $day->value,
            'label' => $day->label(),
            'short' => mb_substr($day->label(), 0, 3),
        ])->values()->all();

        $avatarUrl = $profile?->photo
            ? route('avatars.show', $user).'?v='.($profile->updated_at?->timestamp ?? time())
            : null;

        $initials = collect(explode(' ', trim($user->name)))
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        $statusLabels = [
            'AVAILABLE' => [
                'title' => 'Tersedia',
                'desc' => 'Siap direkomendasikan dan menerima undangan tim baru.',
                'badge_variant' => 'success',
                'dot' => 'bg-brand-primary',
            ],
            'LIMITED' => [
                'title' => 'Terbatas',
                'desc' => 'Terbuka untuk tim tertentu dengan jadwal diskusi terbatas.',
                'badge_variant' => 'warning',
                'dot' => 'bg-amber-500',
            ],
            'NOT_AVAILABLE' => [
                'title' => 'Tidak Tersedia',
                'desc' => 'Profil sementara disembunyikan dari rekomendasi kandidat tim.',
                'badge_variant' => 'neutral',
                'dot' => 'bg-slate-400',
            ],
        ];

        $currentStatusMeta = $statusLabels[$currentAvailabilityStatus] ?? $statusLabels['AVAILABLE'];

        // Tentukan tab awal (error validasi > session flash > default profile)
        $initialTab = match (true) {
            $errors->hasAny(['skills', 'skills.*', 'custom_skills', 'custom_skills.*']) => 'skills',
            $errors->hasAny(['interest_ids', 'interest_ids.*', 'custom_interests', 'custom_interests.*']) => 'interests',
            $errors->hasAny(['availabilities', 'availabilities.*']) => 'schedule',
            in_array(session('active_tab'), ['profile', 'skills', 'interests', 'schedule'], true) => (string) session('active_tab'),
            default => 'profile',
        };

        $completionItemTargets = [
            'basic_info' => ['tab' => 'profile', 'focus' => 'name'],
            'skills' => ['tab' => 'skills', 'focus' => 'skill-search'],
            'interests' => ['tab' => 'interests', 'focus' => 'interest-search'],
            'availability_status' => ['tab' => 'profile', 'focus' => 'availability-status-section'],
            'availabilities' => ['tab' => 'schedule', 'focus' => 'add-slot-btn'],
            'bio_photo' => ['tab' => 'profile', 'focus' => 'bio'],
            'experience' => ['tab' => 'profile', 'focus' => 'experience'],
            'portfolio' => ['tab' => 'profile', 'focus' => 'portfolio_url'],
        ];

        $completedItems = array_values(array_filter(
            $completion['items'],
            static fn (array $item): bool => $item['completed']
        ));

        $missingItems = array_values(array_filter(
            $completion['items'],
            static fn (array $item): bool => ! $item['completed']
        ));

        $portfolioHost = null;
        if (! empty($profile?->portfolio_url)) {
            $parsed = parse_url($profile->portfolio_url);
            $portfolioHost = ($parsed['host'] ?? '') . (($parsed['path'] ?? '') !== '/' ? ($parsed['path'] ?? '') : '');
            $portfolioHost = rtrim($portfolioHost, '/');
        }
    @endphp

    <div
        x-data="{
            activeTab: @js($initialTab),
            completedExpanded: {{ count($missingItems) === 0 ? 'true' : 'false' }},
            goToSection(tab, focusId = null) {
                this.activeTab = tab;
                this.$nextTick(() => {
                    if (focusId) {
                        const target = document.getElementById(focusId);
                        if (target) {
                            target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            if (typeof target.focus === 'function') {
                                target.focus({ preventScroll: true });
                            }
                            return;
                        }
                    }
                    const panel = document.getElementById('profile-workspace');
                    if (panel && window.innerWidth < 1024) {
                        panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                });
            }
        }"
        class="space-y-6"
    >
        <!-- Clean Page Header -->
        <header class="flex flex-col gap-4 border-b border-border-subtle pb-5 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-xl font-bold tracking-tight text-ink-primary sm:text-2xl">
                        Profil Saya
                    </h1>
                    @if ($completion['is_completed'])
                        <x-badge variant="success" dot="true">Profil Siap Tanding</x-badge>
                    @else
                        <x-badge variant="warning" dot="true">Belum Memenuhi Ambang {{ $completion['min_required'] }}%</x-badge>
                    @endif
                </div>
                <p class="mt-1 text-sm text-ink-secondary">
                    Kelola identitas akademik, keahlian, bidang minat, dan jadwal diskusi agar rekomendasi tim semakin akurat.
                </p>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <x-button :href="route('teams.explore')" variant="secondary" size="sm">
                    Jelajahi Tim
                    <svg class="h-3.5 w-3.5 text-ink-secondary" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                    </svg>
                </x-button>
            </div>
        </header>

        <!-- Main 2-Column Responsive Grid -->
        <div class="grid gap-6 lg:grid-cols-12 lg:items-start">

            <!-- ============================================================== -->
            <!-- LEFT STICKY COLUMN: Identity Card + Profile Completion         -->
            <!-- ============================================================== -->
            <aside class="space-y-5 lg:col-span-4 lg:sticky lg:top-22">

                <!-- 1. Kartu Identitas & Foto Profil (SR-08, DEC-04) -->
                <section
                    x-data="{
                        originalUrl: @js($avatarUrl),
                        previewUrl: @js($avatarUrl),
                        fileName: '',
                        hasPendingFile: false,
                        submitting: false,
                        onFileChange(event) {
                            const file = event.target.files[0];
                            if (!file) return;
                            this.fileName = file.name;
                            this.previewUrl = URL.createObjectURL(file);
                            this.hasPendingFile = true;
                        },
                        cancelFile() {
                            this.fileName = '';
                            this.previewUrl = this.originalUrl;
                            this.hasPendingFile = false;
                            if (this.$refs.photoInput) {
                                this.$refs.photoInput.value = '';
                            }
                        }
                    }"
                    class="overflow-hidden rounded-xl border border-border-subtle bg-white"
                >
                    <div class="p-5">
                        <!-- Avatar + Nama + Prodi + Status -->
                        <div class="flex items-start gap-4">
                            <div class="relative shrink-0">
                                <div class="h-20 w-20 overflow-hidden rounded-2xl border border-border-subtle bg-brand-mint">
                                    <template x-if="previewUrl">
                                        <img :src="previewUrl" alt="Foto profil {{ $user->name }}" class="h-full w-full object-cover">
                                    </template>
                                    <template x-if="!previewUrl">
                                        <div class="flex h-full w-full items-center justify-center text-xl font-extrabold text-brand-dark">
                                            {{ $initials }}
                                        </div>
                                    </template>
                                </div>
                                <button
                                    type="button"
                                    @click="$refs.photoInput.click()"
                                    title="Pilih foto profil"
                                    aria-label="Pilih foto profil"
                                    class="absolute -right-1.5 -bottom-1.5 inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg border border-border-subtle bg-white text-ink-primary shadow-xs transition-colors hover:bg-slate-50 hover:text-brand-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                                >
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" />
                                    </svg>
                                </button>
                            </div>

                            <div class="min-w-0 flex-1">
                                <h2 class="truncate text-base font-bold text-ink-primary">{{ $user->name }}</h2>
                                <p class="mt-0.5 truncate text-xs text-ink-secondary">
                                    @if ($profile?->prodi)
                                        {{ $profile->prodi }}@if ($profile->semester) &middot; Semester {{ $profile->semester }}@endif
                                    @else
                                        Program studi belum diatur
                                    @endif
                                </p>
                                <div class="mt-2">
                                    <x-badge :variant="$currentStatusMeta['badge_variant']" dot="true">
                                        {{ $currentStatusMeta['title'] }}
                                    </x-badge>
                                </div>
                            </div>
                        </div>

                        <!-- Kontrol Foto Profil Inline -->
                        <form
                            method="POST"
                            action="{{ route('student.profile.photo.store') }}"
                            enctype="multipart/form-data"
                            @submit="submitting = true"
                            class="mt-4 rounded-lg border border-border-subtle bg-surface-canvas p-3"
                        >
                            @csrf
                            <input
                                x-ref="photoInput"
                                type="file"
                                name="photo"
                                accept="image/jpeg,image/png,image/webp"
                                @change="onFileChange($event)"
                                class="sr-only"
                            >

                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-ink-primary">Foto Profil</p>
                                    <p class="text-[11px] text-ink-secondary">JPG, PNG, WebP &middot; maks. 2 MB</p>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        @click="$refs.photoInput.click()"
                                        class="cursor-pointer rounded-md border border-border-subtle bg-white px-2.5 py-1 text-xs font-semibold text-ink-primary transition-colors hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                                    >
                                        {{ $profile?->photo ? 'Ganti' : 'Pilih Foto' }}
                                    </button>

                                    @if ($profile?->photo)
                                        <button
                                            type="button"
                                            x-show="!hasPendingFile"
                                            @click="$dispatch('open-modal', 'delete-profile-photo')"
                                            class="cursor-pointer rounded-md border border-red-200 bg-white px-2.5 py-1 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500"
                                        >
                                            Hapus
                                        </button>
                                    @endif
                                </div>
                            </div>

                            <!-- Aksi Konfirmasi Saat File Dipilih -->
                            <div x-show="hasPendingFile" x-cloak class="mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-border-subtle pt-2.5">
                                <p class="min-w-0 flex-1 truncate text-[11px] font-medium text-brand-dark" x-text="fileName"></p>
                                <div class="flex shrink-0 items-center gap-1.5">
                                    <x-button type="button" variant="secondary" size="xs" @click="cancelFile()">
                                        Batal
                                    </x-button>
                                    <x-button type="submit" variant="primary" size="xs" x-bind:disabled="submitting">
                                        <span x-show="!submitting">Unggah Foto</span>
                                        <span x-show="submitting" x-cloak>Mengunggah...</span>
                                    </x-button>
                                </div>
                            </div>

                            @error('photo')
                                <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </form>

                        @if ($profile?->photo)
                            <x-confirm-modal
                                name="delete-profile-photo"
                                title="Hapus Foto Profil?"
                                message="Foto profil Anda akan dihapus permanen dari penyimpanan privat dan diganti dengan inisial nama."
                            >
                                <form method="POST" action="{{ route('student.profile.photo.destroy') }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="danger" size="sm">
                                        Ya, Hapus Foto
                                    </x-button>
                                </form>
                            </x-confirm-modal>
                        @endif

                        <!-- Metadata Akun Ringkas -->
                        <dl class="mt-4 space-y-2.5 border-t border-border-subtle pt-4 text-xs">
                            <div class="flex items-center justify-between gap-3">
                                <dt class="flex items-center gap-2 text-ink-secondary">
                                    <svg class="h-3.5 w-3.5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Zm6-10.125a1.875 1.875 0 1 1-3.75 0 1.875 1.875 0 0 1 3.75 0Zm1.294 6.336a6.721 6.721 0 0 1-3.17.789 6.721 6.721 0 0 1-3.168-.789 3.376 3.376 0 0 1 6.338 0Z" />
                                    </svg>
                                    NIM
                                </dt>
                                <dd class="font-semibold tabular-nums text-ink-primary">{{ $profile?->nim ?? '-' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="flex items-center gap-2 text-ink-secondary">
                                    <svg class="h-3.5 w-3.5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                                    </svg>
                                    Email
                                </dt>
                                <dd class="truncate font-medium text-ink-primary" title="{{ $user->email }}">{{ $user->email }}</dd>
                            </div>
                            @if ($portfolioHost)
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="flex items-center gap-2 text-ink-secondary">
                                        <svg class="h-3.5 w-3.5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />
                                        </svg>
                                        Portofolio
                                    </dt>
                                    <dd class="min-w-0 truncate">
                                        <a
                                            href="{{ $profile->portfolio_url }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex max-w-full items-center gap-1 font-semibold text-brand-dark hover:underline"
                                        >
                                            <span class="truncate">{{ $portfolioHost }}</span>
                                            <svg class="h-3 w-3 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M4.25 5.5a.75.75 0 0 0-.75.75v8.5c0 .414.336.75.75.75h8.5a.75.75 0 0 0 .75-.75v-4a.75.75 0 0 1 1.5 0v4A2.25 2.25 0 0 1 12.75 17h-8.5A2.25 2.25 0 0 1 2 14.75v-8.5A2.25 2.25 0 0 1 4.25 4h5a.75.75 0 0 1 0 1.5h-5Z" clip-rule="evenodd" />
                                                <path fill-rule="evenodd" d="M6.194 12.753a.75.75 0 0 0 1.06.053L16.5 4.44v2.81a.75.75 0 0 0 1.5 0v-4.5a.75.75 0 0 0-.75-.75h-4.5a.75.75 0 0 0 0 1.5h2.553l-9.056 8.194a.75.75 0 0 0-.053 1.06Z" clip-rule="evenodd" />
                                            </svg>
                                        </a>
                                    </dd>
                                </div>
                            @endif
                        </dl>
                    </div>

                    <!-- 3 Statistik Ringkas (Klik langsung ke Tab) -->
                    <div class="grid grid-cols-3 divide-x divide-border-subtle border-t border-border-subtle bg-surface-canvas/80 text-center">
                        <button
                            type="button"
                            @click="goToSection('skills')"
                            class="cursor-pointer py-3 transition-colors hover:bg-slate-100/80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-primary"
                        >
                            <p class="text-sm font-bold tabular-nums text-ink-primary">{{ count($userSkillLevels) }}</p>
                            <p class="text-[11px] font-medium text-ink-secondary">Keahlian</p>
                        </button>
                        <button
                            type="button"
                            @click="goToSection('interests')"
                            class="cursor-pointer py-3 transition-colors hover:bg-slate-100/80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-primary"
                        >
                            <p class="text-sm font-bold tabular-nums text-ink-primary">{{ count($selectedInterestIds) }}</p>
                            <p class="text-[11px] font-medium text-ink-secondary">Minat</p>
                        </button>
                        <button
                            type="button"
                            @click="goToSection('schedule')"
                            class="cursor-pointer py-3 transition-colors hover:bg-slate-100/80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-primary"
                        >
                            <p class="text-sm font-bold tabular-nums text-ink-primary">{{ count($availabilities) }}</p>
                            <p class="text-[11px] font-medium text-ink-secondary">Slot Jadwal</p>
                        </button>
                    </div>
                </section>

                <!-- 2. Kartu Kelengkapan Profil & Checklist Interaktif -->
                <section class="rounded-xl border {{ $completion['is_completed'] ? 'border-border-subtle' : 'border-amber-200' }} bg-white p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="text-xs font-bold uppercase tracking-wider text-ink-secondary">
                                Kelengkapan Profil Anda
                            </h2>
                            <p class="mt-1 text-xs text-ink-secondary">
                                Target minimum: <strong class="font-semibold tabular-nums text-ink-primary">{{ $completion['min_required'] }}%</strong>
                            </p>
                        </div>
                        <span class="text-2xl font-extrabold tracking-tight tabular-nums {{ $completion['is_completed'] ? 'text-brand-primary' : 'text-amber-600' }}">
                            {{ $completion['percentage'] }}%
                        </span>
                    </div>

                    <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                        <div
                            class="h-full rounded-full transition-all duration-300 {{ $completion['is_completed'] ? 'bg-brand-primary' : 'bg-amber-500' }}"
                            style="width: {{ min(100, max(0, $completion['percentage'])) }}%"
                        ></div>
                    </div>

                    @if (count($missingItems) > 0)
                        <div class="mt-4 space-y-2">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-amber-700">
                                Perlu Dilengkapi
                            </p>
                            <div class="space-y-1.5">
                                @foreach ($missingItems as $item)
                                    @php
                                        $target = $completionItemTargets[$item['key']] ?? ['tab' => 'profile', 'focus' => null];
                                        $remaining = max(0, (float) $item['weight'] - (float) $item['earned']);
                                    @endphp
                                    <button
                                        type="button"
                                        @click="goToSection('{{ $target['tab'] }}', @js($target['focus']))"
                                        class="flex w-full cursor-pointer items-center justify-between gap-2 rounded-lg border border-amber-200 bg-amber-50/70 px-3 py-2 text-left transition-colors hover:bg-amber-100/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500"
                                    >
                                        <span class="flex min-w-0 items-center gap-2">
                                            <span class="h-2 w-2 shrink-0 rounded-full bg-amber-500" aria-hidden="true"></span>
                                            <span class="truncate text-xs font-semibold text-amber-950">{{ $item['label'] }}</span>
                                        </span>
                                        <span class="shrink-0 text-[11px] font-bold tabular-nums text-amber-800">
                                            +{{ rtrim(rtrim(number_format($remaining, 1, ',', ''), '0'), ',') }}% &rarr;
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="mt-4 border-t border-border-subtle pt-3">
                        <button
                            type="button"
                            @click="completedExpanded = !completedExpanded"
                            class="flex w-full cursor-pointer items-center justify-between text-xs font-semibold text-ink-secondary transition-colors hover:text-ink-primary"
                        >
                            <span>Komponen terpenuhi ({{ count($completedItems) }}/{{ count($completion['items']) }})</span>
                            <svg
                                class="h-4 w-4 transition-transform duration-150"
                                :class="completedExpanded ? 'rotate-180' : ''"
                                viewBox="0 0 20 20"
                                fill="currentColor"
                                aria-hidden="true"
                            >
                                <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                            </svg>
                        </button>

                        <div x-show="completedExpanded" x-cloak class="mt-2.5 space-y-1.5">
                            @forelse ($completedItems as $item)
                                <div class="flex items-center justify-between gap-2 rounded-lg px-1.5 py-1 text-xs text-ink-secondary">
                                    <span class="flex min-w-0 items-center gap-2">
                                        <svg class="h-4 w-4 shrink-0 text-brand-primary" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                                        </svg>
                                        <span class="truncate">{{ $item['label'] }}</span>
                                    </span>
                                    <span class="shrink-0 text-[11px] font-semibold tabular-nums text-brand-dark">
                                        {{ $item['earned'] }}%
                                    </span>
                                </div>
                            @empty
                                <p class="px-1.5 py-1 text-xs text-ink-secondary">Belum ada komponen yang terpenuhi.</p>
                            @endforelse
                        </div>
                    </div>
                </section>
            </aside>

            <!-- ============================================================== -->
            <!-- RIGHT WORKSPACE COLUMN: Focused Tabbed Editor                  -->
            <!-- ============================================================== -->
            <div id="profile-workspace" class="min-w-0 lg:col-span-8">
                <div class="overflow-hidden rounded-xl border border-border-subtle bg-white">

                    <!-- Horizontal Tab Bar -->
                    <div class="border-b border-border-subtle bg-surface-canvas/70 px-3 sm:px-5">
                        <div role="tablist" aria-label="Bagian Profil" class="scrollbar-thin -mb-px flex items-center gap-1 overflow-x-auto whitespace-nowrap">
                            <button
                                type="button"
                                role="tab"
                                :aria-selected="activeTab === 'profile'"
                                @click="activeTab = 'profile'"
                                :class="activeTab === 'profile' ? 'border-brand-primary text-brand-dark font-semibold' : 'border-transparent text-ink-secondary font-medium hover:text-ink-primary'"
                                class="inline-flex cursor-pointer items-center gap-2 border-b-2 px-3.5 py-3.5 text-xs transition-colors focus-visible:outline-none"
                            >
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                                </svg>
                                <span>Data Diri &amp; Bio</span>
                            </button>

                            <button
                                type="button"
                                role="tab"
                                :aria-selected="activeTab === 'skills'"
                                @click="activeTab = 'skills'"
                                :class="activeTab === 'skills' ? 'border-brand-primary text-brand-dark font-semibold' : 'border-transparent text-ink-secondary font-medium hover:text-ink-primary'"
                                class="inline-flex cursor-pointer items-center gap-2 border-b-2 px-3.5 py-3.5 text-xs transition-colors focus-visible:outline-none"
                            >
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 6.75 22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3-4.5 16.5" />
                                </svg>
                                <span>Keahlian</span>
                                <span class="rounded-full px-1.5 py-0.5 text-[11px] font-bold leading-none tabular-nums {{ count($userSkillLevels) > 0 ? 'bg-slate-200/80 text-ink-primary' : 'bg-amber-100 text-amber-800' }}">
                                    {{ count($userSkillLevels) }}
                                </span>
                            </button>

                            <button
                                type="button"
                                role="tab"
                                :aria-selected="activeTab === 'interests'"
                                @click="activeTab = 'interests'"
                                :class="activeTab === 'interests' ? 'border-brand-primary text-brand-dark font-semibold' : 'border-transparent text-ink-secondary font-medium hover:text-ink-primary'"
                                class="inline-flex cursor-pointer items-center gap-2 border-b-2 px-3.5 py-3.5 text-xs transition-colors focus-visible:outline-none"
                            >
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6Z" />
                                </svg>
                                <span>Bidang Minat</span>
                                <span class="rounded-full px-1.5 py-0.5 text-[11px] font-bold leading-none tabular-nums {{ count($selectedInterestIds) > 0 ? 'bg-slate-200/80 text-ink-primary' : 'bg-amber-100 text-amber-800' }}">
                                    {{ count($selectedInterestIds) }}
                                </span>
                            </button>

                            <button
                                type="button"
                                role="tab"
                                :aria-selected="activeTab === 'schedule'"
                                @click="activeTab = 'schedule'"
                                :class="activeTab === 'schedule' ? 'border-brand-primary text-brand-dark font-semibold' : 'border-transparent text-ink-secondary font-medium hover:text-ink-primary'"
                                class="inline-flex cursor-pointer items-center gap-2 border-b-2 px-3.5 py-3.5 text-xs transition-colors focus-visible:outline-none"
                            >
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                </svg>
                                <span>Jadwal Diskusi</span>
                                <span class="rounded-full px-1.5 py-0.5 text-[11px] font-bold leading-none tabular-nums {{ count($availabilities) > 0 ? 'bg-slate-200/80 text-ink-primary' : 'bg-amber-100 text-amber-800' }}">
                                    {{ count($availabilities) }}
                                </span>
                            </button>
                        </div>
                    </div>

                    <!-- ====================================================== -->
                    <!-- TAB 1: DATA DIRI & BIO (Tanpa blok NIM & Email)        -->
                    <!-- ====================================================== -->
                    <section x-show="activeTab === 'profile'" role="tabpanel" class="p-5 sm:p-6">
                        <form
                            method="POST"
                            action="{{ route('student.profile.update') }}"
                            x-data="{
                                selectedProdi: @js($selectedProdiOption),
                                customProdi: @js($customProdiInitial),
                                bioText: @js((string) old('bio', $profile?->bio ?? '')),
                                expText: @js((string) old('experience', $profile?->experience ?? '')),
                                submitting: false,
                                get prodiValue() {
                                    return this.selectedProdi === '__custom__' ? this.customProdi : this.selectedProdi;
                                }
                            }"
                            @submit="submitting = true"
                            class="space-y-6"
                        >
                            @csrf
                            @method('PUT')

                            <!-- Sub-bagian A: Informasi Akademik -->
                            <div>
                                <div class="mb-4">
                                    <h2 class="text-sm font-bold text-ink-primary">Informasi Akademik</h2>
                                    <p class="mt-0.5 text-xs text-ink-secondary">
                                        Data dasar mahasiswa untuk identifikasi anggota tim kompetisi.
                                    </p>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-12">
                                    <div class="sm:col-span-5">
                                        <label for="name" class="block text-xs font-semibold text-ink-primary">Nama Lengkap</label>
                                        <input
                                            id="name"
                                            name="name"
                                            type="text"
                                            value="{{ old('name', $user->name) }}"
                                            required
                                            class="mt-1.5 block w-full rounded-lg border {{ $errors->has('name') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2 text-sm text-ink-primary focus:outline-none focus:ring-2"
                                        >
                                        @error('name')
                                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="sm:col-span-5">
                                        <label for="prodi_select" class="block text-xs font-semibold text-ink-primary">Program Studi</label>
                                        <input type="hidden" name="prodi" :value="prodiValue">
                                        <select
                                            id="prodi_select"
                                            x-model="selectedProdi"
                                            required
                                            class="mt-1.5 block w-full rounded-lg border {{ $errors->has('prodi') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2 text-sm text-ink-primary focus:outline-none focus:ring-2"
                                        >
                                            <option value="">Pilih Program Studi</option>
                                            @foreach ($prodiOptions as $option)
                                                <option value="{{ $option }}">{{ $option }}</option>
                                            @endforeach
                                            <option value="__custom__">Lainnya (tulis manual)...</option>
                                        </select>
                                        <div x-show="selectedProdi === '__custom__'" x-cloak class="mt-2">
                                            <input
                                                type="text"
                                                x-model="customProdi"
                                                :required="selectedProdi === '__custom__'"
                                                placeholder="Masukkan nama program studi"
                                                class="block w-full rounded-lg border border-border-subtle bg-white px-3.5 py-2 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                            >
                                        </div>
                                        @error('prodi')
                                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label for="semester" class="block text-xs font-semibold text-ink-primary">Semester</label>
                                        <input
                                            id="semester"
                                            name="semester"
                                            type="number"
                                            min="1"
                                            max="14"
                                            value="{{ old('semester', $profile?->semester) }}"
                                            placeholder="1–14"
                                            class="mt-1.5 block w-full rounded-lg border {{ $errors->has('semester') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3 py-2 text-sm tabular-nums text-ink-primary focus:outline-none focus:ring-2"
                                        >
                                        @error('semester')
                                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <!-- Sub-bagian B: Status Ketersediaan -->
                            <div id="availability-status-section" class="border-t border-border-subtle pt-6">
                                <div class="mb-3.5">
                                    <h2 class="text-sm font-bold text-ink-primary">Status Ketersediaan</h2>
                                    <p class="mt-0.5 text-xs text-ink-secondary">
                                        Mengatur visibilitas profil Anda pada rekomendasi kandidat untuk Ketua Tim.
                                    </p>
                                </div>

                                <div class="grid gap-3 sm:grid-cols-3">
                                    @foreach ($availabilityStatuses as $statusCase)
                                        @php
                                            $meta = $statusLabels[$statusCase->value] ?? ['title' => $statusCase->value, 'desc' => '', 'dot' => 'bg-slate-400'];
                                        @endphp
                                        <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-border-subtle bg-white p-3.5 transition-colors hover:border-slate-300 has-[:checked]:border-brand-primary has-[:checked]:bg-brand-mint/35">
                                            <input
                                                type="radio"
                                                name="availability_status"
                                                value="{{ $statusCase->value }}"
                                                @checked($currentAvailabilityStatus === $statusCase->value)
                                                class="mt-0.5 h-4 w-4 accent-brand-primary focus:ring-brand-primary"
                                            >
                                            <span>
                                                <span class="flex items-center gap-1.5">
                                                    <span class="h-2 w-2 rounded-full {{ $meta['dot'] }}" aria-hidden="true"></span>
                                                    <span class="text-xs font-bold text-ink-primary">{{ $meta['title'] }}</span>
                                                </span>
                                                <span class="mt-1 block text-[11px] leading-snug text-ink-secondary">{{ $meta['desc'] }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('availability_status')
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror

                                <div class="mt-4">
                                    <label for="availability_description" class="block text-xs font-semibold text-ink-primary">
                                        Keterangan Ketersediaan <span class="font-normal text-ink-secondary">(Opsional)</span>
                                    </label>
                                    <input
                                        id="availability_description"
                                        name="availability_description"
                                        type="text"
                                        value="{{ old('availability_description', $profile?->availability_description) }}"
                                        placeholder="Contoh: Fleksibel malam hari setelah pukul 19:00 WIB dan akhir pekan"
                                        class="mt-1.5 block w-full rounded-lg border {{ $errors->has('availability_description') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2 text-sm text-ink-primary focus:outline-none focus:ring-2"
                                    >
                                    @error('availability_description')
                                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <!-- Sub-bagian C: Tentang Saya & Portofolio -->
                            <div class="border-t border-border-subtle pt-6">
                                <div class="mb-3.5">
                                    <h2 class="text-sm font-bold text-ink-primary">Tentang Saya &amp; Portofolio</h2>
                                    <p class="mt-0.5 text-xs text-ink-secondary">
                                        Bantu tim lain mengenal latar belakang, pengalaman proyek, dan karya Anda.
                                    </p>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <div class="flex items-center justify-between gap-2">
                                            <label for="bio" class="text-xs font-semibold text-ink-primary">Bio Singkat</label>
                                            <span class="text-[11px] tabular-nums text-ink-secondary" x-text="bioText.length + ' / 1000'"></span>
                                        </div>
                                        <textarea
                                            id="bio"
                                            name="bio"
                                            rows="4"
                                            maxlength="1000"
                                            x-model="bioText"
                                            placeholder="Ceritakan minat utama dan gaya kolaborasi Anda..."
                                            class="mt-1.5 block w-full rounded-lg border {{ $errors->has('bio') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm leading-relaxed text-ink-primary focus:outline-none focus:ring-2"
                                        >{{ old('bio', $profile?->bio) }}</textarea>
                                        @error('bio')
                                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div>
                                        <div class="flex items-center justify-between gap-2">
                                            <label for="experience" class="text-xs font-semibold text-ink-primary">Pengalaman Lomba / Proyek</label>
                                            <span class="text-[11px] tabular-nums text-ink-secondary" x-text="expText.length + ' / 2000'"></span>
                                        </div>
                                        <textarea
                                            id="experience"
                                            name="experience"
                                            rows="4"
                                            maxlength="2000"
                                            x-model="expText"
                                            placeholder="Contoh: Finalis GEMASTIK 2025, membangun aplikasi web kampus..."
                                            class="mt-1.5 block w-full rounded-lg border {{ $errors->has('experience') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white px-3.5 py-2.5 text-sm leading-relaxed text-ink-primary focus:outline-none focus:ring-2"
                                        >{{ old('experience', $profile?->experience) }}</textarea>
                                        @error('experience')
                                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>

                                <div class="mt-4">
                                    <label for="portfolio_url" class="block text-xs font-semibold text-ink-primary">Tautan Portofolio (HTTP/HTTPS)</label>
                                    <div class="relative mt-1.5">
                                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />
                                            </svg>
                                        </span>
                                        <input
                                            id="portfolio_url"
                                            name="portfolio_url"
                                            type="url"
                                            value="{{ old('portfolio_url', $profile?->portfolio_url) }}"
                                            placeholder="https://github.com/username atau https://linkedin.com/in/username"
                                            class="block w-full rounded-lg border {{ $errors->has('portfolio_url') ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white py-2 pr-3.5 pl-9 text-sm text-ink-primary focus:outline-none focus:ring-2"
                                        >
                                    </div>
                                    @error('portfolio_url')
                                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border-subtle pt-4">
                                <p class="text-xs text-ink-secondary">Perubahan data diri tersimpan setelah tombol diklik.</p>
                                <x-button type="submit" variant="primary" size="md" x-bind:disabled="submitting">
                                    <span x-show="!submitting">Simpan Data Diri</span>
                                    <span x-show="submitting" x-cloak>Menyimpan...</span>
                                </x-button>
                            </div>
                        </form>
                    </section>

                    <!-- ====================================================== -->
                    <!-- TAB 2: KEAHLIAN (Tanpa Level + Tambah Keahlian Lain)   -->
                    <!-- ====================================================== -->
                    <section
                        x-show="activeTab === 'skills'"
                        x-cloak
                        role="tabpanel"
                        x-data="{
                            catalog: @js($skillsCatalog),
                            categories: @js($skillCategories),
                            selectedIds: @js($initialSkillIds),
                            customSkills: @js($initialCustomSkills),
                            searchQuery: '',
                            activeCategory: 'Semua',
                            showCustomForm: @js($errors->hasAny(['custom_skills', 'custom_skills.*'])),
                            newSkillInput: '',
                            customFeedback: '',
                            customFeedbackType: 'info',
                            submitting: false,
                            isSelected(id) {
                                return this.selectedIds.includes(Number(id));
                            },
                            toggleSkill(id) {
                                const numId = Number(id);
                                if (this.isSelected(numId)) {
                                    this.selectedIds = this.selectedIds.filter(item => item !== numId);
                                } else {
                                    this.selectedIds = [...this.selectedIds, numId];
                                }
                            },
                            removeCustomSkill(index) {
                                this.customSkills.splice(index, 1);
                            },
                            clearAll() {
                                this.selectedIds = [];
                                this.customSkills = [];
                            },
                            totalSelected() {
                                return this.selectedIds.length + this.customSkills.length;
                            },
                            selectedMasterObjects() {
                                return this.catalog.filter(s => this.selectedIds.includes(s.id));
                            },
                            categoryHasSelected(cat) {
                                if (cat === 'Semua') return false;
                                return this.catalog.some(s => s.category === cat && this.selectedIds.includes(s.id));
                            },
                            toggleCustomForm() {
                                this.showCustomForm = !this.showCustomForm;
                                if (this.showCustomForm) {
                                    this.$nextTick(() => this.$refs.customSkillInput?.focus());
                                }
                            },
                            filteredGroups() {
                                const q = this.searchQuery.trim().toLowerCase();
                                const filtered = this.catalog.filter(s => {
                                    const matchCat = this.activeCategory === 'Semua' || s.category === this.activeCategory;
                                    const matchQ = !q || s.name.toLowerCase().includes(q) || s.category.toLowerCase().includes(q);
                                    return matchCat && matchQ;
                                });
                                const groups = {};
                                for (const s of filtered) {
                                    if (!groups[s.category]) groups[s.category] = [];
                                    groups[s.category].push(s);
                                }
                                return Object.entries(groups).map(([category, items]) => ({ category, items }));
                            },
                            exactSkillExists(raw) {
                                const q = String(raw || '').trim().replace(/\s+/g, ' ').toLowerCase();
                                if (!q) return true;
                                const inCatalog = this.catalog.some(s => s.name.toLowerCase() === q);
                                const inCustom = this.customSkills.some(c => c.toLowerCase() === q);
                                return inCatalog || inCustom;
                            },
                            addCustomSkill(rawName) {
                                const clean = String(rawName || '').trim().replace(/\s+/g, ' ');
                                this.customFeedback = '';
                                if (clean.length < 2) {
                                    this.customFeedback = 'Nama keahlian minimal 2 karakter.';
                                    this.customFeedbackType = 'warning';
                                    return;
                                }
                                if (clean.length > 80) {
                                    this.customFeedback = 'Nama keahlian maksimal 80 karakter.';
                                    this.customFeedbackType = 'warning';
                                    return;
                                }
                                const existingMaster = this.catalog.find(s => s.name.toLowerCase() === clean.toLowerCase());
                                if (existingMaster) {
                                    if (!this.isSelected(existingMaster.id)) {
                                        this.selectedIds = [...this.selectedIds, existingMaster.id];
                                    }
                                    this.customFeedback = 'Keahlian “' + existingMaster.name + '” sudah ada di daftar dan langsung dipilih.';
                                    this.customFeedbackType = 'info';
                                } else if (!this.customSkills.some(c => c.toLowerCase() === clean.toLowerCase())) {
                                    if (this.customSkills.length >= 20) {
                                        this.customFeedback = 'Maksimal 20 keahlian tambahan dalam satu penyimpanan.';
                                        this.customFeedbackType = 'warning';
                                        return;
                                    }
                                    this.customSkills = [...this.customSkills, clean];
                                    this.customFeedback = '“' + clean + '” ditambahkan ke keahlian Anda. Klik Simpan Keahlian untuk menyimpan.';
                                    this.customFeedbackType = 'success';
                                }
                                this.newSkillInput = '';
                                this.searchQuery = '';
                                this.activeCategory = 'Semua';
                                this.showCustomForm = false;
                            }
                        }"
                        class="p-5 sm:p-6"
                    >
                        <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h2 class="text-sm font-bold text-ink-primary">Keahlian (Skills)</h2>
                                <p class="mt-0.5 text-xs text-ink-secondary">
                                    Pilih keahlian yang Anda kuasai, atau tambahkan keahlian baru jika belum tersedia pada daftar.
                                </p>
                            </div>
                            <x-badge variant="success" class="tabular-nums">
                                <span x-text="totalSelected()"></span> Dipilih
                            </x-badge>
                        </div>

                        @if ($errors->hasAny(['skills', 'skills.*', 'custom_skills', 'custom_skills.*']))
                            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700">
                                {{ $errors->first('skills') ?: $errors->first('skills.*') ?: $errors->first('custom_skills') ?: $errors->first('custom_skills.*') }}
                            </div>
                        @endif

                        <form
                            method="POST"
                            action="{{ route('student.profile.skills.sync') }}"
                            @submit="submitting = true"
                            class="space-y-5"
                        >
                            @csrf
                            @method('PUT')

                            <!-- Hidden inputs dinamis untuk keahlian terpilih & keahlian tambahan -->
                            <template x-for="(skillId, index) in selectedIds" :key="'skill-' + skillId">
                                <input type="hidden" :name="`skills[${index}][skill_id]`" :value="skillId">
                            </template>
                            <template x-for="(customName, index) in customSkills" :key="'custom-skill-' + index">
                                <input type="hidden" name="custom_skills[]" :value="customName">
                            </template>

                            <!-- Panel Ringkasan Keahlian Terpilih (Ringan & Clean) -->
                            <div x-show="totalSelected() > 0" x-cloak class="border-b border-border-subtle/80 pb-4">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-xs font-semibold text-ink-secondary">
                                        Keahlian Terpilih (<span class="tabular-nums text-ink-primary" x-text="totalSelected()"></span>)
                                    </p>
                                    <button
                                        type="button"
                                        @click="clearAll()"
                                        class="cursor-pointer text-xs font-medium text-ink-secondary transition-colors hover:text-red-600"
                                    >
                                        Reset
                                    </button>
                                </div>
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    <template x-for="item in selectedMasterObjects()" :key="'chip-m-' + item.id">
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-mint/75 px-3 py-1 text-xs font-semibold text-brand-dark">
                                            <span x-text="item.name"></span>
                                            <button
                                                type="button"
                                                @click="toggleSkill(item.id)"
                                                :aria-label="'Hapus ' + item.name"
                                                class="cursor-pointer text-brand-dark/50 transition-colors hover:text-red-600"
                                            >
                                                &times;
                                            </button>
                                        </span>
                                    </template>
                                    <template x-for="(customName, idx) in customSkills" :key="'chip-c-' + idx">
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-brand-primary/35 bg-brand-mint/75 px-3 py-1 text-xs font-semibold text-brand-dark">
                                            <span x-text="customName"></span>
                                            <span class="rounded-full bg-white/90 px-1.5 py-0.5 text-[10px] font-semibold leading-none text-brand-primary">Baru</span>
                                            <button
                                                type="button"
                                                @click="removeCustomSkill(idx)"
                                                :aria-label="'Hapus ' + customName"
                                                class="cursor-pointer text-brand-dark/50 transition-colors hover:text-red-600"
                                            >
                                                &times;
                                            </button>
                                        </span>
                                    </template>
                                </div>
                            </div>

                            <!-- Kontrol Atas Clean: Search Lega + Tombol Tambah Baru + Filter Kategori Underline -->
                            <div class="space-y-3">
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                    <div class="relative min-w-0 flex-1">
                                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                                            </svg>
                                        </span>
                                        <input
                                            id="skill-search"
                                            type="text"
                                            x-model="searchQuery"
                                            @input="customFeedback = ''"
                                            @keydown.escape="searchQuery = ''"
                                            placeholder="Cari keahlian (mis. Laravel, Flutter, Public Speaking)..."
                                            class="block h-10 w-full rounded-xl border border-border-subtle bg-surface-canvas/60 py-2 pr-9 pl-10 text-xs text-ink-primary placeholder:text-slate-400 transition-colors focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                        >
                                        <button
                                            type="button"
                                            x-show="searchQuery.length > 0"
                                            x-cloak
                                            @click="searchQuery = ''"
                                            aria-label="Hapus pencarian keahlian"
                                            class="absolute inset-y-0 right-0 flex cursor-pointer items-center pr-3.5 text-slate-400 transition-colors hover:text-ink-primary"
                                        >
                                            &times;
                                        </button>
                                    </div>

                                    <button
                                        type="button"
                                        @click="toggleCustomForm()"
                                        :aria-expanded="showCustomForm"
                                        :class="showCustomForm ? 'border-ink-primary bg-ink-primary text-white' : 'border-border-subtle bg-white text-ink-primary hover:border-brand-primary hover:text-brand-dark'"
                                        class="inline-flex h-10 shrink-0 cursor-pointer items-center justify-center gap-1.5 rounded-xl border px-3.5 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                                    >
                                        <span x-show="!showCustomForm">+ Tambah Keahlian Baru</span>
                                        <span x-show="showCustomForm" x-cloak>Tutup</span>
                                    </button>
                                </div>

                                <!-- Smart Quick-Add Saat Kata Kunci Belum Ada di Daftar -->
                                <div
                                    x-show="searchQuery.trim().length >= 2 && !exactSkillExists(searchQuery)"
                                    x-cloak
                                    class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-brand-mint/50 px-3.5 py-2"
                                >
                                    <p class="text-xs text-brand-dark">
                                        Belum ada <strong class="font-semibold">&ldquo;<span x-text="searchQuery.trim()"></span>&rdquo;</strong> di daftar?
                                    </p>
                                    <button
                                        type="button"
                                        @click="addCustomSkill(searchQuery)"
                                        class="cursor-pointer text-xs font-bold text-brand-dark underline underline-offset-2 transition-colors hover:text-brand-primary"
                                    >
                                        + Tambah sekarang
                                    </button>
                                </div>

                                <!-- Form Inline Ringkas Tambah Keahlian Baru (Above the Fold) -->
                                <div
                                    x-show="showCustomForm"
                                    x-cloak
                                    class="flex flex-col gap-2 rounded-xl border border-brand-light bg-brand-mint/25 p-2 sm:flex-row sm:items-center"
                                >
                                    <label for="custom-skill-input" class="sr-only">Tambah keahlian baru yang belum ada di daftar</label>
                                    <input
                                        id="custom-skill-input"
                                        x-ref="customSkillInput"
                                        type="text"
                                        maxlength="80"
                                        x-model="newSkillInput"
                                        @input="customFeedback = ''"
                                        @keydown.enter.prevent="addCustomSkill(newSkillInput)"
                                        @keydown.escape="showCustomForm = false"
                                        placeholder="Tulis keahlian baru yang belum ada di daftar (mis. Copywriting, Rust, Video Editing)..."
                                        class="h-9 min-w-0 flex-1 rounded-lg border border-border-subtle bg-white px-3 text-xs text-ink-primary placeholder:text-slate-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                    >
                                    <x-button
                                        type="button"
                                        variant="primary"
                                        size="sm"
                                        @click="addCustomSkill(newSkillInput)"
                                        class="shrink-0"
                                    >
                                        Tambahkan
                                    </x-button>
                                </div>

                                <!-- Umpan Balik Semantik -->
                                <p
                                    x-show="customFeedback"
                                    x-cloak
                                    :class="customFeedbackType === 'success' ? 'text-brand-dark' : 'text-amber-700'"
                                    class="flex items-center gap-2 text-xs font-medium"
                                >
                                    <span
                                        :class="customFeedbackType === 'success' ? 'bg-brand-primary' : 'bg-amber-500'"
                                        class="h-1.5 w-1.5 shrink-0 rounded-full"
                                        aria-hidden="true"
                                    ></span>
                                    <span x-text="customFeedback"></span>
                                </p>

                                <!-- Filter Kategori Minimal Underline Tabs -->
                                @if (count($skillCategories) > 2)
                                    <div class="scrollbar-thin flex items-center gap-4 overflow-x-auto whitespace-nowrap border-b border-border-subtle">
                                        <template x-for="cat in categories" :key="cat">
                                            <button
                                                type="button"
                                                @click="activeCategory = cat"
                                                :class="activeCategory === cat ? 'border-brand-primary text-ink-primary font-bold' : 'border-transparent text-ink-secondary font-medium hover:text-ink-primary'"
                                                class="-mb-px inline-flex shrink-0 cursor-pointer items-center gap-1.5 border-b-2 pb-2.5 text-xs transition-colors focus-visible:outline-none"
                                            >
                                                <span x-text="cat"></span>
                                                <span
                                                    x-show="activeCategory !== cat && categoryHasSelected(cat)"
                                                    x-cloak
                                                    class="h-1.5 w-1.5 rounded-full bg-brand-primary"
                                                    aria-hidden="true"
                                                ></span>
                                            </button>
                                        </template>
                                    </div>
                                @endif
                            </div>

                            <!-- Daftar Kartu Keahlian -->
                            <template x-if="filteredGroups().length === 0">
                                <div class="rounded-xl border border-dashed border-border-subtle px-4 py-8 text-center">
                                    <p class="text-xs font-semibold text-ink-primary" x-show="searchQuery.trim() !== ''">
                                        Keahlian &ldquo;<span x-text="searchQuery.trim()"></span>&rdquo; belum ada di daftar.
                                    </p>
                                    <p class="text-xs font-semibold text-ink-primary" x-show="searchQuery.trim() === ''">
                                        Belum ada data keahlian pada kategori ini.
                                    </p>
                                    <p class="mt-1 text-xs text-ink-secondary">
                                        Anda dapat langsung menambahkannya sebagai keahlian baru di profil Anda.
                                    </p>
                                    <template x-if="searchQuery.trim().length >= 2 && !exactSkillExists(searchQuery)">
                                        <div class="mt-3">
                                            <x-button type="button" variant="primary" size="sm" @click="addCustomSkill(searchQuery)">
                                                + Tambah &ldquo;<span x-text="searchQuery.trim()"></span>&rdquo; ke Keahlian
                                            </x-button>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            <div class="space-y-5" x-show="filteredGroups().length > 0">
                                <template x-for="group in filteredGroups()" :key="group.category">
                                    <div>
                                        <h3 class="text-[11px] font-semibold uppercase tracking-wider text-slate-400" x-text="group.category"></h3>
                                        <div class="mt-2 grid gap-2 sm:grid-cols-2 md:grid-cols-3">
                                            <template x-for="skill in group.items" :key="skill.id">
                                                <button
                                                    type="button"
                                                    @click="toggleSkill(skill.id)"
                                                    :class="isSelected(skill.id) ? 'border-brand-primary bg-brand-mint/35 text-brand-dark' : 'border-border-subtle bg-white text-ink-primary hover:border-slate-300 hover:bg-surface-canvas'"
                                                    class="flex cursor-pointer items-center justify-between gap-2 rounded-xl border px-3.5 py-2.5 text-left transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                                                >
                                                    <span class="truncate text-xs font-semibold" x-text="skill.name"></span>
                                                    <span
                                                        :class="isSelected(skill.id) ? 'bg-brand-primary text-white border-brand-primary' : 'border-slate-300 bg-white'"
                                                        class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full border transition-colors"
                                                    >
                                                        <svg x-show="isSelected(skill.id)" x-cloak class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                            <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                                        </svg>
                                                    </span>
                                                </button>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border-subtle pt-4">
                                <p class="text-xs text-ink-secondary">
                                    Pilih minimal 1 keahlian untuk mengaktifkan bobot 25% kelengkapan profil.
                                </p>
                                <x-button type="submit" variant="primary" size="md" x-bind:disabled="submitting">
                                    <span x-show="!submitting">Simpan Keahlian</span>
                                    <span x-show="submitting" x-cloak>Menyimpan...</span>
                                </x-button>
                            </div>
                        </form>
                    </section>

                    <!-- ====================================================== -->
                    <!-- TAB 3: BIDANG MINAT (+ Tambah Bidang Minat Lain)       -->
                    <!-- ====================================================== -->
                    <section
                        x-show="activeTab === 'interests'"
                        x-cloak
                        role="tabpanel"
                        x-data="{
                            catalog: @js($interestsCatalog),
                            selectedIds: @js($initialInterestIds),
                            customInterests: @js($initialCustomInterests),
                            searchQuery: '',
                            showCustomForm: @js($errors->hasAny(['custom_interests', 'custom_interests.*'])),
                            newInterestInput: '',
                            customFeedback: '',
                            customFeedbackType: 'info',
                            submitting: false,
                            isSelected(id) {
                                return this.selectedIds.includes(Number(id));
                            },
                            toggle(id) {
                                const numId = Number(id);
                                if (this.isSelected(numId)) {
                                    this.selectedIds = this.selectedIds.filter(item => item !== numId);
                                } else {
                                    this.selectedIds = [...this.selectedIds, numId];
                                }
                            },
                            removeCustomInterest(index) {
                                this.customInterests.splice(index, 1);
                            },
                            clearAll() {
                                this.selectedIds = [];
                                this.customInterests = [];
                            },
                            totalSelected() {
                                return this.selectedIds.length + this.customInterests.length;
                            },
                            toggleCustomForm() {
                                this.showCustomForm = !this.showCustomForm;
                                if (this.showCustomForm) {
                                    this.$nextTick(() => this.$refs.customInterestInput?.focus());
                                }
                            },
                            filteredCatalog() {
                                const q = this.searchQuery.trim().toLowerCase();
                                if (!q) return this.catalog;
                                return this.catalog.filter(item => item.name.toLowerCase().includes(q));
                            },
                            filteredCustom() {
                                const q = this.searchQuery.trim().toLowerCase();
                                if (!q) return this.customInterests;
                                return this.customInterests.filter(name => name.toLowerCase().includes(q));
                            },
                            exactInterestExists(raw) {
                                const q = String(raw || '').trim().replace(/\s+/g, ' ').toLowerCase();
                                if (!q) return true;
                                return this.catalog.some(i => i.name.toLowerCase() === q)
                                    || this.customInterests.some(c => c.toLowerCase() === q);
                            },
                            addCustomInterest(rawName) {
                                const clean = String(rawName || '').trim().replace(/\s+/g, ' ');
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
                                const existingMaster = this.catalog.find(i => i.name.toLowerCase() === clean.toLowerCase());
                                if (existingMaster) {
                                    if (!this.isSelected(existingMaster.id)) {
                                        this.selectedIds = [...this.selectedIds, existingMaster.id];
                                    }
                                    this.customFeedback = 'Bidang minat “' + existingMaster.name + '” sudah ada di daftar dan langsung dipilih.';
                                    this.customFeedbackType = 'info';
                                } else if (!this.customInterests.some(c => c.toLowerCase() === clean.toLowerCase())) {
                                    if (this.customInterests.length >= 20) {
                                        this.customFeedback = 'Maksimal 20 bidang minat tambahan dalam satu penyimpanan.';
                                        this.customFeedbackType = 'warning';
                                        return;
                                    }
                                    this.customInterests = [...this.customInterests, clean];
                                    this.customFeedback = '“' + clean + '” ditambahkan ke bidang minat Anda. Klik Simpan Bidang Minat untuk menyimpan.';
                                    this.customFeedbackType = 'success';
                                }
                                this.newInterestInput = '';
                                this.searchQuery = '';
                                this.showCustomForm = false;
                            }
                        }"
                        class="p-5 sm:p-6"
                    >
                        <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h2 class="text-sm font-bold text-ink-primary">Bidang Minat (Interests)</h2>
                                <p class="mt-0.5 text-xs text-ink-secondary">
                                    Pilih topik kompetisi yang paling Anda minati, atau tambahkan bidang minat lain bila belum tersedia.
                                </p>
                            </div>
                            <x-badge variant="success" class="tabular-nums">
                                <span x-text="totalSelected()"></span> Dipilih
                            </x-badge>
                        </div>

                        @if ($errors->hasAny(['interest_ids', 'interest_ids.*', 'custom_interests', 'custom_interests.*']))
                            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700">
                                {{ $errors->first('interest_ids') ?: $errors->first('interest_ids.*') ?: $errors->first('custom_interests') ?: $errors->first('custom_interests.*') }}
                            </div>
                        @endif

                        <form
                            method="POST"
                            action="{{ route('student.profile.interests.sync') }}"
                            @submit="submitting = true"
                            class="space-y-5"
                        >
                            @csrf
                            @method('PUT')

                            <!-- Hidden inputs dinamis -->
                            <template x-for="id in selectedIds" :key="'int-id-' + id">
                                <input type="hidden" name="interest_ids[]" :value="id">
                            </template>
                            <template x-for="(customName, idx) in customInterests" :key="'int-custom-' + idx">
                                <input type="hidden" name="custom_interests[]" :value="customName">
                            </template>

                            <!-- Kontrol Atas Clean: Search Lega + Tombol Tambah Minat Baru + Reset -->
                            <div class="space-y-3">
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                    <div class="relative min-w-0 flex-1">
                                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                                            </svg>
                                        </span>
                                        <input
                                            id="interest-search"
                                            type="text"
                                            x-model="searchQuery"
                                            @input="customFeedback = ''"
                                            @keydown.escape="searchQuery = ''"
                                            placeholder="Cari bidang minat (mis. FinTech, Data Science)..."
                                            class="block h-10 w-full rounded-xl border border-border-subtle bg-surface-canvas/60 py-2 pr-9 pl-10 text-xs text-ink-primary placeholder:text-slate-400 transition-colors focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                        >
                                        <button
                                            type="button"
                                            x-show="searchQuery.length > 0"
                                            x-cloak
                                            @click="searchQuery = ''"
                                            aria-label="Hapus pencarian bidang minat"
                                            class="absolute inset-y-0 right-0 flex cursor-pointer items-center pr-3.5 text-slate-400 transition-colors hover:text-ink-primary"
                                        >
                                            &times;
                                        </button>
                                    </div>

                                    <div class="flex shrink-0 items-center gap-2">
                                        <button
                                            type="button"
                                            @click="toggleCustomForm()"
                                            :aria-expanded="showCustomForm"
                                            :class="showCustomForm ? 'border-ink-primary bg-ink-primary text-white' : 'border-border-subtle bg-white text-ink-primary hover:border-brand-primary hover:text-brand-dark'"
                                            class="inline-flex h-10 flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-xl border px-3.5 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary sm:flex-none"
                                        >
                                            <span x-show="!showCustomForm">+ Tambah Minat Baru</span>
                                            <span x-show="showCustomForm" x-cloak>Tutup</span>
                                        </button>
                                        <button
                                            type="button"
                                            x-show="totalSelected() > 0"
                                            x-cloak
                                            @click="clearAll()"
                                            class="cursor-pointer rounded-lg px-2 py-2 text-xs font-medium text-ink-secondary transition-colors hover:text-red-600"
                                        >
                                            Reset
                                        </button>
                                    </div>
                                </div>

                                <!-- Smart Quick-Add Bidang Minat -->
                                <div
                                    x-show="searchQuery.trim().length >= 2 && !exactInterestExists(searchQuery)"
                                    x-cloak
                                    class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-brand-mint/50 px-3.5 py-2"
                                >
                                    <p class="text-xs text-brand-dark">
                                        Belum ada <strong class="font-semibold">&ldquo;<span x-text="searchQuery.trim()"></span>&rdquo;</strong> di daftar?
                                    </p>
                                    <button
                                        type="button"
                                        @click="addCustomInterest(searchQuery)"
                                        class="cursor-pointer text-xs font-bold text-brand-dark underline underline-offset-2 transition-colors hover:text-brand-primary"
                                    >
                                        + Tambah sekarang
                                    </button>
                                </div>

                                <!-- Form Inline Ringkas Tambah Bidang Minat Baru (Above the Fold) -->
                                <div
                                    x-show="showCustomForm"
                                    x-cloak
                                    class="flex flex-col gap-2 rounded-xl border border-brand-light bg-brand-mint/25 p-2 sm:flex-row sm:items-center"
                                >
                                    <label for="custom-interest-input" class="sr-only">Tambah bidang minat baru yang belum ada di daftar</label>
                                    <input
                                        id="custom-interest-input"
                                        x-ref="customInterestInput"
                                        type="text"
                                        maxlength="80"
                                        x-model="newInterestInput"
                                        @input="customFeedback = ''"
                                        @keydown.enter.prevent="addCustomInterest(newInterestInput)"
                                        @keydown.escape="showCustomForm = false"
                                        placeholder="Tulis bidang minat baru yang belum ada di daftar (mis. Agritech, Robotika)..."
                                        class="h-9 min-w-0 flex-1 rounded-lg border border-border-subtle bg-white px-3 text-xs text-ink-primary placeholder:text-slate-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                    >
                                    <x-button
                                        type="button"
                                        variant="primary"
                                        size="sm"
                                        @click="addCustomInterest(newInterestInput)"
                                        class="shrink-0"
                                    >
                                        Tambahkan
                                    </x-button>
                                </div>

                                <!-- Umpan Balik Semantik -->
                                <p
                                    x-show="customFeedback"
                                    x-cloak
                                    :class="customFeedbackType === 'success' ? 'text-brand-dark' : 'text-amber-700'"
                                    class="flex items-center gap-2 text-xs font-medium"
                                >
                                    <span
                                        :class="customFeedbackType === 'success' ? 'bg-brand-primary' : 'bg-amber-500'"
                                        class="h-1.5 w-1.5 shrink-0 rounded-full"
                                        aria-hidden="true"
                                    ></span>
                                    <span x-text="customFeedback"></span>
                                </p>
                            </div>

                            <!-- Empty Search State + Quick Add -->
                            <template x-if="filteredCatalog().length === 0 && filteredCustom().length === 0">
                                <div class="rounded-xl border border-dashed border-border-subtle px-4 py-8 text-center">
                                    <p class="text-xs font-semibold text-ink-primary" x-show="searchQuery.trim() !== ''">
                                        Bidang minat &ldquo;<span x-text="searchQuery.trim()"></span>&rdquo; belum ada di daftar.
                                    </p>
                                    <p class="text-xs font-semibold text-ink-primary" x-show="searchQuery.trim() === ''">
                                        Belum ada data master bidang minat.
                                    </p>
                                    <p class="mt-1 text-xs text-ink-secondary">
                                        Tambahkan langsung sebagai bidang minat baru pada profil Anda.
                                    </p>
                                    <template x-if="searchQuery.trim().length >= 2 && !exactInterestExists(searchQuery)">
                                        <div class="mt-3">
                                            <x-button type="button" variant="primary" size="sm" @click="addCustomInterest(searchQuery)">
                                                + Tambah &ldquo;<span x-text="searchQuery.trim()"></span>&rdquo; ke Bidang Minat
                                            </x-button>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            <!-- Pills Grid -->
                            <div class="flex flex-wrap gap-2" x-show="filteredCatalog().length > 0 || filteredCustom().length > 0">
                                <template x-for="interest in filteredCatalog()" :key="interest.id">
                                    <button
                                        type="button"
                                        @click="toggle(interest.id)"
                                        :class="isSelected(interest.id) ? 'border-brand-primary bg-brand-mint/75 text-brand-dark' : 'border-border-subtle bg-white text-ink-secondary hover:border-slate-300 hover:text-ink-primary'"
                                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border px-3.5 py-2 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                                    >
                                        <svg x-show="isSelected(interest.id)" x-cloak class="h-3.5 w-3.5 shrink-0 text-brand-primary" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                        </svg>
                                        <span x-text="interest.name"></span>
                                    </button>
                                </template>

                                <template x-for="(customName, idx) in customInterests" :key="'pill-c-' + idx">
                                    <span
                                        x-show="searchQuery.trim() === '' || customName.toLowerCase().includes(searchQuery.trim().toLowerCase())"
                                        class="inline-flex items-center gap-1.5 rounded-full border border-brand-primary bg-brand-mint/75 px-3.5 py-2 text-xs font-semibold text-brand-dark"
                                    >
                                        <svg class="h-3.5 w-3.5 shrink-0 text-brand-primary" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                        </svg>
                                        <span x-text="customName"></span>
                                        <span class="rounded-full bg-white/90 px-1.5 py-0.5 text-[10px] font-semibold leading-none text-brand-primary">Baru</span>
                                        <button
                                            type="button"
                                            @click="removeCustomInterest(idx)"
                                            :aria-label="'Hapus ' + customName"
                                            class="ml-0.5 cursor-pointer text-brand-dark/50 transition-colors hover:text-red-600"
                                        >
                                            &times;
                                        </button>
                                    </span>
                                </template>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border-subtle pt-4">
                                <p class="text-xs text-ink-secondary">
                                    Pilih minimal 1 bidang minat untuk mengaktifkan bobot 20% kelengkapan profil.
                                </p>
                                <x-button type="submit" variant="primary" size="md" x-bind:disabled="submitting">
                                    <span x-show="!submitting">Simpan Bidang Minat</span>
                                    <span x-show="submitting" x-cloak>Menyimpan...</span>
                                </x-button>
                            </div>
                        </form>
                    </section>

                    <!-- ====================================================== -->
                    <!-- TAB 4: JADWAL KETERSEDIAAN DISKUSI (WIB)               -->
                    <!-- ====================================================== -->
                    <section
                        x-show="activeTab === 'schedule'"
                        x-cloak
                        role="tabpanel"
                        x-data="{
                            days: @js($daysMeta),
                            slots: @js(count($initialAvailabilities) > 0 ? $initialAvailabilities : []),
                            submitting: false,
                            addSlot() {
                                this.slots.push({ day: 'MONDAY', start_time: '19:00', end_time: '21:00' });
                            },
                            removeSlot(index) {
                                this.slots.splice(index, 1);
                            },
                            toMinutes(timeStr) {
                                if (!timeStr || !timeStr.includes(':')) return 0;
                                const [h, m] = timeStr.split(':').map(Number);
                                return (h * 60) + (m || 0);
                            },
                            durationLabel(slot) {
                                const diff = this.toMinutes(slot.end_time) - this.toMinutes(slot.start_time);
                                if (diff <= 0) return '—';
                                const hours = diff / 60;
                                return Number.isInteger(hours) ? `${hours} jam` : `${hours.toFixed(1)} jam`;
                            },
                            slotIssue(index) {
                                const cur = this.slots[index];
                                if (!cur) return null;
                                const s1 = this.toMinutes(cur.start_time);
                                const e1 = this.toMinutes(cur.end_time);
                                if (e1 <= s1) return 'Jam selesai harus lebih besar dari jam mulai.';
                                for (let i = 0; i < this.slots.length; i++) {
                                    if (i === index) continue;
                                    const other = this.slots[i];
                                    if (other.day === cur.day) {
                                        const s2 = this.toMinutes(other.start_time);
                                        const e2 = this.toMinutes(other.end_time);
                                        if (s1 < e2 && e1 > s2) return 'Slot ini tumpang tindih dengan jadwal lain di hari yang sama.';
                                    }
                                }
                                return null;
                            },
                            hasAnyIssue() {
                                return this.slots.some((_, idx) => this.slotIssue(idx) !== null);
                            },
                            dayCount(dayValue) {
                                return this.slots.filter(s => s.day === dayValue).length;
                            }
                        }"
                        class="p-5 sm:p-6"
                    >
                        <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h2 class="text-sm font-bold text-ink-primary">Jadwal Ketersediaan Diskusi (WIB)</h2>
                                <p class="mt-0.5 text-xs text-ink-secondary">
                                    Tentukan hari dan rentang jam luang Anda. Jam pada hari yang sama tidak boleh saling tumpang tindih.
                                </p>
                            </div>
                            <x-button id="add-slot-btn" type="button" variant="outline" size="sm" @click="addSlot()">
                                + Tambah Slot Jadwal
                            </x-button>
                        </div>

                        <!-- Ringkasan Mingguan (Sen–Min) -->
                        <div class="mb-5 rounded-xl border border-border-subtle bg-surface-canvas p-3.5">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-secondary">Ringkasan Jadwal Mingguan</p>
                            <div class="mt-2.5 grid grid-cols-7 gap-1.5">
                                <template x-for="day in days" :key="day.value">
                                    <div
                                        :class="dayCount(day.value) > 0 ? 'border-brand-light bg-brand-mint/50' : 'border-border-subtle bg-white'"
                                        class="rounded-lg border p-2 text-center transition-colors"
                                    >
                                        <p
                                            :class="dayCount(day.value) > 0 ? 'text-brand-dark' : 'text-ink-secondary'"
                                            class="text-[11px] font-bold"
                                            x-text="day.short"
                                        ></p>
                                        <p
                                            :class="dayCount(day.value) > 0 ? 'text-brand-primary' : 'text-slate-300'"
                                            class="mt-1 text-[10px] font-semibold tabular-nums"
                                            x-text="dayCount(day.value) > 0 ? dayCount(day.value) + ' slot' : '—'"
                                        ></p>
                                    </div>
                                </template>
                            </div>
                        </div>

                        @error('availabilities')
                            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700">
                                {{ $message }}
                            </div>
                        @enderror

                        @if ($errors->has('availabilities.*'))
                            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700">
                                {{ $errors->first('availabilities.*') }}
                            </div>
                        @endif

                        <!-- Peringatan Inline Client-Side -->
                        <div x-show="hasAnyIssue()" x-cloak class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700">
                            Terdapat slot jadwal yang tumpang tindih atau jam selesai lebih awal dari jam mulai. Periksa baris yang ditandai merah.
                        </div>

                        <form
                            method="POST"
                            action="{{ route('student.profile.availabilities.sync') }}"
                            @submit="submitting = true"
                            class="space-y-4"
                        >
                            @csrf
                            @method('PUT')

                            <template x-if="slots.length === 0">
                                <div class="rounded-xl border border-dashed border-border-subtle bg-surface-canvas p-6 text-center">
                                    <p class="text-sm font-semibold text-ink-primary">Belum ada slot jadwal ditambahkan</p>
                                    <p class="mt-1 text-xs text-ink-secondary">
                                        Klik <strong>+ Tambah Slot Jadwal</strong> untuk menambah waktu luang diskusi tim Anda (+10% kelengkapan profil).
                                    </p>
                                </div>
                            </template>

                            <div class="space-y-2.5" x-show="slots.length > 0" x-cloak>
                                <template x-for="(slot, index) in slots" :key="index">
                                    <div
                                        :class="slotIssue(index) ? 'border-red-300 bg-red-50/40' : 'border-border-subtle bg-surface-canvas/70'"
                                        class="rounded-xl border p-3.5 transition-colors"
                                    >
                                        <div class="grid gap-3 sm:grid-cols-12 sm:items-end">
                                            <div class="sm:col-span-4">
                                                <label :for="`slot-day-${index}`" class="block text-[11px] font-semibold text-ink-secondary">Hari</label>
                                                <select
                                                    :id="`slot-day-${index}`"
                                                    :name="`availabilities[${index}][day]`"
                                                    x-model="slot.day"
                                                    required
                                                    class="mt-1 block w-full rounded-lg border border-border-subtle bg-white px-3 py-2 text-xs font-semibold text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                                >
                                                    @foreach ($daysOfWeek as $day)
                                                        <option value="{{ $day->value }}">{{ $day->label() }}</option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="sm:col-span-3">
                                                <label :for="`slot-start-${index}`" class="block text-[11px] font-semibold text-ink-secondary">Jam Mulai</label>
                                                <input
                                                    :id="`slot-start-${index}`"
                                                    type="time"
                                                    :name="`availabilities[${index}][start_time]`"
                                                    x-model="slot.start_time"
                                                    required
                                                    class="mt-1 block w-full rounded-lg border border-border-subtle bg-white px-3 py-2 text-xs tabular-nums text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                                >
                                            </div>

                                            <div class="sm:col-span-3">
                                                <label :for="`slot-end-${index}`" class="block text-[11px] font-semibold text-ink-secondary">Jam Selesai</label>
                                                <input
                                                    :id="`slot-end-${index}`"
                                                    type="time"
                                                    :name="`availabilities[${index}][end_time]`"
                                                    x-model="slot.end_time"
                                                    required
                                                    class="mt-1 block w-full rounded-lg border border-border-subtle bg-white px-3 py-2 text-xs tabular-nums text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                                >
                                            </div>

                                            <div class="flex items-center justify-between gap-2 sm:col-span-2 sm:justify-end">
                                                <span
                                                    class="rounded-md bg-white px-2 py-1 text-[11px] font-semibold tabular-nums text-ink-secondary ring-1 ring-inset ring-border-subtle"
                                                    x-text="durationLabel(slot)"
                                                ></span>
                                                <button
                                                    type="button"
                                                    @click="removeSlot(index)"
                                                    aria-label="Hapus slot jadwal"
                                                    class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-red-200 bg-white text-red-600 transition-colors hover:bg-red-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500"
                                                >
                                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                                    </svg>
                                                </button>
                                            </div>
                                        </div>
                                        <p x-show="slotIssue(index)" x-cloak class="mt-2 text-[11px] font-semibold text-red-600" x-text="slotIssue(index)"></p>
                                    </div>
                                </template>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border-subtle pt-4">
                                <p class="text-xs text-ink-secondary">
                                    Total <strong class="font-semibold tabular-nums text-ink-primary" x-text="slots.length"></strong> slot aktif (zona waktu WIB).
                                </p>
                                <x-button type="submit" variant="primary" size="md" x-bind:disabled="submitting">
                                    <span x-show="!submitting">Simpan Jadwal</span>
                                    <span x-show="submitting" x-cloak>Menyimpan...</span>
                                </x-button>
                            </div>
                        </form>
                    </section>
                </div>
            </div>
        </div>
    </div>
@endsection
