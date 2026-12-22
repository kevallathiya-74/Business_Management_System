@props([
    'name',
    'title' => null,
    'show' => false,
    'maxWidth' => 'lg',
    'closeable' => true,
])

@php
    $maxWidthClass = match ($maxWidth) {
        'sm' => 'sm:max-w-sm',
        'md' => 'sm:max-w-md',
        'xl' => 'sm:max-w-xl',
        '2xl' => 'sm:max-w-2xl',
        default => 'sm:max-w-lg',
    };
@endphp

<div
    x-data="{ open: @js($show) }"
    x-on:open-modal.window="if ($event.detail === '{{ $name }}') open = true"
    x-on:close-modal.window="if ($event.detail === '{{ $name }}') open = false"
    x-on:keydown.escape.window="if ({{ $closeable ? 'true' : 'false' }} && open) open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 overflow-y-auto px-4 py-6 sm:px-0 flex items-center justify-center"
    role="dialog"
    aria-modal="true"
    @if ($title) aria-label="{{ $title }}" @endif
>
    {{-- Backdrop --}}
    <div
        x-show="open"
        x-transition:enter="transition-opacity ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @if ($closeable) @click="open = false" @endif
        class="fixed inset-0 bg-slate-900/40"
        aria-hidden="true"
    ></div>

    {{-- Dialog panel --}}
    <div
        x-show="open"
        x-transition:enter="transition-[transform,opacity] ease-out duration-150"
        x-transition:enter-start="opacity-0 translate-y-2 scale-[0.98]"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition-[transform,opacity] ease-in duration-100"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-2 scale-[0.98]"
        class="relative w-full {{ $maxWidthClass }} bg-surface border border-border rounded-xl shadow-md overflow-hidden"
    >
        @if ($title || $closeable)
            <div class="px-5 py-4 border-b border-border flex items-center justify-between gap-4">
                @if ($title)
                    <h3 class="text-sm font-semibold text-ink">{{ $title }}</h3>
                @else
                    <span></span>
                @endif

                @if ($closeable)
                    <button
                        type="button"
                        @click="open = false"
                        class="p-1 rounded-md text-ink-muted hover:text-ink hover:bg-muted cursor-pointer transition-colors"
                        aria-label="Close modal"
                    >
                        <x-lucide-x class="w-4 h-4" stroke-width="1.5" />
                    </button>
                @endif
            </div>
        @endif

        <div class="p-5">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="px-5 py-3.5 border-t border-border bg-slate-50/60 flex items-center justify-end gap-2">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
