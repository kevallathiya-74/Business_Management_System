@props([
    'title' => null,
    'subtitle' => null,
    'padding' => 'default',
])

@php
    $bodyPadding = match ($padding) {
        'none' => '',
        'compact' => 'p-4',
        default => 'p-5',
    };
@endphp

<div {{ $attributes->merge(['class' => 'bg-surface border border-border rounded-xl']) }}>
    @if ($title || isset($actions))
        <div class="px-5 py-4 border-b border-border flex items-center justify-between gap-4">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="text-sm font-semibold text-ink truncate">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="mt-0.5 text-xs text-ink-muted truncate">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex items-center gap-2 shrink-0">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    <div class="{{ $bodyPadding }}">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="px-5 py-3 border-t border-border bg-slate-50/50 rounded-b-xl">
            {{ $footer }}
        </div>
    @endisset
</div>
