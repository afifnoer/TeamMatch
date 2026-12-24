@extends('layouts.app')

@section('title', $competition->name.' — TeamMatch')

@section('breadcrumbs')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Kompetisi', 'url' => route('competitions.index', ['tab' => $competition->status === \App\Enums\CompetitionStatus::OPEN ? 'open' : 'closed'])],
        ['label' => $competition->name],
    ]" />
@endsection

@section('content')
    @php
        use App\Enums\CompetitionStatus;
        use App\Support\DateTimeHelper;
        use Carbon\CarbonImmutable;
        use Illuminate\Support\Facades\Route;

        $isOpen = $competition->status === CompetitionStatus::OPEN;
        $isUrgent = $isOpen && DateTimeHelper::isDeadlineUrgent($competition->registration_end);
        $formattedDeadline = DateTimeHelper::formatDateTimeWib($competition->registration_end);

        $deadlineBadge = 'Ditutup';
        if ($isOpen && $competition->registration_end) {
            $nowWib = CarbonImmutable::now(DateTimeHelper::displayTimezone());
            $deadlineWib = DateTimeHelper::toDisplay($competition->registration_end);
            $diffSeconds = $nowWib->diffInSeconds($deadlineWib, false);

            if ($diffSeconds <= 0) {
                $deadlineBadge = 'Berakhir';
            } elseif ($diffSeconds < 86400) {
                $hoursLeft = max(1, (int) ceil($diffSeconds / 3600));
                $deadlineBadge = $hoursLeft.' jam lagi';
            } else {
                $daysLeft = (int) ceil($diffSeconds / 86400);
                $deadlineBadge = $daysLeft.' hari lagi';
            }
        }

        $guideHost = null;
        if (! empty($competition->guide_url)) {
            $parsed = parse_url($competition->guide_url);
            $guideHost = ($parsed['host'] ?? '').(($parsed['path'] ?? '') !== '/' ? ($parsed['path'] ?? '') : '');
            $guideHost = rtrim($guideHost, '/');
        }

        $activeFilterCount = 0;
        if ($filters['role_name'] !== '') {
            $activeFilterCount++;
        }
        if ($filters['skill_id'] !== null) {
            $activeFilterCount++;
        }
        if ($filters['interest_id'] !== null) {
            $activeFilterCount++;
        }
        if ($filters['has_slot']) {
            $activeFilterCount++;
        }
        if ($filters['status'] !== 'open') {
            $activeFilterCount++;
        }

        $hasActiveFilters = $activeFilterCount > 0;
        $canManage = auth()->user()?->can('update', $competition) || auth()->user()?->can('delete', $competition);
    @endphp

    <div class="space-y-6">
        <!-- Editorial Page Header (Ringan & Bersih) -->
        <header class="border-b border-border-subtle pb-6">
            <div class="flex flex-wrap items-center gap-2">
                @if ($isOpen)
                    <x-badge variant="success" dot="true">Pendaftaran Terbuka</x-badge>
                @else
                    <x-badge variant="neutral" dot="true">Arsip</x-badge>
                @endif

                <span class="rounded-md bg-white px-2.5 py-0.5 text-[11px] font-semibold leading-5 text-slate-600 ring-1 ring-inset ring-border-subtle">
                    {{ $competition->competition_type }}
                </span>

                @if ($competition->is_verified)
                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-brand-primary">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M16.403 12.652a3 3 0 0 0 0-5.304 3 3 0 0 0-3.75-3.751 3 3 0 0 0-5.305 0 3 3 0 0 0-3.751 3.75 3 3 0 0 0 0 5.305 3 3 0 0 0 3.75 3.751 3 3 0 0 0 5.305 0 3 3 0 0 0 3.751-3.75Zm-2.546-4.46a.75.75 0 0 0-1.214-.883l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                        </svg>
                        <span>Terverifikasi</span>
                    </span>
                @endif
            </div>

            <h1 class="mt-3 text-xl font-extrabold tracking-tight text-ink-primary sm:text-2xl">
                {{ $competition->name }}
            </h1>

            <p class="mt-1.5 text-sm text-ink-secondary">
                Diselenggarakan oleh <span class="font-semibold text-ink-primary">{{ $competition->organizer }}</span>
                @if ($competition->creator)
                    <span class="mx-1.5 text-slate-300" aria-hidden="true">&middot;</span>
                    Diunggah oleh <span class="font-medium text-ink-primary">{{ $competition->creator->name }}</span>
                @endif
            </p>
        </header>

        <!-- Layout 2-Kolom Editorial: Kiri (Konten & Tim) + Kanan (Sticky Ringkasan & Aksi) -->
        <div class="grid gap-6 lg:grid-cols-12 lg:items-start">

            <!-- KOLOM KIRI: Tentang Kompetisi & Daftar Tim Tersedia -->
            <div class="min-w-0 space-y-6 lg:col-span-8">

                <!-- 1. Kartu Tentang Kompetisi -->
                <section class="rounded-2xl border border-border-subtle bg-white p-5 shadow-2xs sm:p-6">
                    <h2 class="text-sm font-bold text-ink-primary">Tentang Kompetisi</h2>
                    <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $competition->description }}</p>

                    @if ($competition->guide_url)
                        <a
                            href="{{ $competition->guide_url }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="group mt-5 flex items-center justify-between gap-3 rounded-xl border border-border-subtle bg-surface-canvas/70 px-3.5 py-2.5 transition-colors hover:border-brand-primary/50 hover:bg-brand-mint/30 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                        >
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-border-subtle bg-white text-brand-dark transition-colors group-hover:border-brand-light group-hover:bg-brand-mint/70">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-ink-primary">Panduan Resmi Lomba</p>
                                    <p class="truncate text-xs text-ink-secondary">{{ $guideHost ?: $competition->guide_url }}</p>
                                </div>
                            </div>
                            <span class="inline-flex h-7 shrink-0 items-center gap-1 rounded-lg px-2 text-xs font-semibold text-ink-secondary transition-colors group-hover:text-brand-dark">
                                <span>Buka</span>
                                <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M4.25 5.5a.75.75 0 0 0-.75.75v8.5c0 .414.336.75.75.75h8.5a.75.75 0 0 0 .75-.75v-4a.75.75 0 0 1 1.5 0v4A2.25 2.25 0 0 1 12.75 17h-8.5A2.25 2.25 0 0 1 2 14.75v-8.5A2.25 2.25 0 0 1 4.25 4h5a.75.75 0 0 1 0 1.5h-5Z" clip-rule="evenodd" />
                                    <path fill-rule="evenodd" d="M6.194 12.753a.75.75 0 0 0 1.06.053L16.5 4.44v2.81a.75.75 0 0 0 1.5 0v-4.5a.75.75 0 0 0-.75-.75h-4.5a.75.75 0 0 0 0 1.5h2.553l-9.056 8.194a.75.75 0 0 0-.053 1.06Z" clip-rule="evenodd" />
                                </svg>
                            </span>
                        </a>
                    @endif
                </section>

                <!-- 2. Daftar Tim Tersedia (BR-25, bebas PII SR-03) -->
                <section
                    x-data="{ filterOpen: {{ $hasActiveFilters ? 'true' : 'false' }} }"
                    class="space-y-5 rounded-2xl border border-border-subtle bg-white p-5 shadow-2xs sm:p-6"
                >
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-sm font-bold text-ink-primary">Daftar Tim Tersedia</h2>
                                <span class="rounded-full bg-brand-mint px-2 py-0.5 text-xs font-bold tabular-nums text-brand-dark">
                                    {{ $teams->total() }} Tim
                                </span>
                            </div>
                            <p class="mt-0.5 text-xs text-ink-secondary">
                                Temukan tim yang sesuai dengan posisi, keahlian, bidang minat, dan ketersediaan slot Anda.
                            </p>
                        </div>

                        <button
                            type="button"
                            @click="filterOpen = !filterOpen"
                            :aria-expanded="filterOpen"
                            :class="filterOpen || {{ $hasActiveFilters ? 'true' : 'false' }} ? 'border-brand-dark bg-brand-dark text-white' : 'border-border-subtle bg-white text-ink-primary hover:border-slate-300 hover:bg-slate-50'"
                            class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-xl border px-3 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                        >
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75" />
                            </svg>
                            <span>Filter{{ $activeFilterCount > 0 ? " ({$activeFilterCount})" : '' }}</span>
                        </button>
                    </div>

                    <!-- Collapsible Clean Filter Panel -->
                    <form
                        x-show="filterOpen"
                        x-cloak
                        method="GET"
                        action="{{ route('competitions.show', $competition) }}"
                        class="space-y-3 rounded-xl border border-border-subtle bg-surface-canvas p-4"
                    >
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="filter-role" class="block text-xs font-semibold text-slate-600">Posisi Dicari</label>
                                <input
                                    id="filter-role"
                                    name="role_name"
                                    type="text"
                                    value="{{ $filters['role_name'] }}"
                                    placeholder="Mis. Frontend, Backend, UI/UX"
                                    class="mt-1 block h-9 w-full rounded-lg border border-border-subtle bg-white px-3 text-xs text-ink-primary placeholder:text-slate-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                                >
                            </div>

                            @php
                                $skillFilterOptions = array_merge(
                                    [['value' => '', 'label' => 'Semua Keahlian']],
                                    $skills->map(static fn ($skill): array => [
                                        'value' => (string) $skill->id,
                                        'label' => (string) $skill->name,
                                    ])->values()->all()
                                );

                                $interestFilterOptions = array_merge(
                                    [['value' => '', 'label' => 'Semua Minat']],
                                    $interests->map(static fn ($interest): array => [
                                        'value' => (string) $interest->id,
                                        'label' => (string) $interest->name,
                                    ])->values()->all()
                                );

                                $statusFilterOptions = [
                                    ['value' => 'open', 'label' => 'Hanya Tim Terbuka'],
                                    ['value' => 'all', 'label' => 'Semua Status Tim'],
                                ];
                            @endphp

                            <div>
                                <label for="filter-skill" class="block text-xs font-semibold text-slate-600">Keahlian</label>
                                <x-select
                                    id="filter-skill"
                                    name="skill_id"
                                    :options="$skillFilterOptions"
                                    :value="(string) ($filters['skill_id'] ?? '')"
                                    placeholder="Semua Keahlian"
                                    :searchable="true"
                                    search-placeholder="Cari keahlian..."
                                    empty-text="Keahlian tidak ditemukan."
                                    size="sm"
                                    rounded="lg"
                                    class="mt-1"
                                />
                            </div>

                            <div>
                                <label for="filter-interest" class="block text-xs font-semibold text-slate-600">Bidang Minat</label>
                                <x-select
                                    id="filter-interest"
                                    name="interest_id"
                                    :options="$interestFilterOptions"
                                    :value="(string) ($filters['interest_id'] ?? '')"
                                    placeholder="Semua Minat"
                                    :searchable="true"
                                    search-placeholder="Cari bidang minat..."
                                    empty-text="Bidang minat tidak ditemukan."
                                    size="sm"
                                    rounded="lg"
                                    class="mt-1"
                                />
                            </div>

                            <div>
                                <label for="filter-status" class="block text-xs font-semibold text-slate-600">Status Tim</label>
                                <x-select
                                    id="filter-status"
                                    name="status"
                                    :options="$statusFilterOptions"
                                    :value="(string) ($filters['status'] ?? 'open')"
                                    placeholder="Hanya Tim Terbuka"
                                    size="sm"
                                    rounded="lg"
                                    class="mt-1"
                                />
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border-subtle pt-3">
                            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-ink-primary">
                                <input
                                    type="checkbox"
                                    name="has_slot"
                                    value="1"
                                    @checked($filters['has_slot'])
                                    class="h-4 w-4 rounded border-slate-300 accent-brand-primary focus:ring-brand-primary"
                                >
                                <span>Hanya tampilkan tim yang masih memiliki slot kosong</span>
                            </label>

                            <div class="flex items-center gap-2">
                                @if ($hasActiveFilters)
                                    <x-button :href="route('competitions.show', $competition)" variant="secondary" size="xs">
                                        Reset Filter
                                    </x-button>
                                @endif
                                <x-button type="submit" variant="primary" size="xs">
                                    Terapkan Filter
                                </x-button>
                            </div>
                        </div>
                    </form>

                    <!-- Teams Grid -->
                    @if ($teams->isEmpty())
                        <div class="rounded-xl border border-dashed border-slate-300 bg-surface-canvas px-4 py-8">
                            <x-empty-state
                                title="Belum ada tim yang sesuai kriteria"
                                :description="$hasActiveFilters
                                    ? 'Coba longgarkan filter posisi, keahlian, atau minat untuk melihat lebih banyak tim.'
                                    : ($isOpen ? 'Belum ada tim terbuka di kompetisi ini. Anda dapat membuat tim pertama!' : 'Tidak ada tim terdaftar yang cocok pada kompetisi arsip ini.')"
                            >
                                <x-slot:actions>
                                    @if ($hasActiveFilters)
                                        <x-button :href="route('competitions.show', $competition)" variant="secondary" size="sm">
                                            Reset Filter
                                        </x-button>
                                    @elseif ($isOpen && auth()->user()?->isStudent() && Route::has('teams.create'))
                                        <x-button :href="route('teams.create', ['competition_id' => $competition->id])" variant="primary" size="sm">
                                            + Buat Tim Pertama
                                        </x-button>
                                    @endif
                                </x-slot:actions>
                            </x-empty-state>
                        </div>
                    @else
                        <div class="grid gap-4 sm:grid-cols-2">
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

            <!-- KOLOM KANAN STICKY: Ringkasan Info & Aksi Utama -->
            <aside class="space-y-4 lg:sticky lg:top-22 lg:col-span-4">
                <section class="overflow-hidden rounded-2xl border border-border-subtle bg-white shadow-2xs">
                    <!-- Highlight Batas Pendaftaran -->
                    <div class="border-b border-border-subtle px-5 py-4 {{ $isUrgent ? 'bg-amber-50/75' : ($isOpen ? 'bg-brand-mint/40' : 'bg-surface-canvas') }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider {{ $isUrgent ? 'text-amber-800' : ($isOpen ? 'text-brand-dark' : 'text-ink-secondary') }}">
                                Batas Pendaftaran
                            </span>
                            <span class="rounded-full px-2 py-0.5 text-[11px] font-bold {{ $isUrgent ? 'bg-amber-100 text-amber-800' : ($isOpen ? 'bg-white text-brand-dark' : 'bg-slate-200/80 text-slate-600') }}">
                                {{ $deadlineBadge }}
                            </span>
                        </div>
                        <p class="mt-1.5 text-sm font-bold tabular-nums text-ink-primary">
                            {{ $formattedDeadline }}
                        </p>
                    </div>

                    <!-- Primary & Secondary CTA + Metadata -->
                    <div class="p-5">
                        @if ($isOpen && auth()->user()?->isStudent())
                            <div class="space-y-2.5">
                                @if (Route::has('teams.create'))
                                    <x-button
                                        :href="route('teams.create', ['competition_id' => $competition->id])"
                                        variant="primary"
                                        size="md"
                                        class="w-full rounded-xl"
                                    >
                                        + Buat Tim di Lomba Ini
                                    </x-button>
                                @else
                                    <x-button
                                        type="button"
                                        variant="primary"
                                        size="md"
                                        class="w-full rounded-xl"
                                        disabled
                                    >
                                        + Buat Tim di Lomba Ini
                                    </x-button>
                                @endif

                                @if (Route::has('teams.explore'))
                                    <x-button
                                        :href="route('teams.explore', ['competition_id' => $competition->id])"
                                        variant="outline"
                                        size="md"
                                        class="w-full rounded-xl"
                                    >
                                        Rekomendasi Tim Saya
                                    </x-button>
                                @else
                                    <x-button
                                        type="button"
                                        variant="outline"
                                        size="md"
                                        class="w-full rounded-xl"
                                        disabled
                                    >
                                        Rekomendasi Tim Saya
                                    </x-button>
                                @endif
                            </div>
                        @elseif (! $isOpen)
                            <div class="rounded-xl bg-surface-canvas px-3.5 py-3 text-xs leading-relaxed text-ink-secondary">
                                Pendaftaran kompetisi ini telah ditutup. Anda tetap dapat meninjau informasi lomba dan arsip tim yang terdaftar.
                            </div>
                        @endif

                        <!-- Daftar Metadata Terstruktur -->
                        <dl class="{{ ($isOpen && auth()->user()?->isStudent()) || ! $isOpen ? 'mt-5 border-t border-border-subtle pt-4' : '' }} space-y-3 text-xs">
                            @if ($competition->location)
                                <div class="flex items-start justify-between gap-3">
                                    <dt class="text-ink-secondary">Lokasi</dt>
                                    <dd class="text-right font-semibold text-ink-primary">{{ $competition->location }}</dd>
                                </div>
                            @endif

                            <div class="flex items-start justify-between gap-3">
                                <dt class="text-ink-secondary">Kategori</dt>
                                <dd class="text-right font-semibold text-ink-primary">{{ $competition->competition_type }}</dd>
                            </div>

                            <div class="flex items-start justify-between gap-3">
                                <dt class="text-ink-secondary">Tim Terbuka</dt>
                                <dd class="text-right font-semibold tabular-nums text-brand-dark">
                                    {{ $competition->open_teams_count }} terbuka
                                    <span class="font-normal text-ink-secondary">({{ $competition->teams_count }} total)</span>
                                </dd>
                            </div>

                            <div class="flex items-start justify-between gap-3">
                                <dt class="text-ink-secondary">Verifikasi</dt>
                                <dd class="text-right font-semibold {{ $competition->is_verified ? 'text-brand-primary' : 'text-ink-secondary' }}">
                                    {{ $competition->is_verified ? 'Terverifikasi' : 'Menunggu Verifikasi' }}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <!-- Footer Aksi Pengelola (Hanya Pemilik / Admin) -->
                    @if ($canManage)
                        <div class="flex items-center gap-2 border-t border-border-subtle bg-surface-canvas/80 px-5 py-3.5">
                            @can('update', $competition)
                                <x-button
                                    :href="route('competitions.edit', $competition)"
                                    variant="secondary"
                                    size="xs"
                                    class="h-8 flex-1"
                                >
                                    Edit Kompetisi
                                </x-button>
                            @endcan

                            @can('delete', $competition)
                                <x-button
                                    type="button"
                                    variant="danger"
                                    size="xs"
                                    class="h-8 flex-1"
                                    @click="$dispatch('open-modal', 'delete-competition')"
                                >
                                    Hapus
                                </x-button>
                            @endcan
                        </div>
                    @endif
                </section>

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
            </aside>
        </div>
    </div>
@endsection
