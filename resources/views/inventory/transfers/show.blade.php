@extends('layouts.app')

@section('title', $stockTransfer->transfer_number)

@section('breadcrumbs')
    <a href="{{ route('stocks.index') }}" class="hover:text-ink">Inventory</a>
    <span>/</span>
    <a href="{{ route('stock-transfers.index') }}" class="hover:text-ink">Stock transfers</a>
    <span>/</span>
    <span class="text-ink font-medium">{{ $stockTransfer->transfer_number }}</span>
@endsection

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3">
                <h1 class="text-xl font-semibold text-ink font-mono">{{ $stockTransfer->transfer_number }}</h1>
                @php
                    $variant = match ($stockTransfer->status->value) {
                        'received' => 'success',
                        'in_transit' => 'info',
                        'cancelled' => 'danger',
                        default => 'warning',
                    };
                @endphp
                <x-badge :variant="$variant" dot>{{ ucwords(str_replace('_', ' ', $stockTransfer->status->value)) }}</x-badge>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-button variant="secondary" size="sm" :href="route('stock-transfers.index')">Back</x-button>

                @if (auth()->user()->can('stocks.transfer'))
                    @if ($stockTransfer->status->value === 'draft' && $hasFromAccess)
                        <form method="POST" action="{{ route('stock-transfers.dispatch', $stockTransfer) }}">
                            @csrf
                            <x-button type="submit" size="sm">
                                <x-lucide-send class="w-4 h-4" />
                                Dispatch stock
                            </x-button>
                        </form>
                    @endif

                    @if ($stockTransfer->status->value === 'in_transit' && $hasToAccess)
                        <form method="POST" action="{{ route('stock-transfers.receive', $stockTransfer) }}">
                            @csrf
                            <x-button type="submit" size="sm">
                                <x-lucide-package-check class="w-4 h-4" />
                                Receive stock
                            </x-button>
                        </form>
                    @endif

                    @if (in_array($stockTransfer->status->value, ['draft', 'in_transit'], true) && $hasFromAccess)
                        <form method="POST" action="{{ route('stock-transfers.cancel', $stockTransfer) }}">
                            @csrf
                            <x-button type="submit" variant="danger" size="sm">
                                Cancel transfer
                            </x-button>
                        </form>
                    @endif
                @endif
            </div>
        </div>

        <x-card title="Transfer details">
            <dl class="grid grid-cols-1 sm:grid-cols-4 gap-4 text-sm">
                <div>
                    <dt class="text-xs text-ink-muted">From warehouse</dt>
                    <dd class="mt-0.5 font-medium text-ink">{{ $stockTransfer->fromWarehouse?->name }}</dd>
                    <dd class="text-xs text-ink-muted">{{ $stockTransfer->fromWarehouse?->branch?->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-ink-muted">To warehouse</dt>
                    <dd class="mt-0.5 font-medium text-ink">{{ $stockTransfer->toWarehouse?->name }}</dd>
                    <dd class="text-xs text-ink-muted">{{ $stockTransfer->toWarehouse?->branch?->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-ink-muted">Transfer date</dt>
                    <dd class="mt-0.5 font-mono text-ink">{{ $stockTransfer->transfer_date?->format('d M Y') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-ink-muted">Created by</dt>
                    <dd class="mt-0.5 text-ink">{{ $stockTransfer->creator?->name ?? 'System' }}</dd>
                </div>
                @if ($stockTransfer->notes)
                    <div class="sm:col-span-4">
                        <dt class="text-xs text-ink-muted">Notes</dt>
                        <dd class="mt-0.5 text-ink">{{ $stockTransfer->notes }}</dd>
                    </div>
                @endif
            </dl>
        </x-card>

        <x-card title="Transfer items" padding="none">
            <x-table>
                <x-slot:head>
                    <th class="px-4 py-3">Product</th>
                    <th class="px-4 py-3 text-right">Quantity</th>
                    <th class="px-4 py-3 text-right">Unit cost</th>
                    <th class="px-4 py-3 text-right">Line value</th>
                    <th class="px-4 py-3">Notes</th>
                </x-slot:head>
                <x-slot:body>
                    @foreach ($stockTransfer->items as $item)
                        @php $lineVal = (float) $item->quantity * (float) $item->unit_cost; @endphp
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-medium text-ink">{{ $item->product?->name }}</div>
                                <div class="text-xs text-ink-muted font-mono">{{ $item->product?->sku }}</div>
                            </td>
                            <td class="px-4 py-3 text-right font-mono tabular-nums font-medium text-ink">
                                {{ number_format((float) $item->quantity, 2) }} {{ $item->product?->unit?->short_name }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono tabular-nums">₹{{ number_format((float) $item->unit_cost, 2) }}</td>
                            <td class="px-4 py-3 text-right font-mono tabular-nums font-medium text-ink">₹{{ number_format($lineVal, 2) }}</td>
                            <td class="px-4 py-3 text-xs text-ink-muted">{{ $item->notes ?? '—' }}</td>
                        </tr>
                    @endforeach
                </x-slot:body>
            </x-table>
        </x-card>
    </div>
@endsection
