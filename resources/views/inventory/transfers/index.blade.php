@extends('layouts.app')

@section('title', 'Stock Transfers')

@section('breadcrumbs')
    <a href="{{ route('stocks.index') }}" class="hover:text-ink">Inventory</a>
    <span>/</span>
    <span class="text-ink font-medium">Stock transfers</span>
@endsection

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-ink">Stock transfers</h1>
                <p class="text-sm text-ink-muted">Inter-warehouse and inter-branch stock movement workflow (Draft → In Transit → Received).</p>
            </div>
            @can('stocks.transfer')
                <x-button size="sm" :href="route('stock-transfers.create')">
                    <x-lucide-plus class="w-4 h-4" />
                    New transfer
                </x-button>
            @endcan
        </div>

        <x-card padding="compact">
            <form method="GET" action="{{ route('stock-transfers.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Transfer #..."
                    class="h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink"
                >
                <select name="status" class="h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $st)
                        <option value="{{ $st->value }}" @selected($status === $st->value)>{{ ucwords(str_replace('_', ' ', $st->value)) }}</option>
                    @endforeach
                </select>
                <div class="flex items-center gap-2">
                    <x-button type="submit" size="sm" class="flex-1">Filter</x-button>
                    <x-button variant="secondary" size="sm" :href="route('stock-transfers.index')">Reset</x-button>
                </div>
            </form>
        </x-card>

        <x-card padding="none">
            @if ($transfers->isEmpty())
                <x-empty-state icon="arrow-left-right" title="No stock transfers yet" />
            @else
                <x-table>
                    <x-slot:head>
                        <th class="px-4 py-3">Transfer #</th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">From warehouse</th>
                        <th class="px-4 py-3">To warehouse</th>
                        <th class="px-4 py-3 text-right">Items</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </x-slot:head>
                    <x-slot:body>
                        @foreach ($transfers as $transfer)
                            @php
                                $variant = match ($transfer->status->value) {
                                    'received' => 'success',
                                    'in_transit' => 'info',
                                    'cancelled' => 'danger',
                                    default => 'warning',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-mono font-medium text-ink">{{ $transfer->transfer_number }}</td>
                                <td class="px-4 py-3 text-xs font-mono text-ink-muted">{{ $transfer->transfer_date?->format('d M Y') }}</td>
                                <td class="px-4 py-3">
                                    <div class="text-ink">{{ $transfer->fromWarehouse?->name }}</div>
                                    <div class="text-xs text-ink-muted">{{ $transfer->fromWarehouse?->branch?->name }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-ink">{{ $transfer->toWarehouse?->name }}</div>
                                    <div class="text-xs text-ink-muted">{{ $transfer->toWarehouse?->branch?->name }}</div>
                                </td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums">{{ $transfer->items_count }}</td>
                                <td class="px-4 py-3">
                                    <x-badge :variant="$variant" dot>{{ ucwords(str_replace('_', ' ', $transfer->status->value)) }}</x-badge>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <x-button variant="secondary" size="sm" :href="route('stock-transfers.show', $transfer)">View</x-button>
                                </td>
                            </tr>
                        @endforeach
                    </x-slot:body>
                </x-table>
                <div class="px-4 py-3 border-t border-border">
                    <x-pagination :paginator="$transfers" />
                </div>
            @endif
        </x-card>
    </div>
@endsection
