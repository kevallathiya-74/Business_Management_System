@extends('layouts.app')

@section('title', 'Stock on Hand')

@section('breadcrumbs')
    <span>Inventory</span>
    <span>/</span>
    <span class="text-ink font-medium">Stock on hand</span>
@endsection

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-ink">Stock on hand</h1>
                <p class="text-sm text-ink-muted">Live warehouse inventory levels, reserved quantities, and weighted average cost.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-button variant="secondary" size="sm" :href="route('stocks.low-stock')">
                    <x-lucide-alert-triangle class="w-4 h-4 text-amber-600" />
                    Low stock
                </x-button>
                <x-button variant="secondary" size="sm" :href="route('stocks.out-of-stock')">
                    <x-lucide-package-x class="w-4 h-4 text-red-600" />
                    Out of stock
                </x-button>
                <x-button variant="secondary" size="sm" :href="route('stocks.valuation')">
                    <x-lucide-indian-rupee class="w-4 h-4 text-emerald-700" />
                    Valuation
                </x-button>
                @can('stocks.adjust')
                    <x-button size="sm" :href="route('stock-adjustments.create')">
                        <x-lucide-sliders-horizontal class="w-4 h-4" />
                        New adjustment
                    </x-button>
                @endcan
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-stat-card label="Tracked SKUs" :value="number_format((int) ($summary->tracked_skus ?? 0))" />
            <x-stat-card label="Total units on hand" :value="number_format((float) ($summary->total_quantity ?? 0), 2)" />
            <x-stat-card label="Inventory valuation" :value="'₹' . number_format((float) ($summary->total_valuation ?? 0), 2)" />
            <x-stat-card
                label="Attention required"
                :value="number_format((int) ($summary->low_stock_rows ?? 0) + (int) ($summary->out_of_stock_rows ?? 0))"
                :change="((int) ($summary->low_stock_rows ?? 0)) . ' low · ' . ((int) ($summary->out_of_stock_rows ?? 0)) . ' out of stock'"
                :changeType="((int) ($summary->out_of_stock_rows ?? 0)) > 0 ? 'negative' : 'neutral'"
            />
        </div>

        <x-card padding="compact">
            <form method="GET" action="{{ route('stocks.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search SKU, barcode, or product..."
                    class="h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink placeholder:text-ink-muted focus:outline-none focus:ring-2 focus:ring-accent/30"
                >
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
                <select name="status" class="h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink">
                    <option value="">All stock statuses</option>
                    <option value="in_stock" @selected($stockStatus === 'in_stock')>In stock</option>
                    <option value="low_stock" @selected($stockStatus === 'low_stock')>Low stock</option>
                    <option value="out_of_stock" @selected($stockStatus === 'out_of_stock')>Out of stock</option>
                </select>
                <div class="flex items-center gap-2">
                    <x-button type="submit" size="sm" class="flex-1">Filter</x-button>
                    <x-button variant="secondary" size="sm" :href="route('stocks.index')">Reset</x-button>
                </div>
            </form>
        </x-card>

        <x-card padding="none">
            @if ($stocks->isEmpty())
                <x-empty-state
                    icon="boxes"
                    title="No stock records found"
                    description="Stock rows are created automatically when purchases, adjustments, or transfers are confirmed."
                />
            @else
                <x-table>
                    <x-slot:head>
                        <th class="px-4 py-3">Product</th>
                        <th class="px-4 py-3">Warehouse</th>
                        <th class="px-4 py-3 text-right">On hand</th>
                        <th class="px-4 py-3 text-right">Reorder level</th>
                        <th class="px-4 py-3 text-right">Avg cost</th>
                        <th class="px-4 py-3 text-right">Stock value</th>
                        <th class="px-4 py-3">Status</th>
                    </x-slot:head>
                    <x-slot:body>
                        @foreach ($stocks as $stock)
                            @php
                                $qty = (float) $stock->quantity;
                                $reorder = (float) ($stock->product?->reorder_level ?? 0);
                                $value = $qty * (float) $stock->avg_cost;
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-ink">{{ $stock->product?->name }}</div>
                                    <div class="text-xs text-ink-muted font-mono">{{ $stock->product?->sku }} · {{ $stock->product?->category?->name ?? 'Uncategorized' }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-ink">{{ $stock->warehouse?->name }}</div>
                                    <div class="text-xs text-ink-muted">{{ $stock->warehouse?->branch?->name }}</div>
                                </td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums text-ink">
                                    {{ number_format($qty, 2) }} {{ $stock->product?->unit?->short_name }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums text-ink-muted">
                                    {{ number_format($reorder, 2) }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums">
                                    ₹{{ number_format((float) $stock->avg_cost, 2) }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums font-medium text-ink">
                                    ₹{{ number_format($value, 2) }}
                                </td>
                                <td class="px-4 py-3">
                                    @if ($qty <= 0)
                                        <x-badge variant="danger" dot>Out of stock</x-badge>
                                    @elseif ($reorder > 0 && $qty <= $reorder)
                                        <x-badge variant="warning" dot>Low stock</x-badge>
                                    @else
                                        <x-badge variant="success" dot>In stock</x-badge>
                                    @endif
                                </td>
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
