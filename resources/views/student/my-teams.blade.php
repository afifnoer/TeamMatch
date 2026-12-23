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
        $memberActiveCount = max(0, $activeTeams->count() - $leadingActiveCount);
    @endphp

    <div
        x-data="{
            roleFilter: 'all',
            matchesRole(isLeader) {
                if (this.roleFilter === 'all') return true;
                return this.roleFilter === 'leader' ? isLeader : !isLeader;
            },
            visibleCount() {
                if (this.roleFilter === 'all') return {{ $displayTeams->count() }};
                return this.roleFilter === 'leader' ? {{ $leadingActiveCount }} : {{ $memberActiveCount }};
            }
        }"
        class="space-y-6"
    >
        <!-- Editorial Clean Header -->
        <header class="flex flex-col gap-4 border-b border-border-subtle pb-5 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <h1 class="text-xl font-bold tracking-tight text-ink-primary sm:text-2xl">
                    Tim Saya
                </h1>
                <p class="mt-1 text-sm text-ink-secondary">
                    Kelola ruang kerja tim kompetisi aktif, pantau kapasitas anggota, dan tinjau riwayat tim selesai.
                </p>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <x-button :href="route('competitions.index')" variant="secondary" size="md" class="rounded-xl">
                    Jelajahi Lomba
                </x-button>
                <x-button :href="route('teams.create')" variant="primary" size="md" class="rounded-xl">
                    + Buat Tim Baru
                </x-button>
            </div>
        </header>

        <!-- Unified Clean Toolbar: Underline Tabs + Compact Role Filter -->
        <div class="flex flex-col gap-3 border-b border-border-subtle pb-3 sm:flex-row sm:items-center sm:justify-between sm:pb-0">
            <nav class="-mb-px flex items-center gap-6" aria-label="Tab Tim Saya">
                <a
                    href="{{ route('teams.my', ['tab' => 'active']) }}"
                    class="inline-flex items-center gap-2 border-b-2 pb-3 text-sm transition-colors {{ $tab === 'active' ? 'border-brand-primary font-bold text-ink-primary' : 'border-transparent font-medium text-ink-secondary hover:text-ink-primary' }}"
                >
                    <span>Tim Aktif</span>
                    <span class="rounded-full px-2 py-0.5 text-xs font-bold tabular-nums {{ $tab === 'active' ? 'bg-brand-mint text-brand-dark' : 'bg-slate-200/70 text-ink-secondary' }}">
                        {{ $activeTeams->count() }}
                    </span>
                </a>

                <a
                    href="{{ route('teams.my', ['tab' => 'completed']) }}"
                    class="inline-flex items-center gap-2 border-b-2 pb-3 text-sm transition-colors {{ $tab === 'completed' ? 'border-brand-primary font-bold text-ink-primary' : 'border-transparent font-medium text-ink-secondary hover:text-ink-primary' }}"
                >
                    <span>Riwayat Selesai</span>
                    <span class="rounded-full px-2 py-0.5 text-xs font-bold tabular-nums {{ $tab === 'completed' ? 'bg-brand-mint text-brand-dark' : 'bg-slate-200/70 text-ink-secondary' }}">
                        {{ $completedTeams->count() }}
                    </span>
                </a>
            </nav>

            @if ($tab === 'active' && $activeTeams->isNotEmpty())
                <div class="inline-flex items-center gap-1 self-start rounded-lg border border-border-subtle bg-white p-0.5 text-xs sm:mb-2 sm:self-auto" role="group" aria-label="Filter peran tim">
                    <button
                        type="button"
                        @click="roleFilter = 'all'"
                        :class="roleFilter === 'all' ? 'bg-ink-primary text-white' : 'text-ink-secondary hover:text-ink-primary'"
                        class="cursor-pointer rounded-md px-2.5 py-1 font-semibold tabular-nums transition-colors"
                    >
                        Semua ({{ $activeTeams->count() }})
                    </button>
                    <button
                        type="button"
                        @click="roleFilter = 'leader'"
                        :class="roleFilter === 'leader' ? 'bg-ink-primary text-white' : 'text-ink-secondary hover:text-ink-primary'"
                        class="cursor-pointer rounded-md px-2.5 py-1 font-semibold tabular-nums transition-colors"
                    >
                        Ketua ({{ $leadingActiveCount }})
                    </button>
                    <button
                        type="button"
                        @click="roleFilter = 'member'"
                        :class="roleFilter === 'member' ? 'bg-ink-primary text-white' : 'text-ink-secondary hover:text-ink-primary'"
                        class="cursor-pointer rounded-md px-2.5 py-1 font-semibold tabular-nums transition-colors"
                    >
                        Anggota ({{ $memberActiveCount }})
                    </button>
                </div>
            @endif
        </div>

        <!-- Teams Grid or Empty State -->
        @if ($displayTeams->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8">
                <x-empty-state
                    :title="$tab === 'completed' ? 'Belum ada riwayat tim selesai' : 'Kamu belum tergabung di tim aktif mana pun'"
                    :description="$tab === 'completed'
                        ? 'Tim yang telah menyelesaikan kompetisi setelah lomba ditutup akan tampil sebagai arsip riwayat di sini.'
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
                        <x-button :href="route('competitions.index')" variant="secondary" size="md">
                            Cari Lomba Aktif
                        </x-button>
                    @else
                        <x-button :href="route('teams.my', ['tab' => 'active'])" variant="secondary" size="md">
                            Lihat Tim Aktif
                        </x-button>
                    @endif
                </x-empty-state>
            </div>
        @else
            <!-- Filtered Empty State (Client Role Filter) -->
            @if ($tab === 'active')
                <div
                    x-show="visibleCount() === 0"
                    x-cloak
                    class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center"
                >
                    <p class="text-sm font-bold text-ink-primary">Tidak ada tim pada filter peran ini</p>
                    <p class="mt-1 text-xs text-ink-secondary">Ubah filter peran di atas untuk melihat seluruh tim aktifmu.</p>
                    <div class="mt-4">
                        <x-button type="button" variant="secondary" size="sm" @click="roleFilter = 'all'">
                            Tampilkan Semua Tim
                        </x-button>
                    </div>
                </div>
            @endif

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3" x-show="visibleCount() > 0">
                @foreach ($displayTeams as $team)
                    @php
                        $isLeader = $team->leader_id === $currentUserId;
                        $activeCount = (int) ($team->active_members_count ?? 1);
                        $maxMembers = max(1, (int) $team->max_members);
                        $capacityPercent = min(100, (int) round(($activeCount / $maxMembers) * 100));

                        $statusMeta = match ($team->status) {
                            TeamStatus::OPEN => ['label' => 'Terbuka', 'variant' => 'success'],
                            TeamStatus::FULL => ['label' => 'Penuh', 'variant' => 'warning'],
                            TeamStatus::CLOSED => ['label' => 'Tertutup', 'variant' => 'neutral'],
                            TeamStatus::COMPLETED => ['label' => 'Selesai', 'variant' => 'neutral'],
                        };

                        $competitionOpen = $team->competition?->status === CompetitionStatus::OPEN;
                        $isUrgent = $competitionOpen && $team->competition?->registration_end
                            ? DateTimeHelper::isDeadlineUrgent($team->competition->registration_end)
                            : false;
                    @endphp

                    <article
                        @if ($tab === 'active') x-show="matchesRole({{ $isLeader ? 'true' : 'false' }})" @endif
                        class="flex min-w-0 flex-col justify-between rounded-2xl border border-border-subtle bg-white p-5 shadow-xs transition duration-150 hover:border-brand-primary/45 hover:shadow-sm"
                    >
                        <div class="min-w-0">
                            <!-- Top Metadata Row -->
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="rounded-md px-2 py-0.5 text-[11px] font-semibold {{ $isLeader ? 'bg-emerald-50 text-brand-dark' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $isLeader ? 'Ketua Tim' : 'Anggota' }}
                                    </span>
                                    <x-badge :variant="$statusMeta['variant']" dot="true">
                                        {{ $statusMeta['label'] }}
                                    </x-badge>
                                </div>

                                @if ($team->advisor)
                                    <span
                                        class="inline-flex items-center gap-1 text-[11px] font-semibold text-brand-dark"
                                        title="Dosen Pembimbing: {{ $team->advisor->name }}"
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full bg-brand-primary" aria-hidden="true"></span>
                                        Ber-Dosen
                                    </span>
                                @endif
                            </div>

                            <!-- Team & Competition Title -->
                            <h2 class="mt-3 truncate text-base font-bold text-ink-primary">
                                <a href="{{ route('teams.show', $team) }}" class="transition-colors hover:text-brand-dark hover:underline">
                                    {{ $team->name }}
                                </a>
                            </h2>
                            <p class="mt-0.5 truncate text-xs text-ink-secondary">
                                {{ $team->competition?->name }}@if ($team->competition?->organizer) &middot; {{ $team->competition->organizer }}@endif
                            </p>

                            <!-- Inline Borderless Capacity Bar -->
                            <div class="mt-4 space-y-1.5">
                                <div class="flex items-center justify-between gap-2 text-xs">
                                    <span class="font-semibold tabular-nums text-ink-primary">
                                        {{ $activeCount }}/{{ $maxMembers }} Anggota
                                    </span>
                                    @if ($team->status === TeamStatus::COMPLETED || ! $competitionOpen)
                                        <span class="text-[11px] text-ink-secondary">Kompetisi selesai</span>
                                    @elseif ($team->competition?->registration_end)
                                        <span class="text-[11px] tabular-nums {{ $isUrgent ? 'font-semibold text-amber-700' : 'text-ink-secondary' }}">
                                            Batas {{ DateTimeHelper::formatDateWib($team->competition->registration_end) }}
                                        </span>
                                    @endif
                                </div>
                                <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                                    <div
                                        class="h-full rounded-full transition-all {{ $activeCount >= $maxMembers ? 'bg-amber-500' : 'bg-brand-primary' }}"
                                        style="width: {{ $capacityPercent }}%"
                                    ></div>
                                </div>
                            </div>

                            <!-- Restrained Positions Row -->
                            @if ($team->requirements->isNotEmpty())
                                <div class="mt-3.5 flex flex-wrap gap-1.5">
                                    @foreach ($team->requirements->take(3) as $requirement)
                                        <span class="rounded-md bg-surface-canvas px-2 py-0.5 text-[11px] font-medium text-slate-600 ring-1 ring-inset ring-slate-200/80">
                                            {{ $requirement->role_name }} ({{ $requirement->quota }})
                                        </span>
                                    @endforeach
                                    @if ($team->requirements->count() > 3)
                                        <span class="rounded-md bg-surface-canvas px-2 py-0.5 text-[11px] font-medium text-ink-secondary">
                                            +{{ $team->requirements->count() - 3 }} lainnya
                                        </span>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <!-- Clean Action Footer -->
                        <div class="mt-5 flex items-center gap-2 border-t border-border-subtle pt-3.5">
                            <x-button
                                :href="route('teams.show', $team)"
                                :variant="$isLeader ? 'primary' : 'secondary'"
                                size="sm"
                                class="flex-1 justify-center rounded-xl"
                            >
                                {{ $isLeader ? 'Kelola Tim' : 'Buka Tim' }}
                            </x-button>

                            @if ($team->conversation && Route::has('chat.show'))
                                <a
                                    href="{{ route('chat.show', $team->conversation) }}"
                                    class="inline-flex h-8 items-center gap-1.5 rounded-xl border border-border-subtle bg-white px-2.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50 hover:text-ink-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                                    title="Buka Chat Tim"
                                >
                                    <x-nav-icon name="chat" class="h-3.5 w-3.5 text-brand-primary" />
                                    <span>Chat</span>
                                </a>
                            @endif

                            @if ($isLeader && $team->status !== TeamStatus::COMPLETED)
                                <a
                                    href="{{ route('teams.show', ['team' => $team, 'tab' => 'settings']) }}"
                                    class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl border border-border-subtle bg-white text-ink-secondary transition-colors hover:bg-slate-50 hover:text-ink-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                                    title="Pengaturan & Posisi Tim"
                                    aria-label="Pengaturan & Posisi Tim"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                </a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@endsection
