@extends('layouts.app')

@section('title', 'Pengawasan Tim — Panel Admin — TeamMatch')
@section('breadcrumb', 'Pengawasan Tim')

@section('content')
    @php
        use App\Enums\TeamStatus;
    @endphp

    <div class="space-y-6">
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <h1 class="text-xl font-extrabold tracking-tight text-ink-primary lg:text-2xl">
                Pengawasan Seluruh Tim
            </h1>
            <p class="mt-1 text-sm text-ink-secondary">
                Pantau seluruh tim lintas kompetisi dan lakukan intervensi darurat bila terdapat pelanggaran atau tim bermasalah.
            </p>

            <form method="GET" action="{{ route('admin.teams.index') }}" class="mt-5 grid gap-3 sm:grid-cols-12">
                <div class="sm:col-span-4">
                    <input
                        type="text"
                        name="q"
                        value="{{ $filters['q'] }}"
                        placeholder="Cari nama tim, ketua, atau lomba..."
                        class="w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2 text-xs text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                    >
                </div>
                <div class="sm:col-span-3">
                    <select
                        name="competition_id"
                        class="w-full rounded-xl border border-border-subtle bg-white px-3 py-2 text-xs text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                    >
                        <option value="">Semua Kompetisi</option>
                        @foreach ($competitions as $comp)
                            <option value="{{ $comp->id }}" @selected($filters['competition_id'] === $comp->id)>
                                {{ $comp->name }} ({{ $comp->status->value }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <select
                        name="status"
                        class="w-full rounded-xl border border-border-subtle bg-white px-3 py-2 text-xs text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                    >
                        <option value="">Semua Status</option>
                        @foreach (TeamStatus::cases() as $statusCase)
                            <option value="{{ $statusCase->value }}" @selected($filters['status'] === $statusCase->value)>
                                {{ $statusCase->value }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-1">
                    <select
                        name="has_advisor"
                        aria-label="Filter status pembimbing"
                        class="w-full rounded-xl border border-border-subtle bg-white px-2.5 py-2 text-xs text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                    >
                        <option value="">Dosen</option>
                        <option value="1" @selected($filters['has_advisor'] === '1')>Ada</option>
                        <option value="0" @selected($filters['has_advisor'] === '0')>Belum</option>
                    </select>
                </div>
                <div class="flex items-center gap-2 sm:col-span-2">
                    <x-button type="submit" variant="primary" size="sm" class="flex-1">Filter</x-button>
                    @if ($filters['q'] !== '' || $filters['competition_id'] || $filters['status'] !== '' || $filters['has_advisor'] !== '')
                        <a href="{{ route('admin.teams.index') }}" class="text-xs font-semibold text-ink-secondary hover:text-brand-dark">Reset</a>
                    @endif
                </div>
            </form>
        </section>

        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            @if ($teams->isEmpty())
                <x-empty-state
                    title="Belum ada tim ditemukan"
                    description="Tidak ada tim yang sesuai dengan kriteria filter pengawasan saat ini."
                />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-border-subtle text-left text-sm">
                        <thead>
                            <tr class="text-xs font-semibold text-ink-secondary">
                                <th class="py-2.5 pr-4">Tim &amp; Kompetisi</th>
                                <th class="py-2.5 pr-4">Ketua Tim</th>
                                <th class="py-2.5 pr-4">Dosen Pembimbing</th>
                                <th class="py-2.5 pr-4">Anggota</th>
                                <th class="py-2.5 pr-4">Status</th>
                                <th class="py-2.5 text-right">Pengawasan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle/70">
                            @foreach ($teams as $team)
                                @php
                                    $variant = match ($team->status) {
                                        TeamStatus::OPEN => 'success',
                                        TeamStatus::FULL => 'warning',
                                        default => 'neutral',
                                    };
                                @endphp
                                <tr class="transition hover:bg-surface-canvas/70">
                                    <td class="py-3.5 pr-4">
                                        <a href="{{ route('admin.teams.show', $team) }}" class="font-bold text-ink-primary hover:text-brand-dark hover:underline">
                                            {{ $team->name }}
                                        </a>
                                        <p class="text-xs text-ink-secondary">{{ $team->competition?->name ?? '-' }}</p>
                                    </td>
                                    <td class="py-3.5 pr-4 text-xs">
                                        <p class="font-semibold text-ink-primary">{{ $team->leader?->name ?? '-' }}</p>
                                        <p class="text-ink-secondary">{{ $team->leader?->email ?? '' }}</p>
                                    </td>
                                    <td class="py-3.5 pr-4 text-xs">
                                        @if ($team->advisor)
                                            <span class="font-semibold text-brand-dark">{{ $team->advisor->name }}</span>
                                        @else
                                            <span class="text-ink-secondary">Belum ada</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 pr-4 text-xs font-semibold tabular-nums text-ink-primary">
                                        {{ $team->active_members_count }} / {{ $team->max_members }}
                                    </td>
                                    <td class="py-3.5 pr-4">
                                        <x-badge :variant="$variant">{{ $team->status->value }}</x-badge>
                                    </td>
                                    <td class="py-3.5 text-right">
                                        <a
                                            href="{{ route('admin.teams.show', $team) }}"
                                            class="inline-flex items-center rounded-xl border border-border-subtle bg-white px-3 py-1.5 text-xs font-semibold text-ink-primary transition hover:border-brand-primary hover:text-brand-dark"
                                        >
                                            Detail &amp; Intervensi &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($teams->hasPages())
                    <div class="mt-4 border-t border-border-subtle pt-4">
                        {{ $teams->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
