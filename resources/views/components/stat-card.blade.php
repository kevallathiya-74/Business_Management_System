@props([
    'label',
    'value',
    'change' => null,
    'changeType' => 'neutral',
    'mono' => false,
])

@php
    $changeColor = match ($changeType) {
        'positive' => 'text-emerald-700',
        'negative' => 'text-red-700',
        default => 'text-ink-muted',
    };
@endphp

<div {{ $attributes->merge(['class' => 'bg-surface border border-border rounded-xl p-5']) }}>
    <p class="text-xs font-medium text-ink-muted truncate">{{ $label }}</p>
    <p @class([
        'mt-2 text-2xl font-semibold tracking-tight text-ink tabular-nums',
        'font-mono' => $mono,
    ])>
        {{ $value }}
    </p>
    @if ($change)
        <p class="mt-1.5 text-xs {{ $changeColor }} tabular-nums">
            {{ $change }}
        </p>
    @endif
</div>
