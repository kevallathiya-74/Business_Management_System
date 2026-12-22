@extends('layouts.app')

@section('title', 'Dashboard')

@section('breadcrumbs')
    <span class="text-ink font-medium">Dashboard</span>
@endsection

@section('content')
    <div class="space-y-6">
        {{-- Header & Filters --}}
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-ink">Operations Overview</h1>
                <p class="mt-0.5 text-xs text-ink-muted">Live sales, purchases, expenses, and warehouse stock metrics.</p>
            </div>

            <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-end gap-3">
                <div class="w-40">
                    <x-select
                        name="period"
                        label="Period"
                        :selected="$period"
                        :options="[
                            'today' => 'Today',
                            '7d' => 'Last 7 days',
                            '30d' => 'Last 30 days',
                            '90d' => 'Last 90 days',
                            'fy' => 'Current FY',
                            'all' => 'All time',
                        ]"
                    />
                </div>

                <div class="w-48">
                    <x-select
                        name="branch_id"
                        label="Branch"
                        placeholder="All accessible branches"
                        :selected="$selectedBranchId"
                        :options="$accessibleBranches->pluck('name', 'id')->all()"
                    />
                </div>

                <div class="w-52">
                    <x-select
                        name="warehouse_id"
                        label="Warehouse"
                        placeholder="All warehouses"
                        :selected="$selectedWarehouseId"
                        :options="$accessibleWarehouses->pluck('name', 'id')->all()"
                    />
                </div>

                <x-button type="submit" variant="primary" size="md">
                    <x-lucide-filter class="w-3.5 h-3.5" stroke-width="1.5" />
                    Apply
                </x-button>

                @if ($period !== '30d' || $selectedBranchId || $selectedWarehouseId)
                    <x-button href="{{ route('dashboard') }}" variant="secondary" size="md">
                        Reset
                    </x-button>
                @endif
            </form>
        </div>

        {{-- Primary KPIs --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <x-stat-card
                label="Confirmed Sales"
                :value="'₹' . number_format($salesTotal, 2)"
                :change="$salesCount . ' ' . \Illuminate\Support\Str::plural('invoice', $salesCount)"
                changeType="positive"
                :mono="true"
            />
            <x-stat-card
                label="Confirmed Purchases"
                :value="'₹' . number_format($purchaseTotal, 2)"
                :change="$purchaseCount . ' ' . \Illuminate\Support\Str::plural('invoice', $purchaseCount)"
                :mono="true"
            />
            <x-stat-card
                label="Recorded Expenses"
                :value="'₹' . number_format($expenseTotal, 2)"
                change="Selected period & branches"
                :mono="true"
            />
            <x-stat-card
                label="Current Stock Qty"
                :value="number_format($currentStockQty, 2)"
                :change="$lowStockCount . ' low stock · ' . $outOfStockCount . ' out of stock'"
                :changeType="($outOfStockCount > 0 || $lowStockCount > 0) ? 'negative' : 'neutral'"
                :mono="true"
            />
        </div>

        {{-- Master & Stock Health Summary --}}
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-4">
            <div class="bg-surface border border-border rounded-xl p-4">
                <p class="text-xs text-ink-muted">Active Customers</p>
                <p class="mt-1 text-lg font-semibold text-ink tabular-nums">{{ number_format($customerCount) }}</p>
            </div>
            <div class="bg-surface border border-border rounded-xl p-4">
                <p class="text-xs text-ink-muted">Active Suppliers</p>
                <p class="mt-1 text-lg font-semibold text-ink tabular-nums">{{ number_format($supplierCount) }}</p>
            </div>
            <div class="bg-surface border border-border rounded-xl p-4">
                <p class="text-xs text-ink-muted">Active Products</p>
                <p class="mt-1 text-lg font-semibold text-ink tabular-nums">{{ number_format($productCount) }}</p>
            </div>
            <div class="bg-surface border border-border rounded-xl p-4">
                <p class="text-xs text-ink-muted">Low-Stock SKUs</p>
                <p class="mt-1 text-lg font-semibold text-amber-700 tabular-nums">{{ number_format($lowStockCount) }}</p>
            </div>
            <div class="bg-surface border border-border rounded-xl p-4 col-span-2 sm:col-span-1">
                <p class="text-xs text-ink-muted">Out-of-Stock SKUs</p>
                <p class="mt-1 text-lg font-semibold text-red-700 tabular-nums">{{ number_format($outOfStockCount) }}</p>
            </div>
        </div>

        {{-- Trends & Stock Alerts --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <x-card title="Sales, Purchase & Expense Trends" subtitle="Grouped by period bucket" padding="none">
                @if ($trends->isEmpty())
                    <x-empty-state
                        icon="bar-chart-3"
                        title="No transactions in this period"
                        description="Confirmed sales, purchases, and recorded expenses will appear here once posted."
                    />
                @else
                    <x-table>
                        <x-slot:head>
                            <th class="px-4 py-2.5">Period</th>
                            <th class="px-4 py-2.5 text-right">Sales</th>
                            <th class="px-4 py-2.5 text-right">Purchases</th>
                            <th class="px-4 py-2.5 text-right">Expenses</th>
                        </x-slot:head>
                        @foreach ($trends as $row)
                            <tr>
                                <td class="px-4 py-2.5 font-mono text-xs text-ink">{{ $row['label'] }}</td>
                                <td class="px-4 py-2.5 text-right font-mono text-xs text-emerald-700 tabular-nums">₹{{ number_format($row['sales'], 2) }}</td>
                                <td class="px-4 py-2.5 text-right font-mono text-xs text-ink tabular-nums">₹{{ number_format($row['purchases'], 2) }}</td>
                                <td class="px-4 py-2.5 text-right font-mono text-xs text-ink-muted tabular-nums">₹{{ number_format($row['expenses'], 2) }}</td>
                            </tr>
                        @endforeach
                    </x-table>
                @endif
            </x-card>

            <x-card title="Low & Out-of-Stock Alerts" subtitle="Active inventory-tracked products at or below reorder level" padding="none">
                @if ($stockAlerts->isEmpty())
                    <x-empty-state
                        icon="package-check"
                        title="All stock levels healthy"
                        description="No active products are currently at or below their reorder level."
                    />
                @else
                    <x-table>
                        <x-slot:head>
                            <th class="px-4 py-2.5">Product</th>
                            <th class="px-4 py-2.5 text-right">On Hand</th>
                            <th class="px-4 py-2.5 text-right">Reorder</th>
                            <th class="px-4 py-2.5 text-right">Status</th>
                        </x-slot:head>
                        @foreach ($stockAlerts as $item)
                            @php
                                $qty = (float) $item->current_qty;
                                $isOut = $qty <= 0;
                            @endphp
                            <tr>
                                <td class="px-4 py-2.5">
                                    <div class="text-xs font-medium text-ink">{{ $item->name }}</div>
                                    <div class="text-[11px] font-mono text-ink-muted">{{ $item->sku }}</div>
                                </td>
                                <td class="px-4 py-2.5 text-right font-mono text-xs tabular-nums">
                                    {{ number_format($qty, 2) }} {{ $item->unit_short_name }}
                                </td>
                                <td class="px-4 py-2.5 text-right font-mono text-xs text-ink-muted tabular-nums">
                                    {{ number_format((float) $item->reorder_level, 2) }}
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    <x-badge :variant="$isOut ? 'danger' : 'warning'" :dot="true">
                                        {{ $isOut ? 'Out of stock' : 'Low stock' }}
                                    </x-badge>
                                </td>
                            </tr>
                        @endforeach
                    </x-table>
                @endif
            </x-card>
        </div>

        {{-- Branch & Warehouse Comparisons --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <x-card title="Branch Comparison" subtitle="Confirmed sales, purchases & recorded expenses" padding="none">
                <x-table>
                    <x-slot:head>
                        <th class="px-4 py-2.5">Branch</th>
                        <th class="px-4 py-2.5 text-right">Sales</th>
                        <th class="px-4 py-2.5 text-right">Purchases</th>
                        <th class="px-4 py-2.5 text-right">Expenses</th>
                    </x-slot:head>
                    @foreach ($branchComparison as $b)
                        <tr>
                            <td class="px-4 py-2.5">
                                <div class="text-xs font-medium text-ink">{{ $b['name'] }}</div>
                                <div class="text-[11px] font-mono text-ink-muted">{{ $b['code'] }}</div>
                            </td>
                            <td class="px-4 py-2.5 text-right font-mono text-xs text-emerald-700 tabular-nums">₹{{ number_format($b['sales'], 2) }}</td>
                            <td class="px-4 py-2.5 text-right font-mono text-xs text-ink tabular-nums">₹{{ number_format($b['purchases'], 2) }}</td>
                            <td class="px-4 py-2.5 text-right font-mono text-xs text-ink-muted tabular-nums">₹{{ number_format($b['expenses'], 2) }}</td>
                        </tr>
                    @endforeach
                </x-table>
            </x-card>

            <x-card title="Warehouse Stock Comparison" subtitle="Current stock quantities across accessible warehouses" padding="none">
                <x-table>
                    <x-slot:head>
                        <th class="px-4 py-2.5">Warehouse</th>
                        <th class="px-4 py-2.5 text-right">SKUs in Stock</th>
                        <th class="px-4 py-2.5 text-right">Total Qty</th>
                    </x-slot:head>
                    @foreach ($warehouseComparison as $w)
                        <tr>
                            <td class="px-4 py-2.5">
                                <div class="text-xs font-medium text-ink">{{ $w['name'] }}</div>
                                <div class="text-[11px] font-mono text-ink-muted">{{ $w['code'] }}</div>
                            </td>
                            <td class="px-4 py-2.5 text-right font-mono text-xs text-ink-muted tabular-nums">{{ number_format($w['sku_count']) }}</td>
                            <td class="px-4 py-2.5 text-right font-mono text-xs font-medium text-ink tabular-nums">{{ number_format($w['qty'], 2) }}</td>
                        </tr>
                    @endforeach
                </x-table>
            </x-card>
        </div>

        {{-- Top Products & Top Categories --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <x-card title="Top Products" subtitle="By confirmed sales value" padding="none">
                @if ($topProducts->isEmpty())
                    <x-empty-state icon="package" title="No product sales yet" description="Confirmed sales invoice items will rank here." />
                @else
                    <x-table>
                        <x-slot:head>
                            <th class="px-4 py-2.5">Product</th>
                            <th class="px-4 py-2.5 text-right">Qty Sold</th>
                            <th class="px-4 py-2.5 text-right">Total Value</th>
                        </x-slot:head>
                        @foreach ($topProducts as $prod)
                            <tr>
                                <td class="px-4 py-2.5">
                                    <div class="text-xs font-medium text-ink">{{ $prod->name }}</div>
                                    <div class="text-[11px] font-mono text-ink-muted">{{ $prod->sku }}</div>
                                </td>
                                <td class="px-4 py-2.5 text-right font-mono text-xs tabular-nums">{{ number_format((float) $prod->total_qty, 2) }}</td>
                                <td class="px-4 py-2.5 text-right font-mono text-xs font-medium text-ink tabular-nums">₹{{ number_format((float) $prod->total_value, 2) }}</td>
                            </tr>
                        @endforeach
                    </x-table>
                @endif
            </x-card>

            <x-card title="Top Categories" subtitle="By confirmed sales value" padding="none">
                @if ($topCategories->isEmpty())
                    <x-empty-state icon="tags" title="No category sales yet" description="Confirmed sales grouped by product category will rank here." />
                @else
                    <x-table>
                        <x-slot:head>
                            <th class="px-4 py-2.5">Category</th>
                            <th class="px-4 py-2.5 text-right">Qty Sold</th>
                            <th class="px-4 py-2.5 text-right">Total Value</th>
                        </x-slot:head>
                        @foreach ($topCategories as $cat)
                            <tr>
                                <td class="px-4 py-2.5 text-xs font-medium text-ink">{{ $cat->category_name }}</td>
                                <td class="px-4 py-2.5 text-right font-mono text-xs tabular-nums">{{ number_format((float) $cat->total_qty, 2) }}</td>
                                <td class="px-4 py-2.5 text-right font-mono text-xs font-medium text-ink tabular-nums">₹{{ number_format((float) $cat->total_value, 2) }}</td>
                            </tr>
                        @endforeach
                    </x-table>
                @endif
            </x-card>
        </div>
    </div>
@endsection
