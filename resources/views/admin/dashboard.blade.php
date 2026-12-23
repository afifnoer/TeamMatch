@extends('layouts.app')

@section('title', 'Dashboard & Laporan Admin — TeamMatch')

@section('breadcrumbs')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard & Laporan'],
    ]" />
@endsection

@section('content')
    @php
        use App\Enums\CompetitionStatus;
        use App\Support\DateTimeHelper;

        $todayLabel = DateTimeHelper::toDisplay(now())->locale('id')->translatedFormat('l, d M Y');
        $totalActiveUsers = $stats['students_count'] + $stats['lecturers_count'] + $stats['admins_count'];
        $studentLecturerTotal = max(1, $stats['students_count'] + $stats['lecturers_count']);
        $studentSharePct = (int) round(($stats['students_count'] / $studentLecturerTotal) * 100);
        $lecturerSharePct = max(0, 100 - $studentSharePct);
        $advisedPctClamped = min(100, max(0, (float) $stats['advised_teams_percentage']));
    @endphp

    <div class="space-y-6">
        <!-- Editorial Command Header -->
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <p class="text-xs font-medium text-ink-secondary">
                    {{ $todayLabel }} &middot; Ringkasan Operasional Platform
                </p>
                <h1 class="mt-1.5 text-2xl font-bold tracking-[-0.02em] text-ink-primary sm:text-[26px]">
                    Dashboard &amp; Laporan Platform
                </h1>
                <p class="mt-1 text-sm text-ink-secondary">
                    Kesehatan kompetisi, distribusi tim, rasio pembimbingan dosen, dan jejak audit sistem.
                </p>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <x-button :href="route('admin.competitions.index')" variant="secondary" size="sm">
                    Moderasi Kompetisi
                </x-button>
                <x-button :href="route('admin.users.create')" variant="primary" size="sm">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
                    </svg>
                    Tambah Akun
                </x-button>
            </div>
        </header>

        <!-- Forest Spotlight Anchor + Crisp Bento KPI Cards (Option B) -->
        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" aria-label="Ringkasan Metrik Platform">
            <!-- Featured Forest Card 1: Active Users -->
            <a
                href="{{ route('admin.users.index') }}"
                class="kpi-forest-card group relative flex flex-col justify-between overflow-hidden rounded-2xl p-5 text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
            >
                <div class="sidebar-dots pointer-events-none absolute inset-0 opacity-75" aria-hidden="true"></div>

                <div class="relative z-10 flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-brand-mint">Pengguna Aktif</p>
                    <span
                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white/10 text-brand-light transition-colors group-hover:bg-brand-primary group-hover:text-white"
                        aria-hidden="true"
                    >
                        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 14 14 6m0 0H7.5M14 6v6.5" />
                        </svg>
                    </span>
                </div>

                <div class="relative z-10 mt-3">
                    <p class="text-[32px] font-extrabold leading-none tracking-tight tabular-nums text-white">
                        {{ $totalActiveUsers }}
                    </p>
                    <div class="mt-3 flex h-1.5 w-full overflow-hidden rounded-full bg-black/25" aria-hidden="true">
                        <div class="bg-emerald-400" style="width: {{ $studentSharePct }}%"></div>
                        <div class="bg-brand-light/70" style="width: {{ $lecturerSharePct }}%"></div>
                    </div>
                    <p class="mt-2 text-[11px] tabular-nums text-brand-light/85">
                        {{ $stats['students_count'] }} Mhs &middot; {{ $stats['lecturers_count'] }} Dosen
                        @if ($stats['inactive_users_count'] > 0)
                            &middot; <span class="font-semibold text-amber-300">{{ $stats['inactive_users_count'] }} Nonaktif</span>
                        @endif
                    </p>
                </div>
            </a>

            <!-- Bento Card 2: Open Competitions -->
            <a
                href="{{ route('admin.competitions.index') }}"
                class="kpi-bento-card group flex flex-col justify-between rounded-2xl p-5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-ink-secondary">Kompetisi Aktif</p>
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-brand-primary ring-1 ring-inset ring-brand-primary/15 transition-colors group-hover:bg-brand-mint group-hover:text-brand-dark">
                        <x-nav-icon name="trophy" class="h-[17px] w-[17px]" />
                    </span>
                </div>

                <div class="mt-3">
                    <p class="text-[32px] font-extrabold leading-none tracking-tight tabular-nums text-brand-primary">
                        {{ $stats['open_competitions_count'] }}
                    </p>
                    <p class="mt-3 text-[11px] tabular-nums text-ink-secondary">
                        <strong class="font-semibold text-brand-dark">{{ $stats['verified_competitions_count'] }} Terverifikasi</strong> &middot; {{ $stats['closed_competitions_count'] }} Arsip
                    </p>
                </div>
            </a>

            <!-- Bento Card 3: Total Teams -->
            <a
                href="{{ route('admin.teams.index') }}"
                class="kpi-bento-card group flex flex-col justify-between rounded-2xl p-5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-ink-secondary">Total Tim Terbentuk</p>
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-slate-50 text-ink-secondary ring-1 ring-inset ring-slate-200/80 transition-colors group-hover:bg-brand-mint group-hover:text-brand-dark group-hover:ring-brand-primary/20">
                        <x-nav-icon name="users" class="h-[17px] w-[17px]" />
                    </span>
                </div>

                <div class="mt-3">
                    <p class="text-[32px] font-extrabold leading-none tracking-tight tabular-nums text-ink-primary">
                        {{ $stats['teams_count'] }}
                    </p>
                    <p class="mt-3 text-[11px] text-ink-secondary">
                        Lintas seluruh kompetisi terdaftar
                    </p>
                </div>
            </a>

            <!-- Bento Card 4: Advised Teams Ratio -->
            <a
                href="{{ route('admin.teams.index', ['has_advisor' => '1']) }}"
                class="kpi-bento-card group flex flex-col justify-between rounded-2xl p-5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-ink-secondary">Rasio Tim Ber-Dosen</p>
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-slate-50 text-ink-secondary ring-1 ring-inset ring-slate-200/80 transition-colors group-hover:bg-brand-mint group-hover:text-brand-dark group-hover:ring-brand-primary/20">
                        <svg class="h-[17px] w-[17px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342M6.75 15a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Zm0 0v-3.675A55.378 55.378 0 0 1 12 8.443m-7.007 11.55A5.981 5.981 0 0 0 6.75 15.75v-1.5" />
                        </svg>
                    </span>
                </div>

                <div class="mt-3">
                    <p class="text-[32px] font-extrabold leading-none tracking-tight tabular-nums text-brand-dark">
                        {{ number_format($stats['advised_teams_percentage'], 1) }}%
                    </p>
                    <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                        <div class="h-full rounded-full bg-brand-primary" style="width: {{ $advisedPctClamped }}%"></div>
                    </div>
                    <p class="mt-2 text-[11px] tabular-nums text-ink-secondary">
                        {{ $stats['advised_teams_count'] }} dari {{ $stats['teams_count'] }} tim didampingi dosen
                    </p>
                </div>
            </a>
        </section>

        <!-- Laporan Tim per Kompetisi (Upgraded Data Table + Stacked Distribution Bar) -->
        <section class="dashboard-panel overflow-hidden">
            <div class="flex flex-col gap-2 border-b border-slate-200/80 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-[15px] font-bold tracking-[-0.01em] text-ink-primary">Laporan Tim per Kompetisi</h2>
                    <p class="mt-0.5 text-xs text-ink-secondary">
                        Distribusi status tim (OPEN, FULL, CLOSED, COMPLETED) beserta rasio pendampingan dosen.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-[11px] text-ink-secondary">
                    <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-brand-primary" aria-hidden="true"></span> Open</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-amber-500" aria-hidden="true"></span> Full</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-slate-400" aria-hidden="true"></span> Closed/Selesai</span>
                    <a href="{{ route('admin.competitions.index') }}" class="ml-1 shrink-0 text-xs font-semibold text-brand-dark hover:underline">
                        Kelola Semua &rarr;
                    </a>
                </div>
            </div>

            @if ($competitionReports->isEmpty())
                <div class="p-6">
                    <x-empty-state
                        title="Belum ada data kompetisi"
                        description="Laporan distribusi tim akan otomatis tampil setelah kompetisi terdaftar di platform."
                    />
                </div>
            @else
                <div class="scrollbar-thin overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50/80">
                            <tr class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <th class="py-3 pr-4 pl-5">Kompetisi</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3">Distribusi</th>
                                <th class="px-3 py-3 text-right">Total</th>
                                <th class="px-3 py-3 text-right">Open</th>
                                <th class="px-3 py-3 text-right">Full</th>
                                <th class="px-3 py-3 text-right">Closed</th>
                                <th class="px-3 py-3 text-right">Selesai</th>
                                <th class="py-3 pr-5 pl-4 text-right">Ber-Dosen</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/75 bg-white">
                            @foreach ($competitionReports as $comp)
                                @php
                                    $teamsTotal = (int) $comp->teams_count;
                                    $advisedRatio = $teamsTotal > 0
                                        ? (int) round(($comp->advised_teams_count / $teamsTotal) * 100)
                                        : 0;
                                    $openPct = $teamsTotal > 0 ? round(($comp->open_teams_count / $teamsTotal) * 100, 1) : 0;
                                    $fullPct = $teamsTotal > 0 ? round(($comp->full_teams_count / $teamsTotal) * 100, 1) : 0;
                                    $otherPct = $teamsTotal > 0 ? max(0, round(100 - $openPct - $fullPct, 1)) : 0;
                                @endphp
                                <tr class="transition-colors hover:bg-slate-50/80">
                                    <td class="py-3.5 pr-4 pl-5">
                                        <div class="flex items-center gap-1.5">
                                            <a
                                                href="{{ route('admin.teams.index', ['competition_id' => $comp->id]) }}"
                                                class="font-semibold text-ink-primary transition-colors hover:text-brand-dark hover:underline"
                                            >
                                                {{ $comp->name }}
                                            </a>
                                            @if ($comp->is_verified)
                                                <span title="Terverifikasi" class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-brand-primary ring-1 ring-inset ring-brand-primary/20">
                                                    <svg class="h-2.5 w-2.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                                    </svg>
                                                </span>
                                            @endif
                                        </div>
                                        <p class="mt-0.5 text-xs text-ink-secondary">{{ $comp->organizer }}</p>
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <x-badge :variant="$comp->status === CompetitionStatus::OPEN ? 'success' : 'neutral'" dot="true">
                                            {{ $comp->status->value }}
                                        </x-badge>
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <div class="flex h-2 w-24 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                                            @if ($teamsTotal > 0)
                                                <div class="bg-brand-primary" style="width: {{ $openPct }}%"></div>
                                                <div class="bg-amber-500" style="width: {{ $fullPct }}%"></div>
                                                <div class="bg-slate-400" style="width: {{ $otherPct }}%"></div>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-3 py-3.5 text-right font-bold tabular-nums text-ink-primary">{{ $teamsTotal }}</td>
                                    <td class="px-3 py-3.5 text-right tabular-nums text-brand-dark">{{ $comp->open_teams_count }}</td>
                                    <td class="px-3 py-3.5 text-right tabular-nums text-amber-700">{{ $comp->full_teams_count }}</td>
                                    <td class="px-3 py-3.5 text-right tabular-nums text-ink-secondary">{{ $comp->closed_teams_count }}</td>
                                    <td class="px-3 py-3.5 text-right tabular-nums text-ink-secondary">{{ $comp->completed_teams_count }}</td>
                                    <td class="py-3.5 pr-5 pl-4 text-right">
                                        <div class="inline-flex items-center justify-end gap-2">
                                            <div class="hidden h-1.5 w-14 overflow-hidden rounded-full bg-slate-100 sm:block" aria-hidden="true">
                                                <div class="h-full rounded-full bg-brand-primary" style="width: {{ $advisedRatio }}%"></div>
                                            </div>
                                            <span class="text-xs font-semibold tabular-nums text-ink-primary">
                                                {{ $comp->advised_teams_count }}/{{ $teamsTotal }}
                                            </span>
                                            <span class="text-[11px] tabular-nums text-ink-secondary">({{ $advisedRatio }}%)</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($competitionReports->hasPages())
                    <div class="border-t border-slate-200/80 bg-slate-50/50 px-5 py-3">
                        {{ $competitionReports->links() }}
                    </div>
                @endif
            @endif
        </section>

        <!-- Ringkasan Aktivitas Audit Terbaru (Structured Timeline) -->
        <section class="dashboard-panel overflow-hidden">
            <div class="flex items-center justify-between gap-3 border-b border-slate-200/80 px-5 py-4">
                <div>
                    <h2 class="text-[15px] font-bold tracking-[-0.01em] text-ink-primary">Aktivitas Audit Terbaru</h2>
                    <p class="mt-0.5 text-xs text-ink-secondary">5 catatan perubahan sistem terakhir yang terekam secara permanen.</p>
                </div>
                <a href="{{ route('admin.activity-logs.index') }}" class="shrink-0 whitespace-nowrap text-xs font-semibold text-brand-dark hover:underline">
                    Audit Log Lengkap &rarr;
                </a>
            </div>

            @if ($recentLogs->isEmpty())
                <p class="px-5 py-6 text-xs text-ink-secondary">Belum ada catatan audit aktivitas.</p>
            @else
                <div class="px-5 py-4">
                    <ol class="relative space-y-4 border-l border-slate-200 pl-5">
                        @foreach ($recentLogs as $log)
                            @php
                                $actorName = $log->user?->name ?? 'Sistem';
                                $actorInitials = collect(explode(' ', trim($actorName)))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn (string $part) => strtoupper(mb_substr($part, 0, 1)))
                                    ->implode('');
                            @endphp
                            <li class="relative flex flex-wrap items-center justify-between gap-2 text-xs">
                                <span class="absolute -left-[25px] flex h-2.5 w-2.5 rounded-full bg-brand-primary ring-4 ring-white" aria-hidden="true"></span>
                                <div class="flex min-w-0 flex-wrap items-center gap-2">
                                    <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-slate-100 text-[10px] font-bold text-brand-dark">
                                        {{ $actorInitials }}
                                    </span>
                                    <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-ink-primary">
                                        {{ $log->action }}
                                    </span>
                                    <span class="text-ink-secondary">
                                        oleh <strong class="font-semibold text-ink-primary">{{ $actorName }}</strong>
                                    </span>
                                </div>
                                <span class="shrink-0 tabular-nums text-ink-secondary">
                                    {{ DateTimeHelper::formatDateTimeWib($log->created_at) }}
                                </span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endif
        </section>
    </div>
@endsection
