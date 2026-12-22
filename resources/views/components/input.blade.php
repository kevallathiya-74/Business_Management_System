@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
    'mono' => false,
])

@php
    $inputId = $id ?? $name ?? uniqid('input_');
    $resolvedError = $error ?? ($name ? $errors->first($name) : null);
    $resolvedValue = $name ? old($name, $value) : $value;
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $inputId }}" class="block text-xs font-medium text-ink-secondary">
            {{ $label }}
            @if ($required)
                <span class="text-red-600" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <div class="relative">
        @isset($leading)
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-ink-muted">
                {{ $leading }}
            </div>
        @endisset

        <input
            id="{{ $inputId }}"
            type="{{ $type }}"
            @if ($name) name="{{ $name }}" @endif
            @if (!is_null($resolvedValue) && $type !== 'password') value="{{ $resolvedValue }}" @endif
            @if ($required) required @endif
            {{ $attributes->class([
                'block w-full h-9 rounded-lg border bg-surface text-sm text-ink placeholder:text-slate-400 transition-colors focus:outline-none focus:ring-2 focus:ring-emerald-600/20 focus:border-emerald-700 disabled:bg-slate-50 disabled:text-ink-muted disabled:cursor-not-allowed',
                'pl-9 pr-3' => isset($leading),
                'px-3' => !isset($leading),
                'font-mono' => $mono,
                'border-red-500 focus:border-red-600 focus:ring-red-600/20' => $resolvedError,
                'border-border' => !$resolvedError,
            ]) }}
        />
    </div>

    @if ($resolvedError)
        <p class="text-xs text-red-700">{{ $resolvedError }}</p>
    @elseif ($hint)
        <p class="text-xs text-ink-muted">{{ $hint }}</p>
    @endif
</div>
