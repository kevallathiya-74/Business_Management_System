@extends('layouts.app')

@section('title', $stockAdjustment->adjustment_number)

@section('breadcrumbs')
    <a href="{{ route('stocks.index') }}" class="hover:text-ink">Inventory</a>
    <span>/</span>
    <a href="{{ route('stock-adjustments.index') }}" class="hover:text-ink">Stock adjustments</a>
    <span>/</span>
    <span class="text-ink font-medium">{{ $stockAdjustment->adjustment_number }}</span>
@endsection

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3">
                <h1 class="text-xl font-semibold text-ink font-mono">{{ $stockAdjustment->adjustment_number }}</h1>
                @php
                    $variant = match ($stockAdjustment->status->value) {
                        'confirmed' => 'success',
                        'cancelled' => 'danger',
                        default => 'warning',
                    };
                @endphp
                <x-badge :variant="$variant" dot>{{ ucfirst($stockAdjustment->status->value) }}</x-badge>
            </div>
            <div class="flex items-center gap-2">
                <x-button variant="secondary" size="sm" :href="route('stock-adjustments.index')">Back</x-button>
                @if ($stockAdjustment->status->value === 'draft' && auth()->user()->can('stocks.adjust'))
                    <form method="POST" action="{{ route('stock-adjustments.confirm', $stockAdjustment) }}">
                        @csrf
                        <x-button type="submit" size="sm">
                            <x-lucide-check class="w-4 h-4" />
                            Confirm &amp; apply stock
                        </x-button>
                    </form>
                @endif
            </div>
        </div>

        <x-card title="Adjustment summary">
            <dl class="grid grid-cols-1 sm:grid-cols-4 gap-4 text-sm">
                <div>
                    <dt class="text-xs text-ink-muted">Branch</dt>
                    <dd class="mt-0.5 font-medium text-ink">{{ $stockAdjustment->branch?->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-ink-muted">Warehouse</dt>
                    <dd class="mt-0.5 font-medium text-ink">{{ $stockAdjustment->warehouse?->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-ink-muted">Date</dt>
                    <dd class="mt-0.5 font-mono text-ink">{{ $stockAdjustment->adjustment_date?->format('d M Y') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-ink-muted">Created by</dt>
                    <dd class="mt-0.5 text-ink">{{ $stockAdjustment->creator?->name ?? 'System' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs text-ink-muted">Reason</dt>
                    <dd class="mt-0.5 text-ink">{{ $stockAdjustment->reason }}</dd>
                </div>
                @if ($stockAdjustment->notes)
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-ink-muted">Notes</dt>
                        <dd class="mt-0.5 text-ink">{{ $stockAdjustment->notes }}</dd>
                    </div>
                @endif
            </dl>
        </x-card>

        <x-card title="Adjusted items" padding="none">
            <x-table>
                <x-slot:head>
                    <th class="px-4 py-3">Product</th>
                    <th class="px-4 py-3 text-right">Qty before</th>
                    <th class="px-4 py-3 text-right">Qty change</th>
                    <th class="px-4 py-3 text-right">Qty after</th>
                    <th class="px-4 py-3 text-right">Unit cost</th>
                    <th class="px-4 py-3">Notes</th>
                </x-slot:head>
                <x-slot:body>
                    @foreach ($stockAdjustment->items as $item)
                        @php $change = (float) $item->quantity_change; @endphp
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-medium text-ink">{{ $item->product?->name }}</div>
                                <div class="text-xs text-ink-muted font-mono">{{ $item->product?->sku }}</div>
                            </td>
                            <td class="px-4 py-3 text-right font-mono tabular-nums">{{ number_format((float) $item->quantity_before, 2) }}</td>
                            <td @class([
                                'px-4 py-3 text-right font-mono tabular-nums font-medium',
                                'text-emerald-700' => $change > 0,
                                'text-red-700' => $change < 0,
                            ])>
                                {{ $change > 0 ? '+' : '' }}{{ number_format($change, 2) }} {{ $item->product?->unit?->short_name }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono tabular-nums font-medium text-ink">{{ number_format((float) $item->quantity_after, 2) }}</td>
                            <td class="px-4 py-3 text-right font-mono tabular-nums">₹{{ number_format((float) $item->unit_cost, 2) }}</td>
                            <td class="px-4 py-3 text-xs text-ink-muted">{{ $item->notes ?? '—' }}</td>
                        </tr>
                    @endforeach
                </x-slot:body>
            </x-table>
        </x-card>
    </div>
@endsection
