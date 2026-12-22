@extends('layouts.app')

@section('title', $purchaseReturn->return_number)

@section('breadcrumbs')
    <a href="{{ route('purchase-returns.index') }}" class="hover:text-ink transition-colors">Purchase Returns</a>
    <span class="mx-1.5 text-ink-muted">/</span>
    <span class="text-ink font-medium">{{ $purchaseReturn->return_number }}</span>
@endsection

@section('header')
    @php
        $badgeVariant = $purchaseReturn->status->value === 'confirmed' ? 'success' : ($purchaseReturn->status->value === 'cancelled' ? 'danger' : 'warning');
    @endphp
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <h1 class="text-xl font-semibold text-ink tracking-tight font-mono">{{ $purchaseReturn->return_number }}</h1>
            <x-badge :variant="$badgeVariant" dot>{{ ucfirst($purchaseReturn->status->value) }}</x-badge>
        </div>

        @if ($purchaseReturn->status->value === 'draft')
            <div class="flex items-center gap-2">
                @can('purchases.return')
                    <form method="POST" action="{{ route('purchase-returns.confirm', $purchaseReturn) }}">
                        @csrf
                        <x-button type="submit">Confirm &amp; Deduct Stock</x-button>
                    </form>
                @endcan
                @can('purchases.delete')
                    <form method="POST" action="{{ route('purchase-returns.destroy', $purchaseReturn) }}" onsubmit="return confirm('Delete this draft purchase return?')">
                        @csrf
                        @method('DELETE')
                        <x-button type="submit" variant="danger">Delete</x-button>
                    </form>
                @endcan
            </div>
        @endif
    </div>
@endsection

@section('content')
    <div class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <x-card title="Supplier">
                <div class="text-sm font-medium text-ink">{{ $purchaseReturn->supplier?->name }}</div>
                @if ($purchaseReturn->purchaseInvoice)
                    <div class="mt-1 text-xs text-ink-muted">
                        Linked Invoice:
                        <a href="{{ route('purchase-invoices.show', $purchaseReturn->purchaseInvoice) }}" class="text-accent-strong hover:underline font-mono">
                            {{ $purchaseReturn->purchaseInvoice->invoice_number }}
                        </a>
                    </div>
                @endif
            </x-card>

            <x-card title="Branch &amp; Warehouse">
                <div class="text-sm font-medium text-ink">{{ $purchaseReturn->branch?->name }}</div>
                <div class="text-sm text-ink-secondary">{{ $purchaseReturn->warehouse?->name }}</div>
            </x-card>

            <x-card title="Return Info">
                <div class="text-sm"><span class="text-ink-muted">Date:</span> {{ $purchaseReturn->return_date->format('d M Y') }}</div>
                <div class="text-sm mt-1"><span class="text-ink-muted">Reason:</span> {{ $purchaseReturn->reason ?? '—' }}</div>
            </x-card>
        </div>

        <x-card title="Returned Items" padding="none">
            <x-table>
                <x-slot:head>
                    <th class="px-5 py-3">Product</th>
                    <th class="px-4 py-3 text-right">Qty</th>
                    <th class="px-4 py-3 text-right">Unit Cost</th>
                    <th class="px-4 py-3 text-right">Taxable</th>
                    <th class="px-4 py-3 text-right">GST</th>
                    <th class="px-5 py-3 text-right">Total</th>
                </x-slot:head>

                @foreach ($purchaseReturn->items as $item)
                    @php
                        $tax = (float) $item->cgst_amount + (float) $item->sgst_amount + (float) $item->igst_amount + (float) $item->cess_amount;
                    @endphp
                    <tr>
                        <td class="px-5 py-3">
                            <div class="font-medium text-ink">{{ $item->product?->name }}</div>
                            <div class="font-mono text-xs text-ink-muted">{{ $item->product?->sku }}</div>
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format((float) $item->quantity, 2) }} {{ $item->unit?->short_name }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">₹{{ number_format((float) $item->unit_cost, 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">₹{{ number_format((float) $item->taxable_amount, 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">₹{{ number_format($tax, 2) }}</td>
                        <td class="px-5 py-3 text-right tabular-nums font-medium text-ink">₹{{ number_format((float) $item->total_amount, 2) }}</td>
                    </tr>
                @endforeach
            </x-table>

            <div class="p-5 border-t border-border bg-slate-50/40 flex justify-end">
                <div class="space-y-1.5 text-sm w-full max-w-xs">
                    <div class="flex justify-between text-ink-secondary"><span>Taxable Amount</span><span class="tabular-nums">₹{{ number_format((float) $purchaseReturn->taxable_amount, 2) }}</span></div>
                    <div class="flex justify-between text-ink-secondary"><span>Total GST</span><span class="tabular-nums">₹{{ number_format((float) $purchaseReturn->total_tax, 2) }}</span></div>
                    <div class="flex justify-between font-semibold text-ink text-base pt-2 border-t border-border">
                        <span>Total Return</span>
                        <span class="tabular-nums">₹{{ number_format((float) $purchaseReturn->total_amount, 2) }}</span>
                    </div>
                </div>
            </div>
        </x-card>
    </div>
@endsection
