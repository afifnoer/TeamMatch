@extends('layouts.app')

@section('title', 'Katalog Kompetisi — TeamMatch')
@section('breadcrumb', 'Kompetisi')

@section('content')
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink-primary lg:text-2xl">Katalog Kompetisi</h1>
                <p class="mt-1 text-sm text-ink-secondary">
                    Jelajahi lomba aktif untuk membentuk atau bergabung tim, atau tinjau arsip kompetisi yang telah ditutup.
                </p>
            </div>

            <x-button :href="route('competitions.create')" variant="primary" size="md">
                + Unggah Lomba
            </x-button>
        </div>

        <!-- 2 Tab: OPEN & CLOSED (DESIGN §5.3) -->
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-border-subtle">
            <nav class="-mb-px flex gap-2" aria-label="Tab Status Kompetisi">
                <a
                    href="{{ route('competitions.index', array_filter(['tab' => 'open', 'q' => $search, 'type' => $selectedType])) }}"
                    class="inline-flex items-center gap-2 border-b-2 px-4 py-3 text-sm font-semibold transition {{ $tab === 'open' ? 'border-brand-primary text-brand-dark' : 'border-transparent text-ink-secondary hover:border-slate-300 hover:text-ink-primary' }}"
                >
                    <span>Lomba Aktif (OPEN)</span>
                    <span class="rounded-full px-2 py-0.5 text-xs font-bold tabular-nums {{ $tab === 'open' ? 'bg-brand-mint text-brand-dark' : 'bg-slate-100 text-slate-600' }}">
                        {{ $openCount }}
                    </span>
                </a>

                <a
                    href="{{ route('competitions.index', array_filter(['tab' => 'closed', 'q' => $search, 'type' => $selectedType])) }}"
                    class="inline-flex items-center gap-2 border-b-2 px-4 py-3 text-sm font-semibold transition {{ $tab === 'closed' ? 'border-brand-primary text-brand-dark' : 'border-transparent text-ink-secondary hover:border-slate-300 hover:text-ink-primary' }}"
                >
                    <span>Arsip (CLOSED)</span>
                    <span class="rounded-full px-2 py-0.5 text-xs font-bold tabular-nums {{ $tab === 'closed' ? 'bg-brand-mint text-brand-dark' : 'bg-slate-100 text-slate-600' }}">
                        {{ $closedCount }}
                    </span>
                </a>
            </nav>
        </div>

        <!-- Search & Category Filter -->
        <form
            method="GET"
            action="{{ route('competitions.index') }}"
            class="grid gap-3 rounded-2xl border border-border-subtle bg-white p-4 shadow-xs sm:grid-cols-12"
        >
            <input type="hidden" name="tab" value="{{ $tab }}">

            <div class="sm:col-span-6">
                <label for="search-competitions" class="sr-only">Cari kompetisi</label>
                <input
                    id="search-competitions"
                    name="q"
                    type="search"
                    value="{{ $search }}"
                    placeholder="Cari nama lomba atau penyelenggara (mis. GEMASTIK, PKM)..."
                    class="block w-full rounded-xl border border-border-subtle bg-surface-canvas px-3.5 py-2.5 text-sm text-ink-primary placeholder:text-slate-400 focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-mint"
                >
            </div>

            <div class="sm:col-span-4">
                <label for="type-filter" class="sr-only">Kategori lomba</label>
                <select
                    id="type-filter"
                    name="type"
                    class="block w-full rounded-xl border border-border-subtle bg-surface-canvas px-3.5 py-2.5 text-sm text-ink-primary focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-mint"
                >
                    <option value="">Semua Kategori</option>
                    @foreach ($competitionTypes as $typeOption)
                        <option value="{{ $typeOption }}" @selected($selectedType === $typeOption)>
                            {{ $typeOption }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex gap-2 sm:col-span-2">
                <x-button type="submit" variant="primary" size="md" class="flex-1">
                    Cari
                </x-button>
                @if ($search !== '' || $selectedType !== '')
                    <x-button :href="route('competitions.index', ['tab' => $tab])" variant="secondary" size="md">
                        Reset
                    </x-button>
                @endif
            </div>
        </form>

        <!-- Competition Grid -->
        @if ($competitions->isEmpty())
            <div class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                <x-empty-state
                    :title="$tab === 'open' ? 'Belum ada kompetisi aktif yang cocok' : 'Belum ada arsip kompetisi'"
                    :description="$search !== '' || $selectedType !== ''
                        ? 'Coba ubah kata kunci pencarian atau pilih kategori lain untuk menemukan kompetisi.'
                        : ($tab === 'open' ? 'Jadilah yang pertama mengunggah informasi lomba baru ke katalog TeamMatch.' : 'Kompetisi yang melewati batas pendaftaran akan berpindah otomatis ke tab Arsip.')"
                >
                    <x-slot:actions>
                        @if ($search !== '' || $selectedType !== '')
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
