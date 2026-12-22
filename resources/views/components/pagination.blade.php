@props([
    'paginator' => null,
])

@if ($paginator && $paginator->hasPages())
    <div {{ $attributes->merge(['class' => 'flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-4 border-t border-border text-xs text-ink-muted']) }}>
        <div class="tabular-nums">
            Showing
            <span class="font-medium text-ink">{{ $paginator->firstItem() ?? 0 }}</span>
            to
            <span class="font-medium text-ink">{{ $paginator->lastItem() ?? 0 }}</span>
            of
            <span class="font-medium text-ink">{{ $paginator->total() }}</span>
            results
        </div>

        <nav class="flex items-center gap-1" aria-label="Pagination">
            {{-- Previous --}}
            @if ($paginator->onFirstPage())
                <span class="inline-flex items-center justify-center h-8 px-2.5 rounded-md border border-border bg-slate-50 text-slate-400 cursor-not-allowed">
                    <x-lucide-chevron-left class="w-3.5 h-3.5" stroke-width="1.5" />
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex items-center justify-center h-8 px-2.5 rounded-md border border-border bg-surface text-ink-secondary hover:bg-slate-50 hover:text-ink transition-colors">
                    <x-lucide-chevron-left class="w-3.5 h-3.5" stroke-width="1.5" />
                </a>
            @endif

            {{-- Page numbers (compact window) --}}
            @php
                $current = $paginator->currentPage();
                $last = $paginator->lastPage();
                $start = max(1, $current - 2);
                $end = min($last, $current + 2);
            @endphp

            @for ($page = $start; $page <= $end; $page++)
                @if ($page === $current)
                    <span aria-current="page" class="inline-flex items-center justify-center min-w-8 h-8 px-2.5 rounded-md bg-accent-strong text-white font-medium tabular-nums">
                        {{ $page }}
                    </span>
                @else
                    <a href="{{ $paginator->url($page) }}" class="inline-flex items-center justify-center min-w-8 h-8 px-2.5 rounded-md border border-border bg-surface text-ink-secondary hover:bg-slate-50 hover:text-ink tabular-nums transition-colors">
                        {{ $page }}
                    </a>
                @endif
            @endfor

            {{-- Next --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex items-center justify-center h-8 px-2.5 rounded-md border border-border bg-surface text-ink-secondary hover:bg-slate-50 hover:text-ink transition-colors">
                    <x-lucide-chevron-right class="w-3.5 h-3.5" stroke-width="1.5" />
                </a>
            @else
                <span class="inline-flex items-center justify-center h-8 px-2.5 rounded-md border border-border bg-slate-50 text-slate-400 cursor-not-allowed">
                    <x-lucide-chevron-right class="w-3.5 h-3.5" stroke-width="1.5" />
                </span>
            @endif
        </nav>
    </div>
@endif
