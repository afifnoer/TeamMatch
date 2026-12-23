@extends('layouts.app')

@section('title', 'Katalog Kompetisi — TeamMatch')
@section('breadcrumb', 'Kompetisi')

@section('content')
    @php
        $hasFilters = $search !== '' || $selectedType !== '';
        $typeFilterOptions = array_merge(
            [['value' => '', 'label' => 'Semua Kategori']],
            $competitionTypes->map(static fn ($typeOption): array => [
                'value' => (string) $typeOption,
                'label' => (string) $typeOption,
            ])->values()->all()
        );
    @endphp

    <div class="space-y-6">
        <!-- Editorial Clean Header -->
        <header class="flex flex-col gap-4 border-b border-border-subtle pb-5 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <h1 class="text-xl font-bold tracking-tight text-ink-primary sm:text-2xl">
                    Katalog Kompetisi
                </h1>
                <p class="mt-1 text-sm text-ink-secondary">
                    Jelajahi lomba aktif untuk membentuk atau bergabung tim, atau tinjau arsip kompetisi sebelumnya.
                </p>
            </div>

            <div class="shrink-0">
                <x-button :href="route('competitions.create')" variant="primary" size="md" class="rounded-xl">
                    + Unggah Lomba
                </x-button>
            </div>
        </header>

        <!-- Unified Clean Toolbar: Tabs (Lomba Aktif & Arsip) + Search & Dropdown Kategori -->
        <div class="flex flex-col gap-3 border-b border-border-subtle pb-3 lg:flex-row lg:items-center lg:justify-between lg:pb-0">
            <!-- Status Tabs: Hanya Lomba Aktif & Arsip -->
            <nav class="-mb-px flex items-center gap-5" aria-label="Status Kompetisi">
                <a
                    href="{{ route('competitions.index', array_filter(['tab' => 'open', 'q' => $search, 'type' => $selectedType])) }}"
                    class="inline-flex items-center gap-2 border-b-2 pb-3 text-sm transition-colors {{ $tab === 'open' ? 'border-brand-primary font-bold text-ink-primary' : 'border-transparent font-medium text-ink-secondary hover:text-ink-primary' }}"
                >
                    <span>Lomba Aktif</span>
                    <span class="rounded-full px-2 py-0.5 text-xs font-bold tabular-nums {{ $tab === 'open' ? 'bg-brand-mint text-brand-dark' : 'bg-slate-200/70 text-ink-secondary' }}">
                        {{ $openCount }}
                    </span>
                </a>

                <a
                    href="{{ route('competitions.index', array_filter(['tab' => 'closed', 'q' => $search, 'type' => $selectedType])) }}"
                    class="inline-flex items-center gap-2 border-b-2 pb-3 text-sm transition-colors {{ $tab === 'closed' ? 'border-brand-primary font-bold text-ink-primary' : 'border-transparent font-medium text-ink-secondary hover:text-ink-primary' }}"
                >
                    <span>Arsip</span>
                    <span class="rounded-full px-2 py-0.5 text-xs font-bold tabular-nums {{ $tab === 'closed' ? 'bg-brand-mint text-brand-dark' : 'bg-slate-200/70 text-ink-secondary' }}">
                        {{ $closedCount }}
                    </span>
                </a>
            </nav>

            <!-- Search & Category Filter Ramping (Sejajar di Kanan) -->
            <form
                method="GET"
                action="{{ route('competitions.index') }}"
                class="flex flex-col gap-2 sm:flex-row sm:items-center lg:pb-2.5"
            >
                <input type="hidden" name="tab" value="{{ $tab }}">

                <div class="relative flex-1 sm:w-64 lg:w-72">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                    </span>
                    <label for="search-competitions" class="sr-only">Cari kompetisi</label>
                    <input
                        id="search-competitions"
                        name="q"
                        type="search"
                        value="{{ $search }}"
                        placeholder="Cari lomba atau penyelenggara..."
                        class="block h-9 w-full rounded-xl border border-border-subtle bg-white pr-8 pl-9 text-xs text-ink-primary placeholder:text-slate-400 transition-colors focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                    >
                    @if ($search !== '')
                        <a
                            href="{{ route('competitions.index', array_filter(['tab' => $tab, 'type' => $selectedType])) }}"
                            aria-label="Hapus kata kunci pencarian"
                            class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-slate-400 transition-colors hover:text-ink-primary"
                        >
                            &times;
                        </a>
                    @endif
                </div>

                <div class="sm:w-48">
                    <label for="type-filter" class="sr-only">Kategori lomba</label>
                    <x-select
                        id="type-filter"
                        name="type"
                        :options="$typeFilterOptions"
                        :value="$selectedType"
                        placeholder="Semua Kategori"
                        :searchable="true"
                        search-placeholder="Cari kategori..."
                        empty-text="Kategori tidak ditemukan."
                        :auto-submit="true"
                        size="sm"
                        rounded="xl"
                        aria-label="Kategori lomba"
                    />
                </div>

                @if ($hasFilters)
                    <a
                        href="{{ route('competitions.index', ['tab' => $tab]) }}"
                        class="inline-flex h-9 items-center justify-center rounded-xl px-2.5 text-xs font-semibold text-ink-secondary transition-colors hover:bg-white hover:text-red-600"
                    >
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <!-- Competition Grid -->
        @if ($competitions->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8">
                <x-empty-state
                    :title="$tab === 'open' ? 'Belum ada kompetisi aktif yang cocok' : 'Belum ada arsip kompetisi'"
                    :description="$hasFilters
                        ? 'Coba ubah kata kunci pencarian atau pilih kategori lain untuk menemukan kompetisi.'
                        : ($tab === 'open' ? 'Jadilah yang pertama mengunggah informasi lomba baru ke katalog TeamMatch.' : 'Kompetisi yang melewati batas pendaftaran akan berpindah otomatis ke tab Arsip.')"
                >
                    <x-slot:actions>
                        @if ($hasFilters)
                            <x-button :href="route('competitions.index', ['tab' => $tab])" variant="secondary" size="sm">
                                Tampilkan Semua
                            </x-button>
                        @endif
                        <x-button :href="route('competitions.create')" variant="primary" size="sm">
                            + Unggah Lomba
                        </x-button>
                    </x-slot:actions>
                </x-empty-state>
            </div>
        @else
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($competitions as $competition)
                    <x-competition-card :competition="$competition" />
                @endforeach
            </div>

            @if ($competitions->hasPages())
                <div class="pt-2">
                    {{ $competitions->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
