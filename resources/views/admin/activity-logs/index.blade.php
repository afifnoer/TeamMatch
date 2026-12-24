@extends('layouts.app')

@section('title', 'Riwayat Aktivitas (Audit Log) — Panel Admin — TeamMatch')

@section('breadcrumbs')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Riwayat Aktivitas'],
    ]" />
@endsection

@section('content')
    @php
        use App\Support\DateTimeHelper;

        $hasActiveFilter = $filters['user_id'] || $filters['action'] !== '' || $filters['date_from'] !== '' || $filters['date_to'] !== '';
    @endphp

    <div
        x-data="{
            diffModalOpen: false,
            selectedAction: '',
            selectedActor: '',
            selectedTime: '',
            selectedOldJson: '',
            selectedNewJson: '',
            openDiffModal(payload) {
                this.selectedAction = payload.action;
                this.selectedActor = payload.actor;
                this.selectedTime = payload.time;
                this.selectedOldJson = payload.old_values ? JSON.stringify(payload.old_values, null, 2) : '— (Tidak ada nilai sebelumnya)';
                this.selectedNewJson = payload.new_values ? JSON.stringify(payload.new_values, null, 2) : '— (Tidak ada nilai baru)';
                this.diffModalOpen = true;
            }
        }"
        class="space-y-6"
    >
        <!-- Clean Page Header -->
        <header class="flex flex-col gap-3 border-b border-border-subtle pb-5 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <h1 class="text-xl font-bold tracking-tight text-ink-primary sm:text-2xl">
                    Riwayat Aktivitas (Audit Log)
                </h1>
                <p class="mt-1 text-sm text-ink-secondary">
                    Rekaman audit bersifat hanya baca dan permanen. Seluruh perubahan data kritikal serta intervensi Admin tercatat di sini.
                </p>
            </div>
            <x-badge variant="neutral" dot="true" class="self-start sm:self-auto">Read-Only &middot; Permanen</x-badge>
        </header>

        <!-- Unified Filter + Audit Table Surface -->
        <section class="overflow-hidden rounded-xl border border-border-subtle bg-white">
            <form method="GET" action="{{ route('admin.activity-logs.index') }}" class="border-b border-border-subtle bg-slate-50/60 px-5 py-3.5">
                <div class="grid gap-2.5 sm:grid-cols-12">
                    @php
                        $actorSelectOptions = array_merge(
                            [['value' => '', 'label' => 'Semua Pengguna']],
                            $actors->map(static fn ($actor): array => [
                                'value' => (string) $actor->id,
                                'label' => (string) $actor->name,
                                'badge' => (string) $actor->role->value,
                                'badgeVariant' => 'neutral',
                                'keywords' => (string) $actor->role->value,
                            ])->values()->all()
                        );
                    @endphp
                    <div class="sm:col-span-3">
                        <label for="filter_user_id" class="block text-[11px] font-semibold text-ink-secondary">Pelaku</label>
                        <x-select
                            id="filter_user_id"
                            name="user_id"
                            :options="$actorSelectOptions"
                            :value="(string) ($filters['user_id'] ?? '')"
                            placeholder="Semua Pengguna"
                            :searchable="true"
                            search-placeholder="Cari nama atau role pelaku..."
                            empty-text="Pengguna tidak ditemukan."
                            size="sm"
                            rounded="lg"
                            class="mt-1"
                        />
                    </div>
                    <div class="sm:col-span-3">
                        <label for="filter_action" class="block text-[11px] font-semibold text-ink-secondary">Jenis Aksi</label>
                        <input
                            id="filter_action"
                            type="text"
                            name="action"
                            list="audit-actions-list"
                            value="{{ $filters['action'] }}"
                            placeholder="contoh: competition, team..."
                            class="mt-1 h-9 w-full rounded-lg border border-border-subtle bg-white px-3 text-xs text-ink-primary placeholder:text-slate-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                        >
                        <datalist id="audit-actions-list">
                            @foreach ($distinctActions as $act)
                                <option value="{{ $act }}">
                            @endforeach
                        </datalist>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="filter_date_from" class="block text-[11px] font-semibold text-ink-secondary">Dari Tanggal</label>
                        <input id="filter_date_from" type="date" name="date_from" value="{{ $filters['date_from'] }}" class="mt-1 h-9 w-full rounded-lg border border-border-subtle bg-white px-3 text-xs tabular-nums text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="filter_date_to" class="block text-[11px] font-semibold text-ink-secondary">Sampai Tanggal</label>
                        <input id="filter_date_to" type="date" name="date_to" value="{{ $filters['date_to'] }}" class="mt-1 h-9 w-full rounded-lg border border-border-subtle bg-white px-3 text-xs tabular-nums text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                    </div>
                    <div class="flex items-end gap-2 sm:col-span-2">
                        <x-button type="submit" variant="primary" size="sm" class="flex-1">Filter</x-button>
                        @if ($hasActiveFilter)
                            <x-button :href="route('admin.activity-logs.index')" variant="ghost" size="sm">Reset</x-button>
                        @endif
                    </div>
                </div>
            </form>

            @if ($logs->isEmpty())
                <div class="p-6">
                    <x-empty-state
                        title="Belum ada log aktivitas"
                        description="Tidak ditemukan catatan audit yang sesuai dengan filter yang dipilih."
                    />
                </div>
            @else
                <div class="scrollbar-thin overflow-x-auto">
                    <table class="min-w-full divide-y divide-border-subtle text-left text-xs">
                        <thead class="bg-slate-50/80">
                            <tr class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <th class="py-3 pr-4 pl-5">Waktu (WIB)</th>
                                <th class="px-3 py-3">Pelaku</th>
                                <th class="px-3 py-3">Aksi</th>
                                <th class="px-3 py-3">Entitas</th>
                                <th class="px-3 py-3">IP</th>
                                <th class="py-3 pr-5 pl-3 text-right">Perubahan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle/80 bg-white">
                            @foreach ($logs as $log)
                                @php
                                    $formattedTime = DateTimeHelper::formatDateTimeWib($log->created_at);
                                    $actorName = $log->user ? $log->user->name.' ('.$log->user->role->value.')' : 'Sistem';
                                    $entityShort = class_basename((string) $log->model_type).($log->model_id ? ' #'.$log->model_id : '');
                                    $diffPayload = [
                                        'action' => $log->action,
                                        'actor' => $actorName,
                                        'time' => $formattedTime,
                                        'old_values' => $log->old_values,
                                        'new_values' => $log->new_values,
                                    ];
                                @endphp
                                <tr class="transition-colors hover:bg-slate-50/75">
                                    <td class="py-3 pr-4 pl-5 whitespace-nowrap tabular-nums text-ink-secondary">{{ $formattedTime }}</td>
                                    <td class="px-3 py-3 font-semibold text-ink-primary">{{ $actorName }}</td>
                                    <td class="px-3 py-3">
                                        <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-brand-dark">
                                            {{ $log->action }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-3 whitespace-nowrap text-ink-secondary">{{ $entityShort }}</td>
                                    <td class="px-3 py-3 font-mono text-[11px] text-ink-secondary">{{ $log->ip_address ?? '-' }}</td>
                                    <td class="py-3 pr-5 pl-3 text-right">
                                        <x-button
                                            type="button"
                                            variant="secondary"
                                            size="xs"
                                            x-on:click="openDiffModal({{ \Illuminate\Support\Js::from($diffPayload) }})"
                                        >
                                            Lihat Diff
                                        </x-button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($logs->hasPages())
                    <div class="border-t border-border-subtle bg-slate-50/50 px-5 py-3">
                        {{ $logs->links() }}
                    </div>
                @endif
            @endif
        </section>

        <!-- Modal Perbandingan Diff old_values -> new_values (aman x-text) -->
        <div
            x-show="diffModalOpen"
            x-cloak
            @keydown.escape.window="diffModalOpen = false"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Detail Perubahan Audit Log"
        >
            <div x-show="diffModalOpen" x-transition.opacity @click="diffModalOpen = false" class="fixed inset-0 bg-slate-900/45"></div>

            <div x-show="diffModalOpen" x-transition class="relative z-10 max-h-[88vh] w-full max-w-3xl overflow-hidden rounded-xl border border-border-subtle bg-white shadow-xl">
                <div class="flex items-start justify-between gap-3 border-b border-border-subtle px-5 py-4 sm:px-6">
                    <div>
                        <span class="rounded-md bg-emerald-50 px-2 py-0.5 font-mono text-xs font-semibold text-brand-dark ring-1 ring-inset ring-brand-primary/20" x-text="selectedAction"></span>
                        <p class="mt-1.5 text-xs text-ink-secondary">
                            Pelaku: <strong class="font-semibold text-ink-primary" x-text="selectedActor"></strong> &middot; <span class="tabular-nums" x-text="selectedTime"></span>
                        </p>
                    </div>
                    <button type="button" @click="diffModalOpen = false" class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-ink-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary" aria-label="Tutup modal">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="max-h-[68vh] overflow-y-auto p-5 sm:p-6">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Nilai Sebelumnya</p>
                            <pre class="scrollbar-thin mt-1.5 max-h-80 overflow-auto rounded-lg border border-border-subtle bg-slate-50 p-3.5 font-mono text-xs leading-relaxed text-ink-primary" x-text="selectedOldJson"></pre>
                        </div>
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-dark">Nilai Baru</p>
                            <pre class="scrollbar-thin mt-1.5 max-h-80 overflow-auto rounded-lg border border-brand-primary/20 bg-emerald-50/40 p-3.5 font-mono text-xs leading-relaxed text-ink-primary" x-text="selectedNewJson"></pre>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end border-t border-border-subtle bg-slate-50/75 px-5 py-3 sm:px-6">
                    <x-button type="button" variant="secondary" size="sm" @click="diffModalOpen = false">Tutup</x-button>
                </div>
            </div>
        </div>
    </div>
@endsection
