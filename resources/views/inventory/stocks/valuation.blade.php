@extends('layouts.app')

@section('title', 'Inventory Valuation')

@section('breadcrumbs')
    <a href="{{ route('stocks.index') }}" class="hover:text-ink">Inventory</a>
    <span>/</span>
    <span class="text-ink font-medium">Valuation</span>
@endsection

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-ink">Inventory valuation</h1>
                <p class="text-sm text-ink-muted">Weighted average cost valuation across accessible warehouses.</p>
            </div>
            <x-button variant="secondary" size="sm" :href="route('stocks.index')">Back to stock</x-button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-stat-card label="Total units in stock" :value="number_format((float) $grandTotalQty, 2)" />
            <x-stat-card label="Total inventory valuation" :value="'₹' . number_format((float) $grandTotalValue, 2)" />
        </div>

        <x-card padding="compact">
            <form method="GET" action="{{ route('stocks.valuation') }}" class="flex flex-wrap items-center gap-3">
                <select name="warehouse_id" class="h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink">
                    <option value="">All accessible warehouses</option>
                    @foreach ($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected($selectedWarehouseId === $warehouse->id)>
                            {{ $warehouse->name }} ({{ $warehouse->branch?->code }})
                        </option>
                    @endforeach
                </select>
                <select name="category_id" class="h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $categoryId === (string) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
                <x-button type="submit" size="sm">Filter</x-button>
                <x-button variant="secondary" size="sm" :href="route('stocks.valuation')">Reset</x-button>
            </form>
        </x-card>

        @if ($warehouseSummary->isNotEmpty())
            <x-card title="Warehouse valuation summary" padding="none">
                <x-table>
                    <x-slot:head>
                        <th class="px-4 py-3">Warehouse</th>
                        <th class="px-4 py-3">Branch</th>
                        <th class="px-4 py-3 text-right">SKUs</th>
                        <th class="px-4 py-3 text-right">Total qty</th>
                        <th class="px-4 py-3 text-right">Valuation</th>
                    </x-slot:head>
                    <x-slot:body>
                        @foreach ($warehouseSummary as $row)
                            <tr>
                                <td class="px-4 py-3 font-medium text-ink">{{ $row->warehouse_name }} <span class="text-xs text-ink-muted font-mono">({{ $row->warehouse_code }})</span></td>
                                <td class="px-4 py-3">{{ $row->branch_name }}</td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums">{{ number_format((int) $row->sku_count) }}</td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums">{{ number_format((float) $row->total_qty, 2) }}</td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums font-medium text-ink">₹{{ number_format((float) $row->total_value, 2) }}</td>
                            </tr>
                        @endforeach
                    </x-slot:body>
                </x-table>
            </x-card>
        @endif

        <x-card title="Product valuation breakdown" padding="none">
            @if ($stocks->isEmpty())
                <x-empty-state icon="indian-rupee" title="No positive stock to value" />
            @else
                <x-table>
                    <x-slot:head>
                        <th class="px-4 py-3">Product</th>
                        <th class="px-4 py-3">Warehouse</th>
                        <th class="px-4 py-3 text-right">Quantity</th>
                        <th class="px-4 py-3 text-right">Avg cost</th>
                        <th class="px-4 py-3 text-right">Total value</th>
                    </x-slot:head>
                    <x-slot:body>
                        @foreach ($stocks as $stock)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-ink">{{ $stock->product?->name }}</div>
                                    <div class="text-xs text-ink-muted font-mono">{{ $stock->product?->sku }}</div>
                                </td>
                                <td class="px-4 py-3">{{ $stock->warehouse?->name }}</td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums">
                                    {{ number_format((float) $stock->quantity, 2) }} {{ $stock->product?->unit?->short_name }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums">₹{{ number_format((float) $stock->avg_cost, 2) }}</td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums font-medium text-ink">₹{{ number_format((float) $stock->stock_value, 2) }}</td>
                            </tr>
                        @endforeach
                    </x-slot:body>
                </x-table>
                <div class="px-4 py-3 border-t border-border">
                    <x-pagination :paginator="$stocks" />
                </div>
            @endif
        </x-card>
    </div>
@endsection
