@extends('layouts.app')

@section('title', 'Tim Saya — TeamMatch')
@section('breadcrumb', 'Tim Saya')

@section('content')
    @php
        use App\Enums\CompetitionStatus;
        use App\Enums\TeamStatus;
        use App\Support\DateTimeHelper;

        $displayTeams = $tab === 'completed' ? $completedTeams : $activeTeams;
        $leadingActiveCount = $activeTeams->filter(static fn ($t): bool => $t->leader_id === $currentUserId)->count();
    @endphp

    <div class="space-y-6">
        <!-- Page Header & Compact Metrics -->
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-badge variant="success">Manajemen Tim</x-badge>
                        <span class="text-xs font-medium text-ink-secondary tabular-nums">
                            {{ $activeTeams->count() }} Tim Aktif &middot; {{ $completedTeams->count() }} Riwayat Selesai
                        </span>
                    </div>
                    <h1 class="mt-2 text-xl font-bold tracking-tight text-ink-primary lg:text-2xl">
                        Tim Saya
                    </h1>
                    <p class="mt-1 text-sm text-ink-secondary">
                        Kelola tim yang kamu pimpin, pantau anggota & posisi kebutuhan, serta lihat riwayat kompetisi yang telah selesai.
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                    <x-button :href="route('competitions.index')" variant="secondary" size="md">
                        Jelajahi Lomba
                    </x-button>
                    <x-button :href="route('teams.create')" variant="primary" size="md">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        <span>Buat Tim Baru</span>
                    </x-button>
                </div>
            </div>

            <!-- Compact Summary Strip -->
            <div class="mt-5 grid gap-3 border-t border-border-subtle pt-5 sm:grid-cols-3">
                <div class="flex items-center gap-3 rounded-xl border border-border-subtle bg-surface-canvas px-4 py-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-mint text-brand-primary">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-ink-secondary">Tim Aktif</p>
                        <p class="text-lg font-bold tabular-nums text-ink-primary">{{ $activeTeams->count() }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-3 rounded-xl border border-border-subtle bg-surface-canvas px-4 py-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-ink-secondary">Sebagai Ketua Tim</p>
                        <p class="text-lg font-bold tabular-nums text-ink-primary">{{ $leadingActiveCount }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-3 rounded-xl border border-border-subtle bg-surface-canvas px-4 py-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-ink-secondary">Riwayat Selesai</p>
                        <p class="text-lg font-bold tabular-nums text-ink-primary">{{ $completedTeams->count() }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Segmented Tab Navigation -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <nav class="inline-flex rounded-xl border border-border-subtle bg-white p-1 shadow-xs" aria-label="Tab Tim Saya">
                <a
                    href="{{ route('teams.my', ['tab' => 'active']) }}"
                    class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary {{ $tab === 'active' ? 'bg-brand-primary text-white shadow-xs' : 'text-ink-secondary hover:bg-surface-canvas hover:text-ink-primary' }}"
                >
                    <span>Tim Aktif</span>
                    <span class="rounded-full px-2 py-0.5 text-[11px] font-bold tabular-nums {{ $tab === 'active' ? 'bg-white/20 text-white' : 'bg-surface-canvas text-ink-secondary' }}">
                        {{ $activeTeams->count() }}
                    </span>
                </a>

                <a
                    href="{{ route('teams.my', ['tab' => 'completed']) }}"
                    class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary {{ $tab === 'completed' ? 'bg-brand-primary text-white shadow-xs' : 'text-ink-secondary hover:bg-surface-canvas hover:text-ink-primary' }}"
                >
                    <span>Riwayat Selesai</span>
                    <span class="rounded-full px-2 py-0.5 text-[11px] font-bold tabular-nums {{ $tab === 'completed' ? 'bg-white/20 text-white' : 'bg-surface-canvas text-ink-secondary' }}">
                        {{ $completedTeams->count() }}
                    </span>
                </a>
            </nav>
        </div>

        <!-- Teams Grid or Empty State -->
        @if ($displayTeams->isEmpty())
            <div class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                <x-empty-state
                    :title="$tab === 'completed' ? 'Belum ada riwayat tim selesai' : 'Kamu belum tergabung di tim aktif mana pun'"
                    :description="$tab === 'completed'
                        ? 'Tim yang telah menyelesaikan kompetisi (ditandai COMPLETED setelah lomba ditutup) akan tampil sebagai arsip riwayat di sini.'
                        : 'Mulai perjalanan kompetisimu dengan membentuk tim baru atau jelajahi katalog lomba aktif untuk menemukan tim yang cocok.'"
                >
                    <x-slot:icon>
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
                        </svg>
                    </x-slot:icon>

                    @if ($tab === 'active')
                        <x-button :href="route('teams.create')" variant="primary" size="md">
                            + Buat Tim Baru
                        </x-button>
                        <x-button :href="route('competitions.index')" variant="outline" size="md">
                            Cari Lomba Aktif
                        </x-button>
                    @else
                        <x-button :href="route('teams.my', ['tab' => 'active'])" variant="outline" size="md">
                            Lihat Tim Aktif
                        </x-button>
                    @endif
                </x-empty-state>
            </div>
        @else
            <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($displayTeams as $team)
                    @php
                        $isLeader = $team->leader_id === $currentUserId;
                        $activeCount = (int) ($team->active_members_count ?? 1);
                        $maxMembers = (int) $team->max_members;
                        $capacityPercent = $maxMembers > 0 ? min(100, (int) round(($activeCount / $maxMembers) * 100)) : 0;

                        $statusVariant = match ($team->status) {
                            TeamStatus::OPEN => 'success',
                            TeamStatus::FULL => 'warning',
                            default => 'neutral',
                        };

                        $competitionOpen = $team->competition?->status === CompetitionStatus::OPEN;
                        $isUrgent = $competitionOpen && $team->competition?->registration_end
                            ? DateTimeHelper::isDeadlineUrgent($team->competition->registration_end)
                            : false;

                        $skillsPreview = $team->requirements
                            ->flatMap(static fn ($req) => $req->skills)
                            ->unique('id')
                            ->take(4);
                    @endphp

                    <article class="flex min-w-0 flex-col justify-between rounded-2xl border border-border-subtle bg-white p-5 shadow-xs transition duration-150 hover:border-brand-primary/40 hover:shadow-sm">
                        <div class="min-w-0">
                            <!-- Top Badges -->
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if ($isLeader)
                                        <x-badge variant="info">Ketua Tim</x-badge>
                                    @else
                                        <x-badge variant="neutral">Anggota</x-badge>
                                    @endif

                                    <x-badge :variant="$statusVariant">{{ $team->status->value }}</x-badge>
                                </div>

                                @if ($team->advisor)
                                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-brand-dark" title="Dosen Pembimbing: {{ $team->advisor->name }}">
                                        <span class="h-1.5 w-1.5 rounded-full bg-brand-primary"></span>
                                        Ber-Dosen
                                    </span>
                                @endif
                            </div>

                            <!-- Team & Competition Title -->
                            <h2 class="mt-3 text-base font-bold text-ink-primary">
                                <a href="{{ route('teams.show', $team) }}" class="transition hover:text-brand-primary">
                                    {{ $team->name }}
                                </a>
                            </h2>
                            <p class="mt-0.5 truncate text-xs font-medium text-ink-secondary">
                                {{ $team->competition?->name }}
                                @if ($team->competition?->organizer)
                                    &middot; {{ $team->competition->organizer }}
                                @endif
                            </p>

                            <!-- Capacity Progress -->
                            <div class="mt-4 rounded-xl border border-border-subtle bg-surface-canvas p-3">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-medium text-ink-secondary">Kapasitas Anggota</span>
                                    <span class="font-bold tabular-nums text-ink-primary">{{ $activeCount }}/{{ $maxMembers }} Orang</span>
                                </div>
                                <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
                                    <div
                                        class="h-full rounded-full {{ $activeCount >= $maxMembers ? 'bg-amber-500' : 'bg-brand-primary' }}"
                                        style="width: {{ $capacityPercent }}%"
                                    ></div>
                                </div>
                                @if ($team->competition?->registration_end)
                                    <p class="mt-2 text-[11px] tabular-nums {{ $isUrgent ? 'font-semibold text-amber-700' : 'text-ink-secondary' }}">
                                        Batas lomba: {{ DateTimeHelper::formatDateWib($team->competition->registration_end) }}
                                        ({{ $team->competition->status->value }})
                                    </p>
                                @endif
                            </div>

                            <!-- Positions & Skills -->
                            @if ($team->requirements->isNotEmpty())
                                <div class="mt-3.5 flex flex-wrap gap-1.5">
                                    @foreach ($team->requirements->take(3) as $requirement)
                                        <span class="rounded-lg bg-brand-mint/75 px-2.5 py-1 text-[11px] font-semibold text-brand-dark">
                                            {{ $requirement->role_name }} ({{ $requirement->quota }})
                                        </span>
                                    @endforeach
                                    @if ($team->requirements->count() > 3)
                                        <span class="rounded-lg bg-surface-canvas px-2 py-1 text-[11px] font-medium text-ink-secondary">
                                            +{{ $team->requirements->count() - 3 }} posisi
                                        </span>
                                    @endif
                                </div>
                            @endif

                            @if ($skillsPreview->isNotEmpty())
                                <div class="mt-2 flex flex-wrap gap-1">
                                    @foreach ($skillsPreview as $skill)
                                        <span class="rounded-md border border-border-subtle bg-surface-canvas px-2 py-0.5 text-[11px] text-ink-secondary">
                                            {{ $skill->name }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <!-- Card Actions -->
                        <div class="mt-5 flex items-center gap-2 border-t border-border-subtle pt-4">
                            <x-button
                                :href="route('teams.show', $team)"
                                :variant="$isLeader ? 'primary' : 'outline'"
                                size="sm"
                                class="flex-1 justify-between"
                            >
                                <span>{{ $isLeader ? 'Kelola Tim' : 'Lihat Detail Tim' }}</span>
                                <span aria-hidden="true">&rarr;</span>
                            </x-button>

                            @if ($isLeader && $team->status !== TeamStatus::COMPLETED)
                                <x-button
                                    :href="route('teams.show', ['team' => $team, 'tab' => 'settings'])"
                                    variant="secondary"
                                    size="sm"
                                    title="Pengaturan & Posisi Tim"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                </x-button>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@endsection
