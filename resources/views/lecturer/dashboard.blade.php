@extends('layouts.app')

@section('title', 'Dashboard Dosen — TeamMatch')

@section('breadcrumbs')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard'],
    ]" />
@endsection

@section('content')
    @php
        use App\Enums\AdvisingStatus;
        use App\Enums\CompetitionStatus;
        use App\Support\DateTimeHelper;

        $isAvailable = $advisingStatus === AdvisingStatus::AVAILABLE;
        $nextStatus = $isAvailable ? AdvisingStatus::FULL->value : AdvisingStatus::AVAILABLE->value;
        $hasProfile = $user->lecturerProfile !== null;
    @endphp

    <div class="space-y-6">
        <!-- Editorial Command Header + Tactile Availability Switcher -->
        <header class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div class="min-w-0">
                <h1 class="text-2xl font-bold tracking-[-0.02em] text-ink-primary sm:text-[26px]">
                    Selamat Datang, {{ $user->name }}
                </h1>
                <p class="mt-1 text-sm text-ink-secondary">
                    Kelola pengajuan pembimbingan masuk, pantau tim aktif, dan atur ketersediaan Anda.
                </p>
            </div>

            <!-- Inline Toggle Switch Pill (Status Bimbingan) -->
            @if ($hasProfile)
                <form method="POST" action="{{ route('lecturer.profile.update') }}" class="shrink-0">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="quick_toggle" value="1">
                    <input type="hidden" name="advising_status" value="{{ $nextStatus }}">
                    <button
                        type="submit"
                        role="switch"
                        aria-checked="{{ $isAvailable ? 'true' : 'false' }}"
                        title="{{ $isAvailable ? 'Klik untuk ubah status ke Penuh' : 'Klik untuk aktifkan ketersediaan membimbing' }}"
                        class="group inline-flex cursor-pointer items-center gap-3 rounded-full border border-slate-200/90 bg-white py-1.5 pl-3.5 pr-2 shadow-[0_1px_2px_rgba(15,23,42,0.04)] transition hover:border-brand-primary/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
                    >
                        <span class="sr-only">Status Bimbingan:</span>
                        <span class="inline-flex items-center gap-2">
                            <span
                                class="h-2 w-2 shrink-0 rounded-full transition-colors {{ $isAvailable ? 'bg-brand-primary ring-4 ring-brand-mint' : 'bg-slate-400 ring-4 ring-slate-100' }}"
                                aria-hidden="true"
                            ></span>
                            <span class="whitespace-nowrap text-xs font-semibold {{ $isAvailable ? 'text-brand-dark' : 'text-slate-600' }}">
                                {{ $isAvailable ? 'Bersedia Membimbing' : 'Kuota Penuh' }}
                            </span>
                        </span>
                        <span class="h-4 w-px bg-slate-200" aria-hidden="true"></span>
                        <span
                            class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors {{ $isAvailable ? 'bg-brand-primary' : 'bg-slate-300' }}"
                            aria-hidden="true"
                        >
                            <span class="inline-block h-3.5 w-3.5 rounded-full bg-white shadow-xs transition-transform {{ $isAvailable ? 'translate-x-[18px]' : 'translate-x-[3px]' }}"></span>
                        </span>
                    </button>
                </form>
            @else
                <div class="inline-flex shrink-0 items-center gap-2.5 rounded-full border border-slate-200/90 bg-white py-1.5 pl-3.5 pr-3 shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                    <span class="sr-only">Status Bimbingan:</span>
                    <span class="h-2 w-2 shrink-0 rounded-full bg-slate-400 ring-4 ring-slate-100" aria-hidden="true"></span>
                    <span class="whitespace-nowrap text-xs font-semibold text-slate-600">Profil Belum Lengkap</span>
                    <span class="h-3.5 w-px bg-slate-200" aria-hidden="true"></span>
                    <a href="{{ route('lecturer.profile.edit') }}" class="whitespace-nowrap text-xs font-semibold text-brand-primary transition hover:text-brand-dark">
                        Lengkapi Profil
                    </a>
                </div>
            @endif
        </header>

        <!-- Forest Spotlight Anchor + Dual Crisp Bento KPI Cards (Option B) -->
        <section class="grid gap-4 sm:grid-cols-3" aria-label="Ringkasan Pembimbingan Dosen">
            <!-- Featured Forest Card 1: Active Advised Teams -->
            <a
                href="{{ route('lecturer.teams.index') }}"
                class="kpi-forest-card group relative flex flex-col justify-between overflow-hidden rounded-2xl p-5 text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
            >
                <div class="sidebar-dots pointer-events-none absolute inset-0 opacity-75" aria-hidden="true"></div>

                <div class="relative z-10 flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-brand-mint">Tim Aktif Dibimbing</p>
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-0.5 text-[11px] font-semibold text-white tabular-nums">
                        {{ $completedAdvisedTeamsCount }} Selesai
                    </span>
                </div>

                <div class="relative z-10 mt-4 flex items-end justify-between gap-3">
                    <div>
                        <p class="text-[34px] font-extrabold leading-none tracking-tight tabular-nums text-white">
                            {{ $activeAdvisedTeamsCount }}
                        </p>
                        <p class="mt-2 text-[11px] text-brand-light/85">
                            Tim kompetisi sedang dalam bimbingan Anda
                        </p>
                    </div>
                    <span
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-white/10 text-brand-light transition-colors group-hover:bg-brand-primary group-hover:text-white"
                        aria-hidden="true"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 14 14 6m0 0H7.5M14 6v6.5" />
                        </svg>
                    </span>
                </div>
            </a>

            <!-- Bento Card 2: Pending Advisor Requests -->
            <a
                href="{{ route('lecturer.requests.index') }}"
                class="kpi-bento-card group flex flex-col justify-between rounded-2xl p-5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-ink-secondary">Pengajuan Masuk</p>
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl ring-1 ring-inset transition-colors {{ $pendingRequestsCount > 0 ? 'bg-amber-50 text-amber-600 ring-amber-200/70 group-hover:bg-amber-100' : 'bg-slate-50 text-ink-secondary ring-slate-200/80 group-hover:bg-brand-mint group-hover:text-brand-dark group-hover:ring-brand-primary/20' }}">
                        <x-nav-icon name="inbox" class="h-[17px] w-[17px]" />
                    </span>
                </div>

                <div class="mt-3">
                    <div class="flex items-baseline gap-2">
                        <p class="text-[32px] font-extrabold leading-none tracking-tight tabular-nums {{ $pendingRequestsCount > 0 ? 'text-amber-600' : 'text-ink-primary' }}">
                            {{ $pendingRequestsCount }}
                        </p>
                        <span class="text-xs font-medium text-ink-secondary">
                            {{ $pendingRequestsCount > 0 ? 'menunggu respons' : 'tidak ada antrean' }}
                        </span>
                    </div>
                    <div class="mt-3.5 flex items-center justify-between gap-2">
                        @if ($pendingRequestsCount > 0)
                            <x-badge variant="warning" dot="true">Perlu Tinjau</x-badge>
                        @else
                            <span class="text-[11px] font-medium text-ink-secondary">Semua pengajuan sudah ditanggapi</span>
                        @endif
                        <span class="shrink-0 text-xs font-semibold text-brand-dark opacity-0 transition-opacity group-hover:opacity-100">
                            Lihat &rarr;
                        </span>
                    </div>
                </div>
            </a>

            <!-- Bento Card 3: Open Competitions -->
            <a
                href="{{ route('competitions.index') }}"
                class="kpi-bento-card group flex flex-col justify-between rounded-2xl p-5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-ink-secondary">Kompetisi Aktif</p>
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-slate-50 text-ink-secondary ring-1 ring-inset ring-slate-200/80 transition-colors group-hover:bg-brand-mint group-hover:text-brand-dark group-hover:ring-brand-primary/20">
                        <x-nav-icon name="trophy" class="h-[17px] w-[17px]" />
                    </span>
                </div>

                <div class="mt-3">
                    <div class="flex items-baseline gap-2">
                        <p class="text-[32px] font-extrabold leading-none tracking-tight tabular-nums text-ink-primary">
                            {{ $openCompetitionsCount }}
                        </p>
                        <span class="text-xs font-medium text-ink-secondary">lomba terbuka</span>
                    </div>
                    <div class="mt-3.5 flex items-center justify-between gap-2">
                        <span class="text-[11px] font-medium text-ink-secondary">Pendaftaran sedang berlangsung</span>
                        <span class="shrink-0 text-xs font-semibold text-brand-dark opacity-0 transition-opacity group-hover:opacity-100">
                            Katalog &rarr;
                        </span>
                    </div>
                </div>
            </a>
        </section>

        <!-- Asymmetric 12-Column Workspace -->
        <div class="grid items-start gap-6 lg:grid-cols-12">
            <!-- Left 7 Columns: Pengajuan Masuk Terbaru -->
            <section class="dashboard-panel min-w-0 overflow-hidden lg:col-span-7">
                <div class="flex items-center justify-between gap-2 border-b border-slate-200/80 px-5 py-4">
                    <div>
                        <h2 class="text-[15px] font-bold tracking-[-0.01em] text-ink-primary">Pengajuan Bimbingan Terbaru</h2>
                        <p class="mt-0.5 text-xs text-ink-secondary">Permohonan pembimbingan yang menunggu respons Anda.</p>
                    </div>
                    <a href="{{ route('lecturer.requests.index') }}" class="shrink-0 whitespace-nowrap text-xs font-semibold text-brand-dark hover:underline">
                        Lihat Semua &rarr;
                    </a>
                </div>

                @if ($recentPendingRequests->isEmpty())
                    <div class="p-6">
                        <x-empty-state
                            title="Belum ada pengajuan masuk"
                            description="Pengajuan pembimbingan dari tim mahasiswa akan tampil di sini saat status Anda Bersedia Membimbing."
                        />
                    </div>
                @else
                    <div class="divide-y divide-slate-200/75">
                        @foreach ($recentPendingRequests as $req)
                            <div class="p-5 transition-colors hover:bg-slate-50/80">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-bold text-ink-primary">{{ $req->team?->name }}</p>
                                        <p class="mt-0.5 truncate text-xs text-ink-secondary">
                                            {{ $req->team?->competition?->name }} &middot; Ketua: <strong class="font-semibold text-slate-700">{{ $req->sender?->name }}</strong>
                                        </p>
                                    </div>
                                    <x-badge variant="warning" dot="true" class="shrink-0">Menunggu</x-badge>
                                </div>
                                @if ($req->message)
                                    <blockquote class="mt-3 rounded-r-lg border-l-2 border-brand-primary/40 bg-slate-50 px-3.5 py-2.5 text-xs leading-relaxed text-slate-700">
                                        &ldquo;{{ $req->message }}&rdquo;
                                    </blockquote>
                                @endif
                                <div class="mt-3.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <span class="tabular-nums text-ink-secondary">
                                        Batas respons: <strong class="font-semibold text-amber-700">{{ DateTimeHelper::formatDateTimeWib($req->expires_at) }}</strong>
                                    </span>
                                    <a href="{{ route('lecturer.requests.index') }}" class="font-semibold text-brand-dark hover:underline">
                                        Tinjau Pengajuan &rarr;
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <!-- Right 5 Columns: Tim Bimbingan Aktif -->
            <section class="dashboard-panel min-w-0 overflow-hidden lg:col-span-5">
                <div class="flex items-center justify-between gap-2 border-b border-slate-200/80 px-5 py-4">
                    <div>
                        <h2 class="text-[15px] font-bold tracking-[-0.01em] text-ink-primary">Tim Bimbingan Aktif</h2>
                        <p class="mt-0.5 text-xs text-ink-secondary">Tim kompetisi yang sedang Anda bimbing saat ini.</p>
                    </div>
                    <a href="{{ route('lecturer.teams.index') }}" class="shrink-0 whitespace-nowrap text-xs font-semibold text-brand-dark hover:underline">
                        Lihat Semua &rarr;
                    </a>
                </div>

                @if ($activeAdvisedTeams->isEmpty())
                    <div class="p-6">
                        <x-empty-state
                            title="Belum ada tim bimbingan aktif"
                            description="Setelah Anda menerima pengajuan bimbingan, tim akan muncul di sini beserta pintasan ke ruang chat tim."
                        />
                    </div>
                @else
                    <div class="divide-y divide-slate-200/75">
                        @foreach ($activeAdvisedTeams as $team)
                            @php
                                $filledMembers = (int) ($team->active_members_count ?? 0);
                                $maxMembers = max(1, (int) $team->max_members);
                                $fillPct = min(100, (int) round(($filledMembers / $maxMembers) * 100));
                            @endphp
                            <div class="px-5 py-4 transition-colors hover:bg-slate-50/80">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0 flex-1">
                                        <a href="{{ route('lecturer.teams.show', $team) }}" class="truncate text-sm font-bold text-ink-primary transition-colors hover:text-brand-dark hover:underline">
                                            {{ $team->name }}
                                        </a>
                                        <p class="mt-0.5 truncate text-xs text-ink-secondary">
                                            {{ $team->competition?->name }} &middot; Ketua: {{ $team->leader?->name }}
                                        </p>
                                    </div>
                                    <x-badge :variant="$team->competition?->status === CompetitionStatus::OPEN ? 'success' : 'neutral'" dot="true" class="shrink-0">
                                        Lomba {{ $team->competition?->status?->value }}
                                    </x-badge>
                                </div>

                                <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <div class="h-1.5 w-20 overflow-hidden rounded-full bg-slate-200/80" aria-hidden="true">
                                            <div class="h-full rounded-full bg-brand-primary" style="width: {{ $fillPct }}%"></div>
                                        </div>
                                        <span class="text-[11px] font-medium tabular-nums text-ink-secondary">
                                            {{ $filledMembers }}/{{ $maxMembers }} Anggota
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        @if ($team->conversation && Route::has('chat.show'))
                                            <a
                                                href="{{ route('chat.show', $team->conversation) }}"
                                                class="inline-flex h-7 items-center gap-1 rounded-md border border-border-subtle bg-white px-2 text-[11px] font-semibold text-slate-700 transition-colors hover:bg-slate-50 hover:text-ink-primary"
                                            >
                                                <x-nav-icon name="chat" class="h-3 w-3 text-brand-primary" />
                                                Chat
                                            </a>
                                        @endif
                                        <a href="{{ route('lecturer.teams.show', $team) }}" class="text-xs font-semibold text-brand-dark hover:underline">
                                            Detail Tim &rarr;
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
