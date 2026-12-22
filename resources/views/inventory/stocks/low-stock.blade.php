@extends('layouts.app')

@section('title', 'Low Stock Alerts')

@section('breadcrumbs')
    <a href="{{ route('stocks.index') }}" class="hover:text-ink">Inventory</a>
    <span>/</span>
    <span class="text-ink font-medium">Low stock</span>
@endsection

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-ink">Low stock alerts</h1>
                <p class="text-sm text-ink-muted">Products at or below their configured reorder level.</p>
            </div>
            <div class="flex items-center gap-2">
                <x-button variant="secondary" size="sm" :href="route('stocks.index')">Back to stock</x-button>
                @can('stocks.adjust')
                    <x-button size="sm" :href="route('stock-adjustments.create')">Adjust stock</x-button>
                @endcan
            </div>
        </div>

        <x-card padding="compact">
            <form method="GET" action="{{ route('stocks.low-stock') }}" class="flex flex-wrap items-center gap-3">
                <select name="warehouse_id" class="h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink">
                    <option value="">All accessible warehouses</option>
                    @foreach ($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected($selectedWarehouseId === $warehouse->id)>
                            {{ $warehouse->name }} ({{ $warehouse->branch?->code }})
                        </option>
                    @endforeach
                </select>
                <x-button type="submit" size="sm">Filter</x-button>
                <x-button variant="secondary" size="sm" :href="route('stocks.low-stock')">Reset</x-button>
            </form>
        </x-card>

        <x-card padding="none">
            @if ($stocks->isEmpty())
                <x-empty-state
                    icon="check-circle-2"
                    title="No low-stock items"
                    description="All stocked products are above their reorder levels."
                />
            @else
                <x-table>
                    <x-slot:head>
                        <th class="px-4 py-3">Product</th>
                        <th class="px-4 py-3">Warehouse</th>
                        <th class="px-4 py-3 text-right">Current qty</th>
                        <th class="px-4 py-3 text-right">Reorder level</th>
                        <th class="px-4 py-3 text-right">Shortfall</th>
                    </x-slot:head>
                    <x-slot:body>
                        @foreach ($stocks as $stock)
                            @php
                                $qty = (float) $stock->quantity;
                                $reorder = (float) $stock->product->reorder_level;
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-ink">{{ $stock->product->name }}</div>
                                    <div class="text-xs text-ink-muted font-mono">{{ $stock->product->sku }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-ink">{{ $stock->warehouse->name }}</div>
                                    <div class="text-xs text-ink-muted">{{ $stock->warehouse->branch?->name }}</div>
                                </td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums text-amber-700 font-medium">
                                    {{ number_format($qty, 2) }} {{ $stock->product->unit?->short_name }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums">
                                    {{ number_format($reorder, 2) }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums text-red-700">
                                    {{ number_format(max(0, $reorder - $qty), 2) }}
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
