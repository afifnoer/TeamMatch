@extends('layouts.app')

@section('title', 'Riwayat Aktivitas (Audit Log) — Panel Admin — TeamMatch')
@section('breadcrumb', 'Riwayat Aktivitas (Audit Log)')

@section('content')
    @php
        use App\Support\DateTimeHelper;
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
        <!-- Header & Filters -->
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h1 class="text-xl font-extrabold tracking-tight text-ink-primary lg:text-2xl">
                        Riwayat Aktivitas (Audit Log)
                    </h1>
                    <p class="mt-1 text-sm text-ink-secondary">
                        Rekaman audit bersifat <strong>hanya baca &amp; immutable (`NFR-06`)</strong>. Seluruh perubahan kritikal dan intervensi Admin tersimpan permanen.
                    </p>
                </div>
                <x-badge variant="neutral">Read-Only &middot; Immutable</x-badge>
            </div>

            <form method="GET" action="{{ route('admin.activity-logs.index') }}" class="mt-5 grid gap-3 sm:grid-cols-12">
                <div class="sm:col-span-3">
                    <label for="filter_user_id" class="block text-[11px] font-semibold text-ink-secondary">Pelaku (User)</label>
                    <select id="filter_user_id" name="user_id" class="mt-1 w-full rounded-xl border border-border-subtle bg-white px-3 py-2 text-xs text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                        <option value="">Semua Pengguna</option>
                        @foreach ($actors as $actor)
                            <option value="{{ $actor->id }}" @selected($filters['user_id'] === $actor->id)>
                                {{ $actor->name }} ({{ $actor->role->value }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-3">
                    <label for="filter_action" class="block text-[11px] font-semibold text-ink-secondary">Jenis Aksi</label>
                    <input
                        id="filter_action"
                        type="text"
                        name="action"
                        list="audit-actions-list"
                        value="{{ $filters['action'] }}"
                        placeholder="contoh: admin.team, competition..."
                        class="mt-1 w-full rounded-xl border border-border-subtle bg-white px-3 py-2 text-xs text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                    >
                    <datalist id="audit-actions-list">
                        @foreach ($distinctActions as $act)
                            <option value="{{ $act }}">
                        @endforeach
                    </datalist>
                </div>
                <div class="sm:col-span-2">
                    <label for="filter_date_from" class="block text-[11px] font-semibold text-ink-secondary">Dari Tanggal</label>
                    <input id="filter_date_from" type="date" name="date_from" value="{{ $filters['date_from'] }}" class="mt-1 w-full rounded-xl border border-border-subtle bg-white px-3 py-2 text-xs tabular-nums text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                </div>
                <div class="sm:col-span-2">
                    <label for="filter_date_to" class="block text-[11px] font-semibold text-ink-secondary">Sampai Tanggal</label>
                    <input id="filter_date_to" type="date" name="date_to" value="{{ $filters['date_to'] }}" class="mt-1 w-full rounded-xl border border-border-subtle bg-white px-3 py-2 text-xs tabular-nums text-ink-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint">
                </div>
                <div class="flex items-end gap-2 sm:col-span-2">
                    <x-button type="submit" variant="primary" size="sm" class="flex-1">Filter</x-button>
                    @if ($filters['user_id'] || $filters['action'] !== '' || $filters['date_from'] !== '' || $filters['date_to'] !== '')
                        <a href="{{ route('admin.activity-logs.index') }}" class="py-2 text-xs font-semibold text-ink-secondary hover:text-brand-dark">Reset</a>
                    @endif
                </div>
            </form>
        </section>

        <!-- Audit Log Table -->
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-xs">
            @if ($logs->isEmpty())
                <x-empty-state
                    title="Belum ada log aktivitas"
                    description="Tidak ditemukan catatan audit yang sesuai dengan filter yang dipilih."
                />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-border-subtle text-left text-xs">
                        <thead>
                            <tr class="font-semibold text-ink-secondary">
                                <th class="py-2.5 pr-4">Waktu (WIB)</th>
                                <th class="py-2.5 pr-4">Pelaku</th>
                                <th class="py-2.5 pr-4">Aksi</th>
                                <th class="py-2.5 pr-4">Entitas</th>
                                <th class="py-2.5 pr-4">IP</th>
                                <th class="py-2.5 text-right">Perubahan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle/70">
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
                                <tr class="transition hover:bg-surface-canvas/70">
                                    <td class="py-3 pr-4 whitespace-nowrap tabular-nums text-ink-secondary">{{ $formattedTime }}</td>
                                    <td class="py-3 pr-4 font-semibold text-ink-primary">{{ $actorName }}</td>
                                    <td class="py-3 pr-4">
                                        <span class="rounded-md bg-surface-canvas px-2 py-0.5 font-mono text-[11px] font-semibold text-brand-dark">
                                            {{ $log->action }}
                                        </span>
                                    </td>
                                    <td class="py-3 pr-4 text-ink-secondary">{{ $entityShort }}</td>
                                    <td class="py-3 pr-4 font-mono text-[11px] text-ink-secondary">{{ $log->ip_address ?? '-' }}</td>
                                    <td class="py-3 text-right">
                                        <x-button
                                            type="button"
                                            variant="secondary"
                                            size="sm"
                                            @click="openDiffModal(@js($diffPayload))"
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
                    <div class="mt-4 border-t border-border-subtle pt-4">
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
            <div x-show="diffModalOpen" x-transition.opacity @click="diffModalOpen = false" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs"></div>

            <div x-show="diffModalOpen" x-transition class="relative z-10 max-h-[88vh] w-full max-w-3xl overflow-y-auto rounded-2xl border border-border-subtle bg-white p-6 shadow-xl">
                <div class="flex items-start justify-between gap-3 border-b border-border-subtle pb-4">
                    <div>
                        <span class="rounded-md bg-brand-mint px-2.5 py-0.5 font-mono text-xs font-bold text-brand-dark" x-text="selectedAction"></span>
                        <p class="mt-1.5 text-xs text-ink-secondary">
                            Pelaku: <strong class="text-ink-primary" x-text="selectedActor"></strong> &middot; <span class="tabular-nums" x-text="selectedTime"></span>
                        </p>
                    </div>
                    <button type="button" @click="diffModalOpen = false" class="rounded-lg p-1.5 text-ink-secondary hover:bg-surface-canvas hover:text-ink-primary" aria-label="Tutup modal">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    <div>
                        <p class="text-xs font-bold text-ink-secondary">Nilai Sebelumnya (old_values)</p>
                        <pre class="mt-1.5 max-h-80 overflow-auto rounded-xl border border-border-subtle bg-surface-canvas p-3.5 font-mono text-xs leading-relaxed text-ink-primary" x-text="selectedOldJson"></pre>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-brand-dark">Nilai Baru (new_values)</p>
                        <pre class="mt-1.5 max-h-80 overflow-auto rounded-xl border border-brand-light bg-brand-mint/20 p-3.5 font-mono text-xs leading-relaxed text-ink-primary" x-text="selectedNewJson"></pre>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
