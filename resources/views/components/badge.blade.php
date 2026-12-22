@props([
    'variant' => 'neutral',
    'dot' => false,
])

@php
    $styles = match ($variant) {
        'success' => 'bg-emerald-50 text-emerald-800 border-emerald-200/80',
        'warning' => 'bg-amber-50 text-amber-800 border-amber-200/80',
        'danger' => 'bg-red-50 text-red-800 border-red-200/80',
        'info' => 'bg-sky-50 text-sky-800 border-sky-200/80',
        default => 'bg-slate-100 text-slate-700 border-slate-200/80',
    };

    $dotColor = match ($variant) {
        'success' => 'bg-emerald-600',
        'warning' => 'bg-amber-600',
        'danger' => 'bg-red-600',
        'info' => 'bg-sky-600',
        default => 'bg-slate-500',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-xs font-medium border {$styles}"]) }}>
    @if ($dot)
        <span class="w-1.5 h-1.5 rounded-full {{ $dotColor }}" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
