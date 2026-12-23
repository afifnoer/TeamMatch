@props([
    'id' => null,
    'name' => null,
    'nameExpr' => null,
    'idExpr' => null,
    'options' => [],
    'value' => '',
    'model' => null,
    'placeholder' => 'Pilih opsi...',
    'searchable' => false,
    'searchPlaceholder' => 'Cari opsi...',
    'creatable' => false,
    'clearable' => false,
    'autoSubmit' => false,
    'required' => false,
    'disabled' => false,
    'disabledExpr' => null,
    'hasError' => false,
    'size' => 'md',
    'rounded' => 'xl',
    'surface' => 'white',
    'emptyText' => 'Tidak ada opsi yang cocok.',
    'ariaLabel' => null,
    'minPanelWidth' => 180,
])

@php
    $normalizedOptions = [];
    foreach (is_array($options) ? $options : [] as $item) {
        if (is_string($item) || is_int($item) || is_float($item)) {
            $str = (string) $item;
            $normalizedOptions[] = [
                'value' => $str,
                'label' => $str,
                'description' => '',
                'badge' => '',
                'badgeVariant' => 'neutral',
                'group' => '',
                'keywords' => '',
            ];
        } elseif (is_array($item)) {
            $normalizedOptions[] = [
                'value' => (string) ($item['value'] ?? ''),
                'label' => (string) ($item['label'] ?? $item['value'] ?? ''),
                'description' => (string) ($item['description'] ?? ''),
                'badge' => (string) ($item['badge'] ?? ''),
                'badgeVariant' => (string) ($item['badgeVariant'] ?? 'neutral'),
                'group' => (string) ($item['group'] ?? ''),
                'keywords' => (string) ($item['keywords'] ?? ''),
            ];
        }
    }

    $initialValue = (string) ($value ?? '');
    $initialMatched = collect($normalizedOptions)->first(
        static fn (array $opt): bool => $opt['value'] === $initialValue
    );
    $initialLabel = $initialMatched['label'] ?? ($initialValue !== '' ? $initialValue : $placeholder);

    $roundedClass = $rounded === 'lg' ? 'rounded-lg' : 'rounded-xl';
    $sizeClass = match ($size) {
        'xs' => 'h-8 px-2.5 text-xs',
        'sm' => 'h-9 px-3 text-xs',
        'md-compact' => 'h-10 px-3 text-sm',
        default => 'px-3.5 py-2.5 text-sm',
    };
    $surfaceClass = $surface === 'canvas'
        ? 'bg-surface-canvas hover:bg-white'
        : 'bg-white';

    $computedDisabledExpr = $disabledExpr !== null
        ? $disabledExpr
        : ($disabled ? 'true' : null);

    $uid = $id ?: ('cs-'.substr(md5(($name ?? $nameExpr ?? 'select').json_encode($normalizedOptions)), 0, 8));
@endphp

<div
    x-data="customSelect()"
    @if ($model)
        x-modelable="value"
        x-model="{{ $model }}"
        data-has-model="1"
    @endif
    data-options="{{ json_encode($normalizedOptions, JSON_UNESCAPED_UNICODE) }}"
    data-initial="{{ $initialValue }}"
    data-placeholder="{{ $placeholder }}"
    data-searchable="{{ $searchable ? '1' : '0' }}"
    data-creatable="{{ $creatable ? '1' : '0' }}"
    data-clearable="{{ $clearable ? '1' : '0' }}"
    data-auto-submit="{{ $autoSubmit ? '1' : '0' }}"
    data-empty-text="{{ $emptyText }}"
    data-min-panel-width="{{ (int) $minPanelWidth }}"
    @keydown.escape.window="if (open) close(true)"
    {{ $attributes->class(['relative']) }}
>
    {{-- Form submission input (visually hidden required text input or hidden input) --}}
    @if ($required)
        <input
            type="text"
            @if ($nameExpr) :name="{{ $nameExpr }}" @elseif ($name) name="{{ $name }}" @endif
            x-model="value"
            required
            @if ($computedDisabledExpr) :disabled="{{ $computedDisabledExpr }}" @endif
            tabindex="-1"
            aria-hidden="true"
            @invalid.prevent="openAndPrompt()"
            class="sr-only"
        >
    @else
        <input
            type="hidden"
            @if ($nameExpr) :name="{{ $nameExpr }}" @elseif ($name) name="{{ $name }}" @endif
            :value="currentValue"
            @if ($computedDisabledExpr) :disabled="{{ $computedDisabledExpr }}" @endif
        >
    @endif

    {{-- Trigger Button --}}
    <button
        @if ($idExpr) :id="{{ $idExpr }}" @elseif ($id) id="{{ $id }}" @endif
        x-ref="trigger"
        type="button"
        role="combobox"
        aria-haspopup="listbox"
        :aria-expanded="open.toString()"
        @if ($ariaLabel) aria-label="{{ $ariaLabel }}" @endif
        @if ($computedDisabledExpr) :disabled="{{ $computedDisabledExpr }}" @endif
        @click="toggle()"
        @keydown.arrow-down.prevent="openPopover()"
        @keydown.enter.prevent="toggle()"
        :class="(clientError || {{ $hasError ? 'true' : 'false' }})
            ? 'border-red-400 focus:border-red-500 focus:ring-red-200'
            : (open ? 'border-brand-primary bg-white ring-2 ring-brand-mint' : 'border-border-subtle hover:border-slate-300 focus:border-brand-primary focus:bg-white focus:ring-brand-mint')"
        class="flex w-full cursor-pointer items-center justify-between gap-2 border text-left transition-colors focus:outline-none focus:ring-2 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400 disabled:opacity-80 {{ $roundedClass }} {{ $sizeClass }} {{ $surfaceClass }}"
    >
        <span class="flex min-w-0 flex-1 items-center gap-2">
            <span
                x-text="displayLabel"
                :class="isPlaceholderState ? 'text-slate-400' : 'font-medium text-ink-primary'"
                class="truncate"
            >{{ $initialLabel }}</span>

            <span
                x-show="isCustomValue"
                x-cloak
                class="shrink-0 rounded-md bg-brand-mint px-1.5 py-0.5 text-[10px] font-semibold leading-none text-brand-dark"
            >
                Kustom
            </span>

            <template x-if="selectedOption && selectedOption.badge">
                <span
                    :class="badgeClasses(selectedOption.badgeVariant)"
                    class="hidden shrink-0 rounded-md px-1.5 py-0.5 text-[10px] font-semibold leading-none sm:inline-flex"
                    x-text="selectedOption.badge"
                ></span>
            </template>
        </span>

        <span class="flex shrink-0 items-center gap-1">
            @if ($clearable)
                <span
                    x-show="currentValue.length > 0"
                    x-cloak
                    role="button"
                    tabindex="0"
                    aria-label="Hapus pilihan"
                    title="Hapus pilihan"
                    @click.stop="clearValue()"
                    @keydown.enter.stop.prevent="clearValue()"
                    @keydown.space.stop.prevent="clearValue()"
                    class="inline-flex h-5 w-5 items-center justify-center rounded-md text-slate-400 transition-colors hover:bg-slate-100 hover:text-red-600"
                >
                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </span>
            @endif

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

    {{-- Teleported Floating Popover (Never clipped by overflow-hidden or modals) --}}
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
            {{-- Optional Sticky Search Input --}}
            @if ($searchable)
                <div class="flex items-center gap-2 border-b border-border-subtle px-3 py-2.5">
                    <svg class="h-4 w-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                    <input
                        x-ref="searchInput"
                        type="text"
                        maxlength="100"
                        autocomplete="off"
                        x-model="search"
                        @input="onSearchInput()"
                        @keydown.arrow-down.prevent="moveHighlight(1)"
                        @keydown.arrow-up.prevent="moveHighlight(-1)"
                        @keydown.enter.prevent="confirmHighlighted()"
                        @keydown.escape.stop.prevent="close(true)"
                        placeholder="{{ $searchPlaceholder }}"
                        class="w-full bg-transparent text-xs text-ink-primary placeholder:text-slate-400 focus:outline-none"
                    >
                    <button
                        type="button"
                        x-show="search.length > 0"
                        x-cloak
                        @click="search = ''; onSearchInput(); $refs.searchInput?.focus()"
                        aria-label="Hapus kata kunci pencarian"
                        class="inline-flex h-5 w-5 shrink-0 cursor-pointer items-center justify-center rounded text-slate-400 transition-colors hover:bg-slate-100 hover:text-ink-primary"
                    >
                        &times;
                    </button>
                </div>
            @endif

            {{-- Scrollable Options List --}}
            <div
                x-ref="listbox"
                role="listbox"
                tabindex="-1"
                @keydown.arrow-down.prevent="moveHighlight(1)"
                @keydown.arrow-up.prevent="moveHighlight(-1)"
                @keydown.enter.prevent="confirmHighlighted()"
                @keydown.escape.stop.prevent="close(true)"
                class="scrollbar-thin max-h-64 overflow-y-auto p-1.5 focus:outline-none"
            >
                <template x-if="filteredGroups.length > 0">
                    <div class="space-y-1.5">
                        <template x-for="group in filteredGroups" :key="group.label || 'default'">
                            <div>
                                <template x-if="group.label">
                                    <p
                                        class="px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400"
                                        x-text="group.label"
                                    ></p>
                                </template>

                                <div class="space-y-0.5">
                                    <template x-for="opt in group.items" :key="opt.value + '::' + opt.label">
                                        <button
                                            type="button"
                                            role="option"
                                            :aria-selected="isSelected(opt).toString()"
                                            @click="selectOption(opt)"
                                            @mouseenter="highlightedIndex = optionIndex(opt)"
                                            :class="isSelected(opt)
                                                ? 'bg-brand-mint/70 text-brand-dark'
                                                : (highlightedIndex === optionIndex(opt) ? 'bg-slate-100 text-ink-primary' : 'text-ink-primary hover:bg-slate-50')"
                                            class="flex w-full cursor-pointer items-center justify-between gap-2.5 rounded-lg px-2.5 py-2 text-left transition-colors"
                                        >
                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <span
                                                        class="truncate text-xs"
                                                        :class="isSelected(opt) ? 'font-semibold text-brand-dark' : 'font-medium text-ink-primary'"
                                                        x-text="opt.label"
                                                    ></span>
                                                    <template x-if="opt.badge">
                                                        <span
                                                            :class="badgeClasses(opt.badgeVariant)"
                                                            class="shrink-0 rounded-md px-1.5 py-0.5 text-[10px] font-semibold leading-none"
                                                            x-text="opt.badge"
                                                        ></span>
                                                    </template>
                                                </div>
                                                <template x-if="opt.description">
                                                    <p class="mt-0.5 truncate text-[11px] text-ink-secondary" x-text="opt.description"></p>
                                                </template>
                                            </div>

                                            <svg
                                                x-show="isSelected(opt)"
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

                        {{-- Partial match create row (when creatable=true) --}}
                        <template x-if="canCreateCustom">
                            <div class="border-t border-border-subtle pt-1.5">
                                <button
                                    type="button"
                                    @click="useCustom()"
                                    @mouseenter="highlightedIndex = filteredOptions.length"
                                    :class="highlightedIndex === filteredOptions.length ? 'bg-brand-mint text-brand-dark' : 'bg-brand-mint/50 text-brand-dark hover:bg-brand-mint'"
                                    class="flex w-full cursor-pointer items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-left text-xs font-semibold transition-colors"
                                >
                                    <span class="truncate">
                                        + Gunakan: &ldquo;<span x-text="normalizedSearch"></span>&rdquo;
                                    </span>
                                    <span class="shrink-0 rounded bg-white/80 px-1.5 py-0.5 text-[10px] font-semibold text-brand-dark">
                                        Kustom
                                    </span>
                                </button>
                            </div>
                        </template>
                    </div>
                </template>

                {{-- Empty State --}}
                <template x-if="filteredGroups.length === 0">
                    <div class="space-y-2.5 px-3 py-5 text-center">
                        <template x-if="creatable">
                            <div class="space-y-2.5">
                                <div class="mx-auto flex h-8 w-8 items-center justify-center rounded-xl bg-brand-mint text-brand-primary" aria-hidden="true">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                    </svg>
                                </div>
                                <div class="space-y-0.5">
                                    <p class="text-xs font-semibold text-ink-primary">
                                        &ldquo;<span x-text="normalizedSearch"></span>&rdquo; belum tersedia di daftar
                                    </p>
                                    <p class="text-[11px] text-ink-secondary">
                                        <span x-show="canCreateCustom">Langsung gunakan sebagai pilihan kustom.</span>
                                        <span x-show="!canCreateCustom">Ketik minimal 2 karakter untuk membuat baru.</span>
                                    </p>
                                </div>
                                <button
                                    x-show="canCreateCustom"
                                    type="button"
                                    @click="useCustom()"
                                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-brand-primary px-3 py-1.5 text-xs font-semibold text-white shadow-xs transition-colors hover:bg-brand-secondary"
                                >
                                    <span>+ Gunakan &ldquo;<span x-text="normalizedSearch"></span>&rdquo;</span>
                                    <span class="rounded bg-white/20 px-1.5 py-0.5 text-[10px] font-medium">Enter</span>
                                </button>
                            </div>
                        </template>

                        <template x-if="!creatable">
                            <div class="space-y-2">
                                <p class="text-xs font-semibold text-ink-primary" x-text="emptyText"></p>
                                <button
                                    x-show="search.length > 0"
                                    type="button"
                                    @click="search = ''; onSearchInput(); $refs.searchInput?.focus()"
                                    class="cursor-pointer text-xs font-semibold text-brand-dark hover:underline"
                                >
                                    Reset pencarian
                                </button>
                            </div>
                        </template>
                    </div>
                </template>
            </div>

            @if ($creatable)
                <div
                    x-show="normalizedSearch.length === 0"
                    class="border-t border-border-subtle bg-surface-canvas/80 px-3 py-2 text-[11px] text-ink-secondary"
                >
                    Tidak ada di daftar? Ketik langsung di atas untuk menulis manual.
                </div>
            @endif
        </div>
    </template>

    {{-- Client-side required error feedback --}}
    <p x-show="clientError" x-cloak x-text="clientError" class="mt-1 text-xs font-medium text-red-600"></p>
</div>
