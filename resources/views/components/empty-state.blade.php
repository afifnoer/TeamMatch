@props([
    'title' => 'Belum ada data',
    'description' => 'Data yang kamu cari belum tersedia saat ini.',
])

<div {{ $attributes->merge(['class' => 'mx-auto flex max-w-xl flex-col items-center justify-center rounded-2xl border border-dashed border-border-subtle bg-surface-card px-6 py-12 text-center']) }}>
    <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-mint text-brand-primary">
        @if (isset($icon))
            {{ $icon }}
        @else
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
            </svg>
        @endif
    </div>

    <h3 class="text-base font-bold text-ink-primary">{{ $title }}</h3>
    <p class="mt-1.5 max-w-md text-sm leading-relaxed text-ink-secondary">{{ $description }}</p>

    @if ($slot->isNotEmpty())
        <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
            {{ $slot }}
        </div>
    @endif
</div>
