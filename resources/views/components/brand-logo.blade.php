@props([
    'variant' => 'default', // default | light
    'size' => 'md',         // sm | md | lg
    'iconOnly' => false,
])

@php
    $iconSizes = [
        'sm' => 'h-7 w-7',
        'md' => 'h-8 w-8',
        'lg' => 'h-10 w-10',
    ];

    $textSizes = [
        'sm' => 'text-lg',
        'md' => 'text-xl',
        'lg' => 'text-2xl',
    ];

    $iconClass = $iconSizes[$size] ?? $iconSizes['md'];
    $textClass = $textSizes[$size] ?? $textSizes['md'];
    $isLight = $variant === 'light';
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 select-none']) }}>
    <span class="{{ $isLight ? 'rounded-xl bg-white p-1 shadow-xs' : '' }} inline-flex shrink-0 items-center justify-center">
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <circle cx="21" cy="17.5" r="6" fill="#16A34A"/>
            <path d="M9.5 36.5C9.5 29.5 14.6 25 21.4 25C25.2 25 28.4 26.5 30.8 29V33.4C29.4 32.5 27.2 33.4 27.2 35.8C27.2 38.2 29.4 39.1 30.8 38.2V50L22.5 43.2C21.6 42.5 20.4 42.5 19.5 43.2L12.1 49.4C10.6 50.6 9.5 49.6 9.5 47.6V36.5Z" fill="#16A34A"/>
            <circle cx="43" cy="17.5" r="6" fill="#14532D"/>
            <path d="M54.5 36.5C54.5 29.5 49.4 25 42.6 25C38.8 25 35.6 26.5 33.2 29V33.1C31.5 32.1 28.8 33.2 28.8 35.8C28.8 38.4 31.5 39.5 33.2 38.5V50L41.5 43.2C42.4 42.5 43.6 42.5 44.5 43.2L51.9 49.4C53.4 50.6 54.5 49.6 54.5 47.6V36.5Z" fill="#14532D"/>
        </svg>
    </span>
    @unless ($iconOnly)
        <span class="{{ $textClass }} font-extrabold tracking-tight leading-none whitespace-nowrap">
            <span class="{{ $isLight ? 'text-white' : 'text-brand-dark' }}">Team</span><span class="{{ $isLight ? 'text-brand-light' : 'text-brand-primary' }}">Match</span>
        </span>
    @endunless
</span>
