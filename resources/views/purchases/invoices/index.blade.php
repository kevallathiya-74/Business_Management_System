@extends('layouts.app')

@section('title', 'Purchase Invoices')

@section('breadcrumbs')
    <span class="text-ink font-medium">Purchase Invoices</span>
@endsection

@section('header')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">Purchase Invoices</h1>
            <p class="mt-1 text-sm text-ink-muted">Record supplier purchases, GST input tax, and warehouse stock receipts.</p>
        </div>
        @can('purchases.create')
            <x-button :href="route('purchase-invoices.create')">
                <x-lucide-plus class="w-4 h-4" stroke-width="1.75" />
                <span>New purchase invoice</span>
            </x-button>
        @endcan
    </div>
@endsection

@section('content')
    <x-card padding="none">
        <div class="p-4 border-b border-border">
            <form method="GET" action="{{ route('purchase-invoices.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <x-input name="search" :value="$search" placeholder="Invoice #, supplier # or name..." />

                <x-select name="branch_id" placeholder="All branches">
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((string) $branchId === (string) $branch->id)>
                            {{ $branch->name }}
                        </option>
                    @endforeach
                </x-select>

                <x-select name="supplier_id" placeholder="All suppliers">
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected((string) $supplierId === (string) $supplier->id)>
                            {{ $supplier->name }}
                        </option>
                    @endforeach
                </x-select>

                <x-select name="status" placeholder="All statuses">
                    @foreach ($statuses as $st)
                        <option value="{{ $st->value }}" @selected($status === $st->value)>
                            {{ ucfirst($st->value) }}
                        </option>
                    @endforeach
                </x-select>

                <x-input type="date" name="from_date" :value="$fromDate" />

                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="secondary" class="flex-1 sm:flex-none">Filter</x-button>
                    @if ($search !== '' || $branchId !== null || $supplierId !== null || $status !== '' || $fromDate !== '' || $toDate !== '')
                        <x-button :href="route('purchase-invoices.index')" variant="ghost">Reset</x-button>
                    @endif
                </div>
            </form>
        </div>

        @if ($invoices->isEmpty())
            <x-empty-state
                icon="shopping-cart"
                title="No purchase invoices found"
                description="Create a purchase invoice to record supplier bills and receive stock into your warehouse."
            >
                @can('purchases.create')
                    <x-slot:action>
                        <x-button :href="route('purchase-invoices.create')" size="sm">New purchase invoice</x-button>
                    </x-slot:action>
                @endcan
            </x-empty-state>
        @else
            <x-table>
                <x-slot:head>
                    <th class="px-5 py-3">Invoice #</th>
                    <th class="px-5 py-3">Date</th>
                    <th class="px-5 py-3">Supplier</th>
                    <th class="px-5 py-3">Branch / Warehouse</th>
                    <th class="px-5 py-3 text-right">Tax</th>
                    <th class="px-5 py-3 text-right">Total</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </x-slot:head>

                @foreach ($invoices as $invoice)
                    @php
                        $badgeVariant = match ($invoice->status->value) {
                            'confirmed' => 'success',
                            'cancelled' => 'danger',
                            default => 'warning',
                        };
                    @endphp
                    <tr class="hover:bg-slate-50/60 transition-colors">
                        <td class="px-5 py-3.5 font-mono text-xs font-medium text-ink">
                            <a href="{{ route('purchase-invoices.show', $invoice) }}" class="hover:text-accent-strong">
                                {{ $invoice->invoice_number }}
                            </a>
                            @if ($invoice->supplier_invoice_number)
                                <div class="text-[11px] text-ink-muted">Ref: {{ $invoice->supplier_invoice_number }}</div>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-ink-secondary tabular-nums">{{ $invoice->invoice_date->format('d M Y') }}</td>
                        <td class="px-5 py-3.5 font-medium text-ink">{{ $invoice->supplier?->name }}</td>
                        <td class="px-5 py-3.5 text-xs text-ink-secondary">
                            <div>{{ $invoice->branch?->name }}</div>
                            <div class="text-ink-muted">{{ $invoice->warehouse?->name }}</div>
                        </td>
                        <td class="px-5 py-3.5 text-right tabular-nums text-ink-secondary">₹{{ number_format((float) $invoice->total_tax, 2) }}</td>
                        <td class="px-5 py-3.5 text-right tabular-nums font-medium text-ink">₹{{ number_format((float) $invoice->total_amount, 2) }}</td>
                        <td class="px-5 py-3.5">
                            <x-badge :variant="$badgeVariant" dot>{{ ucfirst($invoice->status->value) }}</x-badge>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="inline-flex items-center gap-1">
                                <x-button :href="route('purchase-invoices.show', $invoice)" variant="ghost" size="sm">View</x-button>
                                <x-button :href="route('purchase-invoices.print', $invoice)" variant="ghost" size="sm" target="_blank" rel="noopener noreferrer">Print</x-button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-table>

            <x-pagination :paginator="$invoices" />
        @endif
    </x-card>
@endsection
