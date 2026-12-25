@props([
    'name' => 'name',
    'id' => 'name',
    'value' => '',
    'endpoint' => null,
    'hasError' => false,
    'placeholder' => 'Contoh: GEMASTIK 2026 — Pengembangan Perangkat Lunak',
])

@php
    $checkUrl = $endpoint ?? route('competitions.check-duplicate');
@endphp

<div
    x-data="{
        query: @js((string) $value),
        matches: [],
        loading: false,
        dismissed: false,
        errorText: '',
        controller: null,
        async fetchSuggestions() {
            const trimmed = this.query.trim();
            this.dismissed = false;
            this.errorText = '';

            if (trimmed.length < 3) {
                this.matches = [];
                this.loading = false;
                return;
            }

            if (this.controller) {
                this.controller.abort();
            }
            this.controller = new AbortController();
            this.loading = true;

            try {
                const url = @js($checkUrl) + '?q=' + encodeURIComponent(trimmed);
                const response = await fetch(url, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    signal: this.controller.signal
                });

                if (!response.ok || response.redirected) {
                    this.matches = [];
                    if (response.status === 429) {
                        this.errorText = 'Terlalu banyak permintaan pengecekan duplikat. Tunggu sejenak.';
                    }
                    return;
                }

                const payload = await response.json();
                this.matches = Array.isArray(payload.matches) ? payload.matches : [];
            } catch (error) {
                if (error.name !== 'AbortError') {
                    this.matches = [];
                }
            } finally {
                this.loading = false;
            }
        }
    }"
    class="space-y-2.5"
>
    <div class="relative">
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="text"
            x-model="query"
            @input.debounce.300ms="fetchSuggestions()"
            required
            autocomplete="off"
            placeholder="{{ $placeholder }}"
            class="block w-full rounded-xl border {{ $hasError ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : 'border-border-subtle focus:border-brand-primary focus:ring-brand-mint' }} bg-white py-2.5 pr-10 pl-3.5 text-sm text-ink-primary placeholder:text-slate-400 focus:outline-none focus:ring-2"
        >

        <div x-show="loading" x-cloak class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
            <svg class="h-4 w-4 animate-spin text-brand-primary" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                <path class="opacity-85" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
            </svg>
        </div>
    </div>

    <p x-show="errorText !== ''" x-cloak x-text="errorText" class="text-[11px] font-medium text-amber-700"></p>

    <!-- Live Duplicate Suggestion Box (DESIGN §3) -->
    <div
        x-show="!dismissed && matches.length > 0"
        x-cloak
        x-transition
        role="region"
        aria-live="polite"
        aria-label="Saran kompetisi serupa"
        class="rounded-2xl border border-amber-200 bg-amber-50/85 p-4 shadow-xs"
    >
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <p class="text-xs font-bold text-amber-900">
                    Kompetisi serupa sudah ditemukan di katalog!
                </p>
                <p class="mt-0.5 text-[11px] text-amber-800">
                    Periksa daftar di bawah agar tidak terjadi duplikasi lomba. Anda bisa langsung masuk ke halaman lomba yang sudah ada.
                </p>
            </div>
        </div>

        <ul class="mt-3 space-y-2">
            <template x-for="item in matches" :key="item.id">
                <li class="flex flex-col gap-2 rounded-xl border border-border-subtle bg-white p-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span
                                :class="item.status === 'OPEN'
                                    ? 'bg-brand-mint text-brand-dark border-brand-light/70'
                                    : 'bg-slate-100 text-slate-600 border-slate-200'"
                                class="inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-semibold"
                                x-text="item.status === 'OPEN' ? 'OPEN' : 'Arsip CLOSED'"
                            ></span>
                            <template x-if="item.is_verified">
                                <span class="inline-flex items-center rounded-full border border-brand-light/70 bg-brand-mint px-2 py-0.5 text-[11px] font-semibold text-brand-dark">
                                    &#10003; Terverifikasi
                                </span>
                            </template>
                            <span class="text-[11px] font-semibold text-brand-dark tabular-nums" x-text="item.open_teams_count + ' Tim Terbuka'"></span>
                        </div>

                        <p class="mt-1 truncate text-sm font-bold text-ink-primary" x-text="item.name"></p>
                        <p class="truncate text-xs text-ink-secondary" x-text="item.organizer"></p>
                    </div>

                    <a
                        :href="item.url"
                        class="inline-flex shrink-0 items-center justify-center gap-1 rounded-xl border border-brand-primary bg-white px-3 py-1.5 text-xs font-semibold text-brand-dark transition hover:bg-brand-mint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                    >
                        <span>Buka Halaman Lomba</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </li>
            </template>
        </ul>

        <div class="mt-3 flex justify-end border-t border-amber-200/80 pt-2.5">
            <button
                type="button"
                @click="dismissed = true"
                class="cursor-pointer rounded-lg px-2.5 py-1 text-xs font-semibold text-amber-900 transition hover:bg-amber-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
            >
                + Lomba saya berbeda, lanjutkan buat baru
            </button>
        </div>
    </div>
</div>
