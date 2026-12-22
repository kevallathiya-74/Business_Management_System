@extends('layouts.app')

@section('title', 'Out of Stock Products')

@section('breadcrumbs')
    <a href="{{ route('stocks.index') }}" class="hover:text-ink">Inventory</a>
    <span>/</span>
    <span class="text-ink font-medium">Out of stock</span>
@endsection

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-ink">Out of stock products</h1>
                <p class="text-sm text-ink-muted">Active inventory-tracked products with zero available stock in selected warehouses.</p>
            </div>
            <x-button variant="secondary" size="sm" :href="route('stocks.index')">Back to stock</x-button>
        </div>

        <x-card padding="compact">
            <form method="GET" action="{{ route('stocks.out-of-stock') }}" class="flex flex-wrap items-center gap-3">
                <select name="warehouse_id" class="h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink">
                    <option value="">All accessible warehouses</option>
                    @foreach ($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected($selectedWarehouseId === $warehouse->id)>
                            {{ $warehouse->name }} ({{ $warehouse->branch?->code }})
                        </option>
                    @endforeach
                </select>
                <x-button type="submit" size="sm">Filter</x-button>
                <x-button variant="secondary" size="sm" :href="route('stocks.out-of-stock')">Reset</x-button>
            </form>
        </x-card>

        <x-card padding="none">
            @if ($products->isEmpty())
                <x-empty-state
                    icon="check-circle-2"
                    title="No out-of-stock products"
                    description="All active tracked products have stock on hand."
                />
            @else
                <x-table>
                    <x-slot:head>
                        <th class="px-4 py-3">SKU</th>
                        <th class="px-4 py-3">Product</th>
                        <th class="px-4 py-3">Category</th>
                        <th class="px-4 py-3 text-right">Reorder level</th>
                        <th class="px-4 py-3 text-right">Stock</th>
                        <th class="px-4 py-3">Status</th>
                    </x-slot:head>
                    <x-slot:body>
                        @foreach ($products as $product)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-mono text-xs text-ink">{{ $product->sku }}</td>
                                <td class="px-4 py-3 font-medium text-ink">{{ $product->name }}</td>
                                <td class="px-4 py-3">{{ $product->category?->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums">
                                    {{ number_format((float) $product->reorder_level, 2) }} {{ $product->unit?->short_name }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums text-red-700 font-medium">
                                    {{ number_format((float) ($product->accessible_stock ?? 0), 2) }}
                                </td>
                                <td class="px-4 py-3">
                                    <x-badge variant="danger" dot>Out of stock</x-badge>
                                </td>
                            </tr>
                        @endforeach
                    </x-slot:body>
                </x-table>
                <div class="px-4 py-3 border-t border-border">
                    <x-pagination :paginator="$products" />
                </div>
            @endif
        </x-card>
    </div>
@endsection
