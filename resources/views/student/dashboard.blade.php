@extends('layouts.app')

@section('title', 'Dashboard Mahasiswa — TeamMatch')

@section('breadcrumbs')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard'],
    ]" />
@endsection

@section('content')
    @php
        use App\Enums\TeamStatus;
        use App\Support\DateTimeHelper;

        $nowWib = DateTimeHelper::toDisplay(now());
        $todayLabel = $nowWib->locale('id')->translatedFormat('l, d M Y');
        $isProfileReady = $profileCompletion >= $minCompletion;
        $clampedCompletion = min(100, max(0, $profileCompletion));
        $memberActiveTeamsCount = max(0, $activeTeamsCount - $leaderActiveTeamsCount);
        $totalPendingRecruitment = $pendingInvitationsCount + $pendingJoinRequestsCount;
        $studentProdi = $user->studentProfile?->prodi;
        $studentSemester = $user->studentProfile?->semester;
    @endphp

    <div class="space-y-6">
        <!-- Editorial Command Header -->
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-ink-secondary">
                    <span>{{ $todayLabel }}</span>
                    @if ($studentProdi)
                        <span class="text-slate-300" aria-hidden="true">&middot;</span>
                        <span>
                            {{ $studentProdi }}@if ($studentSemester) &middot; Semester {{ $studentSemester }}@endif
                        </span>
                    @endif
                </div>
                <h1 class="mt-1.5 text-2xl font-bold tracking-[-0.02em] text-ink-primary sm:text-[26px]">
                    Halo, {{ $user->name }}
                </h1>
                <p class="mt-1 text-sm text-ink-secondary">
                    Ringkasan kecocokan tim, progres tim aktif, dan tenggat kompetisi terdekat.
                </p>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <x-button :href="route('competitions.index')" variant="secondary" size="sm">
                    Jelajahi Lomba
                </x-button>
                <x-button :href="route('teams.explore')" variant="primary" size="sm">
                    <x-nav-icon name="search" class="h-3.5 w-3.5" />
                    Cari Tim &amp; Rekomendasi
                </x-button>
            </div>
        </header>

        <!-- Conditional Actionable Alerts -->
        @if (! $user->hasVerifiedEmail() || ! $isProfileReady)
            <div class="space-y-2.5">
                @if (! $user->hasVerifiedEmail())
                    <div class="flex flex-col gap-3 rounded-xl border border-amber-200/90 bg-amber-50/75 px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-start gap-3">
                            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700" aria-hidden="true">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-xs font-bold text-amber-950 sm:text-sm">Email Anda Belum Diverifikasi</p>
                                <p class="mt-0.5 text-xs text-amber-800/90">
                                    Verifikasi email diperlukan sebelum Anda dapat mengunggah lomba, membentuk tim, atau mengirim lamaran.
                                </p>
                            </div>
                        </div>
                        <x-button :href="route('verification.notice')" variant="secondary" size="sm" class="shrink-0">
                            Verifikasi Sekarang
                        </x-button>
                    </div>
                @endif

                @if (! $isProfileReady)
                    <div class="flex flex-col gap-3 rounded-xl border border-amber-200/90 bg-amber-50/75 px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-start gap-3">
                            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700" aria-hidden="true">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-xs font-bold text-amber-950 sm:text-sm">
                                    Kelengkapan Profil {{ $profileCompletion }}% (Minimal {{ $minCompletion }}%)
                                </p>
                                <p class="mt-0.5 text-xs text-amber-800/90">
                                    Lengkapi keahlian, minat, dan jadwal ketersediaan agar mesin rekomendasi dapat mencocokkan tim terbaik untukmu.
                                </p>
                            </div>
                        </div>
                        <x-button :href="route('student.profile.edit')" variant="primary" size="sm" class="shrink-0">
                            Lengkapi Profil &rarr;
                        </x-button>
                    </div>
                @endif
            </div>
        @endif

        <!-- Crisp Bento KPI Cards -->
        <section class="grid gap-4 sm:grid-cols-3" aria-label="Ringkasan Akun Mahasiswa">
            <!-- Bento Card 1: Profile Completion -->
            <a
                href="{{ route('student.profile.edit') }}"
                class="kpi-bento-card group flex flex-col justify-between rounded-2xl p-5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-ink-secondary">Kelengkapan Profil</p>
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl ring-1 ring-inset transition-colors {{ $isProfileReady ? 'bg-emerald-50 text-brand-primary ring-brand-primary/15 group-hover:bg-brand-mint group-hover:text-brand-dark' : 'bg-amber-50 text-amber-600 ring-amber-200/70 group-hover:bg-amber-100' }}">
                        <x-nav-icon name="user" class="h-[17px] w-[17px]" />
                    </span>
                </div>

                <div class="mt-3">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[32px] font-extrabold leading-none tracking-tight tabular-nums {{ $isProfileReady ? 'text-ink-primary' : 'text-amber-700' }}">
                            {{ $profileCompletion }}%
                        </p>
                        <x-badge :variant="$isProfileReady ? 'success' : 'warning'" dot="true">
                            {{ $isProfileReady ? 'Siap Tanding' : 'Perlu Dilengkapi' }}
                        </x-badge>
                    </div>
                    <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                        <div
                            class="h-full rounded-full transition-all duration-300 {{ $isProfileReady ? 'bg-brand-primary' : 'bg-amber-500' }}"
                            style="width: {{ $clampedCompletion }}%"
                        ></div>
                    </div>
                    <div class="mt-2.5 flex items-center justify-between gap-2">
                        <span class="truncate text-[11px] font-medium text-ink-secondary">
                            {{ $isProfileReady ? 'Siap rekomendasi & gabung tim' : 'Minimal '.$minCompletion.'% untuk rekomendasi' }}
                        </span>
                        <span class="shrink-0 text-xs font-semibold text-brand-dark opacity-0 transition-opacity group-hover:opacity-100">
                            Edit &rarr;
                        </span>
                    </div>
                </div>
            </a>

            <!-- Bento Card 2: Active Teams -->
            <a
                href="{{ route('teams.my') }}"
                class="kpi-bento-card group flex flex-col justify-between rounded-2xl p-5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-ink-secondary">Tim Aktif</p>
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-slate-50 text-ink-secondary ring-1 ring-inset ring-slate-200/80 transition-colors group-hover:bg-brand-mint group-hover:text-brand-dark group-hover:ring-brand-primary/20">
                        <x-nav-icon name="users" class="h-[17px] w-[17px]" />
                    </span>
                </div>

                <div class="mt-3">
                    <div class="flex items-baseline gap-2">
                        <p class="text-[32px] font-extrabold leading-none tracking-tight tabular-nums text-ink-primary">
                            {{ $activeTeamsCount }}
                        </p>
                        <span class="text-xs font-medium text-ink-secondary">kompetisi berjalan</span>
                    </div>
                    <div class="mt-3.5 flex items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold tabular-nums">
                            @if ($activeTeamsCount > 0)
                                @if ($leaderActiveTeamsCount > 0)
                                    <span class="rounded-md bg-emerald-50 px-2 py-0.5 text-brand-dark">
                                        {{ $leaderActiveTeamsCount }} Ketua
                                    </span>
                                @endif
                                @if ($memberActiveTeamsCount > 0)
                                    <span class="rounded-md bg-slate-100 px-2 py-0.5 text-slate-700">
                                        {{ $memberActiveTeamsCount }} Anggota
                                    </span>
                                @endif
                            @else
                                <span class="font-medium text-ink-secondary">Belum ada tim aktif</span>
                            @endif
                        </div>
                        <span class="shrink-0 text-xs font-semibold text-brand-dark opacity-0 transition-opacity group-hover:opacity-100">
                            Lihat &rarr;
                        </span>
                    </div>
                </div>
            </a>

            <!-- Bento Card 3: Pending Recruitment -->
            <a
                href="{{ route('recruitment.index') }}"
                class="kpi-bento-card group flex flex-col justify-between rounded-2xl p-5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-ink-secondary">Rekrutmen Menunggu</p>
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl ring-1 ring-inset transition-colors {{ $pendingInvitationsCount > 0 ? 'bg-amber-50 text-amber-600 ring-amber-200/70 group-hover:bg-amber-100' : 'bg-slate-50 text-ink-secondary ring-slate-200/80 group-hover:bg-brand-mint group-hover:text-brand-dark group-hover:ring-brand-primary/20' }}">
                        <x-nav-icon name="inbox" class="h-[17px] w-[17px]" />
                    </span>
                </div>

                <div class="mt-3">
                    <div class="flex items-baseline gap-2">
                        <p class="text-[32px] font-extrabold leading-none tracking-tight tabular-nums text-ink-primary">
                            {{ $totalPendingRecruitment }}
                        </p>
                        <span class="text-xs font-medium text-ink-secondary">
                            {{ $totalPendingRecruitment > 0 ? 'perlu tindak lanjut' : 'tidak ada antrean' }}
                        </span>
                    </div>
                    <div class="mt-3.5 flex items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold tabular-nums">
                            <span class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 {{ $pendingInvitationsCount > 0 ? 'bg-amber-50 text-amber-800' : 'bg-slate-100 text-slate-600' }}">
                                @if ($pendingInvitationsCount > 0)
                                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500" aria-hidden="true"></span>
                                @endif
                                {{ $pendingInvitationsCount }} Undangan
                            </span>
                            <span class="rounded-md bg-slate-100 px-2 py-0.5 text-slate-600">
                                {{ $pendingJoinRequestsCount }} Lamaran
                            </span>
                        </div>
                        <span class="shrink-0 text-xs font-semibold text-brand-dark opacity-0 transition-opacity group-hover:opacity-100">
                            Tinjau &rarr;
                        </span>
                    </div>
                </div>
            </a>
        </section>

        <!-- Asymmetric 12-Column Workspace -->
        <div class="grid items-start gap-6 lg:grid-cols-12">
            <!-- Left 7 Columns: Top Recommendations + Actionable Active Teams -->
            <div class="min-w-0 space-y-6 lg:col-span-7">
                <!-- Panel 1: Rekomendasi Tim Teratas -->
                <section class="dashboard-panel min-w-0 overflow-hidden">
                    <div class="flex items-start justify-between gap-3 border-b border-slate-200/80 px-5 py-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-[15px] font-bold tracking-[-0.01em] text-ink-primary">
                                    Rekomendasi Tim Teratas
                                </h2>
                                @if ($recommendedCompetition)
                                    <span class="max-w-full truncate rounded-md bg-brand-mint/80 px-2 py-0.5 text-[11px] font-semibold text-brand-dark sm:max-w-[240px]" title="{{ $recommendedCompetition->name }}">
                                        {{ $recommendedCompetition->name }}
                                    </span>
                                @elseif ($topRecommendations->isNotEmpty())
                                    <span class="rounded-md bg-brand-mint/80 px-2 py-0.5 text-[11px] font-semibold text-brand-dark">
                                        Lintas Semua Lomba
                                    </span>
                                @endif
                            </div>
                            <p class="mt-0.5 text-xs text-ink-secondary">
                                Dihitung otomatis dari keahlian, minat, jadwal, prodi, dan pengalamanmu.
                            </p>
                        </div>
                        <a href="{{ route('teams.explore') }}" class="shrink-0 whitespace-nowrap text-xs font-semibold text-brand-dark hover:underline">
                            Lihat Semua &rarr;
                        </a>
                    </div>

                    @if (! $isProfileReady)
                        <div class="p-6">
                            <x-empty-state
                                title="Profil belum memenuhi ambang {{ $minCompletion }}%"
                                description="Lengkapi keahlian, minat, dan jadwal di halaman Profil Saya untuk melihat daftar rekomendasi tim paling cocok."
                            >
                                <x-button :href="route('student.profile.edit')" variant="primary" size="sm">
                                    Lengkapi Profil Sekarang
                                </x-button>
                            </x-empty-state>
                        </div>
                    @elseif ($topRecommendations->isEmpty())
                        <div class="p-6">
                            <x-empty-state
                                title="Belum ada rekomendasi tim baru"
                                description="Belum ada tim terbuka di kompetisi yang belum kamu ikuti, atau kamu sudah tergabung di seluruh kompetisi aktif."
                            >
                                <x-button :href="route('teams.explore', ['tab' => 'all'])" variant="secondary" size="sm">
                                    Jelajahi Semua Tim
                                </x-button>
                            </x-empty-state>
                        </div>
                    @else
                        <div class="divide-y divide-slate-200/75">
                            @foreach ($topRecommendations as $rec)
                                @php
                                    $recTeam = $rec['team'];
                                    $scoreInt = (int) round((float) $rec['score']);
                                    $scoreVariant = $scoreInt >= 75 ? 'success' : ($scoreInt >= 50 ? 'warning' : 'neutral');
                                    $scoreBarClass = $scoreInt >= 75 ? 'bg-brand-primary' : ($scoreInt >= 50 ? 'bg-amber-500' : 'bg-slate-400');
                                    $activeCount = (int) ($recTeam->active_members_count ?? 1);
                                    $maxMembers = max(1, (int) $recTeam->max_members);
                                    $remainingSlots = max(0, $maxMembers - $activeCount);
                                    $slotPercent = min(100, (int) round(($activeCount / $maxMembers) * 100));
                                @endphp
                                <article class="group p-5 transition-colors hover:bg-slate-50/80">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div class="min-w-0 flex-1">
                                            <h3 class="truncate text-sm font-bold text-ink-primary">
                                                <a href="{{ route('teams.public.show', $recTeam) }}" class="transition-colors hover:text-brand-dark hover:underline">
                                                    {{ $recTeam->name }}
                                                </a>
                                            </h3>
                                            <p class="mt-0.5 truncate text-xs text-ink-secondary">
                                                {{ $recTeam->competition->name }}
                                            </p>
                                        </div>
                                        <div class="shrink-0 text-right">
                                            <x-badge :variant="$scoreVariant" class="tabular-nums font-bold">
                                                {{ $scoreInt }}% Match
                                            </x-badge>
                                            <div class="mt-1.5 ml-auto h-1 w-20 overflow-hidden rounded-full bg-slate-200/80" aria-hidden="true">
                                                <div class="h-full rounded-full {{ $scoreBarClass }}" style="width: {{ min(100, max(0, $scoreInt)) }}%"></div>
                                            </div>
                                        </div>
                                    </div>

                                    @if (! empty($rec['reasons']))
                                        <div class="mt-3 flex flex-wrap gap-1.5">
                                            @foreach (array_slice($rec['reasons'], 0, 2) as $reason)
                                                <span class="inline-flex items-center gap-1 rounded-lg bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-700 ring-1 ring-inset ring-slate-200/80">
                                                    <svg class="h-3.5 w-3.5 shrink-0 text-brand-primary" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                                    </svg>
                                                    <span>{{ $reason }}</span>
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif

                                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3">
                                        <div class="flex items-center gap-2.5">
                                            <div class="h-1.5 w-24 overflow-hidden rounded-full bg-slate-200/80" aria-hidden="true">
                                                <div class="h-full rounded-full bg-brand-dark" style="width: {{ $slotPercent }}%"></div>
                                            </div>
                                            <span class="text-xs font-medium tabular-nums text-ink-secondary">
                                                <strong class="font-semibold text-ink-primary">{{ $activeCount }}/{{ $maxMembers }}</strong> Anggota
                                                @if ($remainingSlots > 0)
                                                    &middot; <span class="font-semibold text-brand-dark">Sisa {{ $remainingSlots }} slot</span>
                                                @endif
                                            </span>
                                        </div>
                                        <a href="{{ route('teams.public.show', $recTeam) }}" class="text-xs font-semibold text-brand-dark hover:underline">
                                            Lihat Detail &amp; Gabung &rarr;
                                        </a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </section>

                <!-- Panel 2: Tim Aktif Saya -->
                <section class="dashboard-panel overflow-hidden" aria-label="Tim Aktif Saya">
                    <div class="flex items-center justify-between gap-3 border-b border-slate-200/80 px-5 py-4">
                        <div>
                            <h2 class="text-[15px] font-bold tracking-[-0.01em] text-ink-primary">Tim Aktif Saya</h2>
                            <p class="mt-0.5 text-xs text-ink-secondary">Akses cepat ruang kerja dan chat tim yang sedang kamu ikuti.</p>
                        </div>
                        <a href="{{ route('teams.my') }}" class="shrink-0 whitespace-nowrap text-xs font-semibold text-brand-dark hover:underline">
                            Semua Tim &rarr;
                        </a>
                    </div>

                    @if ($activeTeams->isEmpty())
                        <div class="p-6">
                            <x-empty-state
                                title="Belum bergabung di tim aktif"
                                description="Mulai buat tim barumu sendiri atau lamar posisi terbuka pada tim yang sesuai keahlianmu."
                            >
                                <div class="flex flex-wrap items-center justify-center gap-2">
                                    <x-button :href="route('teams.explore')" variant="secondary" size="sm">
                                        Cari Tim
                                    </x-button>
                                    @if (Route::has('teams.create'))
                                        <x-button :href="route('teams.create')" variant="primary" size="sm">
                                            Buat Tim Baru
                                        </x-button>
                                    @endif
                                </div>
                            </x-empty-state>
                        </div>
                    @else
                        <div class="divide-y divide-slate-200/75">
                            @foreach ($activeTeams as $team)
                                @php
                                    $isLeader = (int) $team->leader_id === (int) $user->id;
                                    $membersCount = (int) ($team->active_members_count ?? 1);
                                    $maxCount = max(1, (int) $team->max_members);
                                    $fillPct = min(100, (int) round(($membersCount / $maxCount) * 100));
                                    $statusVariant = match ($team->status) {
                                        TeamStatus::OPEN => 'success',
                                        TeamStatus::FULL => 'warning',
                                        default => 'neutral',
                                    };
                                @endphp
                                <div class="flex flex-col gap-3 px-5 py-4 transition-colors hover:bg-slate-50/80 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <a href="{{ route('teams.show', $team) }}" class="truncate text-sm font-bold text-ink-primary transition-colors hover:text-brand-dark hover:underline">
                                                {{ $team->name }}
                                            </a>
                                            <x-badge :variant="$isLeader ? 'success' : 'neutral'">
                                                {{ $isLeader ? 'Ketua Tim' : 'Anggota' }}
                                            </x-badge>
                                            <x-badge :variant="$statusVariant">
                                                {{ $team->status->value }}
                                            </x-badge>
                                        </div>
                                        <p class="mt-1 truncate text-xs text-ink-secondary">
                                            {{ $team->competition?->name }}
                                        </p>
                                        <div class="mt-2 flex items-center gap-2">
                                            <div class="h-1.5 w-20 overflow-hidden rounded-full bg-slate-200/80" aria-hidden="true">
                                                <div class="h-full rounded-full {{ $team->status === TeamStatus::FULL ? 'bg-amber-500' : 'bg-brand-primary' }}" style="width: {{ $fillPct }}%"></div>
                                            </div>
                                            <span class="text-[11px] font-medium tabular-nums text-ink-secondary">
                                                {{ $membersCount }}/{{ $maxCount }} Anggota
                                            </span>
                                        </div>
                                    </div>

                                    <div class="flex shrink-0 items-center gap-2">
                                        @if ($team->conversation && Route::has('chat.show'))
                                            <a
                                                href="{{ route('chat.show', $team->conversation) }}"
                                                class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-border-subtle bg-white px-2.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50 hover:text-ink-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                                            >
                                                <x-nav-icon name="chat" class="h-3.5 w-3.5 text-brand-primary" />
                                                Chat
                                            </a>
                                        @endif
                                        <a
                                            href="{{ route('teams.show', $team) }}"
                                            class="inline-flex h-8 items-center rounded-lg bg-slate-100 px-3 text-xs font-semibold text-ink-primary transition-colors hover:bg-brand-mint hover:text-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                                        >
                                            {{ $isLeader ? 'Kelola' : 'Buka Tim' }} &rarr;
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>

            <!-- Right 5 Columns: Kompetisi Segera Tutup (Calendar Date Blocks) -->
            <section class="dashboard-panel min-w-0 overflow-hidden lg:col-span-5">
                <div class="flex items-center justify-between gap-2 border-b border-slate-200/80 px-5 py-4">
                    <div>
                        <h2 class="text-[15px] font-bold tracking-[-0.01em] text-ink-primary">Kompetisi Segera Tutup</h2>
                        <p class="mt-0.5 text-xs text-ink-secondary">Lomba aktif dengan batas daftar terdekat.</p>
                    </div>
                    <a href="{{ route('competitions.index') }}" class="shrink-0 whitespace-nowrap text-xs font-semibold text-brand-dark hover:underline">
                        Katalog &rarr;
                    </a>
                </div>

                @if ($upcomingCompetitions->isEmpty())
                    <div class="p-6">
                        <x-empty-state
                            title="Belum ada kompetisi aktif"
                            description="Daftar kompetisi aktif yang tersedia akan tampil otomatis di sini."
                        />
                    </div>
                @else
                    <div class="divide-y divide-slate-200/75">
                        @foreach ($upcomingCompetitions as $competition)
                            @php
                                $isUrgent = DateTimeHelper::isDeadlineUrgent($competition->registration_end);
                                $deadlineWib = DateTimeHelper::toDisplay($competition->registration_end);
                                $monthShort = strtoupper($deadlineWib->locale('id')->translatedFormat('M'));
                                $dayNumber = $deadlineWib->format('d');
                                $daysLeft = (int) floor($nowWib->diffInDays($deadlineWib, false));
                                $countdownLabel = match (true) {
                                    $daysLeft < 0 => 'Tenggat lewat',
                                    $daysLeft === 0 => 'Berakhir hari ini',
                                    $daysLeft <= 7 => $daysLeft.' hari lagi',
                                    default => DateTimeHelper::formatDateWib($competition->registration_end),
                                };
                            @endphp
                            <a
                                href="{{ route('competitions.show', $competition) }}"
                                class="group flex items-start gap-3.5 px-5 py-4 transition-colors hover:bg-slate-50/85 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-primary"
                            >
                                <!-- Calendar Date Block -->
                                <div
                                    class="flex w-12 shrink-0 flex-col items-center justify-center overflow-hidden rounded-xl border text-center {{ $isUrgent ? 'border-amber-200 bg-amber-50/80' : 'border-slate-200 bg-slate-50' }}"
                                    aria-hidden="true"
                                >
                                    <span class="w-full py-0.5 text-[10px] font-bold uppercase tracking-wider {{ $isUrgent ? 'bg-amber-500 text-white' : 'bg-slate-200/75 text-slate-600' }}">
                                        {{ $monthShort }}
                                    </span>
                                    <span class="py-1.5 text-base font-extrabold leading-none tabular-nums {{ $isUrgent ? 'text-amber-900' : 'text-ink-primary' }}">
                                        {{ $dayNumber }}
                                    </span>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <h3 class="text-[13.5px] font-bold leading-snug text-ink-primary transition-colors group-hover:text-brand-dark">
                                            {{ $competition->name }}
                                        </h3>
                                        @if ($competition->is_verified)
                                            <span title="Terverifikasi" class="mt-0.5 inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-brand-primary ring-1 ring-inset ring-brand-primary/25">
                                                <svg class="h-2.5 w-2.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                    <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                                </svg>
                                            </span>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 truncate text-xs text-ink-secondary">{{ $competition->organizer }}</p>
                                    <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2">
                                        <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold tabular-nums {{ $isUrgent ? 'text-amber-700' : 'text-ink-secondary' }}">
                                            @if ($isUrgent)
                                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500" aria-hidden="true"></span>
                                            @endif
                                            {{ $countdownLabel }}
                                        </span>
                                        <span class="rounded-md px-2 py-0.5 text-[11px] font-semibold tabular-nums {{ $competition->open_teams_count > 0 ? 'bg-brand-mint/80 text-brand-dark' : 'bg-slate-100 text-slate-600' }}">
                                            {{ $competition->open_teams_count }} Tim Terbuka
                                        </span>
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
