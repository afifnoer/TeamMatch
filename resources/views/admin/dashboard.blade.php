@extends('layouts.app')

@section('title', 'Dashboard & Laporan Admin — TeamMatch')
@section('breadcrumb', 'Dashboard & Laporan Admin')

@section('content')
    @php
        use App\Enums\CompetitionStatus;
        use App\Support\DateTimeHelper;
    @endphp

    <div class="space-y-6">
        <!-- Welcome Banner -->
        <section class="rounded-2xl border border-brand-light bg-gradient-to-r from-brand-mint to-white p-6 shadow-xs">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <x-badge variant="success">Panel Admin</x-badge>
                    <h1 class="mt-2.5 text-xl font-extrabold tracking-tight text-ink-primary lg:text-2xl">
                        Dashboard &amp; Laporan Platform
                    </h1>
                    <p class="mt-1 text-sm text-ink-secondary">
                        Halo {{ $user->name }}, pantau kesehatan kompetisi, pembentukan tim, rasio pembimbingan dosen, dan jejak audit sistem.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route('admin.users.create') }}"
                        class="inline-flex items-center rounded-xl bg-brand-primary px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-brand-secondary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
                    >
                        + Tambah Akun
                    </a>
                    <a
                        href="{{ route('admin.competitions.index') }}"
                        class="inline-flex items-center rounded-xl border border-border-subtle bg-white px-4 py-2 text-xs font-semibold text-ink-primary transition hover:bg-surface-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
                    >
                        Moderasi Kompetisi
                    </a>
                </div>
            </div>
        </section>

        <!-- 4 KPI Cards (DESIGN §5.5) -->
        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <a href="{{ route('admin.users.index') }}" class="group rounded-2xl border border-border-subtle bg-white p-5 shadow-xs transition hover:border-brand-primary/50 hover:shadow-sm">
                <p class="text-xs font-semibold text-ink-secondary">Pengguna Aktif</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-ink-primary">
                    {{ $stats['students_count'] + $stats['lecturers_count'] + $stats['admins_count'] }}
                </p>
                <p class="mt-1.5 text-xs tabular-nums text-ink-secondary">
                    {{ $stats['students_count'] }} Mahasiswa &middot; {{ $stats['lecturers_count'] }} Dosen
                    @if ($stats['inactive_users_count'] > 0)
                        &middot; <span class="text-red-600">{{ $stats['inactive_users_count'] }} Nonaktif</span>
                    @endif
                </p>
            </a>

            <a href="{{ route('admin.competitions.index') }}" class="group rounded-2xl border border-border-subtle bg-white p-5 shadow-xs transition hover:border-brand-primary/50 hover:shadow-sm">
                <p class="text-xs font-semibold text-ink-secondary">Kompetisi Aktif (OPEN)</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-brand-primary">{{ $stats['open_competitions_count'] }}</p>
                <p class="mt-1.5 text-xs tabular-nums text-ink-secondary">
                    {{ $stats['closed_competitions_count'] }} Arsip CLOSED &middot; {{ $stats['verified_competitions_count'] }} Terverifikasi
                </p>
            </a>

            <a href="{{ route('admin.teams.index') }}" class="group rounded-2xl border border-border-subtle bg-white p-5 shadow-xs transition hover:border-brand-primary/50 hover:shadow-sm">
                <p class="text-xs font-semibold text-ink-secondary">Total Tim Terbentuk</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-ink-primary">{{ $stats['teams_count'] }}</p>
                <p class="mt-1.5 text-xs tabular-nums text-ink-secondary">
                    Lintas seluruh kompetisi terdaftar
                </p>
            </a>

            <a href="{{ route('admin.teams.index', ['has_advisor' => '1']) }}" class="group rounded-2xl border border-border-subtle bg-white p-5 shadow-xs transition hover:border-brand-primary/50 hover:shadow-sm">
                <p class="text-xs font-semibold text-ink-secondary">Rasio Tim Ber-Dosen</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-brand-dark">
                    {{ number_format($stats['advised_teams_percentage'], 1) }}%
                </p>
                <p class="mt-1.5 text-xs tabular-nums text-ink-secondary">
                    {{ $stats['advised_teams_count'] }} dari {{ $stats['teams_count'] }} tim memiliki pembimbing
                </p>
            </a>
        </section>

        <!-- Laporan Tim per Kompetisi (SRS-FR-13 Poin 5) -->
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <div class="flex flex-col gap-2 border-b border-border-subtle pb-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-bold text-ink-primary">Laporan Tim per Kompetisi</h2>
                    <p class="mt-0.5 text-xs text-ink-secondary">
                        Distribusi status tim (`OPEN`, `FULL`, `CLOSED`, `COMPLETED`) dan persentase tim yang sudah memiliki Dosen Pembimbing.
                    </p>
                </div>
                <a href="{{ route('admin.competitions.index') }}" class="text-xs font-semibold text-brand-dark hover:underline">
                    Kelola Semua Kompetisi &rarr;
                </a>
            </div>

            @if ($competitionReports->isEmpty())
                <div class="mt-6">
                    <x-empty-state
                        title="Belum ada data kompetisi"
                        description="Laporan distribusi tim akan otomatis tampil setelah kompetisi terdaftar di platform."
                    />
                </div>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-border-subtle text-left text-sm">
                        <thead>
                            <tr class="text-xs font-semibold text-ink-secondary">
                                <th class="py-2.5 pr-4">Kompetisi</th>
                                <th class="py-2.5 pr-4">Status</th>
                                <th class="py-2.5 px-2 text-right">Total</th>
                                <th class="py-2.5 px-2 text-right">OPEN</th>
                                <th class="py-2.5 px-2 text-right">FULL</th>
                                <th class="py-2.5 px-2 text-right">CLOSED</th>
                                <th class="py-2.5 px-2 text-right">COMPLETED</th>
                                <th class="py-2.5 pl-4 text-right">Ber-Dosen</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle/70">
                            @foreach ($competitionReports as $comp)
                                @php
                                    $advisedRatio = $comp->teams_count > 0
                                        ? round(($comp->advised_teams_count / $comp->teams_count) * 100)
                                        : 0;
                                @endphp
                                <tr class="transition hover:bg-surface-canvas/70">
                                    <td class="py-3 pr-4">
                                        <div class="flex items-center gap-1.5">
                                            <a href="{{ route('admin.teams.index', ['competition_id' => $comp->id]) }}" class="font-semibold text-ink-primary hover:text-brand-dark hover:underline">
                                                {{ $comp->name }}
                                            </a>
                                            @if ($comp->is_verified)
                                                <x-badge variant="success">&#10003;</x-badge>
                                            @endif
                                        </div>
                                        <p class="text-xs text-ink-secondary">{{ $comp->organizer }}</p>
                                    </td>
                                    <td class="py-3 pr-4">
                                        <x-badge :variant="$comp->status === CompetitionStatus::OPEN ? 'success' : 'neutral'">
                                            {{ $comp->status->value }}
                                        </x-badge>
                                    </td>
                                    <td class="py-3 px-2 text-right font-bold tabular-nums text-ink-primary">{{ $comp->teams_count }}</td>
                                    <td class="py-3 px-2 text-right tabular-nums text-brand-dark">{{ $comp->open_teams_count }}</td>
                                    <td class="py-3 px-2 text-right tabular-nums text-amber-700">{{ $comp->full_teams_count }}</td>
                                    <td class="py-3 px-2 text-right tabular-nums text-ink-secondary">{{ $comp->closed_teams_count }}</td>
                                    <td class="py-3 px-2 text-right tabular-nums text-ink-secondary">{{ $comp->completed_teams_count }}</td>
                                    <td class="py-3 pl-4 text-right">
                                        <span class="text-xs font-semibold tabular-nums text-ink-primary">
                                            {{ $comp->advised_teams_count }}/{{ $comp->teams_count }}
                                        </span>
                                        <span class="ml-1 text-[11px] tabular-nums text-ink-secondary">({{ $advisedRatio }}%)</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($competitionReports->hasPages())
                    <div class="mt-4 border-t border-border-subtle pt-4">
                        {{ $competitionReports->links() }}
                    </div>
                @endif
            @endif
        </section>

        <!-- Ringkasan Aktivitas Audit Terbaru -->
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <div class="flex items-center justify-between gap-2 border-b border-border-subtle pb-4">
                <div>
                    <h2 class="text-base font-bold text-ink-primary">Aktivitas Audit Terbaru</h2>
                    <p class="mt-0.5 text-xs text-ink-secondary">Rekaman immutable 5 aktivitas terakhir di platform.</p>
                </div>
                <a href="{{ route('admin.activity-logs.index') }}" class="text-xs font-semibold text-brand-dark hover:underline">
                    Buka Audit Log Lengkap &rarr;
                </a>
            </div>

            @if ($recentLogs->isEmpty())
                <p class="mt-4 text-xs text-ink-secondary">Belum ada catatan audit aktivitas.</p>
            @else
                <div class="mt-3 divide-y divide-border-subtle/70">
                    @foreach ($recentLogs as $log)
                        <div class="flex flex-wrap items-center justify-between gap-2 py-2.5 text-xs">
                            <div class="flex items-center gap-2">
                                <span class="rounded-md bg-surface-canvas px-2 py-0.5 font-mono text-[11px] font-semibold text-ink-primary">{{ $log->action }}</span>
                                <span class="text-ink-secondary">oleh <strong class="text-ink-primary">{{ $log->user?->name ?? 'Sistem' }}</strong></span>
                            </div>
                            <span class="tabular-nums text-ink-secondary">{{ DateTimeHelper::formatDateTimeWib($log->created_at) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
