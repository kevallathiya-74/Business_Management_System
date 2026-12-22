@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
])

@php
    $base = 'inline-flex items-center justify-center gap-1.5 font-medium rounded-lg transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-700';

    $variants = match ($variant) {
        'secondary' => 'bg-surface text-ink border border-border hover:bg-slate-50',
        'ghost' => 'bg-transparent text-ink-secondary hover:bg-slate-100 hover:text-ink',
        'danger' => 'bg-danger text-white hover:bg-red-700',
        default => 'bg-accent-strong text-white hover:bg-emerald-800',
    };

    $sizes = match ($size) {
        'sm' => 'h-8 px-3 text-xs',
        'lg' => 'h-10 px-4 text-sm',
        default => 'h-9 px-3.5 text-sm',
    };

    $classes = "{$base} {$variants} {$sizes}";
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
