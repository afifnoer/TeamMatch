@extends('layouts.app')

@section('title', $competition->name.' — TeamMatch')
@section('breadcrumb', 'Kompetisi / Detail Lomba')

@section('content')
    @php
        use App\Enums\CompetitionStatus;
        use App\Support\DateTimeHelper;
        use Illuminate\Support\Facades\Route;

        $isOpen = $competition->status === CompetitionStatus::OPEN;
        $isUrgent = $isOpen && DateTimeHelper::isDeadlineUrgent($competition->registration_end);
        $formattedDeadline = DateTimeHelper::formatDateTimeWib($competition->registration_end);

        $hasActiveFilters = $filters['role_name'] !== ''
            || $filters['skill_id'] !== null
            || $filters['interest_id'] !== null
            || $filters['has_slot']
            || $filters['status'] !== 'open';
    @endphp

    <div class="space-y-6">
        <!-- Back Link -->
        <div>
            <a
                href="{{ route('competitions.index', ['tab' => $isOpen ? 'open' : 'closed']) }}"
                class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-secondary transition hover:text-brand-dark"
            >
                <span aria-hidden="true">&larr;</span>
                <span>Kembali ke Katalog Kompetisi</span>
            </a>
        </div>

        <!-- Competition Header Card (BR-25, DESIGN §5.3) -->
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($isOpen)
                            <x-badge variant="success">Pendaftaran Terbuka (OPEN)</x-badge>
                        @else
                            <x-badge variant="neutral">Arsip (CLOSED)</x-badge>
                        @endif

                        @if ($competition->is_verified)
                            <x-badge variant="success">&#10003; Terverifikasi</x-badge>
                        @endif

                        <x-badge variant="neutral">{{ $competition->competition_type }}</x-badge>
                    </div>

                    <h1 class="mt-3 text-xl font-extrabold tracking-tight text-ink-primary lg:text-2xl">
                        {{ $competition->name }}
                    </h1>

                    <p class="mt-1 text-sm font-medium text-ink-secondary">
                        Diselenggarakan oleh <span class="text-ink-primary">{{ $competition->organizer }}</span>
                        @if ($competition->creator)
                            &middot; Diunggah oleh <span class="text-ink-primary">{{ $competition->creator->name }}</span>
                        @endif
                    </p>

                    <!-- Metadata Chips -->
                    <div class="mt-4 flex flex-wrap gap-3 text-xs">
                        <div class="inline-flex items-center gap-1.5 rounded-xl border {{ $isUrgent ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-border-subtle bg-surface-canvas text-ink-primary' }} px-3 py-2 font-semibold tabular-nums">
                            <span>Batas Daftar:</span>
                            <span>{{ $formattedDeadline }}</span>
                        </div>

                        @if ($competition->location)
                            <div class="inline-flex items-center gap-1.5 rounded-xl border border-border-subtle bg-surface-canvas px-3 py-2 font-medium text-ink-primary">
                                <span>Lokasi:</span>
                                <span>{{ $competition->location }}</span>
                            </div>
                        @endif

                        <div class="inline-flex items-center gap-1.5 rounded-xl border border-brand-light/70 bg-brand-mint/50 px-3 py-2 font-semibold tabular-nums text-brand-dark">
                            <span>{{ $competition->open_teams_count }} Tim Terbuka</span>
                            <span class="text-brand-dark/60">({{ $competition->teams_count }} Total Tim)</span>
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="mt-5 border-t border-border-subtle pt-4">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-ink-secondary">Deskripsi Kompetisi</h2>
                        <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-ink-primary">
                            {{ $competition->description }}
                        </p>
                    </div>

                    @if ($competition->guide_url)
                        <div class="mt-4">
                            <a
                                href="{{ $competition->guide_url }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-brand-primary/40 bg-brand-mint/35 px-3.5 py-2 text-xs font-semibold text-brand-dark transition hover:bg-brand-mint"
                            >
                                <span>Buka Panduan Resmi Lomba</span>
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </div>
                    @endif
                </div>

                <!-- Action Column -->
                <div class="flex shrink-0 flex-col gap-2.5 sm:flex-row lg:w-60 lg:flex-col">
                    @if ($isOpen && auth()->user()?->isStudent())
                        @if (Route::has('teams.create'))
                            <x-button
                                :href="route('teams.create', ['competition_id' => $competition->id])"
                                variant="primary"
                                size="md"
                                class="w-full"
                            >
                                + Buat Tim di Lomba Ini
                            </x-button>
                        @else
                            <x-button
                                type="button"
                                variant="primary"
                                size="md"
                                class="w-full"
                                disabled
                                title="Tersedia pada Fase 5 (Manajemen Tim)"
                            >
                                + Buat Tim di Lomba Ini
                            </x-button>
                        @endif

                        @if (Route::has('teams.explore'))
                            <x-button
                                :href="route('teams.explore', ['competition_id' => $competition->id])"
                                variant="outline"
                                size="md"
                                class="w-full"
                            >
                                Rekomendasi Tim Saya
                            </x-button>
                        @else
                            <x-button
                                type="button"
                                variant="outline"
                                size="md"
                                class="w-full"
                                disabled
                                title="Tersedia pada Fase 7 (Mesin Rekomendasi)"
                            >
                                Rekomendasi Tim Saya
                            </x-button>
                        @endif
                    @endif

                    @can('update', $competition)
                        <x-button
                            :href="route('competitions.edit', $competition)"
                            variant="secondary"
                            size="sm"
                            class="w-full"
                        >
                            Edit Kompetisi
                        </x-button>
                    @endcan

                    @can('delete', $competition)
                        <x-button
                            type="button"
                            variant="danger"
                            size="sm"
                            class="w-full"
                            @click="$dispatch('open-modal', 'delete-competition')"
                        >
                            Hapus Kompetisi
                        </x-button>
                    @endcan
                </div>
            </div>

            @can('delete', $competition)
                <x-confirm-modal
                    name="delete-competition"
                    title="Hapus Kompetisi Ini?"
                    message="Kompetisi {{ $competition->name }} akan dihapus permanen dari katalog. Tindakan ini tidak dapat dibatalkan."
                >
                    <form method="POST" action="{{ route('competitions.destroy', $competition) }}">
                        @csrf
                        @method('DELETE')
                        <x-button type="submit" variant="danger" size="sm">
                            Ya, Hapus Kompetisi
                        </x-button>
                    </form>
                </x-confirm-modal>
            @endcan
        </section>

        <!-- Daftar Tim Tersedia (BR-25, bebas PII SR-03) -->
        <section class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-bold text-ink-primary">Daftar Tim Tersedia</h2>
                    <p class="mt-0.5 text-xs text-ink-secondary">
                        Temukan tim pada kompetisi ini berdasarkan posisi, keahlian, bidang minat, dan ketersediaan slot.
                    </p>
                </div>
                <x-badge variant="success">{{ $teams->total() }} Tim Ditemukan</x-badge>
            </div>

            <!-- Filter Bar -->
            <form
                method="GET"
                action="{{ route('competitions.show', $competition) }}"
                class="grid gap-3 rounded-2xl border border-border-subtle bg-white p-4 shadow-xs sm:grid-cols-12"
            >
                <div class="sm:col-span-3">
                    <label for="filter-role" class="block text-[11px] font-semibold text-ink-secondary">Posisi Dicari</label>
                    <input
                        id="filter-role"
                        name="role_name"
                        type="text"
                        value="{{ $filters['role_name'] }}"
                        placeholder="Mis. Frontend, Backend, UI/UX"
                        class="mt-1 block w-full rounded-xl border border-border-subtle bg-surface-canvas px-3 py-2 text-sm text-ink-primary focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-mint"
                    >
                </div>

                <div class="sm:col-span-3">
                    <label for="filter-skill" class="block text-[11px] font-semibold text-ink-secondary">Keahlian (Skill)</label>
                    <select
                        id="filter-skill"
                        name="skill_id"
                        class="mt-1 block w-full rounded-xl border border-border-subtle bg-surface-canvas px-3 py-2 text-sm text-ink-primary focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-mint"
                    >
                        <option value="">Semua Keahlian</option>
                        @foreach ($skills as $skill)
                            <option value="{{ $skill->id }}" @selected($filters['skill_id'] === $skill->id)>
                                {{ $skill->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-3">
                    <label for="filter-interest" class="block text-[11px] font-semibold text-ink-secondary">Bidang Minat</label>
                    <select
                        id="filter-interest"
                        name="interest_id"
                        class="mt-1 block w-full rounded-xl border border-border-subtle bg-surface-canvas px-3 py-2 text-sm text-ink-primary focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-mint"
                    >
                        <option value="">Semua Minat</option>
                        @foreach ($interests as $interest)
                            <option value="{{ $interest->id }}" @selected($filters['interest_id'] === $interest->id)>
                                {{ $interest->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-3">
                    <label for="filter-status" class="block text-[11px] font-semibold text-ink-secondary">Status Tim</label>
                    <select
                        id="filter-status"
                        name="status"
                        class="mt-1 block w-full rounded-xl border border-border-subtle bg-surface-canvas px-3 py-2 text-sm text-ink-primary focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-mint"
                    >
                        <option value="open" @selected($filters['status'] === 'open')>Hanya Tim Terbuka (OPEN)</option>
                        <option value="all" @selected($filters['status'] === 'all')>Semua Status Tim</option>
                    </select>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border-subtle/70 pt-3 sm:col-span-12">
                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink-primary">
                        <input
                            type="checkbox"
                            name="has_slot"
                            value="1"
                            @checked($filters['has_slot'])
                            class="h-4 w-4 rounded border-border-subtle text-brand-primary focus:ring-brand-primary"
                        >
                        <span>Hanya tampilkan tim yang masih memiliki slot kosong</span>
                    </label>

                    <div class="flex items-center gap-2">
                        @if ($hasActiveFilters)
                            <x-button :href="route('competitions.show', $competition)" variant="secondary" size="sm">
                                Reset Filter
                            </x-button>
                        @endif
                        <x-button type="submit" variant="primary" size="sm">
                            Terapkan Filter
                        </x-button>
                    </div>
                </div>
            </form>

            <!-- Teams Grid -->
            @if ($teams->isEmpty())
                <div class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
                    <x-empty-state
                        title="Belum ada tim yang sesuai kriteria"
                        :description="$hasActiveFilters
                            ? 'Coba longgarkan filter posisi, keahlian, atau minat untuk melihat lebih banyak tim.'
                            : ($isOpen ? 'Belum ada tim terbuka di kompetisi ini. Anda dapat membuat tim pertama!' : 'Tidak ada tim terdaftar yang cocok pada kompetisi arsip ini.')"
                    >
                        @if ($hasActiveFilters)
                            <x-slot:actions>
                                <x-button :href="route('competitions.show', $competition)" variant="secondary" size="sm">
                                    Reset Filter
                                </x-button>
                            </x-slot:actions>
                        @endif
                    </x-empty-state>
                </div>
            @else
                <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($teams as $team)
                        <x-team-card
                            :team="$team"
                            :href="Route::has('teams.public.show') ? route('teams.public.show', $team) : null"
                            action-label="Lihat Detail Tim"
                        />
                    @endforeach
                </div>

                @if ($teams->hasPages())
                    <div class="pt-2">
                        {{ $teams->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
