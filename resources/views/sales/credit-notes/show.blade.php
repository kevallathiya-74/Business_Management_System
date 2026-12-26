@extends('layouts.app')

@section('title', $creditNote->credit_note_number)

@section('breadcrumbs')
    <a href="{{ route('sales-credit-notes.index') }}" class="text-ink-muted hover:text-ink transition-colors">Credit Notes</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">{{ $creditNote->credit_note_number }}</span>
@endsection

@section('header')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-xl font-semibold text-ink tracking-tight font-mono">{{ $creditNote->credit_note_number }}</h1>
                <x-badge variant="success" dot>{{ ucfirst($creditNote->status->value) }}</x-badge>
            </div>
            <p class="mt-1 text-sm text-ink-muted">{{ $creditNote->credit_note_date?->format('d M Y') }} · {{ $creditNote->branch?->name }}</p>
        </div>
        <div class="flex items-center gap-2">
            <x-button :href="route('sales-credit-notes.print', $creditNote)" target="_blank" rel="noopener noreferrer" variant="secondary" size="sm">
                <x-lucide-printer class="w-4 h-4" stroke-width="1.5" />
                <span>Print</span>
            </x-button>
            <x-button :href="route('sales-credit-notes.pdf', $creditNote)" variant="secondary" size="sm">
                <x-lucide-download class="w-4 h-4" stroke-width="1.5" />
                <span>PDF</span>
            </x-button>
        </div>
    </div>
@endsection

@section('content')
    <div class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <x-card title="Customer">
                <div class="font-medium text-ink">{{ $creditNote->customer?->name }}</div>
                <div class="text-xs font-mono text-ink-muted mt-1">{{ $creditNote->customer?->gstin ?? 'Unregistered' }}</div>
            </x-card>
            <x-card title="References">
                <div class="text-sm text-ink-secondary">
                    Sales Return:
                    @if ($creditNote->salesReturn)
                        <a href="{{ route('sales-returns.show', $creditNote->salesReturn) }}" class="font-mono text-accent-strong hover:underline">{{ $creditNote->salesReturn->return_number }}</a>
                    @else
                        —
                    @endif
                </div>
                <div class="text-sm text-ink-secondary mt-1">
                    Original Invoice:
                    @if ($creditNote->salesInvoice)
                        <a href="{{ route('sales-invoices.show', $creditNote->salesInvoice) }}" class="font-mono text-accent-strong hover:underline">{{ $creditNote->salesInvoice->invoice_number }}</a>
                    @else
                        —
                    @endif
                </div>
                <div class="text-xs text-ink-muted mt-1">Reason: {{ $creditNote->reason ?? '—' }}</div>
            </x-card>
            <x-card title="Credit Summary">
                <div class="flex justify-between text-sm"><span class="text-ink-muted">Taxable</span><span class="font-mono">₹{{ number_format((float) $creditNote->subtotal, 2) }}</span></div>
                <div class="flex justify-between text-sm mt-1"><span class="text-ink-muted">GST</span><span class="font-mono">₹{{ number_format((float) $creditNote->total_tax, 2) }}</span></div>
                <div class="flex justify-between text-base font-semibold text-ink mt-2 pt-2 border-t border-border"><span>Total Credit</span><span class="font-mono">₹{{ number_format((float) $creditNote->total_amount, 2) }}</span></div>
            </x-card>
        </div>

        @if ($creditNote->salesReturn && $creditNote->salesReturn->items->isNotEmpty())
            <x-card title="Credited Items" padding="none">
                <x-table>
                    <x-slot:head>
                        <th class="px-5 py-3">Product</th>
                        <th class="px-4 py-3 text-right">Qty</th>
                        <th class="px-4 py-3 text-right">Rate (₹)</th>
                        <th class="px-4 py-3 text-right">Taxable (₹)</th>
                        <th class="px-5 py-3 text-right">Total (₹)</th>
                    </x-slot:head>
                    <x-slot:body>
                        @foreach ($creditNote->salesReturn->items as $item)
                            <tr>
                                <td class="px-5 py-3 font-medium text-ink">{{ $item->product?->name }}</td>
                                <td class="px-4 py-3 text-right font-mono text-xs">{{ number_format((float) $item->quantity, 2) }} {{ $item->unit?->short_name }}</td>
                                <td class="px-4 py-3 text-right font-mono text-xs">₹{{ number_format((float) $item->unit_price, 2) }}</td>
                                <td class="px-4 py-3 text-right font-mono text-xs">₹{{ number_format((float) $item->taxable_amount, 2) }}</td>
                                <td class="px-5 py-3 text-right font-mono text-sm font-medium text-ink">₹{{ number_format((float) $item->total_amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </x-slot:body>
                </x-table>
            </x-card>
        @endif
    </div>
@endsection
