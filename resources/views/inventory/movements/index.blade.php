@extends('layouts.app')

@section('title', 'Stock Movements')

@section('breadcrumbs')
    <a href="{{ route('stocks.index') }}" class="hover:text-ink">Inventory</a>
    <span>/</span>
    <span class="text-ink font-medium">Stock movements</span>
@endsection

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="text-xl font-semibold text-ink">Stock movements ledger</h1>
            <p class="text-sm text-ink-muted">Immutable append-only audit trail of every stock inflow and outflow.</p>
        </div>

        <x-card padding="compact">
            <form method="GET" action="{{ route('stock-movements.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Product or SKU..."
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
                <select name="movement_type" class="h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink">
                    <option value="">All movement types</option>
                    @foreach ($movementTypes as $type)
                        <option value="{{ $type->value }}" @selected($movementType === $type->value)>
                            {{ ucwords(str_replace('_', ' ', $type->value)) }}
                        </option>
                    @endforeach
                </select>
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink">
                <input type="date" name="date_to" value="{{ $dateTo }}" class="h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink">
                <div class="flex items-center gap-2">
                    <x-button type="submit" size="sm" class="flex-1">Filter</x-button>
                    <x-button variant="secondary" size="sm" :href="route('stock-movements.index')">Reset</x-button>
                </div>
            </form>
        </x-card>

        <x-card padding="none">
            @if ($movements->isEmpty())
                <x-empty-state icon="history" title="No stock movements recorded yet" />
            @else
                <x-table>
                    <x-slot:head>
                        <th class="px-4 py-3">Date &amp; time</th>
                        <th class="px-4 py-3">Product</th>
                        <th class="px-4 py-3">Warehouse</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3 text-right">Quantity</th>
                        <th class="px-4 py-3 text-right">Unit cost</th>
                        <th class="px-4 py-3">Notes</th>
                        <th class="px-4 py-3">User</th>
                    </x-slot:head>
                    <x-slot:body>
                        @foreach ($movements as $movement)
                            @php
                                $qty = (float) $movement->quantity;
                                $isInbound = $qty > 0;
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 text-xs font-mono text-ink-muted whitespace-nowrap">
                                    {{ $movement->created_at?->format('d M Y H:i') }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-ink">{{ $movement->product?->name }}</div>
                                    <div class="text-xs text-ink-muted font-mono">{{ $movement->product?->sku }}</div>
                                </td>
                                <td class="px-4 py-3">{{ $movement->warehouse?->name }}</td>
                                <td class="px-4 py-3">
                                    <x-badge :variant="$isInbound ? 'success' : 'warning'">
                                        {{ ucwords(str_replace('_', ' ', $movement->movement_type->value)) }}
                                    </x-badge>
                                </td>
                                <td @class([
                                    'px-4 py-3 text-right font-mono tabular-nums font-medium',
                                    'text-emerald-700' => $isInbound,
                                    'text-red-700' => !$isInbound,
                                ])>
                                    {{ $isInbound ? '+' : '' }}{{ number_format($qty, 2) }} {{ $movement->product?->unit?->short_name }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums">
                                    ₹{{ number_format((float) $movement->unit_cost, 2) }}
                                </td>
                                <td class="px-4 py-3 text-xs text-ink-muted max-w-xs truncate">{{ $movement->notes ?? '—' }}</td>
                                <td class="px-4 py-3 text-xs">{{ $movement->creator?->name ?? 'System' }}</td>
                            </tr>
                        @endforeach
                    </x-slot:body>
                </x-table>
                <div class="px-4 py-3 border-t border-border">
                    <x-pagination :paginator="$movements" />
                </div>
            @endif
        </x-card>
    </div>
@endsection
