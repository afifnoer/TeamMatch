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
        <!-- Clean Dashboard Header + Compact Status Toggle -->
        <header class="flex flex-col gap-4 border-b border-border-subtle pb-5 lg:flex-row lg:items-end lg:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-xl font-bold tracking-tight text-ink-primary sm:text-2xl">
                        Selamat Datang, {{ $user->name }}
                    </h1>
                </div>
                <p class="mt-1 text-sm text-ink-secondary">
                    @if ($user->lecturerProfile?->prodi)
                        {{ $user->lecturerProfile->prodi }} &middot;
                    @endif
                    Pantau pengajuan pembimbingan masuk, tim bimbingan aktif, dan status ketersediaan Anda.
                </p>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2.5 rounded-xl border border-border-subtle bg-white px-3.5 py-2.5">
                <x-badge :variant="$isAvailable ? 'success' : 'neutral'" dot="true">
                    {{ $isAvailable ? 'Bersedia Membimbing' : 'Penuh' }}
                </x-badge>

                @if ($hasProfile)
                    <form method="POST" action="{{ route('lecturer.profile.update') }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="quick_toggle" value="1">
                        <input type="hidden" name="advising_status" value="{{ $nextStatus }}">
                        <x-button
                            type="submit"
                            :variant="$isAvailable ? 'secondary' : 'primary'"
                            size="xs"
                        >
                            {{ $isAvailable ? 'Setel ke Penuh' : 'Aktifkan Ketersediaan' }}
                        </x-button>
                    </form>
                @else
                    <x-button :href="route('lecturer.profile.edit')" variant="primary" size="xs">
                        Lengkapi Profil Dosen
                    </x-button>
                @endif
            </div>
        </header>

        <!-- Summary Metrics -->
        <section class="grid gap-4 sm:grid-cols-3" aria-label="Ringkasan Pembimbingan Dosen">
            <a
                href="{{ route('lecturer.requests.index') }}"
                class="group rounded-xl border border-border-subtle bg-white p-5 transition-colors hover:border-slate-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
            >
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-ink-secondary">Pengajuan Masuk</p>
                    <span class="text-xs font-semibold text-brand-dark opacity-0 transition-opacity group-hover:opacity-100">Lihat &rarr;</span>
                </div>
                <p class="mt-2.5 text-2xl font-bold tracking-tight tabular-nums text-amber-600 sm:text-[28px]">{{ $pendingRequestsCount }}</p>
                <p class="mt-2 text-xs text-ink-secondary">Menunggu konfirmasi pembimbingan Anda</p>
            </a>

            <a
                href="{{ route('lecturer.teams.index') }}"
                class="group rounded-xl border border-border-subtle bg-white p-5 transition-colors hover:border-slate-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
            >
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-ink-secondary">Tim Aktif Dibimbing</p>
                    <span class="text-xs font-semibold text-brand-dark opacity-0 transition-opacity group-hover:opacity-100">Kelola &rarr;</span>
                </div>
                <p class="mt-2.5 text-2xl font-bold tracking-tight tabular-nums text-brand-primary sm:text-[28px]">{{ $activeAdvisedTeamsCount }}</p>
                <p class="mt-2 text-xs tabular-nums text-ink-secondary">
                    Tim berjalan &middot; {{ $completedAdvisedTeamsCount }} riwayat selesai
                </p>
            </a>

            <a
                href="{{ route('competitions.index') }}"
                class="group rounded-xl border border-border-subtle bg-white p-5 transition-colors hover:border-slate-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
            >
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-ink-secondary">Kompetisi Aktif</p>
                    <span class="text-xs font-semibold text-brand-dark opacity-0 transition-opacity group-hover:opacity-100">Katalog &rarr;</span>
                </div>
                <p class="mt-2.5 text-2xl font-bold tracking-tight tabular-nums text-ink-primary sm:text-[28px]">{{ $openCompetitionsCount }}</p>
                <p class="mt-2 text-xs text-ink-secondary">Kompetisi yang sedang membuka pendaftaran</p>
            </a>
        </section>

        <!-- 2-Column Summary: Pengajuan Terbaru & Tim Bimbingan Aktif -->
        <section class="grid gap-6 lg:grid-cols-2">
            <!-- Pengajuan Masuk Terbaru -->
            <div class="overflow-hidden rounded-xl border border-border-subtle bg-white">
                <div class="flex items-center justify-between gap-2 border-b border-border-subtle px-5 py-4">
                    <div>
                        <h2 class="text-sm font-bold text-ink-primary sm:text-base">Pengajuan Bimbingan Terbaru</h2>
                        <p class="mt-0.5 text-xs text-ink-secondary">Permohonan pembimbingan yang menunggu respons Anda.</p>
                    </div>
                    <a href="{{ route('lecturer.requests.index') }}" class="shrink-0 text-xs font-semibold text-brand-dark hover:underline">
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
                    <div class="divide-y divide-border-subtle/80">
                        @foreach ($recentPendingRequests as $req)
                            <div class="px-5 py-4 transition-colors hover:bg-slate-50/75">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-semibold text-ink-primary">{{ $req->team?->name }}</p>
                                        <p class="mt-0.5 truncate text-xs text-ink-secondary">
                                            {{ $req->team?->competition?->name }} &middot; Ketua: {{ $req->sender?->name }}
                                        </p>
                                    </div>
                                    <x-badge variant="warning" dot="true" class="shrink-0">Menunggu</x-badge>
                                </div>
                                <p class="mt-2 line-clamp-2 text-xs leading-relaxed text-ink-primary">&ldquo;{{ $req->message }}&rdquo;</p>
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
            <div class="overflow-hidden rounded-xl border border-border-subtle bg-white">
                <div class="flex items-center justify-between gap-2 border-b border-border-subtle px-5 py-4">
                    <div>
                        <h2 class="text-sm font-bold text-ink-primary sm:text-base">Tim Bimbingan Aktif</h2>
                        <p class="mt-0.5 text-xs text-ink-secondary">Tim kompetisi yang sedang Anda bimbing saat ini.</p>
                    </div>
                    <a href="{{ route('lecturer.teams.index') }}" class="shrink-0 text-xs font-semibold text-brand-dark hover:underline">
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
                    <div class="divide-y divide-border-subtle/80">
                        @foreach ($activeAdvisedTeams as $team)
                            <a
                                href="{{ route('lecturer.teams.show', $team) }}"
                                class="block px-5 py-4 transition-colors hover:bg-slate-50/75 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-primary"
                            >
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-semibold text-ink-primary">{{ $team->name }}</p>
                                        <p class="mt-0.5 truncate text-xs text-ink-secondary">
                                            {{ $team->competition?->name }} &middot; Ketua: {{ $team->leader?->name }}
                                        </p>
                                    </div>
                                    <x-badge :variant="$team->competition?->status === CompetitionStatus::OPEN ? 'success' : 'neutral'" dot="true" class="shrink-0">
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
