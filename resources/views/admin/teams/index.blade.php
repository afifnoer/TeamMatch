@extends('layouts.app')

@section('title', 'Pengawasan Tim — Panel Admin — TeamMatch')

@section('breadcrumbs')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Pengawasan Tim'],
    ]" />
@endsection

@section('content')
    @php
        use App\Enums\TeamStatus;

        $hasActiveFilter = $filters['q'] !== '' || $filters['competition_id'] || $filters['status'] !== '' || $filters['has_advisor'] !== '';
    @endphp

    <div class="space-y-6">
        <!-- Clean Page Header -->
        <header class="border-b border-border-subtle pb-5">
            <h1 class="text-xl font-bold tracking-tight text-ink-primary sm:text-2xl">
                Pengawasan Seluruh Tim
            </h1>
            <p class="mt-1 text-sm text-ink-secondary">
                Pantau seluruh tim lintas kompetisi dan lakukan intervensi darurat bila ditemukan pelanggaran.
            </p>
        </header>

        <!-- Unified Filter + Table Surface -->
        <section class="overflow-hidden rounded-xl border border-border-subtle bg-white">
            <form method="GET" action="{{ route('admin.teams.index') }}" class="border-b border-border-subtle bg-slate-50/60 px-5 py-3.5">
                <div class="grid gap-2.5 sm:grid-cols-12">
                    <div class="sm:col-span-3">
                        <input
                            type="text"
                            name="q"
                            value="{{ $filters['q'] }}"
                            aria-label="Cari tim, ketua, atau lomba"
                            placeholder="Cari tim, ketua, atau lomba..."
                            class="h-9 w-full rounded-lg border border-border-subtle bg-white px-3 text-xs text-ink-primary placeholder:text-slate-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                        >
                    </div>
                    @php
                        $adminTeamCompOptions = array_merge(
                            [['value' => '', 'label' => 'Semua Kompetisi']],
                            $competitions->map(static fn ($comp): array => [
                                'value' => (string) $comp->id,
                                'label' => (string) $comp->name,
                                'badge' => (string) $comp->status->value,
                                'badgeVariant' => $comp->status->value === 'OPEN' ? 'success' : 'neutral',
                                'keywords' => (string) $comp->status->value,
                            ])->values()->all()
                        );
                        $adminTeamStatusOptions = array_merge(
                            [['value' => '', 'label' => 'Semua Status']],
                            array_map(static fn ($statusCase): array => [
                                'value' => $statusCase->value,
                                'label' => $statusCase->value,
                            ], TeamStatus::cases())
                        );
                        $adminTeamAdvisorOptions = [
                            ['value' => '', 'label' => 'Pembimbing'],
                            ['value' => '1', 'label' => 'Sudah Ada'],
                            ['value' => '0', 'label' => 'Belum Ada'],
                        ];
                    @endphp
                    <div class="sm:col-span-3">
                        <x-select
                            name="competition_id"
                            :options="$adminTeamCompOptions"
                            :value="(string) ($filters['competition_id'] ?? '')"
                            placeholder="Semua Kompetisi"
                            :searchable="true"
                            search-placeholder="Cari kompetisi..."
                            empty-text="Kompetisi tidak ditemukan."
                            size="sm"
                            rounded="lg"
                            aria-label="Filter kompetisi"
                        />
                    </div>
                    <div class="sm:col-span-2">
                        <x-select
                            name="status"
                            :options="$adminTeamStatusOptions"
                            :value="(string) ($filters['status'] ?? '')"
                            placeholder="Semua Status"
                            size="sm"
                            rounded="lg"
                            aria-label="Filter status tim"
                        />
                    </div>
                    <div class="sm:col-span-2">
                        <x-select
                            name="has_advisor"
                            :options="$adminTeamAdvisorOptions"
                            :value="(string) ($filters['has_advisor'] ?? '')"
                            placeholder="Pembimbing"
                            size="sm"
                            rounded="lg"
                            aria-label="Filter status pembimbing"
                        />
                    </div>
                    <div class="flex items-center gap-2 sm:col-span-2">
                        <x-button type="submit" variant="primary" size="sm" class="flex-1">Filter</x-button>
                        @if ($hasActiveFilter)
                            <x-button :href="route('admin.teams.index')" variant="ghost" size="sm">Reset</x-button>
                        @endif
                    </div>
                </div>
            </form>

            @if ($teams->isEmpty())
                <div class="p-6">
                    <x-empty-state
                        title="Belum ada tim ditemukan"
                        description="Tidak ada tim yang sesuai dengan kriteria filter pengawasan saat ini."
                    />
                </div>
            @else
                <div class="scrollbar-thin overflow-x-auto">
                    <table class="min-w-full divide-y divide-border-subtle text-left text-sm">
                        <thead class="bg-slate-50/80">
                            <tr class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <th class="py-3 pr-4 pl-5">Tim &amp; Kompetisi</th>
                                <th class="px-3 py-3">Ketua Tim</th>
                                <th class="px-3 py-3">Dosen Pembimbing</th>
                                <th class="px-3 py-3">Anggota</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="py-3 pr-5 pl-3 text-right">Pengawasan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle/80 bg-white">
                            @foreach ($teams as $team)
                                @php
                                    $variant = match ($team->status) {
                                        TeamStatus::OPEN => 'success',
                                        TeamStatus::FULL => 'warning',
                                        default => 'neutral',
                                    };
                                @endphp
                                <tr class="transition-colors hover:bg-slate-50/75">
                                    <td class="py-3.5 pr-4 pl-5">
                                        <a href="{{ route('admin.teams.show', $team) }}" class="font-semibold text-ink-primary transition-colors hover:text-brand-dark hover:underline">
                                            {{ $team->name }}
                                        </a>
                                        <p class="mt-0.5 text-xs text-ink-secondary">{{ $team->competition?->name ?? '-' }}</p>
                                    </td>
                                    <td class="px-3 py-3.5 text-xs">
                                        <p class="font-semibold text-ink-primary">{{ $team->leader?->name ?? '-' }}</p>
                                        <p class="mt-0.5 text-ink-secondary">{{ $team->leader?->email ?? '' }}</p>
                                    </td>
                                    <td class="px-3 py-3.5 text-xs">
                                        @if ($team->advisor)
                                            <span class="font-medium text-brand-dark">{{ $team->advisor->name }}</span>
                                        @else
                                            <span class="text-slate-400">Belum ada</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3.5 text-xs font-semibold whitespace-nowrap tabular-nums text-ink-primary">
                                        {{ $team->active_members_count }} / {{ $team->max_members }}
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <x-badge :variant="$variant" dot="true">{{ $team->status->value }}</x-badge>
                                    </td>
                                    <td class="py-3.5 pr-5 pl-3 text-right">
                                        <x-button :href="route('admin.teams.show', $team)" variant="secondary" size="xs">
                                            Detail &amp; Intervensi
                                        </x-button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($teams->hasPages())
                    <div class="border-t border-border-subtle bg-slate-50/50 px-5 py-3">
                        {{ $teams->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
