@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
])

@php
    $selectId = $id ?? $name ?? uniqid('select_');
    $resolvedError = $error ?? ($name ? $errors->first($name) : null);
    $resolvedSelected = $name ? old($name, $selected) : $selected;
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $selectId }}" class="block text-xs font-medium text-ink-secondary">
            {{ $label }}
            @if ($required)
                <span class="text-red-600" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <select
        id="{{ $selectId }}"
        @if ($name) name="{{ $name }}" @endif
        @if ($required) required @endif
        {{ $attributes->class([
            'block w-full h-9 rounded-lg border bg-surface px-3 text-sm text-ink transition-colors focus:outline-none focus:ring-2 focus:ring-emerald-600/20 focus:border-emerald-700 disabled:bg-slate-50 disabled:text-ink-muted disabled:cursor-not-allowed',
            'border-red-500 focus:border-red-600 focus:ring-red-600/20' => $resolvedError,
            'border-border' => !$resolvedError,
        ]) }}
    >
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif

        @if (!empty($options))
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) $resolvedSelected === (string) $optionValue)>
                    {{ $optionLabel }}
                </option>
            @endforeach
        @else
            {{ $slot }}
        @endif
    </select>

    @if ($resolvedError)
        <p class="text-xs text-red-700">{{ $resolvedError }}</p>
    @elseif ($hint)
        <p class="text-xs text-ink-muted">{{ $hint }}</p>
    @endif
</div>
