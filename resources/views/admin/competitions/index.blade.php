@extends('layouts.app')

@section('title', 'Manajemen Kompetisi — Panel Admin — TeamMatch')
@section('breadcrumb', 'Manajemen Kompetisi')

@section('content')
    @php
        use App\Enums\CompetitionStatus;
        use App\Support\DateTimeHelper;
    @endphp

    <div
        x-data="{
            extendModalOpen: false,
            extendActionUrl: '',
            extendCompName: '',
            extendDeadline: '',
            openExtendModal(url, name, currentValue) {
                this.extendActionUrl = url;
                this.extendCompName = name;
                this.extendDeadline = currentValue;
                this.extendModalOpen = true;
            }
        }"
        class="space-y-6"
    >
        <!-- Header & Filters -->
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h1 class="text-xl font-extrabold tracking-tight text-ink-primary lg:text-2xl">
                        Manajemen &amp; Moderasi Kompetisi
                    </h1>
                    <p class="mt-1 text-sm text-ink-secondary">
                        Verifikasi keaslian lomba, perpanjang batas pendaftaran (membuka kembali status CLOSED &rarr; OPEN), atau tutup paksa lomba bermasalah.
                    </p>
                </div>

                <a
                    href="{{ route('competitions.create') }}"
                    class="inline-flex shrink-0 items-center justify-center rounded-xl bg-brand-primary px-4 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-brand-secondary"
                >
                    + Unggah Kompetisi Resmi
                </a>
            </div>

            <form method="GET" action="{{ route('admin.competitions.index') }}" class="mt-5 grid gap-3 sm:grid-cols-12">
                <div class="sm:col-span-5">
                    <input
                        type="text"
                        name="q"
                        value="{{ $filters['q'] }}"
                        placeholder="Cari nama lomba, penyelenggara, atau kategori..."
                        class="w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2 text-xs text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                    >
                </div>
                <div class="sm:col-span-3">
                    <select
                        name="status"
                        class="w-full rounded-xl border border-border-subtle bg-white px-3 py-2 text-xs text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                    >
                        <option value="">Semua Status</option>
                        <option value="OPEN" @selected($filters['status'] === 'OPEN')>OPEN (Aktif)</option>
                        <option value="CLOSED" @selected($filters['status'] === 'CLOSED')>CLOSED (Arsip)</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <select
                        name="is_verified"
                        class="w-full rounded-xl border border-border-subtle bg-white px-3 py-2 text-xs text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                    >
                        <option value="">Semua Verifikasi</option>
                        <option value="1" @selected($filters['is_verified'] === '1')>Terverifikasi</option>
                        <option value="0" @selected($filters['is_verified'] === '0')>Belum Verifikasi</option>
                    </select>
                </div>
                <div class="flex items-center gap-2 sm:col-span-2">
                    <x-button type="submit" variant="primary" size="sm" class="flex-1">Filter</x-button>
                    @if ($filters['q'] !== '' || $filters['status'] !== '' || $filters['is_verified'] !== '')
                        <a href="{{ route('admin.competitions.index') }}" class="text-xs font-semibold text-ink-secondary hover:text-brand-dark">Reset</a>
                    @endif
                </div>
            </form>
        </section>

        <!-- Table -->
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            @if ($competitions->isEmpty())
                <x-empty-state
                    title="Tidak ada kompetisi ditemukan"
                    description="Sesuaikan filter pencarian atau tambahkan kompetisi resmi baru."
                />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-border-subtle text-left text-sm">
                        <thead>
                            <tr class="text-xs font-semibold text-ink-secondary">
                                <th class="py-2.5 pr-4">Kompetisi</th>
                                <th class="py-2.5 pr-4">Status &amp; Verifikasi</th>
                                <th class="py-2.5 pr-4">Batas Pendaftaran</th>
                                <th class="py-2.5 pr-4 text-right">Tim</th>
                                <th class="py-2.5 text-right">Aksi Moderasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle/70">
                            @foreach ($competitions as $competition)
                                @php
                                    $isOpen = $competition->status === CompetitionStatus::OPEN;
                                    $defaultExtend = DateTimeHelper::formatForInput(now()->addDays(7));
                                @endphp
                                <tr class="transition hover:bg-surface-canvas/70">
                                    <td class="py-3.5 pr-4">
                                        <a href="{{ route('competitions.show', $competition) }}" class="font-bold text-ink-primary hover:text-brand-dark hover:underline">
                                            {{ $competition->name }}
                                        </a>
                                        <p class="mt-0.5 text-xs text-ink-secondary">
                                            {{ $competition->organizer }} &middot; {{ $competition->competition_type }}
                                        </p>
                                        <p class="text-[11px] text-ink-secondary">
                                            Pengunggah: {{ $competition->creator?->name ?? '-' }}
                                        </p>
                                    </td>
                                    <td class="py-3.5 pr-4">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <x-badge :variant="$isOpen ? 'success' : 'neutral'">{{ $competition->status->value }}</x-badge>
                                            @if ($competition->is_verified)
                                                <x-badge variant="success">&#10003; Terverifikasi</x-badge>
                                            @else
                                                <x-badge variant="warning">Belum Verifikasi</x-badge>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3.5 pr-4 text-xs tabular-nums text-ink-secondary">
                                        {{ DateTimeHelper::formatDateTimeWib($competition->registration_end) }}
                                    </td>
                                    <td class="py-3.5 pr-4 text-right font-bold tabular-nums text-ink-primary">
                                        {{ $competition->teams_count }}
                                    </td>
                                    <td class="py-3.5 text-right">
                                        <div class="flex flex-wrap justify-end gap-1.5">
                                            <form method="POST" action="{{ route('admin.competitions.verify', $competition) }}">
                                                @csrf
                                                @method('PATCH')
                                                <x-button type="submit" :variant="$competition->is_verified ? 'secondary' : 'primary'" size="sm">
                                                    {{ $competition->is_verified ? 'Cabut ✓' : 'Verifikasi ✓' }}
                                                </x-button>
                                            </form>

                                            <x-button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                @click="openExtendModal(@js(route('admin.competitions.extend', $competition)), @js($competition->name), @js($defaultExtend))"
                                            >
                                                Perpanjang
                                            </x-button>

                                            @if ($isOpen)
                                                <x-button
                                                    type="button"
                                                    variant="danger"
                                                    size="sm"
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

                                            <a
                                                href="{{ route('competitions.edit', $competition) }}"
                                                class="inline-flex items-center rounded-xl border border-border-subtle bg-white px-2.5 py-1.5 text-xs font-semibold text-ink-primary transition hover:bg-surface-canvas"
                                            >
                                                Edit
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($competitions->hasPages())
                    <div class="mt-4 border-t border-border-subtle pt-4">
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
            <div x-show="extendModalOpen" x-transition.opacity @click="extendModalOpen = false" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs"></div>

            <div x-show="extendModalOpen" x-transition class="relative z-10 w-full max-w-md rounded-2xl border border-border-subtle bg-white p-6 shadow-xl">
                <h3 class="text-base font-bold text-ink-primary">Perpanjang Batas Pendaftaran</h3>
                <p class="mt-1 text-xs text-ink-secondary">
                    Kompetisi: <strong class="text-ink-primary" x-text="extendCompName"></strong>. Memperpanjang batas waktu otomatis mengaktifkan status menjadi <strong>OPEN</strong>.
                </p>

                <form method="POST" :action="extendActionUrl" class="mt-4 space-y-4">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="extend_registration_end" class="block text-xs font-semibold text-ink-primary">
                            Batas Akhir Pendaftaran Baru (WIB) <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="extend_registration_end"
                            name="registration_end"
                            type="datetime-local"
                            x-model="extendDeadline"
                            required
                            class="mt-1.5 block w-full rounded-xl border border-border-subtle bg-white px-3.5 py-2 text-sm tabular-nums text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                        >
                        @error('registration_end')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end gap-2">
                        <x-button type="button" variant="secondary" size="sm" @click="extendModalOpen = false">Batal</x-button>
                        <x-button type="submit" variant="primary" size="sm">Simpan &amp; Buka (OPEN)</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
