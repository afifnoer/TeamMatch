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

        $totalActiveUsers = $stats['students_count'] + $stats['lecturers_count'] + $stats['admins_count'];
    @endphp

    <div class="space-y-6">
        <!-- Clean Page Header -->
        <header class="flex flex-col gap-4 border-b border-border-subtle pb-5 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <h1 class="text-xl font-bold tracking-tight text-ink-primary sm:text-2xl">
                    Dashboard &amp; Laporan Platform
                </h1>
                <p class="mt-1 text-sm text-ink-secondary">
                    Ringkasan kesehatan kompetisi, pembentukan tim, rasio pembimbingan dosen, dan aktivitas sistem.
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

        <!-- 4 KPI Stat Cards -->
        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" aria-label="Ringkasan Metrik Platform">
            <a
                href="{{ route('admin.users.index') }}"
                class="group rounded-xl border border-border-subtle bg-white p-5 transition-colors hover:border-slate-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
            >
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-ink-secondary">Pengguna Aktif</p>
                    <svg class="h-4 w-4 text-slate-400 transition-colors group-hover:text-brand-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                    </svg>
                </div>
                <p class="mt-2.5 text-2xl font-bold tracking-tight tabular-nums text-ink-primary sm:text-[28px]">
                    {{ $totalActiveUsers }}
                </p>
                <p class="mt-2 text-xs tabular-nums text-ink-secondary">
                    {{ $stats['students_count'] }} Mahasiswa &middot; {{ $stats['lecturers_count'] }} Dosen
                    @if ($stats['inactive_users_count'] > 0)
                        &middot; <span class="font-medium text-red-600">{{ $stats['inactive_users_count'] }} Nonaktif</span>
                    @endif
                </p>
            </a>

            <a
                href="{{ route('admin.competitions.index') }}"
                class="group rounded-xl border border-border-subtle bg-white p-5 transition-colors hover:border-slate-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
            >
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-ink-secondary">Kompetisi Aktif</p>
                    <svg class="h-4 w-4 text-slate-400 transition-colors group-hover:text-brand-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 0 1-.982-3.172M9.497 14.25a7.454 7.454 0 0 0 .981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 0 0 7.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M7.73 9.728a6.726 6.726 0 0 0 2.748 1.35m8.272-6.842V4.5c0 2.108-.966 3.99-2.48 5.228m2.48-5.492a46.32 46.32 0 0 1 2.916.52 6.003 6.003 0 0 1-5.395 4.972m0 0a6.726 6.726 0 0 1-2.749 1.35m0 0a6.772 6.772 0 0 1-3.044 0" />
                    </svg>
                </div>
                <p class="mt-2.5 text-2xl font-bold tracking-tight tabular-nums text-brand-primary sm:text-[28px]">
                    {{ $stats['open_competitions_count'] }}
                </p>
                <p class="mt-2 text-xs tabular-nums text-ink-secondary">
                    {{ $stats['verified_competitions_count'] }} Terverifikasi &middot; {{ $stats['closed_competitions_count'] }} Arsip
                </p>
            </a>

            <a
                href="{{ route('admin.teams.index') }}"
                class="group rounded-xl border border-border-subtle bg-white p-5 transition-colors hover:border-slate-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
            >
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-ink-secondary">Total Tim Terbentuk</p>
                    <svg class="h-4 w-4 text-slate-400 transition-colors group-hover:text-brand-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
                    </svg>
                </div>
                <p class="mt-2.5 text-2xl font-bold tracking-tight tabular-nums text-ink-primary sm:text-[28px]">
                    {{ $stats['teams_count'] }}
                </p>
                <p class="mt-2 text-xs text-ink-secondary">
                    Lintas seluruh kompetisi terdaftar
                </p>
            </a>

            <a
                href="{{ route('admin.teams.index', ['has_advisor' => '1']) }}"
                class="group rounded-xl border border-border-subtle bg-white p-5 transition-colors hover:border-slate-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
            >
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-ink-secondary">Rasio Tim Ber-Dosen</p>
                    <svg class="h-4 w-4 text-slate-400 transition-colors group-hover:text-brand-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342M6.75 15a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Zm0 0v-3.675A55.378 55.378 0 0 1 12 8.443m-7.007 11.55A5.981 5.981 0 0 0 6.75 15.75v-1.5" />
                    </svg>
                </div>
                <p class="mt-2.5 text-2xl font-bold tracking-tight tabular-nums text-brand-dark sm:text-[28px]">
                    {{ number_format($stats['advised_teams_percentage'], 1) }}%
                </p>
                <p class="mt-2 text-xs tabular-nums text-ink-secondary">
                    {{ $stats['advised_teams_count'] }} dari {{ $stats['teams_count'] }} tim didampingi dosen
                </p>
            </a>
        </section>

        <!-- Laporan Tim per Kompetisi (Unified Table Surface) -->
        <section class="overflow-hidden rounded-xl border border-border-subtle bg-white">
            <div class="flex flex-col gap-2 border-b border-border-subtle px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-sm font-bold text-ink-primary sm:text-base">Laporan Tim per Kompetisi</h2>
                    <p class="mt-0.5 text-xs text-ink-secondary">
                        Distribusi status tim (OPEN, FULL, CLOSED, COMPLETED) beserta rasio pendampingan dosen.
                    </p>
                </div>
                <a href="{{ route('admin.competitions.index') }}" class="shrink-0 text-xs font-semibold text-brand-dark hover:underline">
                    Kelola Semua Kompetisi &rarr;
                </a>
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
                    <table class="min-w-full divide-y divide-border-subtle text-left text-sm">
                        <thead class="bg-slate-50/80">
                            <tr class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <th class="py-3 pr-4 pl-5">Kompetisi</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3 text-right">Total</th>
                                <th class="px-3 py-3 text-right">Open</th>
                                <th class="px-3 py-3 text-right">Full</th>
                                <th class="px-3 py-3 text-right">Closed</th>
                                <th class="px-3 py-3 text-right">Selesai</th>
                                <th class="py-3 pr-5 pl-4 text-right">Ber-Dosen</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle/80 bg-white">
                            @foreach ($competitionReports as $comp)
                                @php
                                    $advisedRatio = $comp->teams_count > 0
                                        ? (int) round(($comp->advised_teams_count / $comp->teams_count) * 100)
                                        : 0;
                                @endphp
                                <tr class="transition-colors hover:bg-slate-50/75">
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
                                    <td class="px-3 py-3.5 text-right font-semibold tabular-nums text-ink-primary">{{ $comp->teams_count }}</td>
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
                                                {{ $comp->advised_teams_count }}/{{ $comp->teams_count }}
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
                    <div class="border-t border-border-subtle bg-slate-50/50 px-5 py-3">
                        {{ $competitionReports->links() }}
                    </div>
                @endif
            @endif
        </section>

        <!-- Ringkasan Aktivitas Audit Terbaru -->
        <section class="overflow-hidden rounded-xl border border-border-subtle bg-white">
            <div class="flex items-center justify-between gap-3 border-b border-border-subtle px-5 py-4">
                <div>
                    <h2 class="text-sm font-bold text-ink-primary sm:text-base">Aktivitas Audit Terbaru</h2>
                    <p class="mt-0.5 text-xs text-ink-secondary">5 catatan perubahan sistem terakhir yang terekam secara permanen.</p>
                </div>
                <a href="{{ route('admin.activity-logs.index') }}" class="shrink-0 text-xs font-semibold text-brand-dark hover:underline">
                    Audit Log Lengkap &rarr;
                </a>
            </div>

            @if ($recentLogs->isEmpty())
                <p class="px-5 py-6 text-xs text-ink-secondary">Belum ada catatan audit aktivitas.</p>
            @else
                <div class="divide-y divide-border-subtle/80">
                    @foreach ($recentLogs as $log)
                        <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 text-xs transition-colors hover:bg-slate-50/75">
                            <div class="flex min-w-0 flex-wrap items-center gap-2">
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-ink-primary">
                                    {{ $log->action }}
                                </span>
                                <span class="text-ink-secondary">
                                    oleh <strong class="font-semibold text-ink-primary">{{ $log->user?->name ?? 'Sistem' }}</strong>
                                </span>
                            </div>
                            <span class="shrink-0 tabular-nums text-ink-secondary">
                                {{ DateTimeHelper::formatDateTimeWib($log->created_at) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
