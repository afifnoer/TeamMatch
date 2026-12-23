@props([
    'id' => 'competition_type',
    'name' => 'competition_type',
    'options' => [],
    'value' => '',
    'hasError' => false,
    'placeholder' => 'Pilih atau cari kategori lomba...',
])

@php
    $normalizedOptions = array_values(array_filter(array_map(
        static fn ($item): string => trim((string) $item),
        is_array($options) ? $options : []
    )));
    $initialValue = trim((string) $value);
    $listboxId = $id.'-listbox';
    $searchId = $id.'-search';
@endphp

<div
    x-data="competitionTypeCombobox()"
    data-options="{{ json_encode($normalizedOptions, JSON_UNESCAPED_UNICODE) }}"
    data-initial="{{ $initialValue }}"
    data-placeholder="{{ $placeholder }}"
    @keydown.escape.window="if (open) close(true)"
    class="relative"
>
    {{-- Hidden required input synced with Alpine for reliable native & Laravel form submission --}}
    <input
        type="text"
        name="{{ $name }}"
        x-model="value"
        required
        tabindex="-1"
        aria-hidden="true"
        @invalid.prevent="openAndPrompt()"
        class="sr-only"
    >

    {{-- Trigger Button (Height & radius match standard inputs for zero layout shift) --}}
    <button
        id="{{ $id }}"
        x-ref="trigger"
        type="button"
        role="combobox"
        aria-haspopup="listbox"
        :aria-expanded="open.toString()"
        aria-controls="{{ $listboxId }}"
        @click="toggle()"
        @keydown.arrow-down.prevent="openPopover()"
        @keydown.enter.prevent="toggle()"
        :class="(clientError || {{ $hasError ? 'true' : 'false' }})
            ? 'border-red-400 focus:border-red-500 focus:ring-red-200'
            : (open ? 'border-brand-primary ring-2 ring-brand-mint' : 'border-border-subtle hover:border-slate-300 focus:border-brand-primary focus:ring-brand-mint')"
        class="mt-1.5 flex w-full cursor-pointer items-center justify-between gap-2 rounded-xl border bg-white px-3.5 py-2.5 text-left text-sm transition-colors focus:outline-none focus:ring-2"
    >
        <span class="flex min-w-0 flex-1 items-center gap-2">
            <span
                x-text="value || placeholder"
                :class="value ? 'font-medium text-ink-primary' : 'text-slate-400'"
                class="truncate"
            ></span>
            <span
                x-show="isCustomValue"
                x-cloak
                class="shrink-0 rounded-md bg-brand-mint px-1.5 py-0.5 text-[10px] font-semibold leading-none text-brand-dark"
            >
                Kustom
            </span>
        </span>

        <span class="flex shrink-0 items-center gap-1">
            <span
                x-show="value.length > 0"
                x-cloak
                role="button"
                tabindex="0"
                aria-label="Hapus kategori terpilih"
                title="Hapus kategori"
                @click.stop="clearValue()"
                @keydown.enter.stop.prevent="clearValue()"
                @keydown.space.stop.prevent="clearValue()"
                class="inline-flex h-5 w-5 items-center justify-center rounded-md text-slate-400 transition-colors hover:bg-slate-100 hover:text-red-600"
            >
                <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                </svg>
            </span>

            <svg
                :class="open ? 'rotate-180 text-brand-primary' : 'text-slate-400'"
                class="h-4 w-4 shrink-0 transition-transform duration-150"
                viewBox="0 0 20 20"
                fill="currentColor"
                aria-hidden="true"
            >
                <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
            </svg>
        </span>
    </button>

    {{-- Teleported Searchable Command Popover --}}
    <template x-teleport="body">
        <div
            x-ref="panel"
            x-show="open"
            x-cloak
            :style="panelStyle"
            x-transition:enter="transition ease-out duration-120"
            x-transition:enter-start="opacity-0 scale-[0.98]"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-90"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-[0.98]"
            class="overflow-hidden rounded-xl border border-border-subtle bg-white shadow-xl ring-1 ring-slate-900/5"
        >
        {{-- Sticky Search Bar --}}
        <div class="flex items-center gap-2 border-b border-border-subtle px-3 py-2.5">
            <svg class="h-4 w-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
            </svg>
            <label for="{{ $searchId }}" class="sr-only">Cari atau ketik kategori lomba</label>
            <input
                id="{{ $searchId }}"
                x-ref="searchInput"
                type="text"
                maxlength="80"
                autocomplete="off"
                x-model="search"
                @input="onSearchInput()"
                @keydown.arrow-down.prevent="moveHighlight(1)"
                @keydown.arrow-up.prevent="moveHighlight(-1)"
                @keydown.enter.prevent="confirmHighlighted()"
                @keydown.escape.stop.prevent="close(true)"
                placeholder="Cari atau ketik kategori baru..."
                class="w-full bg-transparent text-xs text-ink-primary placeholder:text-slate-400 focus:outline-none"
            >
            <button
                type="button"
                x-show="search.length > 0"
                x-cloak
                @click="search = ''; onSearchInput(); $refs.searchInput.focus()"
                aria-label="Hapus pencarian kategori"
                class="inline-flex h-5 w-5 shrink-0 cursor-pointer items-center justify-center rounded text-slate-400 transition-colors hover:bg-slate-100 hover:text-ink-primary"
            >
                &times;
            </button>
        </div>

        {{-- Options List & Empty State --}}
        <div
            id="{{ $listboxId }}"
            role="listbox"
            class="scrollbar-thin max-h-60 overflow-y-auto p-1.5"
        >
            {{-- Grouped Standard Options --}}
            <template x-if="filteredGroups.length > 0">
                <div class="space-y-1.5">
                    <template x-for="group in filteredGroups" :key="group.label">
                        <div>
                            <p
                                class="px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400"
                                x-text="group.label"
                            ></p>
                            <div class="space-y-0.5">
                                <template x-for="option in group.items" :key="option">
                                    <button
                                        type="button"
                                        role="option"
                                        :aria-selected="isSelected(option).toString()"
                                        @click="selectOption(option)"
                                        @mouseenter="highlightedIndex = optionIndex(option)"
                                        :class="isSelected(option)
                                            ? 'bg-brand-mint/70 font-semibold text-brand-dark'
                                            : (highlightedIndex === optionIndex(option) ? 'bg-slate-100 text-ink-primary' : 'text-ink-primary hover:bg-slate-50')"
                                        class="flex w-full cursor-pointer items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-left text-xs transition-colors"
                                    >
                                        <span class="truncate" x-text="option"></span>
                                        <svg
                                            x-show="isSelected(option)"
                                            x-cloak
                                            class="h-4 w-4 shrink-0 text-brand-primary"
                                            viewBox="0 0 20 20"
                                            fill="currentColor"
                                            aria-hidden="true"
                                        >
                                            <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>

                    {{-- Partial Match: Quick Create Row --}}
                    <template x-if="canCreateCustom">
                        <div class="border-t border-border-subtle pt-1.5">
                            <button
                                type="button"
                                @click="useCustom()"
                                @mouseenter="highlightedIndex = flatFilteredOptions.length"
                                :class="highlightedIndex === flatFilteredOptions.length ? 'bg-brand-mint text-brand-dark' : 'bg-brand-mint/50 text-brand-dark hover:bg-brand-mint'"
                                class="flex w-full cursor-pointer items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-left text-xs font-semibold transition-colors"
                            >
                                <span class="truncate">
                                    + Gunakan kategori baru: &ldquo;<span x-text="normalizedSearch"></span>&rdquo;
                                </span>
                                <span class="shrink-0 rounded bg-white/80 px-1.5 py-0.5 text-[10px] font-semibold text-brand-dark">
                                    Kustom
                                </span>
                            </button>
                        </div>
                    </template>
                </div>
            </template>

            {{-- Clean Empty State When Category Is Not In Dropdown --}}
            <template x-if="filteredGroups.length === 0">
                <div class="space-y-2.5 px-3 py-5 text-center">
                    <div class="mx-auto flex h-9 w-9 items-center justify-center rounded-xl bg-brand-mint text-brand-primary" aria-hidden="true">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                    </div>

                    <div class="space-y-0.5">
                        <p class="text-xs font-semibold text-ink-primary">
                            Kategori &ldquo;<span x-text="normalizedSearch"></span>&rdquo; belum tersedia di daftar
                        </p>
                        <p class="text-[11px] text-ink-secondary">
                            <template x-if="canCreateCustom">
                                <span>Langsung gunakan sebagai kategori kustom (maks. 80 karakter).</span>
                            </template>
                            <template x-if="!canCreateCustom">
                                <span>Ketik minimal 2 karakter untuk membuat kategori baru.</span>
                            </template>
                        </p>
                    </div>

                    <template x-if="canCreateCustom">
                        <button
                            type="button"
                            @click="useCustom()"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-brand-primary px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition-colors hover:bg-brand-secondary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-1"
                        >
                            <span>+ Gunakan &ldquo;<span x-text="normalizedSearch"></span>&rdquo;</span>
                            <span class="rounded bg-white/20 px-1.5 py-0.5 text-[10px] font-medium">Enter</span>
                        </button>
                    </template>
                </div>
            </template>
        </div>

        {{-- Subtle Footer Tip When Search Is Empty --}}
        <div
            x-show="normalizedSearch.length === 0"
            class="border-t border-border-subtle bg-surface-canvas/80 px-3 py-2 text-[11px] text-ink-secondary"
        >
            Tidak ada di daftar? Ketik langsung di atas untuk membuat kategori baru.
        </div>
        </div>
    </template>

    {{-- Client-side required error feedback --}}
    <p x-show="clientError" x-cloak x-text="clientError" class="mt-1 text-xs font-medium text-red-600"></p>
</div>
