@extends('layouts.app')

@section('title', 'Tim Bimbingan — TeamMatch')
@section('breadcrumb', 'Tim Bimbingan')

@section('content')
    @php
        use App\Enums\CompetitionStatus;
        use App\Enums\TeamStatus;
        use App\Support\DateTimeHelper;
        use Illuminate\Support\Facades\Route;

        $teamsToShow = $tab === 'completed' ? $completedTeams : $activeTeams;
    @endphp

    <div class="space-y-6">
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl font-extrabold tracking-tight text-ink-primary lg:text-2xl">
                        Tim Bimbingan Saya
                    </h1>
                    <p class="mt-1 text-sm text-ink-secondary">
                        Pantau perkembangan tim kompetisi yang sedang Anda bimbing maupun arsip tim yang telah selesai.
                    </p>
                </div>

                <!-- 2 Tabs: Sedang Dibimbing & Riwayat Selesai (COMPLETED) -->
                <div class="inline-flex rounded-xl border border-border-subtle bg-surface-canvas p-1">
                    <a
                        href="{{ route('lecturer.teams.index', ['tab' => 'active']) }}"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-semibold transition {{ $tab === 'active' ? 'bg-brand-primary text-white shadow-xs' : 'text-ink-secondary hover:text-ink-primary' }}"
                    >
                        <span>Sedang Dibimbing</span>
                        <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold tabular-nums {{ $tab === 'active' ? 'bg-white/20 text-white' : 'bg-brand-mint text-brand-dark' }}">
                            {{ $activeTeams->count() }}
                        </span>
                    </a>
                    <a
                        href="{{ route('lecturer.teams.index', ['tab' => 'completed']) }}"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-semibold transition {{ $tab === 'completed' ? 'bg-brand-primary text-white shadow-xs' : 'text-ink-secondary hover:text-ink-primary' }}"
                    >
                        <span>Riwayat Selesai</span>
                        <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold tabular-nums {{ $tab === 'completed' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' }}">
                            {{ $completedTeams->count() }}
                        </span>
                    </a>
                </div>
            </div>
        </section>

        @if ($teamsToShow->isEmpty())
            <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                @if ($tab === 'active')
                    <x-empty-state
                        title="Belum ada tim yang sedang dibimbing"
                        description="Tim akan tampil di sini setelah Anda menyetujui pengajuan pembimbingan dari Ketua Tim."
                    >
                        <a
                            href="{{ route('lecturer.requests.index') }}"
                            class="inline-flex items-center rounded-xl bg-brand-primary px-4 py-2 text-xs font-semibold text-white transition hover:bg-brand-secondary"
                        >
                            Lihat Pengajuan Masuk &rarr;
                        </a>
                    </x-empty-state>
                @else
                    <x-empty-state
                        title="Belum ada riwayat tim selesai"
                        description="Tim bimbingan yang telah ditandai COMPLETED oleh ketua setelah kompetisi ditutup akan tersimpan sebagai arsip di sini."
                    />
                @endif
            </section>
        @else
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($teamsToShow as $team)
                    @php
                        $comp = $team->competition;
                        $teamBadgeVariant = match ($team->status) {
                            TeamStatus::OPEN => 'success',
                            TeamStatus::FULL => 'warning',
                            default => 'neutral',
                        };
                        $hasChatRoute = $team->conversation && Route::has('chat.show');
                    @endphp

                    <article class="flex flex-col justify-between rounded-2xl border border-border-subtle bg-white p-5 shadow-xs transition hover:border-brand-primary/40 hover:shadow-sm">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <x-badge :variant="$teamBadgeVariant">Tim {{ $team->status->value }}</x-badge>
                                @if ($comp)
                                    <x-badge :variant="$comp->status === CompetitionStatus::OPEN ? 'success' : 'neutral'">
                                        Lomba {{ $comp->status->value }}
                                    </x-badge>
                                @endif
                            </div>

                            <h2 class="mt-3 text-base font-extrabold text-ink-primary">{{ $team->name }}</h2>
                            <p class="mt-0.5 text-xs font-medium text-brand-dark">
                                {{ $comp?->name ?? '-' }}
                            </p>
                            <p class="mt-1 text-xs text-ink-secondary">
                                Ketua: <strong class="text-ink-primary">{{ $team->leader?->name ?? '-' }}</strong>
                                &middot;
                                <span class="tabular-nums">{{ $team->active_members_count }} / {{ $team->max_members }} Anggota</span>
                            </p>

                            @if ($team->description)
                                <p class="mt-3 line-clamp-2 text-xs leading-relaxed text-ink-secondary">
                                    {{ $team->description }}
                                </p>
                            @endif

                            @if ($comp?->registration_end)
                                <p class="mt-3 text-[11px] tabular-nums text-ink-secondary">
                                    Batas pendaftaran lomba: {{ DateTimeHelper::formatDateTimeWib($comp->registration_end) }}
                                </p>
                            @endif
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-border-subtle pt-4">
                            @if ($hasChatRoute)
                                <a
                                    href="{{ route('chat.show', $team->conversation) }}"
                                    class="inline-flex items-center rounded-xl border border-brand-primary px-3 py-1.5 text-xs font-semibold text-brand-dark transition hover:bg-brand-mint"
                                >
                                    Buka Chat Tim
                                </a>
                            @else
                                <span class="text-[11px] text-ink-secondary">Ruang chat aktif di Fase 9</span>
                            @endif

                            <a
                                href="{{ route('lecturer.teams.show', $team) }}"
                                class="inline-flex items-center rounded-xl bg-brand-primary px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-brand-secondary"
                            >
                                Lihat Detail &rarr;
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@endsection
