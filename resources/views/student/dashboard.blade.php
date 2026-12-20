@extends('layouts.app')

@section('title', 'Dashboard Mahasiswa — TeamMatch')

@section('breadcrumbs')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard'],
    ]" />
@endsection

@section('content')
    @php
        use App\Support\DateTimeHelper;
    @endphp

    <div class="space-y-6">
        <!-- Clean Dashboard Header -->
        <header class="flex flex-col gap-4 border-b border-border-subtle pb-5 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <h1 class="text-xl font-bold tracking-tight text-ink-primary sm:text-2xl">
                    Halo, {{ $user->name }}
                </h1>
                <p class="mt-1 text-sm text-ink-secondary">
                    Pantau rekomendasi tim teratas, kelengkapan profil, dan kompetisi dengan tenggat terdekat.
                </p>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <x-button :href="route('competitions.index')" variant="secondary" size="sm">
                    Jelajahi Lomba
                </x-button>
                <x-button :href="route('teams.explore')" variant="primary" size="sm">
                    Cari Tim &amp; Rekomendasi
                </x-button>
            </div>
        </header>

        <!-- Email Verification Notice -->
        @if (! $user->hasVerifiedEmail())
            <div class="flex flex-col gap-3 rounded-xl border border-amber-200 border-l-4 border-l-amber-500 bg-amber-50/70 px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-bold text-amber-950 sm:text-sm">Email Anda Belum Diverifikasi</p>
                    <p class="mt-0.5 text-xs text-amber-800">
                        Verifikasi email diperlukan sebelum Anda dapat mengunggah lomba, membentuk tim, atau mengirim lamaran.
                    </p>
                </div>
                <x-button :href="route('verification.notice')" variant="secondary" size="sm" class="shrink-0">
                    Verifikasi Sekarang
                </x-button>
            </div>
        @endif

        <!-- Profile Completion < 70% Notice -->
        @if ($profileCompletion < $minCompletion)
            <div class="flex flex-col gap-3 rounded-xl border border-amber-200 border-l-4 border-l-amber-500 bg-amber-50/70 px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-bold text-amber-950 sm:text-sm">
                        Kelengkapan Profil {{ $profileCompletion }}% (Minimal {{ $minCompletion }}%)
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
        <section class="grid gap-4 sm:grid-cols-3" aria-label="Ringkasan Akun Mahasiswa">
            <a
                href="{{ route('student.profile.edit') }}"
                class="group rounded-xl border border-border-subtle bg-white p-5 transition-colors hover:border-slate-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
            >
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-ink-secondary">Kelengkapan Profil</p>
                    <span class="text-[11px] font-semibold {{ $profileCompletion >= $minCompletion ? 'text-brand-dark' : 'text-amber-700' }}">
                        {{ $profileCompletion >= $minCompletion ? 'Siap Tanding' : 'Perlu Dilengkapi' }}
                    </span>
                </div>
                <p class="mt-2.5 text-2xl font-bold tracking-tight tabular-nums sm:text-[28px] {{ $profileCompletion >= $minCompletion ? 'text-brand-primary' : 'text-amber-600' }}">
                    {{ $profileCompletion }}%
                </p>
                <div class="mt-2.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                    <div
                        class="h-full rounded-full {{ $profileCompletion >= $minCompletion ? 'bg-brand-primary' : 'bg-amber-500' }}"
                        style="width: {{ min(100, max(0, $profileCompletion)) }}%"
                    ></div>
                </div>
            </a>

            <a
                href="{{ route('teams.my') }}"
                class="group rounded-xl border border-border-subtle bg-white p-5 transition-colors hover:border-slate-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
            >
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-ink-secondary">Tim Aktif</p>
                    <svg class="h-4 w-4 text-slate-400 transition-colors group-hover:text-brand-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
                    </svg>
                </div>
                <p class="mt-2.5 text-2xl font-bold tracking-tight tabular-nums text-ink-primary sm:text-[28px]">{{ $activeTeamsCount }}</p>
                <p class="mt-2 text-xs text-ink-secondary">Keanggotaan aktif di kompetisi berjalan</p>
            </a>

            <a
                href="{{ route('recruitment.index') }}"
                class="group rounded-xl border border-border-subtle bg-white p-5 transition-colors hover:border-slate-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
            >
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-ink-secondary">Rekrutmen Menunggu</p>
                    <svg class="h-4 w-4 text-slate-400 transition-colors group-hover:text-brand-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 13.5h3.86a2.25 2.25 0 0 1 2.012 1.244l.256.512a2.25 2.25 0 0 0 2.013 1.244h3.218a2.25 2.25 0 0 0 2.013-1.244l.256-.512a2.25 2.25 0 0 1 2.013-1.244h3.859m-19.5.338V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 0 0-2.15-1.588H6.911a2.25 2.25 0 0 0-2.15 1.588L2.35 13.177a2.25 2.25 0 0 0-.1.661Z" />
                    </svg>
                </div>
                <p class="mt-2.5 text-2xl font-bold tracking-tight tabular-nums text-ink-primary sm:text-[28px]">
                    {{ $pendingInvitationsCount + $pendingJoinRequestsCount }}
                </p>
                <p class="mt-2 text-xs tabular-nums text-ink-secondary">
                    {{ $pendingInvitationsCount }} undangan &middot; {{ $pendingJoinRequestsCount }} lamaran
                </p>
            </a>
        </section>

        <!-- Main 2-Column Grid -->
        <div class="grid gap-6 lg:grid-cols-12">
            <!-- Left: Rekomendasi Tim Teratas -->
            <section class="overflow-hidden rounded-xl border border-border-subtle bg-white lg:col-span-7">
                <div class="flex items-start justify-between gap-3 border-b border-border-subtle px-5 py-4">
                    <div class="min-w-0 flex-1">
                        <h2 class="text-sm font-bold text-ink-primary sm:text-base">Rekomendasi Tim Teratas</h2>
                        <p class="mt-0.5 text-xs text-ink-secondary">
                            @if ($recommendedCompetition)
                                Kecocokan terbaik pada <strong class="font-semibold text-ink-primary">{{ $recommendedCompetition->name }}</strong>.
                            @else
                                Dihitung otomatis berdasarkan 5 parameter profilmu.
                            @endif
                        </p>
                    </div>
                    <a href="{{ route('teams.explore') }}" class="shrink-0 whitespace-nowrap text-xs font-semibold text-brand-dark hover:underline">
                        Lihat Semua &rarr;
                    </a>
                </div>

                @if ($profileCompletion < $minCompletion)
                    <div class="p-6">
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
                    <div class="divide-y divide-border-subtle/80">
                        @foreach ($topRecommendations as $rec)
                            @php
                                $recTeam = $rec['team'];
                                $scoreInt = (int) round((float) $rec['score']);
                                $scoreVariant = $scoreInt >= 75 ? 'success' : ($scoreInt >= 50 ? 'warning' : 'neutral');
                                $activeCount = (int) ($recTeam->active_members_count ?? 1);
                            @endphp
                            <article class="px-5 py-4 transition-colors hover:bg-slate-50/75">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0 flex-1">
                                        <h3 class="truncate text-sm font-semibold text-ink-primary">
                                            <a href="{{ route('teams.public.show', $recTeam) }}" class="transition-colors hover:text-brand-dark hover:underline">
                                                {{ $recTeam->name }}
                                            </a>
                                        </h3>
                                        <p class="mt-0.5 text-xs tabular-nums text-ink-secondary">
                                            {{ $activeCount }}/{{ $recTeam->max_members }} Anggota &middot; {{ $recTeam->competition->name }}
                                        </p>
                                    </div>
                                    <x-badge :variant="$scoreVariant" class="tabular-nums font-bold">
                                        {{ $scoreInt }}% Match
                                    </x-badge>
                                </div>

                                <ul class="mt-2.5 space-y-1 text-xs text-ink-secondary">
                                    @foreach (array_slice($rec['reasons'], 0, 2) as $reason)
                                        <li class="flex items-start gap-1.5">
                                            <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-primary" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                            </svg>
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

            <!-- Right: Kompetisi Segera Tutup -->
            <section class="overflow-hidden rounded-xl border border-border-subtle bg-white lg:col-span-5">
                <div class="flex items-center justify-between gap-2 border-b border-border-subtle px-5 py-4">
                    <div>
                        <h2 class="text-sm font-bold text-ink-primary sm:text-base">Kompetisi Segera Tutup</h2>
                        <p class="mt-0.5 text-xs text-ink-secondary">Lomba aktif dengan batas daftar terdekat.</p>
                    </div>
                    <a href="{{ route('competitions.index') }}" class="shrink-0 text-xs font-semibold text-brand-dark hover:underline">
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
                    <div class="divide-y divide-border-subtle/80">
                        @foreach ($upcomingCompetitions as $competition)
                            @php
                                $isUrgent = DateTimeHelper::isDeadlineUrgent($competition->registration_end);
                            @endphp
                            <article class="px-5 py-4 transition-colors hover:bg-slate-50/75">
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="text-sm font-semibold text-ink-primary">
                                        <a href="{{ route('competitions.show', $competition) }}" class="transition-colors hover:text-brand-dark hover:underline">
                                            {{ $competition->name }}
                                        </a>
                                    </h3>
                                    @if ($competition->is_verified)
                                        <span title="Terverifikasi" class="mt-0.5 inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-brand-primary ring-1 ring-inset ring-brand-primary/20">
                                            <svg class="h-2.5 w-2.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                            </svg>
                                        </span>
                                    @endif
                                </div>
                                <p class="mt-0.5 text-xs text-ink-secondary">{{ $competition->organizer }}</p>
                                <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <span class="tabular-nums {{ $isUrgent ? 'font-semibold text-amber-700' : 'text-ink-secondary' }}">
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
