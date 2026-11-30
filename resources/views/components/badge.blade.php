@props([
    'variant' => 'neutral', // success | warning | error | info | neutral
])

@php
    $variants = [
        'success' => 'bg-brand-mint text-brand-dark border border-brand-light/70',
        'warning' => 'bg-amber-100 text-amber-800 border border-amber-200',
        'error' => 'bg-red-100 text-red-700 border border-red-200',
        'info' => 'bg-blue-100 text-blue-700 border border-blue-200',
        'neutral' => 'bg-slate-100 text-slate-600 border border-slate-200',
    ];

    $classes = 'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold leading-5 ' . ($variants[$variant] ?? $variants['neutral']);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</span>
