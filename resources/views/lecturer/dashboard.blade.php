@extends('layouts.app')

@section('title', 'Dashboard Dosen — TeamMatch')
@section('breadcrumb', 'Dashboard Dosen Pembimbing')

@section('content')
    <div class="space-y-6">
        <!-- Welcome Banner -->
        <section class="rounded-2xl border border-brand-light bg-gradient-to-r from-brand-mint to-white p-6 shadow-xs">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <x-badge variant="success">Portal Dosen Pembimbing</x-badge>
                    <h1 class="mt-2.5 text-xl font-bold tracking-tight text-ink-primary lg:text-2xl">
                        Selamat Datang, {{ $user->name }}
                    </h1>
                    <p class="mt-1 text-sm text-ink-secondary">
                        Pantau pengajuan pembimbingan masuk, tim bimbingan aktif, dan ketersediaan bimbingan Anda.
                    </p>
                </div>

                <div>
                    @if ($advisingStatus->value === 'AVAILABLE')
                        <x-badge variant="success">Status: Bersedia Membimbing</x-badge>
                    @else
                        <x-badge variant="neutral">Status: Penuh</x-badge>
                    @endif
                </div>
            </div>
        </section>

        <!-- Summary Metrics -->
        <section class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-border-subtle bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold text-ink-secondary">Pengajuan Masuk</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-amber-600">{{ $pendingRequestsCount }}</p>
                <p class="mt-1 text-xs text-ink-secondary">Menunggu konfirmasi pembimbingan</p>
            </div>

            <div class="rounded-2xl border border-border-subtle bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold text-ink-secondary">Tim Aktif Dibimbing</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-brand-primary">{{ $activeAdvisedTeamsCount }}</p>
                <p class="mt-1 text-xs text-ink-secondary">Tim kompetisi yang sedang berjalan</p>
            </div>

            <div class="rounded-2xl border border-border-subtle bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold text-ink-secondary">Kompetisi Aktif</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-ink-primary">{{ $openCompetitionsCount }}</p>
                <p class="mt-1 text-xs text-ink-secondary">Kompetisi berstatus OPEN saat ini</p>
            </div>
        </section>

        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <h2 class="text-base font-bold text-ink-primary">Ringkasan Portal Dosen</h2>
            <p class="mt-1 text-sm text-ink-secondary">
                Fitur pengelolaan pengajuan bimbingan, saklar status ketersediaan cepat, dan daftar tim bimbingan lengkap akan aktif penuh pada Fase 8.
            </p>
        </section>
    </div>
@endsection
