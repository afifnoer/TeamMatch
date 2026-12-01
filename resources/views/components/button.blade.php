@props([
    'variant' => 'primary', // primary | outline | secondary | danger
    'size' => 'md',         // sm | md | lg
    'pill' => false,
    'href' => null,
    'type' => 'button',
])

@php
    $base = 'inline-flex items-center justify-center gap-2 font-semibold transition-all duration-150 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed';

    $variants = [
        'primary' => 'bg-brand-primary text-white hover:bg-brand-secondary shadow-xs',
        'outline' => 'border border-brand-primary text-brand-dark bg-white hover:bg-brand-mint',
        'secondary' => 'border border-border-subtle text-ink-primary bg-white hover:bg-surface-canvas',
        'danger' => 'border border-red-300 text-red-600 bg-white hover:bg-red-50',
    ];

    $sizes = [
        'sm' => 'px-3.5 py-2 text-xs',
        'md' => 'px-4 py-2.5 text-sm',
        'lg' => 'px-6 py-3 text-sm sm:text-base',
    ];

    $radius = filter_var($pill, FILTER_VALIDATE_BOOLEAN) ? 'rounded-full' : 'rounded-xl';

    $classes = implode(' ', [
        $base,
        $variants[$variant] ?? $variants['primary'],
        $sizes[$size] ?? $sizes['md'],
        $radius,
    ]);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
