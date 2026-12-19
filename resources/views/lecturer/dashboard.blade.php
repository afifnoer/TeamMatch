@extends('layouts.app')

@section('title', 'Dashboard Dosen — TeamMatch')
@section('breadcrumb', 'Dashboard Dosen Pembimbing')

@section('content')
    @php
        use App\Enums\AdvisingStatus;
        use App\Enums\CompetitionStatus;
        use App\Enums\TeamStatus;
        use App\Support\DateTimeHelper;

        $isAvailable = $advisingStatus === AdvisingStatus::AVAILABLE;
        $nextStatus = $isAvailable ? AdvisingStatus::FULL->value : AdvisingStatus::AVAILABLE->value;
        $hasProfile = $user->lecturerProfile !== null;
    @endphp

    <div class="space-y-6">
        <!-- Welcome Banner + Saklar Cepat Status Ketersediaan (DESIGN §5.4) -->
        <section class="rounded-2xl border border-brand-light bg-gradient-to-r from-brand-mint to-white p-6 shadow-xs">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-badge variant="success">Portal Dosen Pembimbing</x-badge>
                        @if ($user->lecturerProfile?->prodi)
                            <span class="text-xs font-medium text-brand-dark/80">{{ $user->lecturerProfile->prodi }}</span>
                        @endif
                    </div>
                    <h1 class="mt-2.5 text-xl font-bold tracking-tight text-ink-primary lg:text-2xl">
                        Selamat Datang, {{ $user->name }}
                    </h1>
                    <p class="mt-1 text-sm text-ink-secondary">
                        Pantau pengajuan pembimbingan masuk, tim bimbingan aktif, dan atur ketersediaan bimbingan Anda.
                    </p>
                </div>

                <div class="flex flex-col gap-2 rounded-2xl border border-border-subtle bg-white/95 p-4 shadow-xs sm:min-w-[260px]">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-ink-secondary">Status Ketersediaan</span>
                        <x-badge :variant="$isAvailable ? 'success' : 'neutral'">
                            {{ $isAvailable ? 'Bersedia Membimbing' : 'Penuh' }}
                        </x-badge>
                    </div>

                    @if ($hasProfile)
                        <form method="POST" action="{{ route('lecturer.profile.update') }}" class="mt-1">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="quick_toggle" value="1">
                            <input type="hidden" name="advising_status" value="{{ $nextStatus }}">
                            <x-button
                                type="submit"
                                :variant="$isAvailable ? 'secondary' : 'primary'"
                                size="sm"
                                class="w-full"
                            >
                                {{ $isAvailable ? 'Ubah ke Status Penuh' : 'Aktifkan: Bersedia Membimbing' }}
                            </x-button>
                        </form>
                    @else
                        <a
                            href="{{ route('lecturer.profile.edit') }}"
                            class="mt-1 inline-flex w-full items-center justify-center rounded-xl bg-brand-primary px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-brand-secondary"
                        >
                            Lengkapi Profil Dosen &rarr;
                        </a>
                    @endif
                </div>
            </div>
        </section>

        <!-- Summary Metrics -->
        <section class="grid gap-4 sm:grid-cols-3">
            <a
                href="{{ route('lecturer.requests.index') }}"
                class="group rounded-2xl border border-border-subtle bg-white p-5 shadow-xs transition hover:border-brand-primary/50 hover:shadow-sm"
            >
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold text-ink-secondary">Pengajuan Masuk</p>
                    <span class="text-xs font-semibold text-brand-dark opacity-0 transition group-hover:opacity-100">Lihat &rarr;</span>
                </div>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-amber-600">{{ $pendingRequestsCount }}</p>
                <p class="mt-1 text-xs text-ink-secondary">Menunggu konfirmasi pembimbingan Anda</p>
            </a>

            <a
                href="{{ route('lecturer.teams.index') }}"
                class="group rounded-2xl border border-border-subtle bg-white p-5 shadow-xs transition hover:border-brand-primary/50 hover:shadow-sm"
            >
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold text-ink-secondary">Tim Aktif Dibimbing</p>
                    <span class="text-xs font-semibold text-brand-dark opacity-0 transition group-hover:opacity-100">Kelola &rarr;</span>
                </div>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-brand-primary">{{ $activeAdvisedTeamsCount }}</p>
                <p class="mt-1 text-xs text-ink-secondary">
                    Tim berjalan &middot; {{ $completedAdvisedTeamsCount }} riwayat selesai
                </p>
            </a>

            <a
                href="{{ route('competitions.index') }}"
                class="group rounded-2xl border border-border-subtle bg-white p-5 shadow-xs transition hover:border-brand-primary/50 hover:shadow-sm"
            >
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold text-ink-secondary">Kompetisi Aktif</p>
                    <span class="text-xs font-semibold text-brand-dark opacity-0 transition group-hover:opacity-100">Katalog &rarr;</span>
                </div>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-ink-primary">{{ $openCompetitionsCount }}</p>
                <p class="mt-1 text-xs text-ink-secondary">Kompetisi berstatus OPEN saat ini</p>
            </a>
        </section>

        <!-- 2-Column Summary: Pengajuan Terbaru & Tim Bimbingan Aktif -->
        <section class="grid gap-6 lg:grid-cols-2">
            <!-- Pengajuan Masuk Terbaru -->
            <div class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                <div class="flex items-center justify-between gap-2 border-b border-border-subtle pb-4">
                    <div>
                        <h2 class="text-base font-bold text-ink-primary">Pengajuan Bimbingan Terbaru</h2>
                        <p class="mt-0.5 text-xs text-ink-secondary">Permohonan pembimbingan yang menunggu respons Anda.</p>
                    </div>
                    <a href="{{ route('lecturer.requests.index') }}" class="text-xs font-semibold text-brand-dark hover:underline">
                        Lihat Semua &rarr;
                    </a>
                </div>

                @if ($recentPendingRequests->isEmpty())
                    <div class="mt-4">
                        <x-empty-state
                            title="Belum ada pengajuan masuk"
                            description="Pengajuan pembimbingan dari tim mahasiswa akan tampil di sini saat status Anda Bersedia Membimbing."
                        />
                    </div>
                @else
                    <div class="mt-4 space-y-3">
                        @foreach ($recentPendingRequests as $req)
                            <div class="rounded-xl border border-border-subtle bg-surface-canvas/70 p-4">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <p class="text-sm font-bold text-ink-primary">{{ $req->team?->name }}</p>
                                        <p class="text-xs text-ink-secondary">
                                            {{ $req->team?->competition?->name }} &middot; Ketua: {{ $req->sender?->name }}
                                        </p>
                                    </div>
                                    <x-badge variant="warning">Menunggu</x-badge>
                                </div>
                                <p class="mt-2 line-clamp-2 text-xs leading-relaxed text-ink-primary">"{{ $req->message }}"</p>
                                <div class="mt-3 flex items-center justify-between text-[11px] text-ink-secondary">
                                    <span class="tabular-nums">Batas: {{ DateTimeHelper::formatDateTimeWib($req->expires_at) }}</span>
                                    <a href="{{ route('lecturer.requests.index') }}" class="font-semibold text-brand-dark hover:underline">
                                        Tinjau Pengajuan &rarr;
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Tim Bimbingan Aktif -->
            <div class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                <div class="flex items-center justify-between gap-2 border-b border-border-subtle pb-4">
                    <div>
                        <h2 class="text-base font-bold text-ink-primary">Tim Bimbingan Aktif</h2>
                        <p class="mt-0.5 text-xs text-ink-secondary">Tim kompetisi yang sedang Anda bimbing saat ini.</p>
                    </div>
                    <a href="{{ route('lecturer.teams.index') }}" class="text-xs font-semibold text-brand-dark hover:underline">
                        Lihat Semua &rarr;
                    </a>
                </div>

                @if ($activeAdvisedTeams->isEmpty())
                    <div class="mt-4">
                        <x-empty-state
                            title="Belum ada tim bimbingan aktif"
                            description="Setelah Anda menerima pengajuan bimbingan, tim akan muncul di sini beserta pintasan ke ruang chat tim."
                        />
                    </div>
                @else
                    <div class="mt-4 space-y-3">
                        @foreach ($activeAdvisedTeams as $team)
                            <a
                                href="{{ route('lecturer.teams.show', $team) }}"
                                class="block rounded-xl border border-border-subtle bg-surface-canvas/70 p-4 transition hover:border-brand-primary/40 hover:bg-white"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <p class="text-sm font-bold text-ink-primary">{{ $team->name }}</p>
                                        <p class="text-xs text-ink-secondary">
                                            {{ $team->competition?->name }} &middot; Ketua: {{ $team->leader?->name }}
                                        </p>
                                    </div>
                                    <x-badge :variant="$team->competition?->status === CompetitionStatus::OPEN ? 'success' : 'neutral'">
                                        Lomba {{ $team->competition?->status?->value }}
                                    </x-badge>
                                </div>
                                <div class="mt-3 flex items-center justify-between text-xs text-ink-secondary">
                                    <span class="tabular-nums">{{ $team->active_members_count }} / {{ $team->max_members }} Anggota Aktif</span>
                                    <span class="font-semibold text-brand-dark">Detail Tim &rarr;</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection
