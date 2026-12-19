@extends('layouts.app')

@section('title', 'Dashboard Mahasiswa — TeamMatch')
@section('breadcrumb', 'Dashboard Mahasiswa')

@section('content')
    @php
        use App\Support\DateTimeHelper;
    @endphp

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
                        Siap membangun tim kompetisi impian? Pantau rekomendasi tim teratas, kelengkapan profil, dan lomba terbaru di sini.
                    </p>
                </div>
                <div class="flex shrink-0 flex-wrap gap-2.5">
                    <x-button :href="route('teams.explore')" variant="primary" size="sm">
                        Cari Tim &amp; Rekomendasi
                    </x-button>
                    <x-button :href="route('competitions.index')" variant="outline" size="sm">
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
                <x-button :href="route('student.profile.edit')" variant="primary" size="sm" class="shrink-0">
                    Lengkapi Profil
                </x-button>
            </div>
        @endif

        <!-- Summary KPI Cards -->
        <section class="grid gap-4 sm:grid-cols-3">
            <a href="{{ route('student.profile.edit') }}" class="group rounded-2xl border border-border-subtle bg-white p-5 shadow-xs transition hover:border-brand-primary/40 hover:shadow-sm">
                <p class="text-xs font-semibold text-ink-secondary">Kelengkapan Profil</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums {{ $profileCompletion >= $minCompletion ? 'text-brand-primary' : 'text-amber-600' }}">
                    {{ $profileCompletion }}%
                </p>
                <p class="mt-1 text-xs text-ink-secondary">Ambang siap tanding {{ $minCompletion }}%</p>
            </a>

            <a href="{{ route('teams.my') }}" class="group rounded-2xl border border-border-subtle bg-white p-5 shadow-xs transition hover:border-brand-primary/40 hover:shadow-sm">
                <p class="text-xs font-semibold text-ink-secondary">Tim Aktif</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-ink-primary">{{ $activeTeamsCount }}</p>
                <p class="mt-1 text-xs text-ink-secondary">Keanggotaan aktif di lomba berjalan</p>
            </a>

            <a href="{{ route('recruitment.index') }}" class="group rounded-2xl border border-border-subtle bg-white p-5 shadow-xs transition hover:border-brand-primary/40 hover:shadow-sm">
                <p class="text-xs font-semibold text-ink-secondary">Rekrutmen Menunggu</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-ink-primary">
                    {{ $pendingInvitationsCount + $pendingJoinRequestsCount }}
                </p>
                <p class="mt-1 text-xs text-ink-secondary">
                    {{ $pendingInvitationsCount }} undangan &middot; {{ $pendingJoinRequestsCount }} lamaran
                </p>
            </a>
        </section>

        <!-- Main 2-Column Grid (DESIGN §5.3 & TASK-040) -->
        <div class="grid gap-6 lg:grid-cols-12">
            <!-- Left: Rekomendasi Tim Teratas (Maks. 3 Kartu) -->
            <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs lg:col-span-7">
                <div class="flex items-start justify-between gap-3 border-b border-border-subtle pb-4">
                    <div class="min-w-0 flex-1">
                        <h2 class="text-base font-bold text-ink-primary">Rekomendasi Tim Teratas</h2>
                        <p class="mt-0.5 text-xs text-ink-secondary">
                            @if ($recommendedCompetition)
                                Cocok dengan profilmu pada <strong>{{ $recommendedCompetition->name }}</strong>.
                            @else
                                Tim paling cocok dihitung otomatis berdasarkan 5 parameter profilmu.
                            @endif
                        </p>
                    </div>
                    <a href="{{ route('teams.explore') }}" class="shrink-0 whitespace-nowrap text-xs font-semibold text-brand-dark hover:underline">
                        Lihat Semua &rarr;
                    </a>
                </div>

                @if ($profileCompletion < $minCompletion)
                    <div class="mt-5">
                        <x-empty-state
                            title="Profil belum memenuhi ambang 70%"
                            description="Lengkapi keahlian, minat, dan jadwal di halaman Profil Saya untuk melihat daftar rekomendasi tim paling cocok."
                        >
                            <x-button :href="route('student.profile.edit')" variant="primary" size="sm">
                                Lengkapi Profil Sekarang
                            </x-button>
                        </x-empty-state>
                    </div>
                @elseif ($topRecommendations->isEmpty())
                    <div class="mt-5">
                        <x-empty-state
                            title="Belum ada rekomendasi tim baru"
                            description="Belum ada tim terbuka di kompetisi yang belum kamu ikuti, atau kamu sudah tergabung di seluruh kompetisi aktif."
                        >
                            <x-button :href="route('teams.explore', ['tab' => 'all'])" variant="outline" size="sm">
                                Jelajahi Semua Tim
                            </x-button>
                        </x-empty-state>
                    </div>
                @else
                    <div class="mt-4 space-y-3.5">
                        @foreach ($topRecommendations as $rec)
                            @php
                                $recTeam = $rec['team'];
                                $scoreInt = (int) round((float) $rec['score']);
                                $scoreVariant = $scoreInt >= 75 ? 'success' : ($scoreInt >= 50 ? 'warning' : 'neutral');
                                $activeCount = (int) ($recTeam->active_members_count ?? 1);
                            @endphp
                            <article class="rounded-xl border border-border-subtle bg-surface-canvas/70 p-4 transition hover:border-brand-primary/40 hover:bg-white">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <h3 class="truncate text-sm font-bold text-ink-primary">
                                            <a href="{{ route('teams.public.show', $recTeam) }}" class="hover:text-brand-primary">
                                                {{ $recTeam->name }}
                                            </a>
                                        </h3>
                                        <p class="mt-0.5 text-xs text-ink-secondary tabular-nums">
                                            {{ $activeCount }}/{{ $recTeam->max_members }} Anggota &middot; {{ $recTeam->competition->name }}
                                        </p>
                                    </div>
                                    <x-badge :variant="$scoreVariant" class="tabular-nums font-extrabold">
                                        {{ $scoreInt }}% Match
                                    </x-badge>
                                </div>

                                <ul class="mt-2.5 space-y-1 text-xs text-ink-secondary">
                                    @foreach (array_slice($rec['reasons'], 0, 2) as $reason)
                                        <li class="flex items-start gap-1.5">
                                            <span class="font-bold text-brand-primary" aria-hidden="true">&#10003;</span>
                                            <span>{{ $reason }}</span>
                                        </li>
                                    @endforeach
                                </ul>

                                <div class="mt-3 flex justify-end">
                                    <a href="{{ route('teams.public.show', $recTeam) }}" class="text-xs font-semibold text-brand-dark hover:underline">
                                        Lihat Detail &amp; Gabung &rarr;
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            <!-- Right: Kompetisi Segera Tutup (Maks. 3 Lomba) -->
            <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs lg:col-span-5">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border-subtle pb-4">
                    <div>
                        <h2 class="text-base font-bold text-ink-primary">Kompetisi Segera Tutup</h2>
                        <p class="mt-0.5 text-xs text-ink-secondary">Lomba OPEN dengan batas daftar terdekat.</p>
                    </div>
                    <a href="{{ route('competitions.index') }}" class="text-xs font-semibold text-brand-dark hover:underline">
                        Katalog &rarr;
                    </a>
                </div>

                @if ($upcomingCompetitions->isEmpty())
                    <div class="mt-5">
                        <x-empty-state
                            title="Belum ada kompetisi aktif"
                            description="Daftar kompetisi aktif yang tersedia akan tampil otomatis di sini."
                        />
                    </div>
                @else
                    <div class="mt-4 space-y-3">
                        @foreach ($upcomingCompetitions as $competition)
                            @php
                                $isUrgent = DateTimeHelper::isDeadlineUrgent($competition->registration_end);
                            @endphp
                            <article class="rounded-xl border border-border-subtle bg-surface-canvas/70 p-4 transition hover:border-brand-primary/40 hover:bg-white">
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="text-sm font-bold text-ink-primary">
                                        <a href="{{ route('competitions.show', $competition) }}" class="hover:text-brand-primary">
                                            {{ $competition->name }}
                                        </a>
                                    </h3>
                                    @if ($competition->is_verified)
                                        <x-badge variant="success" class="shrink-0">&#10003;</x-badge>
                                    @endif
                                </div>
                                <p class="mt-0.5 text-xs text-ink-secondary">{{ $competition->organizer }}</p>
                                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <span class="tabular-nums {{ $isUrgent ? 'font-bold text-amber-700' : 'text-ink-secondary' }}">
                                        Batas: {{ DateTimeHelper::formatDateWib($competition->registration_end) }}
                                    </span>
                                    <span class="font-semibold tabular-nums text-brand-dark">
                                        {{ $competition->open_teams_count }} Tim Terbuka
                                    </span>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
