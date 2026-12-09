@extends('layouts.app')

@section('title', 'Dashboard Admin — TeamMatch')
@section('breadcrumb', 'Dashboard & Laporan Admin')

@section('content')
    <div class="space-y-6">
        <!-- Welcome Banner -->
        <section class="rounded-2xl border border-brand-light bg-gradient-to-r from-brand-mint to-white p-6 shadow-xs">
            <x-badge variant="success">Panel Admin</x-badge>
            <h1 class="mt-2.5 text-xl font-bold tracking-tight text-ink-primary lg:text-2xl">
                Dashboard &amp; Ringkasan Platform
            </h1>
            <p class="mt-1 text-sm text-ink-secondary">
                Halo {{ $user->name }}, pantau statistik pengguna, kompetisi aktif, dan tim yang terbentuk di seluruh platform TeamMatch.
            </p>
        </section>

        <!-- 4 KPI Cards (DESIGN §5.5) -->
        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-border-subtle bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold text-ink-secondary">Mahasiswa Aktif</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-ink-primary">{{ $stats['students_count'] }}</p>
            </div>
            <div class="rounded-2xl border border-border-subtle bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold text-ink-secondary">Dosen Pembimbing</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-ink-primary">{{ $stats['lecturers_count'] }}</p>
            </div>
            <div class="rounded-2xl border border-border-subtle bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold text-ink-secondary">Kompetisi Aktif (OPEN)</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-brand-primary">{{ $stats['open_competitions_count'] }}</p>
            </div>
            <div class="rounded-2xl border border-border-subtle bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold text-ink-secondary">Total Tim Terbentuk</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-ink-primary">{{ $stats['teams_count'] }}</p>
            </div>
        </section>

        <!-- Recent Competitions Summary -->
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <h2 class="text-base font-bold text-ink-primary">Kompetisi Terbaru</h2>
            <p class="mt-0.5 text-xs text-ink-secondary">Ringkasan awal kompetisi terdaftar sebelum modul moderasi penuh pada Fase 10.</p>

            @if ($recentCompetitions->isEmpty())
                <div class="mt-6">
                    <x-empty-state
                        title="Belum ada data kompetisi"
                        description="Data kompetisi yang terdaftar akan muncul pada tabel ringkasan ini."
                    />
                </div>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-border-subtle text-left text-sm">
                        <thead>
                            <tr class="text-xs font-semibold text-ink-secondary">
                                <th class="py-2.5 pr-4">Kompetisi</th>
                                <th class="py-2.5 pr-4">Penyelenggara</th>
                                <th class="py-2.5 pr-4">Status</th>
                                <th class="py-2.5 text-right">Total Tim</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle/70">
                            @foreach ($recentCompetitions as $competition)
                                <tr>
                                    <td class="py-3 pr-4 font-semibold text-ink-primary">{{ $competition->name }}</td>
                                    <td class="py-3 pr-4 text-ink-secondary">{{ $competition->organizer }}</td>
                                    <td class="py-3 pr-4">
                                        @if ($competition->status->value === 'OPEN')
                                            <x-badge variant="success">OPEN</x-badge>
                                        @else
                                            <x-badge variant="neutral">CLOSED</x-badge>
                                        @endif
                                    </td>
                                    <td class="py-3 text-right font-semibold tabular-nums text-ink-primary">
                                        {{ $competition->teams_count }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
