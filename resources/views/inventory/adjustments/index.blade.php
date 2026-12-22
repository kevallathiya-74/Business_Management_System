@extends('layouts.app')

@section('title', 'Stock Adjustments')

@section('breadcrumbs')
    <a href="{{ route('stocks.index') }}" class="hover:text-ink">Inventory</a>
    <span>/</span>
    <span class="text-ink font-medium">Stock adjustments</span>
@endsection

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-ink">Stock adjustments</h1>
                <p class="text-sm text-ink-muted">Record physical count corrections, damaged goods, or opening stock.</p>
            </div>
            @can('stocks.adjust')
                <x-button size="sm" :href="route('stock-adjustments.create')">
                    <x-lucide-plus class="w-4 h-4" />
                    New adjustment
                </x-button>
            @endcan
        </div>

        <x-card padding="compact">
            <form method="GET" action="{{ route('stock-adjustments.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Adjustment # or reason..."
                    class="h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink"
                >
                <select name="warehouse_id" class="h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink">
                    <option value="">All warehouses</option>
                    @foreach ($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected($selectedWarehouseId === $warehouse->id)>
                            {{ $warehouse->name }}
                        </option>
                    @endforeach
                </select>
                <select name="status" class="h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $st)
                        <option value="{{ $st->value }}" @selected($status === $st->value)>{{ ucfirst($st->value) }}</option>
                    @endforeach
                </select>
                <div class="flex items-center gap-2">
                    <x-button type="submit" size="sm" class="flex-1">Filter</x-button>
                    <x-button variant="secondary" size="sm" :href="route('stock-adjustments.index')">Reset</x-button>
                </div>
            </form>
        </x-card>

        <x-card padding="none">
            @if ($adjustments->isEmpty())
                <x-empty-state icon="sliders-horizontal" title="No stock adjustments yet" />
            @else
                <x-table>
                    <x-slot:head>
                        <th class="px-4 py-3">Adjustment #</th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Warehouse</th>
                        <th class="px-4 py-3">Reason</th>
                        <th class="px-4 py-3 text-right">Items</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </x-slot:head>
                    <x-slot:body>
                        @foreach ($adjustments as $adjustment)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-mono font-medium text-ink">{{ $adjustment->adjustment_number }}</td>
                                <td class="px-4 py-3 text-xs font-mono text-ink-muted">{{ $adjustment->adjustment_date?->format('d M Y') }}</td>
                                <td class="px-4 py-3">{{ $adjustment->warehouse?->name }}</td>
                                <td class="px-4 py-3">{{ $adjustment->reason }}</td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums">{{ $adjustment->items_count }}</td>
                                <td class="px-4 py-3">
                                    @php
                                        $variant = match ($adjustment->status->value) {
                                            'confirmed' => 'success',
                                            'cancelled' => 'danger',
                                            default => 'warning',
                                        };
                                    @endphp
                                    <x-badge :variant="$variant" dot>{{ ucfirst($adjustment->status->value) }}</x-badge>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <x-button variant="secondary" size="sm" :href="route('stock-adjustments.show', $adjustment)">View</x-button>
                                </td>
                            </tr>
                        @endforeach
                    </x-slot:body>
                </x-table>
                <div class="px-4 py-3 border-t border-border">
                    <x-pagination :paginator="$adjustments" />
                </div>
            @endif
        </x-card>
    </div>
@endsection
