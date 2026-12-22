@extends('layouts.app')

@section('title', $warehouse->name)

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}" class="text-ink-muted hover:text-ink">Dashboard</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <a href="{{ route('warehouses.index') }}" class="text-ink-muted hover:text-ink">Warehouses</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">{{ $warehouse->name }}</span>
@endsection

@section('content')
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-xl font-semibold text-ink">{{ $warehouse->name }}</h1>
                    @if ($warehouse->is_default)
                        <x-badge variant="info">Default</x-badge>
                    @endif
                    <x-badge :variant="$warehouse->is_active ? 'success' : 'neutral'" :dot="true">
                        {{ $warehouse->is_active ? 'Active' : 'Inactive' }}
                    </x-badge>
                </div>
                <p class="mt-0.5 text-xs font-mono text-ink-muted">{{ $warehouse->code }} · Branch: {{ $warehouse->branch?->name }}</p>
            </div>
            @can('update', $warehouse)
                <x-button href="{{ route('warehouses.edit', $warehouse) }}" variant="secondary">Edit Warehouse</x-button>
            @endcan
        </div>

        <x-card title="Warehouse Stock Summary" padding="none">
            @if ($warehouse->stocks->isEmpty())
                <x-empty-state icon="boxes" title="No stock recorded" description="Stock balances will appear here once purchases or adjustments are posted." />
            @else
                <x-table>
                    <x-slot:head>
                        <th class="px-4 py-2.5">Product</th>
                        <th class="px-4 py-2.5 text-right">Quantity</th>
                        <th class="px-4 py-2.5 text-right">Avg Cost</th>
                    </x-slot:head>
                    @foreach ($warehouse->stocks as $stock)
                        <tr>
                            <td class="px-4 py-2.5">
                                <div class="text-xs font-medium text-ink">{{ $stock->product?->name }}</div>
                                <div class="text-[11px] font-mono text-ink-muted">{{ $stock->product?->sku }}</div>
                            </td>
                            <td class="px-4 py-2.5 text-right font-mono text-xs tabular-nums">
                                {{ number_format((float) $stock->quantity, 2) }} {{ $stock->product?->unit?->short_name }}
                            </td>
                            <td class="px-4 py-2.5 text-right font-mono text-xs tabular-nums">
                                ₹{{ number_format((float) $stock->avg_cost, 2) }}
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </x-card>
    </div>
@endsection
