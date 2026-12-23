@extends('layouts.app')

@section('title', $team->name.' — TeamMatch')
@section('breadcrumb', 'Tim Saya / '.$team->name)

@section('content')
    @php
        use App\Enums\AdvisingStatus;
        use App\Enums\CompetitionStatus;
        use App\Enums\RequestStatus;
        use App\Enums\TeamStatus;
        use App\Support\DateTimeHelper;
        use Illuminate\Support\Facades\Route;

        $authUser = auth()->user();
        $activeCount = $team->activeMembers->count();
        $maxMembers = (int) $team->max_members;
        $minMembers = (int) $team->min_members;
        $remainingSlots = max(0, $maxMembers - $activeCount);
        $maxNonLeaderSlots = max(0, $maxMembers - 1);
        $totalRequirementQuota = (int) $team->requirements->sum('quota');
        $remainingQuotaForNewReq = max(0, $maxNonLeaderSlots - $totalRequirementQuota);
        $capacityPercent = $maxMembers > 0 ? min(100, (int) round(($activeCount / $maxMembers) * 100)) : 0;

        $competitionOpen = $team->competition->status === CompetitionStatus::OPEN;
        $isCompleted = $team->status === TeamStatus::COMPLETED;
        $canEditTeam = $isLeader && $competitionOpen && ! $isCompleted;
        $canCompleteTeam = $isLeader && ! $competitionOpen && ! $isCompleted;
        $canDisbandTeam = $isLeader && $activeCount === 1 && ! $isCompleted;
        $canSelfLeave = ! $isLeader && $competitionOpen && ! $isCompleted;

        $deadlineWib = DateTimeHelper::formatDateTimeWib($team->competition->registration_end);
        $isUrgent = $competitionOpen && DateTimeHelper::isDeadlineUrgent($team->competition->registration_end);

        $statusMeta = match ($team->status) {
            TeamStatus::OPEN => ['label' => 'Terbuka (OPEN)', 'variant' => 'success'],
            TeamStatus::FULL => ['label' => 'Penuh (FULL)', 'variant' => 'warning'],
            TeamStatus::CLOSED => ['label' => 'Tertutup (CLOSED)', 'variant' => 'neutral'],
            TeamStatus::COMPLETED => ['label' => 'Selesai (COMPLETED)', 'variant' => 'neutral'],
        };

        $pendingIncomingJoinRequestsCount = isset($incomingJoinRequests)
            ? $incomingJoinRequests->where('status', RequestStatus::PENDING)->count()
            : 0;
        $pendingSentInvitationsCount = isset($sentInvitations)
            ? $sentInvitations->where('status', RequestStatus::PENDING)->count()
            : 0;
        $pendingRecruitmentTotal = $pendingIncomingJoinRequestsCount + $pendingSentInvitationsCount;

        $tabs = $isLeader
            ? [
                ['key' => 'overview', 'label' => 'Ringkasan & Anggota', 'count' => $activeCount],
                ['key' => 'settings', 'label' => 'Posisi & Pengaturan', 'count' => $team->requirements->count()],
                ['key' => 'candidates', 'label' => 'Cari Kandidat', 'count' => null],
                ['key' => 'recruitment', 'label' => 'Lamaran & Undangan', 'count' => $pendingRecruitmentTotal > 0 ? $pendingRecruitmentTotal : null],
                ['key' => 'advisor', 'label' => 'Dosen Pembimbing', 'count' => null],
            ]
            : [
                ['key' => 'overview', 'label' => 'Ringkasan & Anggota', 'count' => $activeCount],
            ];

        $hasChatRoute = $team->conversation && Route::has('chat.show');
        $skillsGrouped = $allSkills->groupBy(static fn ($s): string => $s->category ?: 'Lainnya');
        $rolePresets = ['Frontend Developer', 'Backend Developer', 'UI/UX Designer', 'Data / AI Engineer', 'Mobile Developer'];

        $selectedTeamInterestIds = is_array(old('interest_ids'))
            ? array_map('intval', old('interest_ids'))
            : $team->interests->pluck('id')->map(static fn ($id): int => (int) $id)->all();

        $initialTeamAvailabilities = is_array(old('availabilities'))
            ? array_values(old('availabilities'))
            : $team->availabilities->map(static fn ($slot): array => [
                'day' => $slot->day->value,
                'start_time' => substr((string) $slot->start_time, 0, 5),
                'end_time' => substr((string) $slot->end_time, 0, 5),
            ])->values()->all();
    @endphp

    <div class="space-y-6">
        <!-- Back Link & Quick Status -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <a
                href="{{ route('teams.my', ['tab' => $isCompleted ? 'completed' : 'active']) }}"
                class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-secondary transition hover:text-brand-dark"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                </svg>
                <span>Kembali ke Tim Saya</span>
            </a>

            <span class="text-xs font-medium text-ink-secondary">
                Peran kamu:
                <strong class="text-ink-primary">{{ $isLeader ? 'Ketua Tim' : 'Anggota Tim' }}</strong>
            </span>
        </div>

        <!-- Team Header Card -->
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-badge :variant="$statusMeta['variant']">{{ $statusMeta['label'] }}</x-badge>
                        @if ($isLeader)
                            <x-badge variant="info">Ketua Tim</x-badge>
                        @else
                            <x-badge variant="neutral">Anggota Aktif</x-badge>
                        @endif
                        <x-badge :variant="$competitionOpen ? 'success' : 'neutral'">
                            Lomba {{ $team->competition->status->value }}
                        </x-badge>
                    </div>

                    <h1 class="mt-3 text-xl font-extrabold tracking-tight text-ink-primary lg:text-2xl">
                        {{ $team->name }}
                    </h1>

                    <p class="mt-1 text-sm text-ink-secondary">
                        Kompetisi:
                        <a href="{{ route('competitions.show', $team->competition) }}" class="font-semibold text-brand-dark underline-offset-2 hover:underline">
                            {{ $team->competition->name }}
                        </a>
                        &middot; {{ $team->competition->organizer }}
                    </p>

                    <div class="mt-4 flex flex-wrap items-center gap-2.5 text-xs">
                        <div class="inline-flex items-center gap-1.5 rounded-xl border border-border-subtle bg-surface-canvas px-3 py-2 font-semibold tabular-nums text-ink-primary">
                            <svg class="h-4 w-4 text-brand-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                            </svg>
                            <span>{{ $activeCount }}/{{ $maxMembers }} Anggota</span>
                            <span class="text-ink-secondary">(Min. {{ $minMembers }})</span>
                        </div>

                        <div class="inline-flex items-center gap-1.5 rounded-xl border {{ $isUrgent ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-border-subtle bg-surface-canvas text-ink-primary' }} px-3 py-2 font-medium tabular-nums">
                            <span>Batas Lomba: {{ $deadlineWib }}</span>
                        </div>

                        @if ($team->advisor)
                            <div class="inline-flex items-center gap-1.5 rounded-xl border border-brand-light bg-brand-mint/50 px-3 py-2 font-semibold text-brand-dark">
                                <span>Pembimbing: {{ $team->advisor->name }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Top Quick Actions -->
                <div class="flex shrink-0 flex-wrap items-center gap-2.5 lg:flex-col lg:items-stretch lg:w-56">
                    @if ($hasChatRoute)
                        <x-button :href="route('chat.show', $team->conversation)" variant="primary" size="md" class="w-full">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 0 1-.825-.242m9.345-8.334a2.126 2.126 0 0 0-.476-.095 48.64 48.64 0 0 0-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0 0 11.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155" />
                            </svg>
                            <span>Buka Chat Tim</span>
                        </x-button>
                    @else
                        <x-button type="button" variant="outline" size="md" class="w-full" disabled title="Ruang chat real-time aktif pada Fase 9">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 0 1-.825-.242m9.345-8.334a2.126 2.126 0 0 0-.476-.095 48.64 48.64 0 0 0-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0 0 11.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155" />
                            </svg>
                            <span>Chat Tim (Fase 9)</span>
                        </x-button>
                    @endif

                    @if (! $isLeader && ! $isCompleted)
                        @if ($canSelfLeave)
                            <x-button
                                type="button"
                                variant="danger"
                                size="sm"
                                class="w-full"
                                @click="$dispatch('open-modal', 'leave-team-modal')"
                            >
                                Keluar dari Tim
                            </x-button>
                        @else
                            <x-button
                                type="button"
                                variant="secondary"
                                size="sm"
                                class="w-full"
                                disabled
                                title="Kompetisi sudah ditutup (CLOSED); hubungi Ketua Tim untuk pelepasan anggota."
                            >
                                Keluar Terkunci (Lomba CLOSED)
                            </x-button>
                        @endif
                    @endif
                </div>
            </div>

            <!-- Adaptive Tab Navigation (5 Tabs Ketua / 1 Tab Anggota) -->
            <nav class="mt-6 flex gap-1.5 overflow-x-auto border-t border-border-subtle pt-4" aria-label="Navigasi Tab Tim">
                @foreach ($tabs as $tabItem)
                    @php $isCurrentTab = $activeTab === $tabItem['key']; @endphp
                    <a
                        href="{{ route('teams.show', ['team' => $team, 'tab' => $tabItem['key']]) }}"
                        class="inline-flex shrink-0 items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary {{ $isCurrentTab ? 'bg-brand-primary text-white shadow-xs' : 'text-ink-secondary hover:bg-surface-canvas hover:text-ink-primary' }}"
                    >
                        <span>{{ $tabItem['label'] }}</span>
                        @if ($tabItem['count'] !== null)
                            <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold tabular-nums {{ $isCurrentTab ? 'bg-white/20 text-white' : 'bg-surface-canvas text-ink-secondary' }}">
                                {{ $tabItem['count'] }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </nav>
        </section>

        @if ($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-xs text-red-700" role="alert">
                <p class="font-bold">Terdapat kesalahan pada data yang dikirim:</p>
                <ul class="mt-1.5 list-disc space-y-0.5 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- ============================================================= -->
        <!-- TAB 1: RINGKASAN & ANGGOTA (Ketua & Anggota Biasa)            -->
        <!-- ============================================================= -->
        @if ($activeTab === 'overview')
            <div class="grid gap-6 lg:grid-cols-12">
                <div class="space-y-6 lg:col-span-8">
                    <!-- Deskripsi & Minat Tim -->
                    <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                        <h2 class="text-base font-bold text-ink-primary">Deskripsi & Arah Proyek</h2>
                        <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-ink-primary">
                            {{ $team->description }}
                        </p>

                        @if ($team->interests->isNotEmpty())
                            <div class="mt-5 border-t border-border-subtle pt-4">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-ink-secondary">Bidang Minat Tim</h3>
                                <div class="mt-2.5 flex flex-wrap gap-1.5">
                                    @foreach ($team->interests as $interest)
                                        <span class="rounded-lg bg-brand-mint/75 px-2.5 py-1 text-xs font-semibold text-brand-dark">
                                            {{ $interest->name }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </section>

                    <!-- Daftar Anggota Aktif -->
                    <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 class="text-base font-bold text-ink-primary">Anggota Tim Aktif</h2>
                                <p class="mt-0.5 text-xs text-ink-secondary">
                                    {{ $activeCount }} dari {{ $maxMembers }} kursi terisi (minimal {{ $minMembers }} anggota).
                                </p>
                            </div>
                            <span class="text-xs font-semibold tabular-nums text-brand-dark">
                                {{ $remainingSlots > 0 ? "Tersisa {$remainingSlots} slot" : 'Kuota penuh' }}
                            </span>
                        </div>

                        <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-slate-100 ring-1 ring-border-subtle">
                            <div
                                class="h-full rounded-full {{ $remainingSlots > 0 ? 'bg-brand-primary' : 'bg-amber-500' }}"
                                style="width: {{ $capacityPercent }}%"
                            ></div>
                        </div>

                        <div class="mt-5 space-y-3">
                            @foreach ($team->activeMembers as $member)
                                @php
                                    $memberUser = $member->user;
                                    $memberIsLeader = $memberUser && $memberUser->id === $team->leader_id;
                                    $memberIsSelf = $memberUser && $memberUser->id === $authUser?->id;
                                    $memberProfile = $memberUser?->studentProfile;
                                    $memberAvatarUrl = ($memberProfile?->photo && Route::has('avatars.show'))
                                        ? route('avatars.show', $memberUser)
                                        : null;
                                    $memberInitials = collect(explode(' ', trim((string) ($memberUser?->name ?? 'M'))))
                                        ->filter()
                                        ->take(2)
                                        ->map(fn (string $part): string => strtoupper(mb_substr($part, 0, 1)))
                                        ->implode('');
                                    $displayRole = $member->requirement?->role_name ?? $member->role_name;
                                @endphp

                                <div class="flex flex-col gap-3 rounded-xl border border-border-subtle bg-surface-canvas/70 p-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="flex min-w-0 items-center gap-3.5">
                                        <div class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-brand-light bg-brand-mint text-xs font-bold text-brand-dark">
                                            @if ($memberAvatarUrl)
                                                <img src="{{ $memberAvatarUrl }}" alt="Foto {{ $memberUser->name }}" class="h-full w-full object-cover">
                                            @else
                                                <span>{{ $memberInitials }}</span>
                                            @endif
                                        </div>

                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <p class="truncate text-sm font-bold text-ink-primary">
                                                    {{ $memberUser?->name }}
                                                    @if ($memberIsSelf)
                                                        <span class="text-xs font-medium text-ink-secondary">(Kamu)</span>
                                                    @endif
                                                </p>
                                                @if ($memberIsLeader)
                                                    <x-badge variant="info">Ketua Tim</x-badge>
                                                @endif
                                            </div>
                                            <p class="mt-0.5 text-xs font-semibold text-brand-dark">
                                                {{ $displayRole }}
                                            </p>
                                            @if ($memberProfile?->prodi)
                                                <p class="mt-0.5 text-[11px] text-ink-secondary">
                                                    {{ $memberProfile->prodi }}
                                                    @if ($memberProfile->semester)
                                                        &middot; Semester {{ $memberProfile->semester }}
                                                    @endif
                                                </p>
                                            @endif
                                        </div>
                                    </div>

                                    @if ($isLeader && ! $memberIsLeader && ! $isCompleted && $memberUser)
                                        <div class="flex shrink-0 flex-wrap items-center gap-2">
                                            <x-button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                @click="$dispatch('open-modal', 'transfer-leader-{{ $memberUser->id }}')"
                                            >
                                                Alihkan Ketua
                                            </x-button>

                                            <x-button
                                                type="button"
                                                variant="danger"
                                                size="sm"
                                                @click="$dispatch('open-modal', 'remove-member-{{ $memberUser->id }}')"
                                            >
                                                Keluarkan
                                            </x-button>
                                        </div>

                                        <x-confirm-modal
                                            :name="'transfer-leader-'.$memberUser->id"
                                            title="Alihkan Jabatan Ketua Tim?"
                                            :message="'Jabatan ketua pada '.$team->name.' akan diserahkan kepada '.$memberUser->name.'. Posisi anggota tetap terjaga dan kamu akan menjadi anggota biasa.'"
                                            variant="primary"
                                        >
                                            <form method="POST" action="{{ route('teams.transfer-leader', $team) }}">
                                                @csrf
                                                <input type="hidden" name="new_leader_id" value="{{ $memberUser->id }}">
                                                <x-button type="submit" variant="primary" size="sm">
                                                    Ya, Alihkan Jabatan
                                                </x-button>
                                            </form>
                                        </x-confirm-modal>

                                        <x-confirm-modal
                                            :name="'remove-member-'.$memberUser->id"
                                            title="Keluarkan Anggota Ini?"
                                            :message="$memberUser->name.' akan dikeluarkan dari tim dan kehilangan akses ke ruang chat tim. Jika tim berstatus FULL, status tetap FULL hingga kamu membukanya kembali.'"
                                            variant="danger"
                                        >
                                            <form method="POST" action="{{ route('teams.members.remove', [$team, $memberUser]) }}">
                                                @csrf
                                                @method('DELETE')
                                                <x-button type="submit" variant="danger" size="sm">
                                                    Ya, Keluarkan Anggota
                                                </x-button>
                                            </form>
                                        </x-confirm-modal>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </section>

                    <!-- Ringkasan Posisi Kebutuhan -->
                    <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 class="text-base font-bold text-ink-primary">Posisi & Keahlian Dibutuhkan</h2>
                                <p class="mt-0.5 text-xs text-ink-secondary">
                                    Alokasi {{ $totalRequirementQuota }} dari {{ $maxNonLeaderSlots }} slot anggota non-ketua.
                                </p>
                            </div>
                            @if ($canEditTeam)
                                <x-button :href="route('teams.show', ['team' => $team, 'tab' => 'settings'])" variant="outline" size="sm">
                                    Kelola Posisi
                                </x-button>
                            @endif
                        </div>

                        @if ($team->requirements->isEmpty())
                            <p class="mt-4 rounded-xl border border-dashed border-border-subtle bg-surface-canvas px-4 py-4 text-center text-xs text-ink-secondary">
                                Belum ada posisi spesifik. Tim terbuka untuk pelamar <strong>Anggota Umum</strong>.
                            </p>
                        @else
                            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                                @foreach ($team->requirements as $req)
                                    @php
                                        $filled = (int) ($req->active_members_count ?? 0);
                                        $remaining = max(0, $req->quota - $filled);
                                    @endphp
                                    <div class="rounded-xl border border-border-subtle bg-surface-canvas/70 p-4">
                                        <div class="flex items-start justify-between gap-2">
                                            <h3 class="text-sm font-bold text-ink-primary">{{ $req->role_name }}</h3>
                                            <x-badge :variant="$remaining > 0 ? 'success' : 'neutral'" class="tabular-nums">
                                                {{ $filled }}/{{ $req->quota }}
                                            </x-badge>
                                        </div>
                                        @if ($req->description)
                                            <p class="mt-1 text-xs text-ink-secondary">{{ $req->description }}</p>
                                        @endif
                                        @if ($req->skills->isNotEmpty())
                                            <div class="mt-2.5 flex flex-wrap gap-1">
                                                @foreach ($req->skills as $skill)
                                                    <span class="rounded-md border border-border-subtle bg-white px-2 py-0.5 text-[11px] text-ink-secondary">
                                                        {{ $skill->name }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </section>
                </div>

                <!-- Right Sidebar Column -->
                <div class="space-y-6 lg:col-span-4">
                    <!-- Jadwal Diskusi -->
                    <section class="rounded-2xl border border-border-subtle bg-white p-5 shadow-xs">
                        <h2 class="text-sm font-bold text-ink-primary">Jadwal Diskusi Tim (WIB)</h2>
                        @if ($team->availabilities->isEmpty())
                            <p class="mt-3 rounded-xl border border-dashed border-border-subtle bg-surface-canvas px-3.5 py-3 text-xs text-ink-secondary">
                                Jadwal belum ditentukan.
                            </p>
                        @else
                            <ul class="mt-3 space-y-2">
                                @foreach ($team->availabilities as $slot)
                                    <li class="flex items-center justify-between rounded-xl border border-border-subtle bg-surface-canvas px-3.5 py-2 text-xs">
                                        <span class="font-semibold text-ink-primary">{{ $slot->day->label() }}</span>
                                        <span class="font-medium tabular-nums text-brand-dark">
                                            {{ substr((string) $slot->start_time, 0, 5) }} – {{ substr((string) $slot->end_time, 0, 5) }} WIB
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>

                    <!-- Dosen Pembimbing -->
                    <section class="rounded-2xl border border-border-subtle bg-white p-5 shadow-xs">
                        <h2 class="text-sm font-bold text-ink-primary">Dosen Pembimbing</h2>
                        @if ($team->advisor)
                            <div class="mt-3 rounded-xl border border-brand-light bg-brand-mint/45 p-3.5">
                                <p class="text-sm font-bold text-brand-dark">{{ $team->advisor->name }}</p>
                                @if ($team->advisor->lecturerProfile?->prodi)
                                    <p class="mt-0.5 text-xs text-ink-secondary">
                                        Prodi {{ $team->advisor->lecturerProfile->prodi }}
                                    </p>
                                @endif
                            </div>
                        @else
                            <p class="mt-3 rounded-xl border border-dashed border-border-subtle bg-surface-canvas px-3.5 py-3 text-xs text-ink-secondary">
                                Belum memiliki Dosen Pembimbing aktif.
                            </p>
                        @endif
                    </section>

                    <!-- Siklus Hidup Tim (Khusus Ketua Tim) -->
                    @if ($isLeader && ! $isCompleted)
                        <section class="rounded-2xl border border-border-subtle bg-white p-5 shadow-xs space-y-4">
                            <div>
                                <h2 class="text-sm font-bold text-ink-primary">Siklus Hidup Tim</h2>
                                <p class="mt-0.5 text-xs text-ink-secondary">
                                    Tindakan finalisasi atau pembubaran tim yang dikelola Ketua Tim.
                                </p>
                            </div>

                            <!-- Tandai Selesai (DEC-02) -->
                            <div class="rounded-xl border border-border-subtle bg-surface-canvas p-3.5">
                                <p class="text-xs font-bold text-ink-primary">Tandai Tim Selesai (COMPLETED)</p>
                                <p class="mt-1 text-[11px] leading-relaxed text-ink-secondary">
                                    @if ($canCompleteTeam)
                                        Kompetisi telah ditutup. Kamu dapat mengarsipkan tim ini ke riwayat selesai.
                                    @else
                                        Hanya tersedia setelah pendaftaran kompetisi ditutup (CLOSED).
                                    @endif
                                </p>
                                <div class="mt-3">
                                    <x-button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        class="w-full"
                                        :disabled="! $canCompleteTeam"
                                        @click="$dispatch('open-modal', 'complete-team-modal')"
                                    >
                                        Tandai Tim Selesai
                                    </x-button>
                                </div>
                            </div>

                            <!-- Bubarkan Tim (BR-15) -->
                            <div class="rounded-xl border border-red-200/80 bg-red-50/40 p-3.5">
                                <p class="text-xs font-bold text-red-700">Bubarkan Tim</p>
                                <p class="mt-1 text-[11px] leading-relaxed text-ink-secondary">
                                    @if ($canDisbandTeam)
                                        Kamu adalah satu-satunya anggota aktif. Membubarkan tim akan menghapus tim dan membatalkan semua permintaan tertunda.
                                    @else
                                        Tim hanya dapat dibubarkan jika ketua sendirian. Alihkan ketua atau keluarkan anggota lain terlebih dahulu.
                                    @endif
                                </p>
                                <div class="mt-3">
                                    <x-button
                                        type="button"
                                        variant="danger"
                                        size="sm"
                                        class="w-full"
                                        :disabled="! $canDisbandTeam"
                                        @click="$dispatch('open-modal', 'disband-team-modal')"
                                    >
                                        Bubarkan Tim
                                    </x-button>
                                </div>
                            </div>
                        </section>
                    @endif
                </div>
            </div>
        @endif

        <!-- ============================================================= -->
        <!-- TAB 2: POSISI & PENGATURAN (Khusus Ketua Tim)                 -->
        <!-- ============================================================= -->
        @if ($isLeader && $activeTab === 'settings')
            <div class="space-y-6">
                @if (! $canEditTeam)
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-xs text-amber-800">
                        <p class="font-bold">Mode Hanya Baca</p>
                        <p class="mt-1">
                            @if ($isCompleted)
                                Tim ini telah berstatus <strong>COMPLETED</strong> sehingga posisi dan pengaturannya dikunci sebagai arsip riwayat.
                            @else
                                Pendaftaran kompetisi telah ditutup (<strong>CLOSED</strong>) sehingga pengaturan rekrutmen dan posisi tim tidak lagi dapat diubah.
                            @endif
                        </p>
                    </div>
                @endif

                <!-- A. Saklar Status Rekrutmen (BR-10) -->
                <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-base font-bold text-ink-primary">Status Rekrutmen Tim</h2>
                                <x-badge :variant="$statusMeta['variant']">{{ $statusMeta['label'] }}</x-badge>
                            </div>
                            <p class="mt-1 text-xs leading-relaxed text-ink-secondary">
                                @if ($team->status === TeamStatus::OPEN)
                                    Tim sedang terbuka di katalog lomba dan dapat menerima permintaan gabung baru.
                                @elseif ($team->status === TeamStatus::FULL)
                                    @if ($remainingSlots > 0)
                                        Kuota sebelumnya penuh. Karena kini tersedia {{ $remainingSlots }} slot kosong, kamu dapat membuka kembali rekrutmen secara manual.
                                    @else
                                        Seluruh kuota anggota ({{ $activeCount }}/{{ $maxMembers }}) telah terisi penuh. Naikkan batas maksimal anggota untuk membuka rekrutmen lagi.
                                    @endif
                                @elseif ($team->status === TeamStatus::CLOSED)
                                    Rekrutmen sedang ditutup sementara. Tim tidak tampil pada daftar pencarian default.
                                @else
                                    Tim telah selesai dan dikunci.
                                @endif
                            </p>
                        </div>

                        @if ($canEditTeam)
                            <div class="flex shrink-0 items-center gap-2">
                                @if ($team->status !== TeamStatus::OPEN)
                                    <form method="POST" action="{{ route('teams.status.update', $team) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="{{ TeamStatus::OPEN->value }}">
                                        <x-button
                                            type="submit"
                                            variant="primary"
                                            size="sm"
                                            :disabled="$remainingSlots === 0"
                                        >
                                            Buka Rekrutmen (OPEN)
                                        </x-button>
                                    </form>
                                @endif

                                @if ($team->status !== TeamStatus::CLOSED)
                                    <form method="POST" action="{{ route('teams.status.update', $team) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="{{ TeamStatus::CLOSED->value }}">
                                        <x-button type="submit" variant="secondary" size="sm">
                                            Tutup Sementara (CLOSED)
                                        </x-button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>
                </section>

                <!-- B. Manajemen Posisi Kebutuhan (CRUD TeamRequirementController) -->
                <section
                    x-data="{
                        showCreateForm: false,
                        newRoleName: '',
                        newQuota: 1,
                        newDescription: '',
                        newSkillIds: [],
                        toggleNewSkill(id) {
                            const idx = this.newSkillIds.indexOf(id);
                            if (idx >= 0) this.newSkillIds.splice(idx, 1);
                            else this.newSkillIds.push(id);
                        }
                    }"
                    class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs"
                >
                    <div class="flex flex-col gap-3 border-b border-border-subtle pb-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="text-base font-bold text-ink-primary">Posisi & Keahlian Dibutuhkan</h2>
                            <p class="mt-0.5 text-xs text-ink-secondary">
                                Total kuota teralokasi: <strong class="tabular-nums text-ink-primary">{{ $totalRequirementQuota }} / {{ $maxNonLeaderSlots }}</strong> slot non-ketua (tersisa <strong class="tabular-nums text-brand-dark">{{ $remainingQuotaForNewReq }}</strong> slot).
                            </p>
                        </div>

                        @if ($canEditTeam)
                            <x-button
                                type="button"
                                variant="primary"
                                size="sm"
                                :disabled="$remainingQuotaForNewReq === 0"
                                @click="showCreateForm = !showCreateForm"
                            >
                                <span x-text="showCreateForm ? 'Tutup Form Tambah' : '+ Tambah Posisi'"></span>
                            </x-button>
                        @endif
                    </div>

                    <!-- Form Tambah Posisi Baru -->
                    @if ($canEditTeam && $remainingQuotaForNewReq > 0)
                        <div x-show="showCreateForm" x-cloak class="mt-4 rounded-2xl border border-brand-light bg-brand-mint/25 p-5">
                            <h3 class="text-sm font-bold text-brand-dark">Tambah Posisi Baru</h3>

                            <div class="mt-2.5 flex flex-wrap gap-1.5">
                                @foreach ($rolePresets as $preset)
                                    <button
                                        type="button"
                                        @click="newRoleName = @js($preset)"
                                        class="rounded-lg border border-border-subtle bg-white px-2.5 py-1 text-[11px] font-semibold text-ink-primary transition hover:border-brand-primary hover:text-brand-dark"
                                    >
                                        {{ $preset }}
                                    </button>
                                @endforeach
                            </div>

                            <form method="POST" action="{{ route('teams.requirements.store', $team) }}" class="mt-4 space-y-4">
                                @csrf
                                <div class="grid gap-4 sm:grid-cols-12">
                                    <div class="sm:col-span-8">
                                        <label for="new_role_name" class="block text-xs font-semibold text-ink-primary">Nama Posisi <span class="text-red-600">*</span></label>
                                        <input
                                            id="new_role_name"
                                            name="role_name"
                                            type="text"
                                            x-model="newRoleName"
                                            required
                                            maxlength="100"
                                            placeholder="Contoh: Backend Developer"
                                            class="mt-1 block w-full rounded-xl border border-border-subtle bg-white px-3 py-2 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                        >
                                    </div>
                                    <div class="sm:col-span-4">
                                        <label for="new_quota" class="block text-xs font-semibold text-ink-primary">Kuota (Maks. {{ $remainingQuotaForNewReq }}) <span class="text-red-600">*</span></label>
                                        <input
                                            id="new_quota"
                                            name="quota"
                                            type="number"
                                            min="1"
                                            max="{{ $remainingQuotaForNewReq }}"
                                            x-model.number="newQuota"
                                            required
                                            class="mt-1 block w-full rounded-xl border border-border-subtle bg-white px-3 py-2 text-sm tabular-nums text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                        >
                                    </div>
                                    <div class="sm:col-span-12">
                                        <label for="new_req_desc" class="block text-xs font-semibold text-ink-primary">Deskripsi Tugas (Opsional)</label>
                                        <input
                                            id="new_req_desc"
                                            name="description"
                                            type="text"
                                            x-model="newDescription"
                                            maxlength="500"
                                            placeholder="Ringkasan tanggung jawab posisi ini"
                                            class="mt-1 block w-full rounded-xl border border-border-subtle bg-white px-3 py-2 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                        >
                                    </div>
                                    <div class="sm:col-span-12">
                                        <span class="block text-xs font-semibold text-ink-primary">Keahlian Dibutuhkan</span>
                                        <div class="mt-1.5 max-h-40 space-y-2 overflow-y-auto rounded-xl border border-border-subtle bg-white p-3">
                                            @foreach ($skillsGrouped as $category => $categorySkills)
                                                <div>
                                                    <p class="text-[10px] font-bold uppercase tracking-wider text-ink-secondary">{{ $category }}</p>
                                                    <div class="mt-1 flex flex-wrap gap-1.5">
                                                        @foreach ($categorySkills as $skill)
                                                            <button
                                                                type="button"
                                                                @click="toggleNewSkill({{ $skill->id }})"
                                                                class="rounded-lg border px-2 py-0.5 text-xs transition"
                                                                :class="newSkillIds.includes({{ $skill->id }}) ? 'border-brand-primary bg-brand-mint font-semibold text-brand-dark' : 'border-border-subtle bg-surface-canvas text-ink-secondary hover:text-ink-primary'"
                                                            >
                                                                {{ $skill->name }}
                                                            </button>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                        <template x-for="sid in newSkillIds" :key="'new-sid-' + sid">
                                            <input type="hidden" name="skill_ids[]" :value="sid">
                                        </template>
                                    </div>
                                </div>

                                <div class="flex justify-end gap-2">
                                    <x-button type="button" variant="secondary" size="sm" @click="showCreateForm = false">Batal</x-button>
                                    <x-button type="submit" variant="primary" size="sm">Simpan Posisi</x-button>
                                </div>
                            </form>
                        </div>
                    @endif

                    <!-- Daftar Posisi Saat Ini -->
                    <div class="mt-4 space-y-3">
                        @if ($team->requirements->isEmpty())
                            <p class="rounded-xl border border-dashed border-border-subtle bg-surface-canvas px-4 py-6 text-center text-xs text-ink-secondary">
                                Belum ada posisi spesifik yang ditambahkan.
                            </p>
                        @else
                            @foreach ($team->requirements as $req)
                                @php
                                    $filledCount = (int) ($req->active_members_count ?? 0);
                                    $reqSkillIds = $req->skills->pluck('id')->map(static fn ($id): int => (int) $id)->all();
                                    $maxQuotaForThis = max($req->quota, $req->quota + $remainingQuotaForNewReq);
                                @endphp
                                <div
                                    x-data="{
                                        editing: false,
                                        skillIds: @js($reqSkillIds),
                                        toggleSkill(id) {
                                            const idx = this.skillIds.indexOf(id);
                                            if (idx >= 0) this.skillIds.splice(idx, 1);
                                            else this.skillIds.push(id);
                                        }
                                    }"
                                    class="min-w-0 rounded-xl border border-border-subtle bg-surface-canvas/70 p-4"
                                >
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h3 class="text-sm font-bold text-ink-primary">{{ $req->role_name }}</h3>
                                                <x-badge :variant="$filledCount < $req->quota ? 'success' : 'neutral'" class="tabular-nums">
                                                    Terisi {{ $filledCount }} / {{ $req->quota }}
                                                </x-badge>
                                            </div>
                                            @if ($req->description)
                                                <p class="mt-1 text-xs text-ink-secondary">{{ $req->description }}</p>
                                            @endif
                                            @if ($req->skills->isNotEmpty())
                                                <div class="mt-2.5 flex flex-wrap gap-1.5">
                                                    @foreach ($req->skills as $skill)
                                                        <span class="rounded-md border border-border-subtle bg-white px-2 py-0.5 text-[11px] font-medium text-ink-secondary">
                                                            {{ $skill->name }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>

                                        @if ($canEditTeam)
                                            <div class="flex shrink-0 items-center gap-2">
                                                <x-button type="button" variant="secondary" size="sm" @click="editing = !editing">
                                                    <span x-text="editing ? 'Batal Edit' : 'Edit'"></span>
                                                </x-button>

                                                <x-button
                                                    type="button"
                                                    variant="danger"
                                                    size="sm"
                                                    :disabled="$filledCount > 0"
                                                    :title="$filledCount > 0 ? 'Posisi masih diisi anggota aktif' : 'Hapus posisi ini'"
                                                    @click="$dispatch('open-modal', 'delete-req-{{ $req->id }}')"
                                                >
                                                    Hapus
                                                </x-button>
                                            </div>
                                        @endif
                                    </div>

                                    <!-- Inline Edit Form -->
                                    @if ($canEditTeam)
                                        <form
                                            x-show="editing"
                                            x-cloak
                                            method="POST"
                                            action="{{ route('teams.requirements.update', [$team, $req]) }}"
                                            class="mt-4 space-y-3 border-t border-border-subtle pt-4"
                                        >
                                            @csrf
                                            @method('PUT')
                                            <div class="grid gap-3 sm:grid-cols-12">
                                                <div class="sm:col-span-8">
                                                    <label class="block text-xs font-semibold text-ink-primary">Nama Posisi</label>
                                                    <input
                                                        type="text"
                                                        name="role_name"
                                                        value="{{ $req->role_name }}"
                                                        required
                                                        maxlength="100"
                                                        class="mt-1 block w-full rounded-xl border border-border-subtle bg-white px-3 py-2 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                                    >
                                                </div>
                                                <div class="sm:col-span-4">
                                                    <label class="block text-xs font-semibold text-ink-primary">
                                                        Kuota (Min. {{ max(1, $filledCount) }}, Maks. {{ $maxQuotaForThis }})
                                                    </label>
                                                    <input
                                                        type="number"
                                                        name="quota"
                                                        value="{{ $req->quota }}"
                                                        min="{{ max(1, $filledCount) }}"
                                                        max="{{ $maxQuotaForThis }}"
                                                        required
                                                        class="mt-1 block w-full rounded-xl border border-border-subtle bg-white px-3 py-2 text-sm tabular-nums text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                                    >
                                                </div>
                                                <div class="sm:col-span-12">
                                                    <label class="block text-xs font-semibold text-ink-primary">Deskripsi</label>
                                                    <input
                                                        type="text"
                                                        name="description"
                                                        value="{{ $req->description }}"
                                                        maxlength="500"
                                                        class="mt-1 block w-full rounded-xl border border-border-subtle bg-white px-3 py-2 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                                    >
                                                </div>
                                                <div class="sm:col-span-12">
                                                    <span class="block text-xs font-semibold text-ink-primary">Keahlian</span>
                                                    <div class="mt-1.5 max-h-36 flex flex-wrap gap-1.5 overflow-y-auto rounded-xl border border-border-subtle bg-white p-2.5">
                                                        @foreach ($allSkills as $skill)
                                                            <button
                                                                type="button"
                                                                @click="toggleSkill({{ $skill->id }})"
                                                                class="rounded-lg border px-2 py-0.5 text-xs transition"
                                                                :class="skillIds.includes({{ $skill->id }}) ? 'border-brand-primary bg-brand-mint font-semibold text-brand-dark' : 'border-border-subtle bg-surface-canvas text-ink-secondary'"
                                                            >
                                                                {{ $skill->name }}
                                                            </button>
                                                        @endforeach
                                                    </div>
                                                    <template x-for="sid in skillIds" :key="'edit-sid-{{ $req->id }}-' + sid">
                                                        <input type="hidden" name="skill_ids[]" :value="sid">
                                                    </template>
                                                </div>
                                            </div>

                                            <div class="flex justify-end gap-2">
                                                <x-button type="button" variant="secondary" size="sm" @click="editing = false">Batal</x-button>
                                                <x-button type="submit" variant="primary" size="sm">Simpan Perubahan</x-button>
                                            </div>
                                        </form>

                                        <x-confirm-modal
                                            :name="'delete-req-'.$req->id"
                                            title="Hapus Posisi Ini?"
                                            :message="'Posisi '.$req->role_name.' akan dihapus dari kebutuhan tim.'"
                                            variant="danger"
                                        >
                                            <form method="POST" action="{{ route('teams.requirements.destroy', [$team, $req]) }}">
                                                @csrf
                                                @method('DELETE')
                                                <x-button type="submit" variant="danger" size="sm">Ya, Hapus Posisi</x-button>
                                            </form>
                                        </x-confirm-modal>
                                    @endif
                                </div>
                            @endforeach
                        @endif
                    </div>
                </section>

                <!-- C. Pengaturan Informasi, Kapasitas, Minat & Jadwal Tim -->
                <section
                    x-data="{
                        availabilities: @js($initialTeamAvailabilities),
                        addSlot() {
                            this.availabilities.push({ day: 'MONDAY', start_time: '19:00', end_time: '21:00' });
                        },
                        removeSlot(index) {
                            this.availabilities.splice(index, 1);
                        }
                    }"
                    class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs"
                >
                    <div class="border-b border-border-subtle pb-4">
                        <h2 class="text-base font-bold text-ink-primary">Pengaturan Profil, Kapasitas & Jadwal Tim</h2>
                        <p class="mt-0.5 text-xs text-ink-secondary">
                            Perbarui informasi tim, batas anggota, minat topik, serta jadwal diskusi rutin (WIB).
                        </p>
                    </div>

                    <form method="POST" action="{{ route('teams.update', $team) }}" class="mt-5 space-y-5">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="sync_interests" value="1">
                        <input type="hidden" name="sync_availabilities" value="1">

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="edit_team_name" class="block text-xs font-semibold text-ink-primary">Nama Tim</label>
                                <input
                                    id="edit_team_name"
                                    name="name"
                                    type="text"
                                    value="{{ old('name', $team->name) }}"
                                    required
                                    @disabled(! $canEditTeam)
                                    class="mt-1 block w-full rounded-xl border border-border-subtle bg-surface-canvas px-3.5 py-2.5 text-sm text-ink-primary focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-mint disabled:opacity-60"
                                >
                            </div>

                            <div class="sm:col-span-2">
                                <label for="edit_team_desc" class="block text-xs font-semibold text-ink-primary">Deskripsi Ide & Target</label>
                                <textarea
                                    id="edit_team_desc"
                                    name="description"
                                    rows="4"
                                    required
                                    @disabled(! $canEditTeam)
                                    class="mt-1 block w-full rounded-xl border border-border-subtle bg-surface-canvas px-3.5 py-2.5 text-sm text-ink-primary focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-mint disabled:opacity-60"
                                >{{ old('description', $team->description) }}</textarea>
                            </div>

                            <div>
                                <label for="edit_min_members" class="block text-xs font-semibold text-ink-primary">Anggota Minimal</label>
                                <input
                                    id="edit_min_members"
                                    name="min_members"
                                    type="number"
                                    min="2"
                                    max="20"
                                    value="{{ old('min_members', $team->min_members) }}"
                                    required
                                    @disabled(! $canEditTeam)
                                    class="mt-1 block w-full rounded-xl border border-border-subtle bg-surface-canvas px-3.5 py-2.5 text-sm tabular-nums text-ink-primary focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-mint disabled:opacity-60"
                                >
                            </div>

                            <div>
                                <label for="edit_max_members" class="block text-xs font-semibold text-ink-primary">Anggota Maksimal</label>
                                <input
                                    id="edit_max_members"
                                    name="max_members"
                                    type="number"
                                    min="{{ max(2, $activeCount, $totalRequirementQuota + 1) }}"
                                    max="20"
                                    value="{{ old('max_members', $team->max_members) }}"
                                    required
                                    @disabled(! $canEditTeam)
                                    class="mt-1 block w-full rounded-xl border border-border-subtle bg-surface-canvas px-3.5 py-2.5 text-sm tabular-nums text-ink-primary focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-mint disabled:opacity-60"
                                >
                                <p class="mt-1 text-[11px] text-ink-secondary">
                                    Minimal {{ max(2, $activeCount, $totalRequirementQuota + 1) }} orang sesuai anggota aktif & kuota posisi saat ini.
                                </p>
                            </div>
                        </div>

                        <!-- Minat Tim -->
                        @php
                            $editTeamInterestIds = is_array(old('interest_ids'))
                                ? array_map('intval', old('interest_ids'))
                                : $selectedTeamInterestIds;
                            $editTeamCustomInterests = is_array(old('custom_interests'))
                                ? array_values(array_filter(array_map(
                                    static fn ($v): string => is_string($v) ? trim($v) : '',
                                    old('custom_interests')
                                )))
                                : [];
                        @endphp
                        <div class="border-t border-border-subtle pt-4 space-y-3">
                            <div>
                                <span class="block text-xs font-semibold text-ink-primary">Bidang Minat Tim</span>
                                <p class="mt-0.5 text-[11px] text-ink-secondary">
                                    Pilih minat yang tersedia atau tambahkan bidang minat baru bila belum ada di daftar.
                                </p>
                            </div>
                            <x-interest-picker
                                :catalog="$allInterests"
                                :selected-ids="$editTeamInterestIds"
                                :custom-interests="$editTeamCustomInterests"
                                :disabled="! $canEditTeam"
                                :open-custom="$errors->hasAny(['custom_interests', 'custom_interests.*'])"
                            />
                            @if ($errors->hasAny(['interest_ids', 'interest_ids.*', 'custom_interests', 'custom_interests.*']))
                                <p class="text-xs font-medium text-red-600">
                                    {{ $errors->first('interest_ids') ?: $errors->first('interest_ids.*') ?: $errors->first('custom_interests') ?: $errors->first('custom_interests.*') }}
                                </p>
                            @endif
                        </div>

                        <!-- Jadwal Tim -->
                        <div class="border-t border-border-subtle pt-4">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-ink-primary">Jadwal Diskusi Tim (WIB)</span>
                                @if ($canEditTeam)
                                    <x-button type="button" variant="outline" size="sm" @click="addSlot()">
                                        + Tambah Slot
                                    </x-button>
                                @endif
                            </div>

                            @php
                                $teamShowDayOptions = collect($daysOfWeek)->map(static fn ($day): array => [
                                    'value' => $day->value,
                                    'label' => $day->label(),
                                ])->values()->all();
                            @endphp

                            <div class="mt-3 space-y-2.5">
                                <template x-for="(slot, idx) in availabilities" :key="'edit-slot-' + idx">
                                    <div class="grid items-end gap-3 rounded-xl border border-border-subtle bg-surface-canvas/80 p-3 sm:grid-cols-12">
                                        <div class="sm:col-span-4">
                                            <label class="block text-[11px] font-semibold text-ink-secondary">Hari</label>
                                            <x-select
                                                name-expr="'availabilities[' + idx + '][day]'"
                                                model="slot.day"
                                                :options="$teamShowDayOptions"
                                                value="MONDAY"
                                                placeholder="Pilih hari"
                                                :disabled="! $canEditTeam"
                                                size="md-compact"
                                                rounded="xl"
                                                class="mt-1"
                                            />
                                        </div>
                                        <div class="sm:col-span-3">
                                            <label class="block text-[11px] font-semibold text-ink-secondary">Mulai</label>
                                            <input type="time" :name="`availabilities[${idx}][start_time]`" x-model="slot.start_time" @disabled(! $canEditTeam) class="mt-1 block w-full rounded-xl border border-border-subtle bg-white px-3 py-2 text-sm tabular-nums">
                                        </div>
                                        <div class="sm:col-span-3">
                                            <label class="block text-[11px] font-semibold text-ink-secondary">Selesai</label>
                                            <input type="time" :name="`availabilities[${idx}][end_time]`" x-model="slot.end_time" @disabled(! $canEditTeam) class="mt-1 block w-full rounded-xl border border-border-subtle bg-white px-3 py-2 text-sm tabular-nums">
                                        </div>
                                        <div class="flex justify-end sm:col-span-2">
                                            @if ($canEditTeam)
                                                <button type="button" @click="removeSlot(idx)" class="rounded-xl border border-red-200 bg-white px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-50">
                                                    Hapus
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        @if ($canEditTeam)
                            <div class="flex justify-end border-t border-border-subtle pt-4">
                                <x-button type="submit" variant="primary" size="md">
                                    Simpan Pengaturan Tim
                                </x-button>
                            </div>
                        @endif
                    </form>
                </section>
            </div>
        @endif

        <!-- ============================================================= -->
        <!-- TAB 3: CARI KANDIDAT (Fase 7 — Live Mode B + Undang ke Tim)  -->
        <!-- ============================================================= -->
        @if ($isLeader && $activeTab === 'candidates')
            @php
                $canInviteNow = $competitionOpen && $team->status === TeamStatus::OPEN && $remainingSlots > 0;
                $openRequirementsForInvite = $team->requirements->filter(
                    static fn ($req): bool => ((int) ($req->active_members_count ?? 0)) < $req->quota
                )->values();
                $canInviteGeneral = $team->requirements->isEmpty()
                    || ($openRequirementsForInvite->isEmpty() && $remainingSlots > 0 && $totalRequirementQuota < $maxNonLeaderSlots);
                $skillLevelLabels = [
                    'BEGINNER' => 'Pemula',
                    'INTERMEDIATE' => 'Menengah',
                    'ADVANCED' => 'Mahir',
                ];
                $defaultInviteDays = (int) config('teammatch.default_invitation_expiry_days', 3);
                $maxInviteDays = (int) config('teammatch.max_invitation_expiry_days', 14);
            @endphp

            <div class="space-y-6">
                @if (! $canInviteNow)
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-xs text-amber-800">
                        <p class="font-bold">Pengiriman Undangan Sedang Tidak Aktif</p>
                        <p class="mt-1">
                            @if (! $competitionOpen)
                                Kompetisi sudah ditutup (<strong>CLOSED</strong>) sehingga rekomendasi & undangan kandidat tidak tersedia.
                            @elseif ($remainingSlots === 0)
                                Kuota tim sudah penuh (<strong>{{ $activeCount }}/{{ $maxMembers }}</strong>).
                            @else
                                Buka status tim ke <strong>OPEN</strong> di tab Pengaturan agar dapat mengundang kandidat.
                            @endif
                        </p>
                    </div>
                @endif

                <!-- Filter Bar per Posisi FE/BE -->
                <section class="rounded-2xl border border-border-subtle bg-white p-5 shadow-xs">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="text-base font-bold text-ink-primary">Rekomendasi Kandidat (Mode B)</h2>
                            <p class="mt-0.5 text-xs text-ink-secondary">
                                Saring kandidat berdasarkan posisi kebutuhan tim. Hanya menampilkan mahasiswa aktif (profil &ge; 70%, tersedia, belum aktif di lomba ini) tanpa data kontak pribadi.
                            </p>
                        </div>
                        <x-badge variant="success" class="shrink-0 tabular-nums">
                            {{ $candidateRecommendations->count() }} Kandidat
                        </x-badge>
                    </div>

                    @if ($team->requirements->isNotEmpty())
                        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-border-subtle pt-4">
                            <span class="text-xs font-semibold text-ink-secondary">Filter Posisi:</span>
                            <a
                                href="{{ route('teams.show', ['team' => $team, 'tab' => 'candidates']) }}"
                                class="rounded-xl border px-3 py-1.5 text-xs font-semibold transition {{ $selectedCandidateRequirementId === null ? 'border-brand-primary bg-brand-mint text-brand-dark' : 'border-border-subtle bg-surface-canvas text-ink-secondary hover:text-ink-primary' }}"
                            >
                                Semua Posisi Terbuka
                            </a>
                            @foreach ($team->requirements as $reqFilter)
                                @php $reqRem = max(0, $reqFilter->quota - (int) ($reqFilter->active_members_count ?? 0)); @endphp
                                <a
                                    href="{{ route('teams.show', ['team' => $team, 'tab' => 'candidates', 'team_requirement_id' => $reqFilter->id]) }}"
                                    class="rounded-xl border px-3 py-1.5 text-xs font-semibold transition {{ $selectedCandidateRequirementId === $reqFilter->id ? 'border-brand-primary bg-brand-mint text-brand-dark' : 'border-border-subtle bg-surface-canvas text-ink-secondary hover:text-ink-primary' }}"
                                >
                                    {{ $reqFilter->role_name }} ({{ $reqRem }}/{{ $reqFilter->quota }})
                                </a>
                            @endforeach
                        </div>
                    @endif
                </section>

                @if ($candidateRecommendations->isEmpty())
                    <div class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                        <x-empty-state
                            title="Belum ada kandidat yang memenuhi kriteria"
                            description="Kandidat akan muncul otomatis saat ada mahasiswa dengan profil minimal 70%, status tersedia, dan belum tergabung di tim lain pada kompetisi ini."
                        />
                    </div>
                @else
                    <div class="grid gap-4 lg:grid-cols-2">
                        @foreach ($candidateRecommendations as $candItem)
                            @php
                                $cand = $candItem['student'];
                                $candProfile = $cand->studentProfile;
                                $candScoreInt = (int) round((float) $candItem['score']);
                                $candBreakdown = $candItem['breakdown'];
                                $candReasons = $candItem['reasons'];
                                $candScoreVariant = match (true) {
                                    $candScoreInt >= 75 => 'success',
                                    $candScoreInt >= 50 => 'warning',
                                    default => 'neutral',
                                };
                                $candAvatar = ($candProfile?->photo && Route::has('avatars.show'))
                                    ? route('avatars.show', $cand)
                                    : null;
                                $candInitials = collect(explode(' ', trim((string) $cand->name)))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn (string $part): string => strtoupper(mb_substr($part, 0, 1)))
                                    ->implode('');
                                $alreadyInvited = in_array($cand->id, $pendingInvitedUserIds, true);
                                $availStatusVal = $candProfile?->availability_status instanceof \BackedEnum
                                    ? $candProfile->availability_status->value
                                    : (string) ($candProfile?->availability_status ?? 'AVAILABLE');
                            @endphp

                            <article class="flex min-w-0 flex-col justify-between rounded-2xl border border-border-subtle bg-white p-5 shadow-xs transition hover:border-brand-primary/40 hover:shadow-sm">
                                <div class="min-w-0">
                                    <!-- Candidate Top Row -->
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="flex min-w-0 items-center gap-3">
                                            <div class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-brand-light bg-brand-mint text-xs font-bold text-brand-dark">
                                                @if ($candAvatar)
                                                    <img src="{{ $candAvatar }}" alt="Foto {{ $cand->name }}" class="h-full w-full object-cover">
                                                @else
                                                    <span>{{ $candInitials }}</span>
                                                @endif
                                            </div>
                                            <div class="min-w-0">
                                                <h3 class="truncate text-sm font-bold text-ink-primary">{{ $cand->name }}</h3>
                                                <p class="mt-0.5 truncate text-xs text-ink-secondary">
                                                    {{ $candProfile?->prodi ?? 'Mahasiswa' }}
                                                    @if ($candProfile?->semester)
                                                        &middot; Sem. {{ $candProfile->semester }}
                                                    @endif
                                                </p>
                                            </div>
                                        </div>

                                        <div class="flex shrink-0 flex-col items-end gap-1">
                                            <x-badge :variant="$candScoreVariant" class="tabular-nums font-extrabold">
                                                {{ $candScoreInt }}% Match
                                            </x-badge>
                                            <span class="text-[10px] font-semibold {{ $availStatusVal === 'AVAILABLE' ? 'text-brand-dark' : 'text-amber-700' }}">
                                                {{ $availStatusVal === 'AVAILABLE' ? 'Tersedia' : 'Terbatas' }}
                                            </span>
                                        </div>
                                    </div>

                                    <!-- 5-Parameter Mini Breakdown -->
                                    <div class="mt-3.5 grid grid-cols-5 gap-1.5 rounded-xl border border-border-subtle bg-surface-canvas p-2 text-center">
                                        <div>
                                            <p class="text-[10px] text-ink-secondary">Skill</p>
                                            <p class="text-xs font-bold tabular-nums text-ink-primary">{{ (int) round($candBreakdown['skill']) }}%</p>
                                        </div>
                                        <div>
                                            <p class="text-[10px] text-ink-secondary">Minat</p>
                                            <p class="text-xs font-bold tabular-nums text-ink-primary">{{ (int) round($candBreakdown['interest']) }}%</p>
                                        </div>
                                        <div>
                                            <p class="text-[10px] text-ink-secondary">Jadwal</p>
                                            <p class="text-xs font-bold tabular-nums text-ink-primary">{{ (int) round($candBreakdown['availability']) }}%</p>
                                        </div>
                                        <div>
                                            <p class="text-[10px] text-ink-secondary">Penglmn</p>
                                            <p class="text-xs font-bold tabular-nums text-ink-primary">{{ (int) round($candBreakdown['experience']) }}%</p>
                                        </div>
                                        <div>
                                            <p class="text-[10px] text-ink-secondary">Prodi</p>
                                            <p class="text-xs font-bold tabular-nums text-ink-primary">{{ (int) round($candBreakdown['prodi']) }}%</p>
                                        </div>
                                    </div>

                                    <!-- Skills + Level Context (DEC-17) -->
                                    @if ($cand->skills->isNotEmpty())
                                        <div class="mt-3 flex flex-wrap gap-1.5">
                                            @foreach ($cand->skills->take(5) as $cSkill)
                                                @php
                                                    $lvlVal = $cSkill->pivot?->level instanceof \BackedEnum
                                                        ? $cSkill->pivot->level->value
                                                        : (string) ($cSkill->pivot?->level ?? '');
                                                    $lvlLabel = $skillLevelLabels[$lvlVal] ?? '';
                                                @endphp
                                                <span class="inline-flex items-center gap-1 rounded-lg border border-border-subtle bg-surface-canvas px-2 py-0.5 text-[11px] font-medium text-ink-primary">
                                                    <span>{{ $cSkill->name }}</span>
                                                    @if ($lvlLabel !== '')
                                                        <span class="text-[10px] text-ink-secondary">&middot; {{ $lvlLabel }}</span>
                                                    @endif
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif

                                    <!-- Reasons -->
                                    <ul class="mt-3.5 space-y-1 border-t border-border-subtle pt-3 text-xs text-ink-secondary">
                                        @foreach (array_slice($candReasons, 0, 3) as $cReason)
                                            <li class="flex items-start gap-1.5">
                                                <span class="font-bold text-brand-primary" aria-hidden="true">&#10003;</span>
                                                <span>{{ $cReason }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>

                                <!-- Invite Action -->
                                <div class="mt-4 border-t border-border-subtle pt-3.5">
                                    @if ($alreadyInvited)
                                        <div class="flex items-center justify-center rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800">
                                            Undangan Terkirim (Menunggu Respons)
                                        </div>
                                    @elseif ($canInviteNow && ($openRequirementsForInvite->isNotEmpty() || $canInviteGeneral))
                                        <x-button
                                            type="button"
                                            variant="primary"
                                            size="sm"
                                            class="w-full"
                                            @click="$dispatch('open-modal', 'invite-candidate-{{ $cand->id }}')"
                                        >
                                            Undang ke Tim
                                        </x-button>

                                        <!-- Modal Undang Kandidat -->
                                        <div
                                            x-data="{ open: false }"
                                            x-on:open-modal.window="if ($event.detail === 'invite-candidate-{{ $cand->id }}') open = true"
                                            x-on:close-modal.window="if ($event.detail === 'invite-candidate-{{ $cand->id }}') open = false"
                                            x-on:keydown.escape.window="open = false"
                                            x-show="open"
                                            x-cloak
                                            class="fixed inset-0 z-50 flex items-center justify-center p-4"
                                            role="dialog"
                                            aria-modal="true"
                                        >
                                            <div x-show="open" x-transition.opacity class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs" @click="open = false"></div>

                                            <div x-show="open" x-transition.scale.95 class="relative z-10 w-full max-w-md rounded-2xl border border-border-subtle bg-white p-6 shadow-xl">
                                                <h3 class="text-base font-bold text-ink-primary">
                                                    Undang {{ $cand->name }} ke {{ $team->name }}
                                                </h3>
                                                <p class="mt-1 text-xs text-ink-secondary">
                                                    Pilih posisi target dan masa berlaku undangan.
                                                </p>

                                                <form method="POST" action="{{ route('invitations.store', $team) }}" class="mt-4 space-y-3.5">
                                                    @csrf
                                                    <input type="hidden" name="receiver_id" value="{{ $cand->id }}">

                                                    @php
                                                        $inviteRequirementOptions = $openRequirementsForInvite->map(static fn ($invReq): array => [
                                                            'value' => (string) $invReq->id,
                                                            'label' => (string) $invReq->role_name,
                                                            'badge' => 'Sisa '.max(0, $invReq->quota - (int) ($invReq->active_members_count ?? 0)).' slot',
                                                            'badgeVariant' => 'success',
                                                        ])->values()->all();

                                                        if ($canInviteGeneral) {
                                                            $inviteRequirementOptions[] = [
                                                                'value' => '',
                                                                'label' => 'Anggota Umum',
                                                            ];
                                                        }

                                                        $hasSelectedInviteReq = $selectedCandidateRequirementId !== null
                                                            && $openRequirementsForInvite->contains('id', $selectedCandidateRequirementId);
                                                        $initialInviteReqId = $hasSelectedInviteReq
                                                            ? (string) $selectedCandidateRequirementId
                                                            : (string) ($inviteRequirementOptions[0]['value'] ?? '');
                                                    @endphp

                                                    <div>
                                                        <label class="block text-xs font-semibold text-ink-primary">Posisi Target</label>
                                                        <x-select
                                                            name="team_requirement_id"
                                                            :options="$inviteRequirementOptions"
                                                            :value="$initialInviteReqId"
                                                            placeholder="Pilih posisi target"
                                                            :required="! $canInviteGeneral"
                                                            size="md-compact"
                                                            rounded="xl"
                                                            surface="canvas"
                                                            class="mt-1"
                                                        />
                                                    </div>

                                                    <div>
                                                        <label class="block text-xs font-semibold text-ink-primary">Masa Berlaku (Hari)</label>
                                                        <input
                                                            type="number"
                                                            name="expires_in_days"
                                                            min="1"
                                                            max="{{ $maxInviteDays }}"
                                                            value="{{ $defaultInviteDays }}"
                                                            class="mt-1 block w-full rounded-xl border border-border-subtle bg-surface-canvas px-3 py-2 text-sm tabular-nums text-ink-primary focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                                        >
                                                    </div>

                                                    <div>
                                                        <label class="block text-xs font-semibold text-ink-primary">Pesan Undangan (Opsional)</label>
                                                        <textarea
                                                            name="message"
                                                            rows="3"
                                                            maxlength="500"
                                                            placeholder="Sampaikan alasan mengapa kandidat ini cocok dengan tim..."
                                                            class="mt-1 block w-full rounded-xl border border-border-subtle bg-surface-canvas px-3 py-2 text-sm text-ink-primary focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                                        ></textarea>
                                                    </div>

                                                    <div class="flex justify-end gap-2 pt-2">
                                                        <x-button type="button" variant="secondary" size="sm" @click="open = false">Batal</x-button>
                                                        <x-button type="submit" variant="primary" size="sm">Kirim Undangan</x-button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    @else
                                        <x-button type="button" variant="secondary" size="sm" class="w-full" disabled>
                                            Pengiriman Undangan Nonaktif
                                        </x-button>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        <!-- ============================================================= -->
        <!-- TAB 4: LAMARAN & UNDANGAN (Fase 6 — Live Ketua Tim)           -->
        <!-- ============================================================= -->
        @if ($isLeader && $activeTab === 'recruitment')
            @php
                $reqStatusBadge = static fn (RequestStatus $status): array => match ($status) {
                    RequestStatus::PENDING => ['label' => 'Menunggu', 'variant' => 'warning'],
                    RequestStatus::ACCEPTED => ['label' => 'Diterima', 'variant' => 'success'],
                    RequestStatus::REJECTED => ['label' => 'Ditolak', 'variant' => 'error'],
                    RequestStatus::EXPIRED => ['label' => 'Kedaluwarsa', 'variant' => 'neutral'],
                    RequestStatus::CANCELLED => ['label' => 'Dibatalkan', 'variant' => 'neutral'],
                };
                $canAcceptMore = $competitionOpen && $team->status === TeamStatus::OPEN && $remainingSlots > 0;
            @endphp

            <div class="space-y-6">
                @if (! $canAcceptMore)
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-xs text-amber-800">
                        <p class="font-bold">Penerimaan Anggota Sedang Tidak Aktif</p>
                        <p class="mt-1">
                            @if (! $competitionOpen)
                                Kompetisi sudah berstatus <strong>CLOSED</strong> sehingga lamaran tidak lagi dapat diterima.
                            @elseif ($remainingSlots === 0)
                                Kuota tim sudah penuh (<strong>{{ $activeCount }}/{{ $maxMembers }}</strong>). Naikkan batas maksimal anggota di tab Pengaturan jika ingin menerima anggota baru.
                            @else
                                Status tim saat ini <strong>{{ $team->status->value }}</strong>. Buka status tim ke <strong>OPEN</strong> di tab Pengaturan agar dapat menerima lamaran.
                            @endif
                        </p>
                    </div>
                @endif

                <!-- A. Lamaran Masuk (Incoming Join Requests) -->
                <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border-subtle pb-4">
                        <div>
                            <h2 class="text-base font-bold text-ink-primary">Lamaran Masuk (Join Requests)</h2>
                            <p class="mt-0.5 text-xs text-ink-secondary">
                                Tinjau mahasiswa yang melamar bergabung ke tim ini. Penerimaan secara otomatis menambahkan anggota ke ruang chat tim.
                            </p>
                        </div>
                        <x-badge :variant="$pendingIncomingJoinRequestsCount > 0 ? 'warning' : 'neutral'" class="tabular-nums">
                            {{ $pendingIncomingJoinRequestsCount }} Menunggu
                        </x-badge>
                    </div>

                    @if ($incomingJoinRequests->isEmpty())
                        <div class="mt-4">
                            <x-empty-state
                                title="Belum ada lamaran masuk"
                                description="Pastikan status tim terbuka (OPEN) dan posisi kebutuhan sudah jelas agar mahasiswa dapat melamar ke tim ini."
                            />
                        </div>
                    @else
                        <div class="mt-4 space-y-3">
                            @foreach ($incomingJoinRequests as $jr)
                                @php
                                    $applicant = $jr->user;
                                    $applicantProfile = $applicant?->studentProfile;
                                    $applicantAvatar = ($applicantProfile?->photo && Route::has('avatars.show'))
                                        ? route('avatars.show', $applicant)
                                        : null;
                                    $applicantInitials = collect(explode(' ', trim((string) ($applicant?->name ?? 'M'))))
                                        ->filter()
                                        ->take(2)
                                        ->map(fn (string $part): string => strtoupper(mb_substr($part, 0, 1)))
                                        ->implode('');
                                    $jrBadge = $reqStatusBadge($jr->status);
                                    $isJrPending = $jr->status === RequestStatus::PENDING;
                                @endphp

                                <div class="rounded-xl border border-border-subtle bg-surface-canvas/70 p-4">
                                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                        <div class="flex min-w-0 items-start gap-3.5">
                                            <div class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-brand-light bg-brand-mint text-xs font-bold text-brand-dark">
                                                @if ($applicantAvatar)
                                                    <img src="{{ $applicantAvatar }}" alt="Foto {{ $applicant->name }}" class="h-full w-full object-cover">
                                                @else
                                                    <span>{{ $applicantInitials }}</span>
                                                @endif
                                            </div>

                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <h3 class="text-sm font-bold text-ink-primary">{{ $applicant?->name }}</h3>
                                                    <x-badge :variant="$jrBadge['variant']">{{ $jrBadge['label'] }}</x-badge>
                                                    <span class="rounded-lg bg-brand-mint/75 px-2 py-0.5 text-[11px] font-semibold text-brand-dark">
                                                        {{ $jr->requirement?->role_name ?? $jr->role_name }}
                                                    </span>
                                                </div>

                                                <p class="mt-0.5 text-xs text-ink-secondary">
                                                    @if ($applicantProfile?->prodi)
                                                        {{ $applicantProfile->prodi }}
                                                        @if ($applicantProfile->semester)
                                                            &middot; Semester {{ $applicantProfile->semester }}
                                                        @endif
                                                        &middot;
                                                    @endif
                                                    <span class="tabular-nums">{{ DateTimeHelper::formatDateTimeWib($jr->created_at) }}</span>
                                                </p>

                                                @if ($applicant && $applicant->skills->isNotEmpty())
                                                    <div class="mt-2 flex flex-wrap gap-1">
                                                        @foreach ($applicant->skills->take(5) as $skill)
                                                            <span class="rounded-md border border-border-subtle bg-white px-2 py-0.5 text-[11px] text-ink-secondary">
                                                                {{ $skill->name }}
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @endif

                                                @if ($jr->message)
                                                    <p class="mt-2.5 rounded-lg border border-border-subtle bg-white px-3 py-2 text-xs leading-relaxed text-ink-primary">
                                                        "{{ $jr->message }}"
                                                    </p>
                                                @endif

                                                @if ($jr->cancel_reason)
                                                    <p class="mt-1.5 text-[11px] text-ink-secondary">
                                                        Catatan: {{ $jr->cancel_reason }}
                                                    </p>
                                                @endif
                                            </div>
                                        </div>

                                        @if ($isJrPending)
                                            <div class="flex shrink-0 items-center gap-2">
                                                <x-button
                                                    type="button"
                                                    variant="primary"
                                                    size="sm"
                                                    :disabled="! $canAcceptMore"
                                                    @click="$dispatch('open-modal', 'accept-jr-{{ $jr->id }}')"
                                                >
                                                    Terima
                                                </x-button>

                                                <x-button
                                                    type="button"
                                                    variant="danger"
                                                    size="sm"
                                                    @click="$dispatch('open-modal', 'reject-jr-{{ $jr->id }}')"
                                                >
                                                    Tolak
                                                </x-button>
                                            </div>

                                            <x-confirm-modal
                                                :name="'accept-jr-'.$jr->id"
                                                title="Terima Lamaran Ini?"
                                                :message="($applicant?->name ?? 'Mahasiswa ini').' akan diterima sebagai '.($jr->requirement?->role_name ?? $jr->role_name).' dan otomatis masuk ke ruang chat tim.'"
                                                variant="primary"
                                            >
                                                <form method="POST" action="{{ route('join-requests.accept', $jr) }}">
                                                    @csrf
                                                    <x-button type="submit" variant="primary" size="sm">Ya, Terima Anggota</x-button>
                                                </form>
                                            </x-confirm-modal>

                                            <x-confirm-modal
                                                :name="'reject-jr-'.$jr->id"
                                                title="Tolak Lamaran Ini?"
                                                :message="'Lamaran dari '.($applicant?->name ?? 'mahasiswa ini').' akan ditolak dan pemohon akan menerima notifikasi.'"
                                                variant="danger"
                                            >
                                                <form method="POST" action="{{ route('join-requests.reject', $jr) }}">
                                                    @csrf
                                                    <x-button type="submit" variant="danger" size="sm">Ya, Tolak</x-button>
                                                </form>
                                            </x-confirm-modal>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>

                <!-- B. Undangan Terkirim (Sent Invitations) -->
                <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border-subtle pb-4">
                        <div>
                            <h2 class="text-base font-bold text-ink-primary">Undangan Terkirim (Sent Invitations)</h2>
                            <p class="mt-0.5 text-xs text-ink-secondary">
                                Pantau status undangan yang kamu kirimkan kepada kandidat mahasiswa.
                            </p>
                        </div>
                        <x-badge :variant="$pendingSentInvitationsCount > 0 ? 'info' : 'neutral'" class="tabular-nums">
                            {{ $pendingSentInvitationsCount }} Menunggu Respons
                        </x-badge>
                    </div>

                    @if ($sentInvitations->isEmpty())
                        <div class="mt-4">
                            <x-empty-state
                                title="Belum ada undangan terkirim"
                                description="Pada Fase 7, kamu dapat mengundang kandidat terbaik langsung dari tab Cari Kandidat sesuai posisi kebutuhan tim."
                            />
                        </div>
                    @else
                        <div class="mt-4 space-y-3">
                            @foreach ($sentInvitations as $inv)
                                @php
                                    $receiver = $inv->receiver;
                                    $receiverProfile = $receiver?->studentProfile;
                                    $isInvPending = $inv->status === RequestStatus::PENDING;
                                    $isInvExpiredNow = $inv->expires_at !== null && $inv->expires_at->isPast();
                                    $invEffectiveStatus = ($isInvPending && $isInvExpiredNow) ? RequestStatus::EXPIRED : $inv->status;
                                    $invBadge = $reqStatusBadge($invEffectiveStatus);
                                @endphp

                                <div class="rounded-xl border border-border-subtle bg-surface-canvas/70 p-4">
                                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h3 class="text-sm font-bold text-ink-primary">{{ $receiver?->name }}</h3>
                                                <x-badge :variant="$invBadge['variant']">{{ $invBadge['label'] }}</x-badge>
                                                <span class="rounded-lg bg-brand-mint/75 px-2 py-0.5 text-[11px] font-semibold text-brand-dark">
                                                    {{ $inv->requirement?->role_name ?? $inv->role_name }}
                                                </span>
                                            </div>

                                            <p class="mt-0.5 text-xs text-ink-secondary">
                                                @if ($receiverProfile?->prodi)
                                                    {{ $receiverProfile->prodi }}
                                                    @if ($receiverProfile->semester)
                                                        &middot; Semester {{ $receiverProfile->semester }}
                                                    @endif
                                                    &middot;
                                                @endif
                                                @if ($inv->expires_at)
                                                    <span class="tabular-nums">Batas: {{ DateTimeHelper::formatDateTimeWib($inv->expires_at) }}</span>
                                                @endif
                                            </p>

                                            @if ($inv->message)
                                                <p class="mt-2 rounded-lg border border-border-subtle bg-white px-3 py-2 text-xs text-ink-primary">
                                                    "{{ $inv->message }}"
                                                </p>
                                            @endif
                                        </div>

                                        @if ($isInvPending && ! $isInvExpiredNow)
                                            <div class="shrink-0">
                                                <x-button
                                                    type="button"
                                                    variant="danger"
                                                    size="sm"
                                                    @click="$dispatch('open-modal', 'cancel-inv-{{ $inv->id }}')"
                                                >
                                                    Batalkan Undangan
                                                </x-button>

                                                <x-confirm-modal
                                                    :name="'cancel-inv-'.$inv->id"
                                                    title="Batalkan Undangan Ini?"
                                                    :message="'Undangan kepada '.($receiver?->name ?? 'kandidat ini').' akan dibatalkan.'"
                                                    variant="danger"
                                                >
                                                    <form method="POST" action="{{ route('invitations.cancel', $inv) }}">
                                                        @csrf
                                                        <x-button type="submit" variant="danger" size="sm">Ya, Batalkan</x-button>
                                                    </form>
                                                </x-confirm-modal>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>
        @endif

        <!-- ============================================================= -->
        <!-- TAB 5: DOSEN PEMBIMBING (Direktori & Pengajuan — Fase 8)      -->
        <!-- ============================================================= -->
        @if ($isLeader && $activeTab === 'advisor')
            @php
                $meetsMinMembers = $activeCount >= $minMembers;
                $hasActiveAdvisor = $team->advisor !== null;
                $hasPendingAdvisorReq = isset($pendingAdvisorRequest) && $pendingAdvisorRequest !== null;
                $canRequestAdvisor = $meetsMinMembers && ! $hasActiveAdvisor && ! $hasPendingAdvisorReq && $competitionOpen && ! $isCompleted;
                $canDetachAdvisor = $hasActiveAdvisor && $competitionOpen && ! $isCompleted;

                $advisorStatusBadge = static fn (RequestStatus $status): array => match ($status) {
                    RequestStatus::PENDING => ['label' => 'Menunggu', 'variant' => 'warning'],
                    RequestStatus::ACCEPTED => ['label' => 'Diterima', 'variant' => 'success'],
                    RequestStatus::REJECTED => ['label' => 'Ditolak', 'variant' => 'error'],
                    RequestStatus::CANCELLED => ['label' => 'Dibatalkan', 'variant' => 'neutral'],
                    RequestStatus::EXPIRED => ['label' => 'Kedaluwarsa', 'variant' => 'neutral'],
                };
            @endphp

            <div
                x-data="{
                    requestModalOpen: {{ old('lecturer_id') ? 'true' : 'false' }},
                    selectedLecturerId: @js(old('lecturer_id') ? (int) old('lecturer_id') : null),
                    selectedLecturerName: @js(old('lecturer_name', '')),
                    selectedLecturerProdi: @js(old('lecturer_prodi', '')),
                    openAdvisorModal(id, name, prodi) {
                        this.selectedLecturerId = id;
                        this.selectedLecturerName = name;
                        this.selectedLecturerProdi = prodi;
                        this.requestModalOpen = true;
                    }
                }"
                class="space-y-6"
            >
                <!-- Status Kesiapan Pengajuan (BR-17) -->
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border {{ $meetsMinMembers ? 'border-brand-light bg-brand-mint/45' : 'border-amber-200 bg-amber-50' }} p-4 text-xs">
                    <div>
                        <p class="font-bold {{ $meetsMinMembers ? 'text-brand-dark' : 'text-amber-900' }}">
                            Kesiapan Pengajuan Dosen Pembimbing
                        </p>
                        <p class="mt-0.5 {{ $meetsMinMembers ? 'text-brand-dark/80' : 'text-amber-800' }}">
                            Anggota aktif saat ini: <strong class="tabular-nums">{{ $activeCount }} / {{ $minMembers }}</strong> batas minimal tim.
                            @if (! $meetsMinMembers)
                                Lengkapi anggota tim terlebih dahulu hingga mencapai minimal {{ $minMembers }} orang sebelum mengajukan Dosen Pembimbing.
                            @elseif (! $competitionOpen || $isCompleted)
                                Pendaftaran kompetisi telah ditutup atau tim selesai sehingga pengajuan/pelepasan pembimbing tidak tersedia.
                            @endif
                        </p>
                    </div>
                    <x-badge :variant="$meetsMinMembers ? 'success' : 'warning'">
                        {{ $meetsMinMembers ? 'Syarat Minimal Terpenuhi' : 'Belum Mencapai Minimal' }}
                    </x-badge>
                </div>

                <!-- A. Kartu Dosen Pembimbing Aktif -->
                @if ($hasActiveAdvisor)
                    <section class="rounded-2xl border border-brand-light bg-white p-6 shadow-xs">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-badge variant="success">Pembimbing Aktif</x-badge>
                                    @if ($team->advisor->lecturerProfile?->prodi)
                                        <span class="text-xs font-medium text-ink-secondary">
                                            {{ $team->advisor->lecturerProfile->prodi }}
                                        </span>
                                    @endif
                                </div>
                                <h2 class="mt-2 text-lg font-extrabold text-ink-primary">
                                    {{ $team->advisor->name }}
                                </h2>
                                @if ($team->advisor->lecturerProfile?->expertise)
                                    <p class="mt-1.5 text-xs leading-relaxed text-ink-secondary">
                                        <span class="font-semibold text-ink-primary">Bidang Keahlian:</span>
                                        {{ $team->advisor->lecturerProfile->expertise }}
                                    </p>
                                @endif
                                <p class="mt-2 text-xs text-brand-dark">
                                    Dosen pembimbing otomatis tergabung di ruang chat tim dan dapat memantau anggota tim secara read-only.
                                </p>
                            </div>

                            <div class="flex shrink-0 flex-col gap-2 sm:items-end">
                                @if ($canDetachAdvisor)
                                    <x-button
                                        type="button"
                                        variant="danger"
                                        size="sm"
                                        @click="$dispatch('open-modal', 'detach-advisor-modal')"
                                    >
                                        Lepas Pembimbing
                                    </x-button>

                                    <x-confirm-modal
                                        name="detach-advisor-modal"
                                        title="Lepas Dosen Pembimbing?"
                                        :message="$team->advisor->name.' akan dilepas sebagai Dosen Pembimbing '.$team->name.' dan otomatis dikeluarkan dari ruang chat tim.'"
                                        variant="danger"
                                    >
                                        <form method="POST" action="{{ route('teams.advisor.detach', $team) }}">
                                            @csrf
                                            @method('DELETE')
                                            <x-button type="submit" variant="danger" size="sm">Ya, Lepas Pembimbing</x-button>
                                        </form>
                                    </x-confirm-modal>
                                @else
                                    <span class="text-[11px] font-medium text-ink-secondary">
                                        Pelepasan sepihak hanya tersedia saat lomba OPEN.
                                    </span>
                                @endif
                            </div>
                        </div>
                    </section>
                @endif

                <!-- B. Kartu Pengajuan Sedang Menunggu (PENDING — BR-18) -->
                @if ($hasPendingAdvisorReq)
                    <section class="rounded-2xl border border-amber-200 bg-amber-50/70 p-6 shadow-xs">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-badge variant="warning">Pengajuan Menunggu Respons</x-badge>
                                    <span class="text-xs font-medium tabular-nums text-amber-800">
                                        Batas: {{ DateTimeHelper::formatDateTimeWib($pendingAdvisorRequest->expires_at) }}
                                    </span>
                                </div>
                                <h2 class="mt-2 text-base font-bold text-ink-primary">
                                    {{ $pendingAdvisorRequest->lecturer?->name }}
                                </h2>
                                @if ($pendingAdvisorRequest->lecturer?->lecturerProfile?->prodi)
                                    <p class="mt-0.5 text-xs text-ink-secondary">
                                        {{ $pendingAdvisorRequest->lecturer->lecturerProfile->prodi }}
                                    </p>
                                @endif
                                <p class="mt-3 rounded-xl border border-amber-200/80 bg-white px-3.5 py-2.5 text-xs leading-relaxed text-ink-primary">
                                    "{{ $pendingAdvisorRequest->message }}"
                                </p>
                                <p class="mt-2 text-[11px] text-amber-900">
                                    Maksimal 1 pengajuan pembimbingan yang dapat menunggu pada satu waktu. Batalkan pengajuan ini bila ingin mengajukan ke dosen lain.
                                </p>
                            </div>

                            <div class="shrink-0">
                                <x-button
                                    type="button"
                                    variant="danger"
                                    size="sm"
                                    @click="$dispatch('open-modal', 'cancel-advisor-req-{{ $pendingAdvisorRequest->id }}')"
                                >
                                    Batalkan Pengajuan
                                </x-button>

                                <x-confirm-modal
                                    :name="'cancel-advisor-req-'.$pendingAdvisorRequest->id"
                                    title="Batalkan Pengajuan Dosen?"
                                    :message="'Pengajuan pembimbingan kepada '.($pendingAdvisorRequest->lecturer?->name ?? 'dosen ini').' akan dibatalkan.'"
                                    variant="danger"
                                >
                                    <form method="POST" action="{{ route('advisor-requests.cancel', $pendingAdvisorRequest) }}">
                                        @csrf
                                        <x-button type="submit" variant="danger" size="sm">Ya, Batalkan</x-button>
                                    </form>
                                </x-confirm-modal>
                            </div>
                        </div>
                    </section>
                @endif

                <!-- C. Direktori Dosen Pembimbing (DEC-08) -->
                <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                    <div class="flex flex-col gap-4 border-b border-border-subtle pb-4 lg:flex-row lg:items-end lg:justify-between">
                        <div>
                            <h2 class="text-base font-bold text-ink-primary">Direktori Dosen Pembimbing</h2>
                            <p class="mt-0.5 text-xs text-ink-secondary">
                                Cari dosen berdasarkan nama, bidang keahlian, atau program studi. Dosen dapat membimbing lebih dari satu tim secara bersamaan.
                            </p>
                        </div>

                        <form method="GET" action="{{ route('teams.show', $team) }}" class="flex flex-wrap items-center gap-2">
                            <input type="hidden" name="tab" value="advisor">
                            <input
                                type="text"
                                name="q"
                                value="{{ $advisorSearch ?? '' }}"
                                placeholder="Cari nama / keahlian..."
                                class="w-48 rounded-xl border border-border-subtle bg-white px-3 py-2 text-xs text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint sm:w-56"
                            >
                            @php
                                $advisorProdiFilterOptions = array_merge(
                                    [['value' => '', 'label' => 'Semua Prodi']],
                                    array_map(static fn ($prodiOption): array => [
                                        'value' => (string) $prodiOption,
                                        'label' => (string) $prodiOption,
                                    ], $prodiOptions ?? [])
                                );
                            @endphp
                            <div class="w-44">
                                <x-select
                                    name="prodi"
                                    :options="$advisorProdiFilterOptions"
                                    :value="(string) ($advisorProdi ?? '')"
                                    placeholder="Semua Prodi"
                                    :searchable="true"
                                    search-placeholder="Cari prodi..."
                                    empty-text="Prodi tidak ditemukan."
                                    size="sm"
                                    rounded="xl"
                                    aria-label="Filter Program Studi Dosen"
                                />
                            </div>
                            <x-button type="submit" variant="primary" size="sm">Cari</x-button>
                            @if (($advisorSearch ?? '') !== '' || ($advisorProdi ?? '') !== '')
                                <a
                                    href="{{ route('teams.show', ['team' => $team, 'tab' => 'advisor']) }}"
                                    class="text-xs font-semibold text-ink-secondary hover:text-brand-dark"
                                >
                                    Reset
                                </a>
                            @endif
                        </form>
                    </div>

                    @if (($lecturers ?? collect())->isEmpty())
                        <div class="mt-4">
                            <x-empty-state
                                title="Dosen pembimbing tidak ditemukan"
                                description="Coba ubah kata kunci pencarian atau pilih program studi lain."
                            />
                        </div>
                    @else
                        <div class="mt-4 grid gap-4 md:grid-cols-2">
                            @foreach ($lecturers as $lecturer)
                                @php
                                    $lecProfile = $lecturer->lecturerProfile;
                                    $isLecturerAvailable = $lecProfile?->advising_status === AdvisingStatus::AVAILABLE;
                                    $lecActiveTeams = (int) ($lecturer->active_teams_count ?? 0);
                                    $canApplyToThis = $canRequestAdvisor && $isLecturerAvailable;
                                    $lecInitials = collect(explode(' ', trim($lecturer->name)))
                                        ->filter()
                                        ->take(2)
                                        ->map(fn (string $part): string => strtoupper(mb_substr($part, 0, 1)))
                                        ->implode('');
                                @endphp

                                <article class="flex flex-col justify-between rounded-2xl border border-border-subtle bg-surface-canvas/60 p-4 transition hover:border-brand-primary/40 hover:bg-white">
                                    <div>
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="flex min-w-0 items-center gap-3">
                                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-brand-light bg-brand-mint text-xs font-bold text-brand-dark">
                                                    {{ $lecInitials }}
                                                </span>
                                                <div class="min-w-0">
                                                    <h3 class="truncate text-sm font-bold text-ink-primary">{{ $lecturer->name }}</h3>
                                                    <p class="truncate text-xs text-ink-secondary">
                                                        {{ $lecProfile?->prodi ?? 'Program Studi belum diatur' }}
                                                    </p>
                                                </div>
                                            </div>
                                            <x-badge :variant="$isLecturerAvailable ? 'success' : 'neutral'" class="shrink-0">
                                                {{ $isLecturerAvailable ? 'Bersedia Membimbing' : 'Penuh' }}
                                            </x-badge>
                                        </div>

                                        @if ($lecProfile?->expertise)
                                            <p class="mt-3 text-xs leading-relaxed text-ink-primary">
                                                <span class="font-semibold text-ink-secondary">Keahlian:</span>
                                                {{ $lecProfile->expertise }}
                                            </p>
                                        @endif

                                        @if ($lecProfile?->bio)
                                            <p class="mt-1.5 line-clamp-2 text-xs leading-relaxed text-ink-secondary">
                                                {{ $lecProfile->bio }}
                                            </p>
                                        @endif
                                    </div>

                                    <div class="mt-4 flex items-center justify-between gap-3 border-t border-border-subtle pt-3">
                                        <span class="text-xs font-medium tabular-nums text-ink-secondary">
                                            Membimbing <strong class="text-ink-primary">{{ $lecActiveTeams }}</strong> tim aktif
                                        </span>

                                        <x-button
                                            type="button"
                                            variant="primary"
                                            size="sm"
                                            :disabled="! $canApplyToThis"
                                            @click="openAdvisorModal({{ $lecturer->id }}, @js($lecturer->name), @js($lecProfile?->prodi ?? ''))"
                                        >
                                            @if ($hasActiveAdvisor && (int) $team->advisor_id === (int) $lecturer->id)
                                                Pembimbing Tim Ini
                                            @elseif (! $isLecturerAvailable)
                                                Sedang Penuh
                                            @else
                                                Ajukan Pembimbingan
                                            @endif
                                        </x-button>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </section>

                <!-- D. Riwayat Pengajuan Pembimbingan -->
                @if (($advisorRequests ?? collect())->isNotEmpty())
                    <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                        <h2 class="text-base font-bold text-ink-primary">Riwayat Pengajuan Dosen Pembimbing</h2>
                        <div class="mt-4 space-y-3">
                            @foreach ($advisorRequests as $aReq)
                                @php
                                    $isExpiredNow = $aReq->status === RequestStatus::PENDING && $aReq->expires_at !== null && $aReq->expires_at->isPast();
                                    $effStatus = $isExpiredNow ? RequestStatus::EXPIRED : $aReq->status;
                                    $badgeMeta = $advisorStatusBadge($effStatus);
                                @endphp
                                <div class="rounded-xl border border-border-subtle bg-surface-canvas/70 p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <p class="text-sm font-bold text-ink-primary">{{ $aReq->lecturer?->name }}</p>
                                            <p class="text-xs text-ink-secondary">
                                                {{ $aReq->lecturer?->lecturerProfile?->prodi ?? '-' }}
                                                &middot;
                                                <span class="tabular-nums">{{ DateTimeHelper::formatDateTimeWib($aReq->created_at) }}</span>
                                            </p>
                                        </div>
                                        <x-badge :variant="$badgeMeta['variant']">{{ $badgeMeta['label'] }}</x-badge>
                                    </div>
                                    <p class="mt-2 text-xs text-ink-primary">"{{ $aReq->message }}"</p>
                                    @if ($aReq->rejection_reason)
                                        <p class="mt-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
                                            <span class="font-semibold">Alasan Penolakan:</span> {{ $aReq->rejection_reason }}
                                        </p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                <!-- Modal Form Kirim Pengajuan Dosen Pembimbing -->
                <div
                    x-show="requestModalOpen"
                    x-cloak
                    @keydown.escape.window="requestModalOpen = false"
                    class="fixed inset-0 z-50 flex items-center justify-center p-4"
                    role="dialog"
                    aria-modal="true"
                    aria-label="Ajukan Dosen Pembimbing"
                >
                    <div
                        x-show="requestModalOpen"
                        x-transition.opacity
                        @click="requestModalOpen = false"
                        class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs"
                    ></div>

                    <div
                        x-show="requestModalOpen"
                        x-transition
                        class="relative z-10 w-full max-w-lg rounded-2xl border border-border-subtle bg-white p-6 shadow-xl"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="text-base font-bold text-ink-primary">Ajukan Dosen Pembimbing</h3>
                                <p class="mt-0.5 text-xs text-ink-secondary">
                                    Tujuan: <strong class="text-ink-primary" x-text="selectedLecturerName"></strong>
                                    <span x-show="selectedLecturerProdi" x-text="' (' + selectedLecturerProdi + ')'"></span>
                                </p>
                            </div>
                            <button
                                type="button"
                                @click="requestModalOpen = false"
                                aria-label="Tutup modal"
                                class="rounded-lg p-1.5 text-ink-secondary hover:bg-surface-canvas hover:text-ink-primary"
                            >
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <form method="POST" action="{{ route('advisor-requests.store', $team) }}" class="mt-4 space-y-4">
                            @csrf
                            <input type="hidden" name="lecturer_id" :value="selectedLecturerId">
                            <input type="hidden" name="lecturer_name" :value="selectedLecturerName">
                            <input type="hidden" name="lecturer_prodi" :value="selectedLecturerProdi">

                            <div>
                                <label for="advisor_message" class="block text-xs font-semibold text-ink-primary">
                                    Pesan Permohonan Bimbingan <span class="text-red-600">*</span>
                                </label>
                                <textarea
                                    id="advisor_message"
                                    name="message"
                                    rows="4"
                                    required
                                    minlength="10"
                                    maxlength="1000"
                                    placeholder="Jelaskan ide/topik lomba tim Anda dan dukungan bimbingan yang diharapkan..."
                                    class="mt-1.5 block w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                >{{ old('message') }}</textarea>
                                @error('message')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="advisor_expires_in_days" class="block text-xs font-semibold text-ink-primary">
                                    Batas Waktu Respons (Hari)
                                </label>
                                <input
                                    id="advisor_expires_in_days"
                                    name="expires_in_days"
                                    type="number"
                                    min="1"
                                    max="{{ (int) config('teammatch.max_invitation_expiry_days', 14) }}"
                                    value="{{ old('expires_in_days', (int) config('teammatch.default_invitation_expiry_days', 3)) }}"
                                    class="mt-1.5 block w-32 rounded-xl border border-border-subtle bg-white px-3.5 py-2 text-sm tabular-nums text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                >
                                <p class="mt-1 text-[11px] text-ink-secondary">
                                    Otomatis disesuaikan bila melewati batas akhir pendaftaran lomba.
                                </p>
                                @error('expires_in_days')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex justify-end gap-2 pt-2">
                                <x-button type="button" variant="secondary" size="sm" @click="requestModalOpen = false">Batal</x-button>
                                <x-button type="submit" variant="primary" size="sm">Kirim Pengajuan</x-button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- ================================================================= -->
    <!-- MODALS KONFIRMASI AKSI BERISIKO (DESIGN §3)                       -->
    <!-- ================================================================= -->
    @if ($canSelfLeave)
        <x-confirm-modal
            name="leave-team-modal"
            title="Keluar dari Tim Ini?"
            :message="'Kamu akan keluar dari '.$team->name.' dan otomatis dikeluarkan dari ruang chat tim. Tindakan ini tidak dapat dibatalkan.'"
            variant="danger"
        >
            <form method="POST" action="{{ route('teams.leave', $team) }}">
                @csrf
                <x-button type="submit" variant="danger" size="sm">Ya, Keluar dari Tim</x-button>
            </form>
        </x-confirm-modal>
    @endif

    @if ($canCompleteTeam)
        <x-confirm-modal
            name="complete-team-modal"
            title="Tandai Tim Selesai (COMPLETED)?"
            :message="'Status '.$team->name.' akan diubah menjadi COMPLETED. Riwayat anggota tetap tersimpan sebagai arsip, seluruh permintaan tertunda dibatalkan, dan ruang chat menjadi mode hanya baca.'"
            variant="primary"
        >
            <form method="POST" action="{{ route('teams.status.update', $team) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="{{ TeamStatus::COMPLETED->value }}">
                <x-button type="submit" variant="primary" size="sm">Ya, Tandai Selesai</x-button>
            </form>
        </x-confirm-modal>
    @endif

    @if ($canDisbandTeam)
        <x-confirm-modal
            name="disband-team-modal"
            title="Bubarkan Tim Ini Permanen?"
            :message="$team->name.' beserta seluruh data kebutuhan dan ruang chatnya akan dihapus permanen. Semua permintaan tertunda akan dibatalkan.'"
            variant="danger"
        >
            <form method="POST" action="{{ route('teams.destroy', $team) }}">
                @csrf
                @method('DELETE')
                <x-button type="submit" variant="danger" size="sm">Ya, Bubarkan Tim</x-button>
            </form>
        </x-confirm-modal>
    @endif
@endsection
