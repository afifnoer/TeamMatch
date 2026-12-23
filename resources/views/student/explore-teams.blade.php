@extends('layouts.app')

@section('title', 'Cari Tim & Rekomendasi — TeamMatch')
@section('breadcrumb', 'Cari Tim')

@section('content')
    @php
        use App\Support\DateTimeHelper;

        $hasActiveFilters = $filters['q'] !== ''
            || $filters['competition_id'] !== null
            || $filters['role_name'] !== ''
            || $filters['skill_id'] !== null
            || $filters['interest_id'] !== null
            || $filters['prodi'] !== ''
            || $filters['status'] !== 'open'
            || $filters['has_slot'];

        $recCompetitionOptions = array_merge(
            [[
                'value' => '',
                'label' => 'Semua Kompetisi Aktif (OPEN)',
                'description' => 'Cocokkan tim lintas semua lomba yang belum kamu ikuti',
            ]],
            $openCompetitions->map(static fn ($comp): array => [
                'value' => (string) $comp->id,
                'label' => (string) $comp->name,
                'description' => (string) $comp->organizer,
                'badge' => in_array($comp->id, $joinedCompetitionIds, true) ? 'Sudah Tergabung' : '',
                'badgeVariant' => 'warning',
                'keywords' => (string) ($comp->competition_type ?? ''),
            ])->values()->all()
        );

        $filterCompetitionOptions = array_merge(
            [['value' => '', 'label' => 'Semua Kompetisi OPEN']],
            $openCompetitions->map(static fn ($comp): array => [
                'value' => (string) $comp->id,
                'label' => (string) $comp->name,
                'description' => (string) $comp->organizer,
                'keywords' => (string) ($comp->competition_type ?? ''),
            ])->values()->all()
        );

        $filterSkillOptions = array_merge(
            [['value' => '', 'label' => 'Semua Skill']],
            $skills->map(static fn ($skill): array => [
                'value' => (string) $skill->id,
                'label' => (string) $skill->name,
            ])->values()->all()
        );

        $filterInterestOptions = array_merge(
            [['value' => '', 'label' => 'Semua Minat']],
            $interests->map(static fn ($interest): array => [
                'value' => (string) $interest->id,
                'label' => (string) $interest->name,
            ])->values()->all()
        );

        $filterProdiOptions = array_merge(
            [['value' => '', 'label' => 'Semua Prodi']],
            array_map(static fn ($prodiOpt): array => [
                'value' => (string) $prodiOpt,
                'label' => (string) $prodiOpt,
            ], $prodiOptions)
        );

        $filterStatusOptions = [
            ['value' => 'open', 'label' => 'Hanya Terbuka (OPEN)'],
            ['value' => 'all', 'label' => 'Semua Status Aktif'],
        ];
    @endphp

    <div class="space-y-6">
        <!-- Header Card -->
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-badge variant="success">Mesin Rekomendasi 5 Parameter</x-badge>
                        <span class="text-xs font-medium text-ink-secondary">
                            Skill 40% &middot; Minat 25% &middot; Jadwal 20% &middot; Pengalaman 10% &middot; Prodi 5%
                        </span>
                    </div>
                    <h1 class="mt-2 text-xl font-bold tracking-tight text-ink-primary lg:text-2xl">
                        Cari Tim Kompetisi
                    </h1>
                    <p class="mt-1 text-sm text-ink-secondary">
                        Temukan tim paling cocok berdasarkan profilmu secara transparan atau jelajahi seluruh tim aktif dengan filter lengkap.
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                    <x-button :href="route('competitions.index')" variant="secondary" size="md">
                        Katalog Lomba
                    </x-button>
                    <x-button :href="route('teams.create')" variant="primary" size="md">
                        + Buat Tim Baru
                    </x-button>
                </div>
            </div>

            <!-- Segmented Tabs -->
            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-border-subtle pt-4">
                <nav class="grid w-full grid-cols-2 gap-1 rounded-xl border border-border-subtle bg-surface-canvas p-1 sm:inline-flex sm:w-auto" aria-label="Tab Cari Tim">
                    <a
                        href="{{ route('teams.explore', array_filter(['tab' => 'recommended', 'competition_id' => $selectedCompetition?->id])) }}"
                        class="inline-flex items-center justify-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition sm:px-4 sm:py-2 sm:text-sm {{ $tab === 'recommended' ? 'bg-brand-primary text-white shadow-xs' : 'text-ink-secondary hover:bg-white hover:text-ink-primary' }}"
                    >
                        <span class="truncate">Rekomendasi</span>
                        @if ($tab === 'recommended' && $recommendations->isNotEmpty())
                            <span class="rounded-full bg-white/20 px-1.5 py-0.5 text-[10px] font-bold tabular-nums text-white sm:px-2 sm:text-[11px]">
                                {{ $recommendations->count() }}
                            </span>
                        @endif
                    </a>

                    <a
                        href="{{ route('teams.explore', ['tab' => 'all']) }}"
                        class="inline-flex items-center justify-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition sm:px-4 sm:py-2 sm:text-sm {{ $tab === 'all' ? 'bg-brand-primary text-white shadow-xs' : 'text-ink-secondary hover:bg-white hover:text-ink-primary' }}"
                    >
                        <span class="truncate">Semua Tim</span>
                        <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold tabular-nums sm:px-2 sm:text-[11px] {{ $tab === 'all' ? 'bg-white/20 text-white' : 'bg-white text-ink-secondary' }}">
                            {{ $teams->total() }}
                        </span>
                    </a>
                </nav>
            </div>
        </section>

        <!-- ============================================================= -->
        <!-- TAB 1: REKOMENDASI UNTUKMU (MODE A)                           -->
        <!-- ============================================================= -->
        @if ($tab === 'recommended')
            @if (! $profileCompleted)
                <section class="rounded-2xl border border-amber-200 bg-gradient-to-r from-amber-50 to-white p-6 shadow-xs">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <x-badge variant="warning">Profil {{ $profileCompletion }}% / Minimal {{ $minCompletion }}%</x-badge>
                            <h2 class="mt-2 text-base font-bold text-amber-950">
                                Lengkapi Profilmu untuk Membuka Rekomendasi Tim
                            </h2>
                            <p class="mt-1 text-xs leading-relaxed text-amber-900/90">
                                Mesin rekomendasi memerlukan kelengkapan profil minimal {{ $minCompletion }}% (keahlian, minat, dan ketersediaan) agar hasil pencocokan akurat.
                            </p>
                        </div>
                        <x-button :href="route('student.profile.edit')" variant="primary" size="md" class="shrink-0">
                            Lengkapi Profil Sekarang
                        </x-button>
                    </div>
                </section>
            @elseif ($openCompetitions->isEmpty())
                <div class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                    <x-empty-state
                        title="Belum ada kompetisi aktif (OPEN)"
                        description="Rekomendasi tim otomatis hanya tersedia untuk kompetisi yang sedang membuka pendaftaran."
                    >
                        <x-button :href="route('competitions.create')" variant="primary" size="md">
                            + Unggah Kompetisi Baru
                        </x-button>
                    </x-empty-state>
                </div>
            @else
                <!-- Competition Selector Bar -->
                <section class="rounded-2xl border border-border-subtle bg-white p-5 shadow-xs">
                    <form method="GET" action="{{ route('teams.explore') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <input type="hidden" name="tab" value="recommended">
                        <div class="min-w-0 flex-1">
                            <label for="rec-competition-select" class="block text-xs font-semibold text-ink-primary">
                                Pilih Kompetisi Aktif (OPEN)
                            </label>
                            <x-select
                                id="rec-competition-select"
                                name="competition_id"
                                :options="$recCompetitionOptions"
                                :value="(string) ($selectedCompetition?->id ?? '')"
                                placeholder="Semua Kompetisi Aktif (OPEN)"
                                :searchable="true"
                                search-placeholder="Cari nama lomba, penyelenggara, atau kategori..."
                                empty-text="Kompetisi aktif tidak ditemukan."
                                :auto-submit="true"
                                surface="canvas"
                                class="mt-1.5"
                            />
                        </div>

                        <x-button type="submit" variant="primary" size="md" class="shrink-0">
                            Hitung Kecocokan
                        </x-button>
                    </form>

                    @if ($selectedCompetition)
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-border-subtle pt-3 text-xs text-ink-secondary">
                            <span>
                                Batas pendaftaran:
                                <strong class="tabular-nums text-ink-primary">{{ DateTimeHelper::formatDateTimeWib($selectedCompetition->registration_end) }}</strong>
                            </span>
                            <a href="{{ route('competitions.show', $selectedCompetition) }}" class="font-semibold text-brand-dark hover:underline">
                                Lihat Halaman Lomba &rarr;
                            </a>
                        </div>
                    @else
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-border-subtle pt-3 text-xs text-ink-secondary">
                            <span>
                                Mencocokkan tim terbuka lintas
                                <strong class="tabular-nums text-ink-primary">{{ $eligibleOpenCompetitionsCount }}</strong>
                                kompetisi aktif yang belum kamu ikuti.
                            </span>
                            <a href="{{ route('competitions.index') }}" class="font-semibold text-brand-dark hover:underline">
                                Lihat Katalog Lomba &rarr;
                            </a>
                        </div>
                    @endif
                </section>

                @if ($alreadyJoinedSelectedCompetition)
                    <div class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                        @if ($selectedCompetition)
                            <x-empty-state
                                title="Kamu sudah tergabung di kompetisi ini"
                                :description="'Sesuai aturan (maks. 1 tim aktif per lomba), rekomendasi tim baru tidak ditampilkan untuk '.$selectedCompetition->name.'. Pilih kompetisi lain di atas atau kelola timmu di menu Tim Saya.'"
                            >
                                <x-button :href="route('teams.my')" variant="primary" size="md">
                                    Buka Tim Saya
                                </x-button>
                            </x-empty-state>
                        @else
                            <x-empty-state
                                title="Kamu sudah tergabung di seluruh kompetisi aktif"
                                description="Saat ini kamu sudah memiliki tim aktif pada seluruh kompetisi OPEN yang tersedia. Kelola timmu di menu Tim Saya atau pantau kompetisi baru di katalog lomba."
                            >
                                <x-button :href="route('teams.my')" variant="primary" size="md">
                                    Buka Tim Saya
                                </x-button>
                            </x-empty-state>
                        @endif
                    </div>
                @elseif ($recommendations->isEmpty())
                    <div class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                        @if ($selectedCompetition)
                            <x-empty-state
                                title="Belum ada tim terbuka di kompetisi ini"
                                :description="'Saat ini belum ada tim berstatus OPEN yang masih memiliki slot kosong pada '.$selectedCompetition->name.'. Kamu bisa membentuk tim pertama!'"
                            >
                                <x-button :href="route('teams.create', ['competition_id' => $selectedCompetition->id])" variant="primary" size="md">
                                    + Buat Tim di Lomba Ini
                                </x-button>
                            </x-empty-state>
                        @else
                            <x-empty-state
                                title="Belum ada tim terbuka di kompetisi aktif"
                                description="Saat ini belum ada tim berstatus OPEN dengan slot kosong pada kompetisi yang belum kamu ikuti. Kamu bisa membentuk tim baru sekarang!"
                            >
                                <x-button :href="route('teams.create')" variant="primary" size="md">
                                    + Buat Tim Baru
                                </x-button>
                            </x-empty-state>
                        @endif
                    </div>
                @else
                    <!-- Recommendation Cards Grid -->
                    <div class="grid gap-5 lg:grid-cols-2">
                        @foreach ($recommendations as $rec)
                            @php
                                $recTeam = $rec['team'];
                                $score = (float) $rec['score'];
                                $scoreInt = (int) round($score);
                                $breakdown = $rec['breakdown'];
                                $reasons = $rec['reasons'];

                                $scoreVariant = match (true) {
                                    $scoreInt >= 75 => 'success',
                                    $scoreInt >= 50 => 'warning',
                                    default => 'neutral',
                                };

                                $activeCount = (int) ($recTeam->active_members_count ?? $recTeam->activeMembers->count());
                                $remainingSlots = max(0, $recTeam->max_members - $activeCount);

                                $openPositions = $recTeam->requirements->filter(
                                    static fn ($req): bool => ((int) ($req->active_members_count ?? 0)) < $req->quota
                                );
                                $reqSkills = $openPositions->flatMap(static fn ($r) => $r->skills)->unique('id')->take(5);
                            @endphp

                            <article class="flex min-w-0 flex-col justify-between rounded-2xl border border-border-subtle bg-white p-6 shadow-xs transition hover:border-brand-primary/45 hover:shadow-sm">
                                <div class="min-w-0">
                                    <!-- Header Row -->
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            @if ($selectedCompetition === null && $recTeam->competition)
                                                <a href="{{ route('competitions.show', $recTeam->competition) }}"
                                                    class="mb-1.5 inline-flex max-w-full items-center rounded-md bg-brand-mint/75 px-2 py-0.5 text-[11px] font-semibold text-brand-dark transition hover:bg-brand-mint"
                                                    title="{{ $recTeam->competition->name }}">
                                                    <span class="truncate">{{ $recTeam->competition->name }}</span>
                                                </a>
                                            @endif
                                            <h2 class="truncate text-base font-bold text-ink-primary">
                                                <a href="{{ route('teams.public.show', $recTeam) }}" class="transition hover:text-brand-primary">
                                                    {{ $recTeam->name }}
                                                </a>
                                            </h2>
                                            <p class="mt-0.5 text-xs text-ink-secondary tabular-nums">
                                                {{ $activeCount }}/{{ $recTeam->max_members }} Anggota &middot;
                                                <span class="font-semibold text-brand-dark">Tersisa {{ $remainingSlots }} slot</span>
                                            </p>
                                        </div>

                                        <x-badge :variant="$scoreVariant" class="shrink-0 px-3 py-1 text-xs font-extrabold tabular-nums">
                                            Kecocokan {{ $scoreInt }}%
                                        </x-badge>
                                    </div>

                                    <!-- 5-Parameter Compact Breakdown -->
                                    <div class="mt-4 grid grid-cols-5 gap-1.5 rounded-xl border border-border-subtle bg-surface-canvas p-2.5 text-center">
                                        <div>
                                            <p class="text-[10px] font-medium text-ink-secondary">Skill</p>
                                            <p class="mt-0.5 text-xs font-bold tabular-nums text-ink-primary">{{ (int) round($breakdown['skill']) }}%</p>
                                        </div>
                                        <div>
                                            <p class="text-[10px] font-medium text-ink-secondary">Minat</p>
                                            <p class="mt-0.5 text-xs font-bold tabular-nums text-ink-primary">{{ (int) round($breakdown['interest']) }}%</p>
                                        </div>
                                        <div>
                                            <p class="text-[10px] font-medium text-ink-secondary">Jadwal</p>
                                            <p class="mt-0.5 text-xs font-bold tabular-nums text-ink-primary">{{ (int) round($breakdown['availability']) }}%</p>
                                        </div>
                                        <div>
                                            <p class="text-[10px] font-medium text-ink-secondary">Penglmn</p>
                                            <p class="mt-0.5 text-xs font-bold tabular-nums text-ink-primary">{{ (int) round($breakdown['experience']) }}%</p>
                                        </div>
                                        <div>
                                            <p class="text-[10px] font-medium text-ink-secondary">Prodi</p>
                                            <p class="mt-0.5 text-xs font-bold tabular-nums text-ink-primary">{{ (int) round($breakdown['prodi']) }}%</p>
                                        </div>
                                    </div>

                                    <!-- Open Positions & Skills -->
                                    @if ($openPositions->isNotEmpty())
                                        <div class="mt-3.5 flex flex-wrap gap-1.5">
                                            @foreach ($openPositions->take(3) as $pos)
                                                <span class="rounded-lg bg-brand-mint/75 px-2.5 py-1 text-[11px] font-semibold text-brand-dark">
                                                    {{ $pos->role_name }} ({{ max(0, $pos->quota - (int) ($pos->active_members_count ?? 0)) }} slot)
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif

                                    @if ($reqSkills->isNotEmpty())
                                        <div class="mt-2 flex flex-wrap gap-1">
                                            @foreach ($reqSkills as $skill)
                                                <span class="rounded-md border border-border-subtle bg-surface-canvas px-2 py-0.5 text-[11px] text-ink-secondary">
                                                    {{ $skill->name }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif

                                    <!-- Deterministic Reasons Checklist -->
                                    <ul class="mt-4 space-y-1.5 border-t border-border-subtle pt-3.5 text-xs text-ink-secondary">
                                        @foreach (array_slice($reasons, 0, 4) as $reason)
                                            <li class="flex items-start gap-2">
                                                <span class="font-bold text-brand-primary" aria-hidden="true">&#10003;</span>
                                                <span>{{ $reason }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>

                                <div class="mt-5 border-t border-border-subtle pt-4">
                                    <x-button :href="route('teams.public.show', $recTeam)" variant="primary" size="sm" class="w-full justify-between">
                                        <span>Lihat Detail & Gabung Tim</span>
                                        <span aria-hidden="true">&rarr;</span>
                                    </x-button>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            @endif
        @endif

        <!-- ============================================================= -->
        <!-- TAB 2: SEMUA TIM (Pencarian & Filter Lengkap SRS-FR-06)       -->
        <!-- ============================================================= -->
        @if ($tab === 'all')
            <form
                method="GET"
                action="{{ route('teams.explore') }}"
                class="grid gap-3 rounded-2xl border border-border-subtle bg-white p-5 shadow-xs sm:grid-cols-12"
            >
                <input type="hidden" name="tab" value="all">

                <div class="sm:col-span-4">
                    <label for="exp-q" class="block text-[11px] font-semibold text-ink-secondary">Cari Nama / Ide Tim</label>
                    <input
                        id="exp-q"
                        name="q"
                        type="text"
                        value="{{ $filters['q'] }}"
                        placeholder="Mis. Garuda AI, FinTech..."
                        class="mt-1 block w-full rounded-xl border border-border-subtle bg-surface-canvas px-3 py-2 text-sm text-ink-primary focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-mint"
                    >
                </div>

                <div class="sm:col-span-4">
                    <label for="exp-comp" class="block text-[11px] font-semibold text-ink-secondary">Kompetisi</label>
                    <x-select
                        id="exp-comp"
                        name="competition_id"
                        :options="$filterCompetitionOptions"
                        :value="(string) ($filters['competition_id'] ?? '')"
                        placeholder="Semua Kompetisi OPEN"
                        :searchable="true"
                        search-placeholder="Cari kompetisi..."
                        empty-text="Kompetisi tidak ditemukan."
                        size="md-compact"
                        rounded="xl"
                        surface="canvas"
                        class="mt-1"
                    />
                </div>

                <div class="sm:col-span-4">
                    <label for="exp-role" class="block text-[11px] font-semibold text-ink-secondary">Posisi Dicari</label>
                    <input
                        id="exp-role"
                        name="role_name"
                        type="text"
                        value="{{ $filters['role_name'] }}"
                        placeholder="Frontend, Backend, UI/UX..."
                        class="mt-1 block w-full rounded-xl border border-border-subtle bg-surface-canvas px-3 py-2 text-sm text-ink-primary focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-mint"
                    >
                </div>

                <div class="sm:col-span-3">
                    <label for="exp-skill" class="block text-[11px] font-semibold text-ink-secondary">Keahlian (Skill)</label>
                    <x-select
                        id="exp-skill"
                        name="skill_id"
                        :options="$filterSkillOptions"
                        :value="(string) ($filters['skill_id'] ?? '')"
                        placeholder="Semua Skill"
                        :searchable="true"
                        search-placeholder="Cari skill..."
                        empty-text="Skill tidak ditemukan."
                        size="md-compact"
                        rounded="xl"
                        surface="canvas"
                        class="mt-1"
                    />
                </div>

                <div class="sm:col-span-3">
                    <label for="exp-interest" class="block text-[11px] font-semibold text-ink-secondary">Bidang Minat</label>
                    <x-select
                        id="exp-interest"
                        name="interest_id"
                        :options="$filterInterestOptions"
                        :value="(string) ($filters['interest_id'] ?? '')"
                        placeholder="Semua Minat"
                        :searchable="true"
                        search-placeholder="Cari bidang minat..."
                        empty-text="Bidang minat tidak ditemukan."
                        size="md-compact"
                        rounded="xl"
                        surface="canvas"
                        class="mt-1"
                    />
                </div>

                <div class="sm:col-span-3">
                    <label for="exp-prodi" class="block text-[11px] font-semibold text-ink-secondary">Program Studi</label>
                    <x-select
                        id="exp-prodi"
                        name="prodi"
                        :options="$filterProdiOptions"
                        :value="(string) ($filters['prodi'] ?? '')"
                        placeholder="Semua Prodi"
                        :searchable="true"
                        search-placeholder="Cari program studi..."
                        empty-text="Program studi tidak ditemukan."
                        size="md-compact"
                        rounded="xl"
                        surface="canvas"
                        class="mt-1"
                    />
                </div>

                <div class="sm:col-span-3">
                    <label for="exp-status" class="block text-[11px] font-semibold text-ink-secondary">Status Tim</label>
                    <x-select
                        id="exp-status"
                        name="status"
                        :options="$filterStatusOptions"
                        :value="(string) ($filters['status'] ?? 'open')"
                        placeholder="Hanya Terbuka (OPEN)"
                        size="md-compact"
                        rounded="xl"
                        surface="canvas"
                        class="mt-1"
                    />
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border-subtle pt-3 sm:col-span-12">
                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink-primary">
                        <input
                            type="checkbox"
                            name="has_slot"
                            value="1"
                            @checked($filters['has_slot'])
                            class="h-4 w-4 rounded border-border-subtle text-brand-primary focus:ring-brand-primary"
                        >
                        <span>Hanya tim yang masih memiliki slot kosong</span>
                    </label>

                    <div class="flex items-center gap-2">
                        @if ($hasActiveFilters)
                            <x-button :href="route('teams.explore', ['tab' => 'all'])" variant="secondary" size="sm">
                                Reset Filter
                            </x-button>
                        @endif
                        <x-button type="submit" variant="primary" size="sm">
                            Terapkan Filter
                        </x-button>
                    </div>
                </div>
            </form>

            @if ($teams->isEmpty())
                <div class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                    <x-empty-state
                        title="Tidak ada tim yang cocok dengan filter"
                        description="Coba ubah atau reset kriteria pencarian untuk melihat tim kompetisi lainnya."
                    >
                        @if ($hasActiveFilters)
                            <x-button :href="route('teams.explore', ['tab' => 'all'])" variant="secondary" size="sm">
                                Reset Filter
                            </x-button>
                        @endif
                    </x-empty-state>
                </div>
            @else
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($teams as $teamItem)
                        <x-team-card
                            :team="$teamItem"
                            :href="route('teams.public.show', $teamItem)"
                            action-label="Lihat Detail Tim"
                            class="min-w-0"
                        />
                    @endforeach
                </div>

                @if ($teams->hasPages())
                    <div class="pt-2">
                        {{ $teams->links() }}
                    </div>
                @endif
            @endif
        @endif
    </div>
@endsection
