@props([
    'variant' => 'neutral', // success | warning | error | info | neutral
    'dot' => false,
])

@php
    $variants = [
        'success' => 'bg-emerald-50 text-brand-dark ring-1 ring-inset ring-brand-primary/20',
        'warning' => 'bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-600/20',
        'error' => 'bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/20',
        'info' => 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/20',
        'neutral' => 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-300/60',
    ];

    $dotColors = [
        'success' => 'bg-brand-primary',
        'warning' => 'bg-amber-500',
        'error' => 'bg-red-500',
        'info' => 'bg-blue-500',
        'neutral' => 'bg-slate-400',
    ];

    $showDot = filter_var($dot, FILTER_VALIDATE_BOOLEAN);
    $classes = 'inline-flex items-center gap-1.5 rounded-md px-2 py-0.5 text-[11px] font-semibold leading-5 whitespace-nowrap ' . ($variants[$variant] ?? $variants['neutral']);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    @if ($showDot)
        <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $dotColors[$variant] ?? $dotColors['neutral'] }}" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
