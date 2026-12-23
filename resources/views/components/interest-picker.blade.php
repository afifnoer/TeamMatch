@props([
    'catalog' => [],
    'selectedIds' => [],
    'customInterests' => [],
    'disabled' => false,
    'openCustom' => false,
    'searchPlaceholder' => 'Cari bidang minat (mis. FinTech, Data Science)...',
    'customPlaceholder' => 'Tulis bidang minat baru yang belum ada di daftar (mis. Agritech, Robotika)...',
])

@php
    $normalizedCatalog = collect($catalog)->map(static function ($item): array {
        if (is_array($item)) {
            return ['id' => (int) ($item['id'] ?? 0), 'name' => (string) ($item['name'] ?? '')];
        }

        return ['id' => (int) $item->id, 'name' => (string) $item->name];
    })->values()->all();

    $normalizedSelectedIds = array_values(array_unique(array_map('intval', is_array($selectedIds) ? $selectedIds : [])));
    $normalizedCustomInterests = array_values(array_filter(array_map(
        static fn ($name): string => is_string($name) ? trim($name) : '',
        is_array($customInterests) ? $customInterests : []
    )));
@endphp

<div
    x-data="interestPicker()"
    data-catalog="{{ json_encode($normalizedCatalog, JSON_UNESCAPED_UNICODE) }}"
    data-selected-ids="{{ json_encode($normalizedSelectedIds) }}"
    data-custom-interests="{{ json_encode($normalizedCustomInterests, JSON_UNESCAPED_UNICODE) }}"
    data-disabled="{{ $disabled ? '1' : '0' }}"
    data-open-custom="{{ $openCustom ? '1' : '0' }}"
    {{ $attributes->class(['space-y-3']) }}
>
    {{-- Hidden inputs dinamis --}}
    <template x-for="id in selectedIds" :key="'ip-id-' + id">
        <input type="hidden" name="interest_ids[]" :value="id">
    </template>
    <template x-for="(customName, idx) in customInterests" :key="'ip-custom-' + idx">
        <input type="hidden" name="custom_interests[]" :value="customName">
    </template>

    {{-- Kontrol Atas Clean: Search Lega + Tombol Tambah Minat Baru + Reset --}}
    @if (! $disabled)
        <div class="space-y-2.5">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                <div class="relative min-w-0 flex-1">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                    </span>
                    <input
                        type="text"
                        x-model="searchQuery"
                        @input="customFeedback = ''"
                        @keydown.escape.stop="searchQuery = ''"
                        placeholder="{{ $searchPlaceholder }}"
                        class="block h-10 w-full rounded-xl border border-border-subtle bg-surface-canvas/60 py-2 pr-9 pl-10 text-xs text-ink-primary placeholder:text-slate-400 transition-colors focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-mint"
                    >
                    <button
                        type="button"
                        x-show="searchQuery.length > 0"
                        x-cloak
                        @click="searchQuery = ''"
                        aria-label="Hapus pencarian bidang minat"
                        class="absolute inset-y-0 right-0 flex cursor-pointer items-center pr-3.5 text-slate-400 transition-colors hover:text-ink-primary"
                    >
                        &times;
                    </button>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <button
                        type="button"
                        @click="toggleCustomForm()"
                        :aria-expanded="showCustomForm"
                        :class="showCustomForm ? 'border-ink-primary bg-ink-primary text-white' : 'border-border-subtle bg-white text-ink-primary hover:border-brand-primary hover:text-brand-dark'"
                        class="inline-flex h-10 flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-xl border px-3.5 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary sm:flex-none"
                    >
                        <span x-show="!showCustomForm">+ Tambah Minat Baru</span>
                        <span x-show="showCustomForm" x-cloak>Tutup</span>
                    </button>

                    <button
                        type="button"
                        x-show="totalSelected() > 0"
                        x-cloak
                        @click="clearAll()"
                        class="cursor-pointer rounded-lg px-2 py-2 text-xs font-medium text-ink-secondary transition-colors hover:text-red-600"
                    >
                        Reset
                    </button>
                </div>
            </div>

            {{-- Smart Quick-Add Saat Kata Kunci Belum Ada di Daftar --}}
            <div
                x-show="searchQuery.trim().length >= 2 && !exactInterestExists(searchQuery)"
                x-cloak
                class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-brand-mint/50 px-3.5 py-2"
            >
                <p class="text-xs text-brand-dark">
                    Belum ada <strong class="font-semibold">&ldquo;<span x-text="searchQuery.trim()"></span>&rdquo;</strong> di daftar?
                </p>
                <button
                    type="button"
                    @click="addCustomInterest(searchQuery)"
                    class="cursor-pointer text-xs font-bold text-brand-dark underline underline-offset-2 transition-colors hover:text-brand-primary"
                >
                    + Tambah sekarang
                </button>
            </div>

            {{-- Form Inline Ringkas Tambah Bidang Minat Baru --}}
            <div
                x-show="showCustomForm"
                x-cloak
                class="flex flex-col gap-2 rounded-xl border border-brand-light bg-brand-mint/25 p-2 sm:flex-row sm:items-center"
            >
                <input
                    x-ref="customInterestInput"
                    type="text"
                    maxlength="80"
                    x-model="newInterestInput"
                    @input="customFeedback = ''"
                    @keydown.enter.prevent="addCustomInterest(newInterestInput)"
                    @keydown.escape.stop="showCustomForm = false"
                    placeholder="{{ $customPlaceholder }}"
                    class="h-9 min-w-0 flex-1 rounded-lg border border-border-subtle bg-white px-3 text-xs text-ink-primary placeholder:text-slate-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-mint"
                >
                <x-button
                    type="button"
                    variant="primary"
                    size="sm"
                    @click="addCustomInterest(newInterestInput)"
                    class="shrink-0"
                >
                    Tambahkan
                </x-button>
            </div>

            {{-- Umpan Balik Semantik --}}
            <p
                x-show="customFeedback"
                x-cloak
                :class="customFeedbackType === 'success' ? 'text-brand-dark' : (customFeedbackType === 'info' ? 'text-brand-dark' : 'text-amber-700')"
                class="flex items-center gap-2 text-xs font-medium"
            >
                <span
                    :class="customFeedbackType === 'warning' ? 'bg-amber-500' : 'bg-brand-primary'"
                    class="h-1.5 w-1.5 shrink-0 rounded-full"
                    aria-hidden="true"
                ></span>
                <span x-text="customFeedback"></span>
            </p>
        </div>
    @endif

    {{-- Empty Search State + Quick Add --}}
    <template x-if="filteredCatalog().length === 0 && filteredCustom().length === 0">
        <div class="rounded-xl border border-dashed border-border-subtle px-4 py-6 text-center">
            <p class="text-xs font-semibold text-ink-primary" x-show="searchQuery.trim() !== ''">
                Bidang minat &ldquo;<span x-text="searchQuery.trim()"></span>&rdquo; belum ada di daftar.
            </p>
            <p class="text-xs font-semibold text-ink-primary" x-show="searchQuery.trim() === ''">
                Belum ada data bidang minat tersedia.
            </p>
            @if (! $disabled)
                <p class="mt-1 text-xs text-ink-secondary">
                    Tambahkan langsung sebagai bidang minat baru untuk tim Anda.
                </p>
                <template x-if="searchQuery.trim().length >= 2 && !exactInterestExists(searchQuery)">
                    <div class="mt-3">
                        <x-button type="button" variant="primary" size="sm" @click="addCustomInterest(searchQuery)">
                            + Tambah &ldquo;<span x-text="searchQuery.trim()"></span>&rdquo; ke Bidang Minat
                        </x-button>
                    </div>
                </template>
            @endif
        </div>
    </template>

    {{-- Pills Grid --}}
    <div class="flex flex-wrap gap-2" x-show="filteredCatalog().length > 0 || filteredCustom().length > 0">
        <template x-for="interest in filteredCatalog()" :key="interest.id">
            <button
                type="button"
                @if ($disabled) disabled @endif
                @click="toggle(interest.id)"
                :class="isSelected(interest.id) ? 'border-brand-primary bg-brand-mint/75 text-brand-dark' : 'border-border-subtle bg-white text-ink-secondary hover:border-slate-300 hover:text-ink-primary'"
                class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary disabled:cursor-default disabled:opacity-75"
            >
                <svg x-show="isSelected(interest.id)" x-cloak class="h-3.5 w-3.5 shrink-0 text-brand-primary" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                </svg>
                <span x-text="interest.name"></span>
            </button>
        </template>

        <template x-for="(customName, idx) in customInterests" :key="'ip-pill-c-' + idx">
            <span
                x-show="searchQuery.trim() === '' || customName.toLowerCase().includes(searchQuery.trim().toLowerCase())"
                class="inline-flex items-center gap-1.5 rounded-full border border-brand-primary bg-brand-mint/75 px-3.5 py-1.5 text-xs font-semibold text-brand-dark"
            >
                <svg class="h-3.5 w-3.5 shrink-0 text-brand-primary" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                </svg>
                <span x-text="customName"></span>
                <span class="rounded-full bg-white/90 px-1.5 py-0.5 text-[10px] font-semibold leading-none text-brand-primary">Baru</span>
                @if (! $disabled)
                    <button
                        type="button"
                        @click="removeCustomInterest(idx)"
                        :aria-label="'Hapus ' + customName"
                        class="ml-0.5 cursor-pointer text-brand-dark/50 transition-colors hover:text-red-600"
                    >
                        &times;
                    </button>
                @endif
            </span>
        </template>
    </div>
</div>
