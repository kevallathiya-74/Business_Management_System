@extends('layouts.app')

@section('title', $salesReturn->return_number)

@section('breadcrumbs')
    <a href="{{ route('sales-returns.index') }}" class="text-ink-muted hover:text-ink transition-colors">Sales Returns</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">{{ $salesReturn->return_number }}</span>
@endsection

@section('header')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-xl font-semibold text-ink tracking-tight font-mono">{{ $salesReturn->return_number }}</h1>
                <x-badge :variant="$salesReturn->status->value === 'confirmed' ? 'success' : 'warning'" dot>
                    {{ ucfirst($salesReturn->status->value) }}
                </x-badge>
            </div>
            <p class="mt-1 text-sm text-ink-muted">
                {{ $salesReturn->return_date?->format('d M Y') }} · {{ $salesReturn->branch?->name }} · {{ $salesReturn->warehouse?->name }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            @if ($salesReturn->status === \App\Enums\DocumentStatus::DRAFT)
                @can('sales.return')
                    <form method="POST" action="{{ route('sales-returns.confirm', $salesReturn) }}">
                        @csrf
                        <x-button type="submit" size="sm">Confirm &amp; Restore Stock</x-button>
                    </form>
                @endcan
            @endif
            @if ($cn = $salesReturn->creditNotes->first())
                <x-button :href="route('sales-credit-notes.show', $cn)" variant="secondary" size="sm">View Credit Note</x-button>
            @endif
        </div>
    </div>
@endsection

@section('content')
    <div class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <x-card title="Customer">
                <div class="font-medium text-ink">{{ $salesReturn->customer?->name }}</div>
                <div class="text-xs font-mono text-ink-muted mt-1">{{ $salesReturn->customer?->gstin ?? 'Unregistered' }}</div>
            </x-card>
            <x-card title="Reference">
                <div class="text-sm text-ink-secondary">
                    Invoice:
                    @if ($salesReturn->salesInvoice)
                        <a href="{{ route('sales-invoices.show', $salesReturn->salesInvoice) }}" class="font-mono text-accent-strong hover:underline">
                            {{ $salesReturn->salesInvoice->invoice_number }}
                        </a>
                    @else
                        —
                    @endif
                </div>
                <div class="text-xs text-ink-muted mt-1">Reason: {{ $salesReturn->reason ?? '—' }}</div>
            </x-card>
            <x-card title="Totals">
                <div class="flex justify-between text-sm"><span class="text-ink-muted">Taxable</span><span class="font-mono">₹{{ number_format((float) $salesReturn->taxable_amount, 2) }}</span></div>
                <div class="flex justify-between text-sm mt-1"><span class="text-ink-muted">GST</span><span class="font-mono">₹{{ number_format((float) $salesReturn->total_tax, 2) }}</span></div>
                <div class="flex justify-between text-base font-semibold text-ink mt-2 pt-2 border-t border-border"><span>Total</span><span class="font-mono">₹{{ number_format((float) $salesReturn->total_amount, 2) }}</span></div>
            </x-card>
        </div>

        <x-card title="Returned Items" padding="none">
            <x-table>
                <x-slot:head>
                    <th class="px-5 py-3">Product</th>
                    <th class="px-4 py-3 text-right">Qty</th>
                    <th class="px-4 py-3 text-right">Rate (₹)</th>
                    <th class="px-4 py-3 text-right">Taxable (₹)</th>
                    <th class="px-4 py-3 text-right">GST (₹)</th>
                    <th class="px-5 py-3 text-right">Total (₹)</th>
                </x-slot:head>
                <x-slot:body>
                    @foreach ($salesReturn->items as $item)
                        @php $tax = (float) $item->cgst_amount + (float) $item->sgst_amount + (float) $item->igst_amount + (float) $item->cess_amount; @endphp
                        <tr>
                            <td class="px-5 py-3 font-medium text-ink">{{ $item->product?->name }}</td>
                            <td class="px-4 py-3 text-right font-mono text-xs">{{ number_format((float) $item->quantity, 2) }} {{ $item->unit?->short_name }}</td>
                            <td class="px-4 py-3 text-right font-mono text-xs">₹{{ number_format((float) $item->unit_price, 2) }}</td>
                            <td class="px-4 py-3 text-right font-mono text-xs">₹{{ number_format((float) $item->taxable_amount, 2) }}</td>
                            <td class="px-4 py-3 text-right font-mono text-xs">₹{{ number_format($tax, 2) }}</td>
                            <td class="px-5 py-3 text-right font-mono text-sm font-medium text-ink">₹{{ number_format((float) $item->total_amount, 2) }}</td>
                        </tr>
                    @endforeach
                </x-slot:body>
            </x-table>
        </x-card>
    </div>
@endsection
