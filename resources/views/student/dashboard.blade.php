@extends('layouts.app')

@section('title', 'Dashboard Mahasiswa — TeamMatch')
@section('breadcrumb', 'Dashboard Mahasiswa')

@section('content')
    <div class="space-y-6">
        <!-- Welcome Banner (DESIGN §5.3) -->
        <section class="rounded-2xl border border-brand-light bg-gradient-to-r from-brand-mint to-white p-6 shadow-xs">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <x-badge variant="success">Portal Mahasiswa</x-badge>
                    <h1 class="mt-2.5 text-xl font-bold tracking-tight text-ink-primary lg:text-2xl">
                        Halo, {{ $user->name }}!
                    </h1>
                    <p class="mt-1 text-sm text-ink-secondary">
                        Siap membangun tim kompetisi impian? Pantau kelengkapan profil, tim aktif, dan lomba terbaru di sini.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2.5">
                    @if (Route::has('student.profile.edit'))
                        <x-button :href="route('student.profile.edit')" variant="primary" size="sm">
                            Kelola Profil
                        </x-button>
                    @endif
                    <x-button :href="route('landing').'#lomba'" variant="outline" size="sm">
                        Jelajahi Lomba
                    </x-button>
                </div>
            </div>
        </section>

        <!-- Email Verification Warning -->
        @if (! $user->hasVerifiedEmail())
            <div class="flex flex-col gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                        </svg>
                    </span>
                    <div>
                        <p class="text-sm font-bold text-amber-900">Email Anda Belum Diverifikasi</p>
                        <p class="mt-0.5 text-xs text-amber-800">
                            Verifikasi email diperlukan sebelum Anda dapat mengunggah lomba, membentuk tim, atau mengirim lamaran.
                        </p>
                    </div>
                </div>
                <x-button :href="route('verification.notice')" variant="secondary" size="sm" class="shrink-0">
                    Verifikasi Sekarang
                </x-button>
            </div>
        @endif

        <!-- Profile Completion < 70% Banner -->
        @if ($profileCompletion < $minCompletion)
            <div class="flex flex-col gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm font-bold text-amber-900">
                        Kelengkapan Profil Anda {{ $profileCompletion }}% (Minimal {{ $minCompletion }}%)
                    </p>
                    <p class="mt-0.5 text-xs text-amber-800">
                        Lengkapi keahlian, minat, dan jadwal ketersediaan agar mesin rekomendasi dapat mencocokkan tim terbaik untukmu.
                    </p>
                </div>
                @if (Route::has('student.profile.edit'))
                    <x-button :href="route('student.profile.edit')" variant="primary" size="sm" class="shrink-0">
                        Lengkapi Profil
                    </x-button>
                @else
                    <x-badge variant="warning">Segera di Fase 3</x-badge>
                @endif
            </div>
        @endif

        <!-- Summary KPI Cards -->
        <section class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-border-subtle bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold text-ink-secondary">Kelengkapan Profil</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums {{ $profileCompletion >= $minCompletion ? 'text-brand-primary' : 'text-amber-600' }}">
                    {{ $profileCompletion }}%
                </p>
                <p class="mt-1 text-xs text-ink-secondary">Ambang siap tanding {{ $minCompletion }}%</p>
            </div>

            <div class="rounded-2xl border border-border-subtle bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold text-ink-secondary">Tim Aktif</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-ink-primary">{{ $activeTeamsCount }}</p>
                <p class="mt-1 text-xs text-ink-secondary">Keanggotaan aktif di lomba berjalan</p>
            </div>

            <div class="rounded-2xl border border-border-subtle bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold text-ink-secondary">Rekrutmen Menunggu</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-ink-primary">
                    {{ $pendingInvitationsCount + $pendingJoinRequestsCount }}
                </p>
                <p class="mt-1 text-xs text-ink-secondary">
                    {{ $pendingInvitationsCount }} undangan &middot; {{ $pendingJoinRequestsCount }} lamaran
                </p>
            </div>
        </section>

        <!-- Upcoming Open Competitions -->
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-ink-primary">Kompetisi Segera Tutup</h2>
                    <p class="mt-0.5 text-xs text-ink-secondary">Lomba berstatus OPEN dengan batas pendaftaran terdekat.</p>
                </div>
                <x-badge variant="success">{{ $upcomingCompetitions->count() }} Lomba</x-badge>
            </div>

            @if ($upcomingCompetitions->isEmpty())
                <div class="mt-6">
                    <x-empty-state
                        title="Belum ada kompetisi aktif"
                        description="Daftar kompetisi aktif yang tersedia akan tampil otomatis di sini."
                    />
                </div>
            @else
                <div class="mt-5 grid gap-4 md:grid-cols-3">
                    @foreach ($upcomingCompetitions as $competition)
                        <x-competition-card :competition="$competition" />
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
