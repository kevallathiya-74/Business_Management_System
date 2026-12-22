@props([
    'striped' => false,
])

<div {{ $attributes->merge(['class' => 'overflow-x-auto']) }}>
    <table class="min-w-full divide-y divide-border text-left text-sm">
        @isset($head)
            <thead class="bg-slate-50/80 border-b border-border">
                <tr class="text-xs font-medium text-ink-muted">
                    {{ $head }}
                </tr>
            </thead>
        @endisset

        <tbody @class([
            'divide-y divide-border bg-surface text-ink-secondary',
            '[&>tr:nth-child(even)]:bg-slate-50/40' => $striped,
        ])>
            {{ $body ?? $slot }}
        </tbody>

        @isset($foot)
            <tfoot class="bg-slate-50/80 border-t border-border text-xs font-medium text-ink">
                {{ $foot }}
            </tfoot>
        @endisset
    </table>
</div>
