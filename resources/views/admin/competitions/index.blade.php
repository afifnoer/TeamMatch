@extends('layouts.app')

@section('title', 'Manajemen Kompetisi — Panel Admin — TeamMatch')

@section('breadcrumbs')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Manajemen Kompetisi'],
    ]" />
@endsection

@section('content')
    @php
        use App\Enums\CompetitionStatus;
        use App\Support\DateTimeHelper;

        $hasActiveFilter = $filters['q'] !== '' || $filters['status'] !== '' || $filters['is_verified'] !== '';
    @endphp

    <div
        x-data="{
            extendModalOpen: {{ $errors->has('registration_end') && old('extend_action_url') ? 'true' : 'false' }},
            extendActionUrl: @js(old('extend_action_url', '')),
            extendCompName: @js(old('extend_comp_name', '')),
            extendDeadline: @js(old('registration_end', '')),
            openExtendModal(url, name, currentValue) {
                this.extendActionUrl = url;
                this.extendCompName = name;
                this.extendDeadline = currentValue;
                this.extendModalOpen = true;
            }
        }"
        class="space-y-6"
    >
        <!-- Clean Page Header -->
        <header class="flex flex-col gap-4 border-b border-border-subtle pb-5 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <h1 class="text-xl font-bold tracking-tight text-ink-primary sm:text-2xl">
                    Manajemen &amp; Moderasi Kompetisi
                </h1>
                <p class="mt-1 text-sm text-ink-secondary">
                    Verifikasi keaslian lomba, perpanjang batas pendaftaran, atau tutup lomba yang bermasalah.
                </p>
            </div>

            <x-button :href="route('competitions.create')" variant="primary" size="sm" class="shrink-0">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
                </svg>
                Unggah Kompetisi Resmi
            </x-button>
        </header>

        <!-- Unified Filter + Table Surface -->
        <section class="overflow-hidden rounded-xl border border-border-subtle bg-white">
            <!-- Integrated Filter Toolbar -->
            <form method="GET" action="{{ route('admin.competitions.index') }}" class="border-b border-border-subtle bg-slate-50/60 px-5 py-3.5">
                <div class="grid gap-2.5 sm:grid-cols-12">
                    <div class="sm:col-span-5">
                        <input
                            type="text"
                            name="q"
                            value="{{ $filters['q'] }}"
                            aria-label="Cari kompetisi"
                            placeholder="Cari nama lomba, penyelenggara, atau kategori..."
                            class="h-9 w-full rounded-lg border border-border-subtle bg-white px-3 text-xs text-ink-primary placeholder:text-slate-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                        >
                    </div>
                    @php
                        $adminCompStatusOptions = [
                            ['value' => '', 'label' => 'Semua Status'],
                            ['value' => 'OPEN', 'label' => 'OPEN (Aktif)'],
                            ['value' => 'CLOSED', 'label' => 'CLOSED (Arsip)'],
                        ];
                        $adminCompVerifiedOptions = [
                            ['value' => '', 'label' => 'Verifikasi'],
                            ['value' => '1', 'label' => 'Terverifikasi'],
                            ['value' => '0', 'label' => 'Belum Verifikasi'],
                        ];
                    @endphp
                    <div class="sm:col-span-3">
                        <x-select
                            name="status"
                            :options="$adminCompStatusOptions"
                            :value="(string) ($filters['status'] ?? '')"
                            placeholder="Semua Status"
                            size="sm"
                            rounded="lg"
                            aria-label="Filter status kompetisi"
                        />
                    </div>
                    <div class="sm:col-span-2">
                        <x-select
                            name="is_verified"
                            :options="$adminCompVerifiedOptions"
                            :value="(string) ($filters['is_verified'] ?? '')"
                            placeholder="Verifikasi"
                            size="sm"
                            rounded="lg"
                            aria-label="Filter status verifikasi"
                        />
                    </div>
                    <div class="flex items-center gap-2 sm:col-span-2">
                        <x-button type="submit" variant="primary" size="sm" class="flex-1">Filter</x-button>
                        @if ($hasActiveFilter)
                            <x-button :href="route('admin.competitions.index')" variant="ghost" size="sm">Reset</x-button>
                        @endif
                    </div>
                </div>
            </form>

            @if ($competitions->isEmpty())
                <div class="p-6">
                    <x-empty-state
                        title="Tidak ada kompetisi ditemukan"
                        description="Sesuaikan filter pencarian atau tambahkan kompetisi resmi baru."
                    />
                </div>
            @else
                <div class="scrollbar-thin overflow-x-auto">
                    <table class="min-w-full divide-y divide-border-subtle text-left text-sm">
                        <thead class="bg-slate-50/80">
                            <tr class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <th class="py-3 pr-4 pl-5">Kompetisi</th>
                                <th class="px-3 py-3">Status &amp; Verifikasi</th>
                                <th class="px-3 py-3 whitespace-nowrap">Batas Daftar</th>
                                <th class="px-3 py-3 text-right">Tim</th>
                                <th class="py-3 pr-5 pl-3 text-right">Aksi Moderasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle/80 bg-white">
                            @foreach ($competitions as $competition)
                                @php
                                    $isOpen = $competition->status === CompetitionStatus::OPEN;
                                    $defaultExtend = DateTimeHelper::formatForInput(now()->addDays(7));
                                @endphp
                                <tr class="transition-colors hover:bg-slate-50/75">
                                    <td class="py-3.5 pr-4 pl-5">
                                        <a href="{{ route('competitions.show', $competition) }}" class="font-semibold text-ink-primary transition-colors hover:text-brand-dark hover:underline">
                                            {{ $competition->name }}
                                        </a>
                                        <p class="mt-0.5 text-xs text-ink-secondary">
                                            {{ $competition->organizer }} &middot; {{ $competition->competition_type }}
                                        </p>
                                        <p class="mt-0.5 text-[11px] text-slate-400">
                                            Pengunggah: {{ $competition->creator?->name ?? '-' }}
                                        </p>
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <x-badge :variant="$isOpen ? 'success' : 'neutral'" dot="true">
                                                {{ $competition->status->value }}
                                            </x-badge>
                                            @if ($competition->is_verified)
                                                <x-badge variant="success">
                                                    <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                                    </svg>
                                                    Terverifikasi
                                                </x-badge>
                                            @else
                                                <x-badge variant="warning">Menunggu Verifikasi</x-badge>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-3 py-3.5 text-xs whitespace-nowrap tabular-nums text-ink-secondary">
                                        {{ DateTimeHelper::formatDateTimeWib($competition->registration_end) }}
                                    </td>
                                    <td class="px-3 py-3.5 text-right font-semibold tabular-nums text-ink-primary">
                                        {{ $competition->teams_count }}
                                    </td>
                                    <td class="py-3.5 pr-5 pl-3 text-right">
                                        <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                            <form method="POST" action="{{ route('admin.competitions.verify', $competition) }}">
                                                @csrf
                                                @method('PATCH')
                                                <x-button type="submit" :variant="$competition->is_verified ? 'secondary' : 'primary'" size="xs">
                                                    {{ $competition->is_verified ? 'Cabut' : 'Verifikasi' }}
                                                </x-button>
                                            </form>

                                            <x-button
                                                type="button"
                                                variant="secondary"
                                                size="xs"
                                                x-on:click="openExtendModal({{ \Illuminate\Support\Js::from(route('admin.competitions.extend', $competition)) }}, {{ \Illuminate\Support\Js::from($competition->name) }}, {{ \Illuminate\Support\Js::from($defaultExtend) }})"
                                            >
                                                Perpanjang
                                            </x-button>

                                            <x-button :href="route('competitions.edit', ['competition' => $competition, 'from' => 'admin'])" variant="secondary" size="xs">
                                                Edit
                                            </x-button>

                                            @if ($isOpen)
                                                <x-button
                                                    type="button"
                                                    variant="danger"
                                                    size="xs"
                                                    @click="$dispatch('open-modal', 'close-comp-{{ $competition->id }}')"
                                                >
                                                    Tutup
                                                </x-button>

                                                <x-confirm-modal
                                                    :name="'close-comp-'.$competition->id"
                                                    title="Tutup Paksa Kompetisi?"
                                                    :message="'Kompetisi '.$competition->name.' akan ditutup (CLOSED) dan seluruh permintaan rekrutmen/bimbingan yang menunggu otomatis dihentikan.'"
                                                    variant="danger"
                                                >
                                                    <form method="POST" action="{{ route('admin.competitions.close', $competition) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <x-button type="submit" variant="danger" size="sm">Ya, Tutup Kompetisi</x-button>
                                                    </form>
                                                </x-confirm-modal>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($competitions->hasPages())
                    <div class="border-t border-border-subtle bg-slate-50/50 px-5 py-3">
                        {{ $competitions->links() }}
                    </div>
                @endif
            @endif
        </section>

        <!-- Modal Perpanjang Deadline -->
        <div
            x-show="extendModalOpen"
            x-cloak
            @keydown.escape.window="extendModalOpen = false"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Perpanjang Batas Pendaftaran Kompetisi"
        >
            <div x-show="extendModalOpen" x-transition.opacity @click="extendModalOpen = false" class="fixed inset-0 bg-slate-900/45"></div>

            <div x-show="extendModalOpen" x-transition class="relative z-10 w-full max-w-md overflow-hidden rounded-xl border border-border-subtle bg-white shadow-xl">
                <form method="POST" :action="extendActionUrl">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="extend_action_url" :value="extendActionUrl">
                    <input type="hidden" name="extend_comp_name" :value="extendCompName">
                    <div class="p-5 sm:p-6">
                        <h3 class="text-base font-bold text-ink-primary">Perpanjang Batas Pendaftaran</h3>
                        <p class="mt-1 text-xs leading-relaxed text-ink-secondary">
                            Kompetisi: <strong class="text-ink-primary" x-text="extendCompName"></strong>. Memperpanjang batas waktu otomatis mengaktifkan kembali status menjadi <strong class="text-ink-primary">OPEN</strong>.
                        </p>

                        <div class="mt-4">
                            <label for="extend_registration_end" class="block text-xs font-semibold text-ink-primary">
                                Batas Akhir Pendaftaran Baru (WIB) <span class="text-red-600">*</span>
                            </label>
                            <input
                                id="extend_registration_end"
                                name="registration_end"
                                type="datetime-local"
                                x-model="extendDeadline"
                                required
                                class="mt-1.5 block h-10 w-full rounded-lg border border-border-subtle bg-white px-3 text-sm tabular-nums text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                            >
                            @error('registration_end')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-border-subtle bg-slate-50/75 px-5 py-3.5 sm:px-6">
                        <x-button type="button" variant="secondary" size="sm" @click="extendModalOpen = false">Batal</x-button>
                        <x-button type="submit" variant="primary" size="sm">Simpan &amp; Buka</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
