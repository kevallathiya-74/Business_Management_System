@extends('layouts.app')

@section('title', 'Purchase Returns')

@section('breadcrumbs')
    <span class="text-ink font-medium">Purchase Returns</span>
@endsection

@section('header')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">Purchase Returns</h1>
            <p class="mt-1 text-sm text-ink-muted">Return goods to suppliers and deduct warehouse stock atomically.</p>
        </div>
        @can('purchases.return')
            <x-button :href="route('purchase-returns.create')">
                <x-lucide-plus class="w-4 h-4" stroke-width="1.75" />
                <span>New purchase return</span>
            </x-button>
        @endcan
    </div>
@endsection

@section('content')
    <x-card padding="none">
        <div class="p-4 border-b border-border">
            <form method="GET" action="{{ route('purchase-returns.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <x-input name="search" :value="$search" placeholder="Return #, reason, or supplier..." />

                <x-select name="branch_id" placeholder="All branches">
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((string) $branchId === (string) $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </x-select>

                <x-select name="supplier_id" placeholder="All suppliers">
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected((string) $supplierId === (string) $supplier->id)>{{ $supplier->name }}</option>
                    @endforeach
                </x-select>

                <x-select name="status" placeholder="All statuses">
                    @foreach ($statuses as $st)
                        <option value="{{ $st->value }}" @selected($status === $st->value)>{{ ucfirst($st->value) }}</option>
                    @endforeach
                </x-select>

                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="secondary">Filter</x-button>
                    @if ($search !== '' || $branchId !== null || $supplierId !== null || $status !== '')
                        <x-button :href="route('purchase-returns.index')" variant="ghost">Reset</x-button>
                    @endif
                </div>
            </form>
        </div>

        @if ($returns->isEmpty())
            <x-empty-state
                icon="rotate-ccw"
                title="No purchase returns found"
                description="Create a purchase return when returning damaged or excess stock to a supplier."
            >
                @can('purchases.return')
                    <x-slot:action>
                        <x-button :href="route('purchase-returns.create')" size="sm">New purchase return</x-button>
                    </x-slot:action>
                @endcan
            </x-empty-state>
        @else
            <x-table>
                <x-slot:head>
                    <th class="px-5 py-3">Return #</th>
                    <th class="px-5 py-3">Date</th>
                    <th class="px-5 py-3">Supplier</th>
                    <th class="px-5 py-3">Branch / Warehouse</th>
                    <th class="px-5 py-3 text-right">Total</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </x-slot:head>

                @foreach ($returns as $ret)
                    @php
                        $badgeVariant = $ret->status->value === 'confirmed' ? 'success' : ($ret->status->value === 'cancelled' ? 'danger' : 'warning');
                    @endphp
                    <tr class="hover:bg-slate-50/60 transition-colors">
                        <td class="px-5 py-3.5 font-mono text-xs font-medium text-ink">
                            <a href="{{ route('purchase-returns.show', $ret) }}" class="hover:text-accent-strong">{{ $ret->return_number }}</a>
                        </td>
                        <td class="px-5 py-3.5 text-ink-secondary tabular-nums">{{ $ret->return_date->format('d M Y') }}</td>
                        <td class="px-5 py-3.5 font-medium text-ink">{{ $ret->supplier?->name }}</td>
                        <td class="px-5 py-3.5 text-xs text-ink-secondary">
                            <div>{{ $ret->branch?->name }}</div>
                            <div class="text-ink-muted">{{ $ret->warehouse?->name }}</div>
                        </td>
                        <td class="px-5 py-3.5 text-right tabular-nums font-medium text-ink">₹{{ number_format((float) $ret->total_amount, 2) }}</td>
                        <td class="px-5 py-3.5"><x-badge :variant="$badgeVariant" dot>{{ ucfirst($ret->status->value) }}</x-badge></td>
                        <td class="px-5 py-3.5 text-right">
                            <x-button :href="route('purchase-returns.show', $ret)" variant="ghost" size="sm">View</x-button>
                        </td>
                    </tr>
                @endforeach
            </x-table>

            <x-pagination :paginator="$returns" />
        @endif
    </x-card>
@endsection
