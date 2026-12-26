@extends('layouts.app')

@section('title', $invoice->invoice_number)

@section('breadcrumbs')
    <a href="{{ route('purchase-invoices.index') }}" class="hover:text-ink transition-colors">Purchase Invoices</a>
    <span class="mx-1.5 text-ink-muted">/</span>
    <span class="text-ink font-medium">{{ $invoice->invoice_number }}</span>
@endsection

@section('header')
    @php
        $badgeVariant = match ($invoice->status->value) {
            'confirmed' => 'success',
            'cancelled' => 'danger',
            default => 'warning',
        };
    @endphp
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <h1 class="text-xl font-semibold text-ink tracking-tight font-mono">{{ $invoice->invoice_number }}</h1>
            <x-badge :variant="$badgeVariant" dot>{{ ucfirst($invoice->status->value) }}</x-badge>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-button :href="route('purchase-invoices.print', $invoice)" variant="secondary" target="_blank" rel="noopener noreferrer">Print</x-button>

            @if ($invoice->status->value === 'draft')
                @can('purchases.edit')
                    <x-button :href="route('purchase-invoices.edit', $invoice)" variant="secondary">Edit</x-button>
                    <form method="POST" action="{{ route('purchase-invoices.confirm', $invoice) }}">
                        @csrf
                        <x-button type="submit">Confirm &amp; Add Stock</x-button>
                    </form>
                @endcan
                @can('purchases.delete')
                    <form method="POST" action="{{ route('purchase-invoices.destroy', $invoice) }}" onsubmit="return confirm('Delete this draft invoice?')">
                        @csrf
                        @method('DELETE')
                        <x-button type="submit" variant="danger">Delete</x-button>
                    </form>
                @endcan
            @elseif ($invoice->status->value === 'confirmed')
                @can('purchases.edit')
                    <form method="POST" action="{{ route('purchase-invoices.cancel', $invoice) }}" onsubmit="return confirm('Cancel this confirmed invoice and reverse stock?')">
                        @csrf
                        <x-button type="submit" variant="danger">Cancel Invoice</x-button>
                    </form>
                @endcan
            @endif
        </div>
    </div>
@endsection

@section('content')
    <div class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <x-card title="Supplier">
                <div class="text-sm space-y-1">
                    <div class="font-medium text-ink">{{ $invoice->supplier?->name }}</div>
                    @if ($invoice->supplier?->company_name)
                        <div class="text-ink-secondary">{{ $invoice->supplier->company_name }}</div>
                    @endif
                    @if ($invoice->supplier?->gstin)
                        <div class="font-mono text-xs text-ink-muted">GSTIN: {{ $invoice->supplier->gstin }}</div>
                    @endif
                </div>
            </x-card>

            <x-card title="Branch & Warehouse">
                <div class="text-sm space-y-1">
                    <div class="font-medium text-ink">{{ $invoice->branch?->name }}</div>
                    <div class="text-ink-secondary">{{ $invoice->warehouse?->name }}</div>
                    <div class="text-xs text-ink-muted">Supply: {{ $invoice->is_interstate ? 'Inter-state (IGST)' : 'Intra-state (CGST + SGST)' }}</div>
                </div>
            </x-card>

            <x-card title="Dates & Reference">
                <div class="text-sm space-y-1">
                    <div><span class="text-ink-muted">Invoice Date:</span> <span class="font-medium text-ink">{{ $invoice->invoice_date->format('d M Y') }}</span></div>
                    <div><span class="text-ink-muted">Due Date:</span> <span class="text-ink">{{ $invoice->due_date?->format('d M Y') ?? '—' }}</span></div>
                    <div><span class="text-ink-muted">Supplier Inv #:</span> <span class="font-mono text-xs text-ink">{{ $invoice->supplier_invoice_number ?? '—' }}</span></div>
                </div>
            </x-card>
        </div>

        <x-card title="Items" padding="none">
            <x-table>
                <x-slot:head>
                    <th class="px-5 py-3">Product</th>
                    <th class="px-4 py-3">HSN</th>
                    <th class="px-4 py-3 text-right">Qty</th>
                    <th class="px-4 py-3 text-right">Unit Cost</th>
                    <th class="px-4 py-3 text-right">Discount</th>
                    <th class="px-4 py-3 text-right">Taxable</th>
                    <th class="px-4 py-3 text-right">GST</th>
                    <th class="px-5 py-3 text-right">Total</th>
                </x-slot:head>

                @foreach ($invoice->items as $item)
                    @php
                        $lineTax = (float) $item->cgst_amount + (float) $item->sgst_amount + (float) $item->igst_amount + (float) $item->cess_amount;
                    @endphp
                    <tr>
                        <td class="px-5 py-3">
                            <div class="font-medium text-ink">{{ $item->product?->name }}</div>
                            <div class="font-mono text-xs text-ink-muted">{{ $item->product?->sku }}</div>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-ink-muted">{{ $item->hsn_code ?? '—' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format((float) $item->quantity, 2) }} {{ $item->unit?->short_name }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">₹{{ number_format((float) $item->unit_cost, 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">₹{{ number_format((float) $item->discount_amount, 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">₹{{ number_format((float) $item->taxable_amount, 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">₹{{ number_format($lineTax, 2) }}</td>
                        <td class="px-5 py-3 text-right tabular-nums font-medium text-ink">₹{{ number_format((float) $item->total_amount, 2) }}</td>
                    </tr>
                @endforeach
            </x-table>

            <div class="p-5 border-t border-border bg-slate-50/40 grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="text-sm text-ink-secondary">
                    @if ($invoice->notes)
                        <div class="text-xs font-medium text-ink-muted mb-1">Notes</div>
                        <p class="whitespace-pre-line">{{ $invoice->notes }}</p>
                    @endif
                </div>

                <div class="space-y-1.5 text-sm md:max-w-xs md:ml-auto w-full">
                    <div class="flex justify-between text-ink-secondary"><span>Subtotal</span><span class="tabular-nums">₹{{ number_format((float) $invoice->subtotal, 2) }}</span></div>
                    <div class="flex justify-between text-ink-secondary"><span>Discount</span><span class="tabular-nums">-₹{{ number_format((float) $invoice->discount_amount, 2) }}</span></div>
                    <div class="flex justify-between text-ink-secondary"><span>Taxable Amount</span><span class="tabular-nums">₹{{ number_format((float) $invoice->taxable_amount, 2) }}</span></div>
                    @if ($invoice->is_interstate)
                        <div class="flex justify-between text-ink-secondary"><span>IGST</span><span class="tabular-nums">₹{{ number_format((float) $invoice->igst_amount, 2) }}</span></div>
                    @else
                        <div class="flex justify-between text-ink-secondary"><span>CGST</span><span class="tabular-nums">₹{{ number_format((float) $invoice->cgst_amount, 2) }}</span></div>
                        <div class="flex justify-between text-ink-secondary"><span>SGST</span><span class="tabular-nums">₹{{ number_format((float) $invoice->sgst_amount, 2) }}</span></div>
                    @endif
                    @if ((float) $invoice->cess_amount > 0)
                        <div class="flex justify-between text-ink-secondary"><span>Cess</span><span class="tabular-nums">₹{{ number_format((float) $invoice->cess_amount, 2) }}</span></div>
                    @endif
                    <div class="flex justify-between text-ink-secondary"><span>Round Off</span><span class="tabular-nums">₹{{ number_format((float) $invoice->round_off, 2) }}</span></div>
                    <div class="flex justify-between font-semibold text-ink text-base pt-2 border-t border-border">
                        <span>Total Amount</span>
                        <span class="tabular-nums">₹{{ number_format((float) $invoice->total_amount, 2) }}</span>
                    </div>
                </div>
            </div>
        </x-card>
    </div>
@endsection
