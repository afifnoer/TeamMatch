@props([
    'title' => 'Belum ada data',
    'description' => 'Data yang kamu cari belum tersedia saat ini.',
])

<div {{ $attributes->merge(['class' => 'mx-auto flex max-w-md flex-col items-center justify-center rounded-xl px-6 py-10 text-center']) }}>
    <div class="mb-3.5 flex h-11 w-11 items-center justify-center rounded-lg border border-border-subtle bg-slate-50 text-ink-secondary">
        @if (isset($icon))
            {{ $icon }}
        @else
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
            </svg>
        @endif
    </div>

    <h3 class="text-sm font-semibold text-ink-primary">{{ $title }}</h3>
    <p class="mt-1 max-w-sm text-xs leading-relaxed text-ink-secondary">{{ $description }}</p>

    @if ($slot->isNotEmpty() || isset($actions))
        <div class="mt-4 flex flex-wrap items-center justify-center gap-2.5">
            @isset($actions)
                {{ $actions }}
            @endisset
            {{ $slot }}
        </div>
    @endif
</div>
