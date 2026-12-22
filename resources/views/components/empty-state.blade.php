@props([
    'icon' => 'inbox',
    'title' => 'No records found',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center text-center py-12 px-4']) }}>
    <div class="w-10 h-10 rounded-lg bg-slate-100 border border-border flex items-center justify-center text-ink-muted mb-3">
        <x-dynamic-component :component="'lucide-' . $icon" class="w-5 h-5" stroke-width="1.5" />
    </div>
    <h3 class="text-sm font-medium text-ink">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 text-xs text-ink-muted max-w-sm">{{ $description }}</p>
    @endif
    @isset($action)
        <div class="mt-4">
            {{ $action }}
        </div>
    @endisset
</div>
