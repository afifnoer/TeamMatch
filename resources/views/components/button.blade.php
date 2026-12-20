@props([
    'variant' => 'primary', // primary | outline | secondary | danger | ghost
    'size' => 'md',         // xs | sm | md | lg
    'pill' => false,
    'href' => null,
    'type' => 'button',
])

@php
    $base = 'inline-flex items-center justify-center gap-1.5 font-semibold transition-colors duration-150 cursor-pointer whitespace-nowrap focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary focus-visible:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed';

    $variants = [
        'primary' => 'bg-brand-primary text-white hover:bg-brand-secondary shadow-2xs',
        'outline' => 'border border-brand-primary/80 text-brand-dark bg-white hover:bg-brand-mint/60',
        'secondary' => 'border border-border-subtle text-ink-primary bg-white hover:bg-slate-50 shadow-2xs',
        'danger' => 'border border-red-200 text-red-600 bg-white hover:bg-red-50 hover:border-red-300',
        'ghost' => 'text-ink-secondary bg-transparent hover:bg-slate-100 hover:text-ink-primary',
    ];

    $sizes = [
        'xs' => 'h-7 px-2.5 text-xs',
        'sm' => 'h-9 px-3.5 text-xs',
        'md' => 'h-10 px-4 text-sm',
        'lg' => 'h-11 px-6 text-sm sm:text-base',
    ];

    $radius = filter_var($pill, FILTER_VALIDATE_BOOLEAN) ? 'rounded-full' : 'rounded-lg';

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
