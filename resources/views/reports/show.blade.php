@extends('layouts.app')

@section('title', $reportMeta['title'])

@section('breadcrumbs')
    <a href="{{ route('reports.index') }}" class="text-ink-muted hover:text-ink transition-colors">Reports</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400 shrink-0" stroke-width="1.5" />
    <span class="text-ink font-medium">{{ $reportMeta['title'] }}</span>
@endsection

@section('header')
    @php $qs = request()->query(); @endphp
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">{{ $reportMeta['title'] }}</h1>
            <p class="mt-1 text-sm text-ink-muted">{{ $reportMeta['description'] }}</p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <x-button :href="route('reports.export', array_merge(['report' => $reportKey, 'format' => 'xlsx'], $qs))" variant="secondary" size="sm">
                <x-lucide-file-spreadsheet class="w-4 h-4" stroke-width="1.5" />
                <span>Excel</span>
            </x-button>
            <x-button :href="route('reports.export', array_merge(['report' => $reportKey, 'format' => 'csv'], $qs))" variant="secondary" size="sm">
                <x-lucide-file-text class="w-4 h-4" stroke-width="1.5" />
                <span>CSV</span>
            </x-button>
            <x-button :href="route('reports.export', array_merge(['report' => $reportKey, 'format' => 'pdf'], $qs))" variant="secondary" size="sm">
                <x-lucide-printer class="w-4 h-4" stroke-width="1.5" />
                <span>PDF</span>
            </x-button>
        </div>
    </div>
@endsection

@section('content')
    <div class="space-y-6">
        {{-- Filter Bar --}}
        <x-card>
            <form method="GET" action="{{ route('reports.show', $reportKey) }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <x-input type="date" name="date_from" label="From date" :value="$filters['date_from']" />
                <x-input type="date" name="date_to" label="To date" :value="$filters['date_to']" />

                <x-select name="branch_id" label="Branch" placeholder="All accessible branches">
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((string) $filters['branch_id'] === (string) $branch->id)>
                            {{ $branch->name }} ({{ $branch->code }})
                        </option>
                    @endforeach
                </x-select>

                <x-select name="warehouse_id" label="Warehouse" placeholder="All warehouses">
                    @foreach ($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected((string) $filters['warehouse_id'] === (string) $warehouse->id)>
                            {{ $warehouse->name }}
                        </option>
                    @endforeach
                </x-select>

                @if (in_array($reportKey, ['daily-sales', 'monthly-sales', 'yearly-sales', 'purchases', 'stock', 'inventory-valuation', 'product-sales', 'category-sales'], true))
                    <x-select name="product_id" label="Product" placeholder="All products">
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @selected((string) $filters['product_id'] === (string) $product->id)>
                                {{ $product->sku }} — {{ $product->name }}
                            </option>
                        @endforeach
                    </x-select>

                    <x-select name="category_id" label="Category" placeholder="All categories">
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) $filters['category_id'] === (string) $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </x-select>
                @endif

                <x-input name="search" label="Search" :value="$filters['search']" placeholder="Keyword, SKU, invoice #..." />

                <div class="flex items-end gap-2">
                    <x-button type="submit" class="flex-1 sm:flex-none">Apply</x-button>
                    @if (array_filter($filters))
                        <x-button :href="route('reports.show', $reportKey)" variant="ghost">Reset</x-button>
                    @endif
                </div>
            </form>
        </x-card>

        @if ($reportKey === 'profit-loss')
            {{-- Accrual P&L Statement --}}
            <div class="p-4 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-900">
                <strong>Accrual Accounting Note:</strong> {{ $data['accounting_basis_note'] }}
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <x-stat-card label="Net Revenue (Excl. GST)" :value="'₹' . number_format($data['net_revenue'], 2)" icon="trending-up" />
                <x-stat-card label="COGS (WAC)" :value="'₹' . number_format($data['net_cogs'], 2)" icon="boxes" />
                <x-stat-card label="Gross Profit" :value="'₹' . number_format($data['gross_profit'], 2)" :hint="$data['gross_margin_percent'] . '% margin'" icon="percent" />
                <x-stat-card label="Net Accrual Profit" :value="'₹' . number_format($data['net_profit'], 2)" :hint="$data['net_margin_percent'] . '% margin'" icon="bar-chart-3" />
            </div>

            <x-card padding="none">
                <x-table>
                    <x-slot:head>
                        <th class="px-5 py-3">Line Item</th>
                        <th class="px-5 py-3 text-right">Amount (₹)</th>
                    </x-slot:head>
                    <x-slot:body>
                        <tr>
                            <td class="px-5 py-3 font-medium text-ink">Gross Confirmed Sales (Excl. GST) ({{ $data['invoice_count'] }} invoices)</td>
                            <td class="px-5 py-3 text-right font-mono">{{ number_format($data['gross_sales_excl_gst'], 2) }}</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3 text-ink-secondary">Less: Confirmed Sales Returns (Excl. GST) ({{ $data['return_count'] }} returns)</td>
                            <td class="px-5 py-3 text-right font-mono text-red-700">-{{ number_format($data['sales_returns_excl_gst'], 2) }}</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3 text-ink-secondary">Less: Standalone Credit Notes (Excl. GST) ({{ $data['credit_note_count'] }} notes)</td>
                            <td class="px-5 py-3 text-right font-mono text-red-700">-{{ number_format($data['credit_notes_excl_gst'], 2) }}</td>
                        </tr>
                        <tr class="bg-slate-50 font-semibold">
                            <td class="px-5 py-3 text-ink">Net Operating Revenue (Excl. GST)</td>
                            <td class="px-5 py-3 text-right font-mono">{{ number_format($data['net_revenue'], 2) }}</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3 text-ink-secondary">Less: Cost of Goods Sold (WAC Stock Movements)</td>
                            <td class="px-5 py-3 text-right font-mono text-red-700">-{{ number_format($data['net_cogs'], 2) }}</td>
                        </tr>
                        <tr class="bg-slate-50 font-semibold">
                            <td class="px-5 py-3 text-ink">Gross Profit ({{ $data['gross_margin_percent'] }}%)</td>
                            <td class="px-5 py-3 text-right font-mono">{{ number_format($data['gross_profit'], 2) }}</td>
                        </tr>
                        @foreach ($data['expense_breakdown'] as $exp)
                            <tr>
                                <td class="px-5 py-3 text-ink-secondary pl-8">Operating Expense — {{ $exp['category_name'] }} ({{ $exp['expense_count'] }})</td>
                                <td class="px-5 py-3 text-right font-mono text-red-700">-{{ number_format($exp['amount_excl_tax'], 2) }}</td>
                            </tr>
                        @endforeach
                        <tr class="bg-slate-100 font-semibold">
                            <td class="px-5 py-3 text-ink">Net Accrual Profit / (Loss) ({{ $data['net_margin_percent'] }}%)</td>
                            <td class="px-5 py-3 text-right font-mono">{{ number_format($data['net_profit'], 2) }}</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3 text-xs text-ink-muted">Reference: Net GST Collected (Excluded from Revenue)</td>
                            <td class="px-5 py-3 text-right font-mono text-xs text-ink-muted">{{ number_format($data['gst_collected_excluded'], 2) }}</td>
                        </tr>
                    </x-slot:body>
                </x-table>
            </x-card>
        @else
            {{-- Tabular Reports --}}
            @php
                $rows = $data['rows'];
                $totals = $data['totals'] ?? [];
            @endphp

            <x-card padding="none">
                @if ($rows->isEmpty())
                    <x-empty-state icon="bar-chart-3" title="No report records found" description="Try adjusting the date range, branch, warehouse, or search filters." />
                @else
                    <x-table>
                        <x-slot:head>
                            @if (in_array($reportKey, ['daily-sales', 'monthly-sales', 'yearly-sales'], true))
                                <th class="px-5 py-3">Period</th>
                                <th class="px-5 py-3 text-right">Invoices</th>
                                <th class="px-5 py-3 text-right">Subtotal</th>
                                <th class="px-5 py-3 text-right">Discount</th>
                                <th class="px-5 py-3 text-right">Taxable</th>
                                <th class="px-5 py-3 text-right">GST</th>
                                <th class="px-5 py-3 text-right">Total</th>
                            @elseif ($reportKey === 'purchases')
                                <th class="px-5 py-3">Invoice #</th>
                                <th class="px-5 py-3">Date</th>
                                <th class="px-5 py-3">Supplier</th>
                                <th class="px-5 py-3">Branch / Warehouse</th>
                                <th class="px-5 py-3 text-right">Taxable</th>
                                <th class="px-5 py-3 text-right">GST</th>
                                <th class="px-5 py-3 text-right">Total</th>
                            @elseif ($reportKey === 'stock')
                                <th class="px-5 py-3">SKU</th>
                                <th class="px-5 py-3">Product</th>
                                <th class="px-5 py-3">Warehouse</th>
                                <th class="px-5 py-3 text-right">On Hand</th>
                                <th class="px-5 py-3 text-right">Reserved</th>
                                <th class="px-5 py-3 text-right">Available</th>
                                <th class="px-5 py-3 text-right">WAC</th>
                                <th class="px-5 py-3 text-right">Value</th>
                            @elseif ($reportKey === 'inventory-valuation')
                                <th class="px-5 py-3">SKU</th>
                                <th class="px-5 py-3">Product</th>
                                <th class="px-5 py-3">Warehouse</th>
                                <th class="px-5 py-3 text-right">Qty</th>
                                <th class="px-5 py-3 text-right">WAC</th>
                                <th class="px-5 py-3 text-right">WAC Value</th>
                                <th class="px-5 py-3 text-right">Retail Value</th>
                                <th class="px-5 py-3 text-right">Potential Margin</th>
                            @elseif ($reportKey === 'expenses')
                                <th class="px-5 py-3">Expense #</th>
                                <th class="px-5 py-3">Date</th>
                                <th class="px-5 py-3">Title</th>
                                <th class="px-5 py-3">Category</th>
                                <th class="px-5 py-3">Branch</th>
                                <th class="px-5 py-3 text-right">Amount</th>
                                <th class="px-5 py-3 text-right">Tax</th>
                                <th class="px-5 py-3 text-right">Total</th>
                            @elseif ($reportKey === 'product-sales')
                                <th class="px-5 py-3">SKU</th>
                                <th class="px-5 py-3">Product</th>
                                <th class="px-5 py-3">Category</th>
                                <th class="px-5 py-3 text-right">Qty Sold</th>
                                <th class="px-5 py-3 text-right">Taxable</th>
                                <th class="px-5 py-3 text-right">GST</th>
                                <th class="px-5 py-3 text-right">Total</th>
                            @elseif ($reportKey === 'category-sales')
                                <th class="px-5 py-3">Category</th>
                                <th class="px-5 py-3 text-right">Products</th>
                                <th class="px-5 py-3 text-right">Qty Sold</th>
                                <th class="px-5 py-3 text-right">Taxable</th>
                                <th class="px-5 py-3 text-right">GST</th>
                                <th class="px-5 py-3 text-right">Total</th>
                            @elseif ($reportKey === 'branch-summary')
                                <th class="px-5 py-3">Branch</th>
                                <th class="px-5 py-3 text-right">Sales Count</th>
                                <th class="px-5 py-3 text-right">Sales (Excl. GST)</th>
                                <th class="px-5 py-3 text-right">Sales Total</th>
                                <th class="px-5 py-3 text-right">Purchases</th>
                                <th class="px-5 py-3 text-right">Expenses</th>
                                <th class="px-5 py-3 text-right">Stock Value</th>
                            @elseif ($reportKey === 'warehouse-summary')
                                <th class="px-5 py-3">Warehouse</th>
                                <th class="px-5 py-3">Branch</th>
                                <th class="px-5 py-3 text-right">SKUs</th>
                                <th class="px-5 py-3 text-right">Stock Qty</th>
                                <th class="px-5 py-3 text-right">Stock Value</th>
                                <th class="px-5 py-3 text-right">Sales Total</th>
                                <th class="px-5 py-3 text-right">Purchases</th>
                            @elseif ($reportKey === 'growth-analytics')
                                <th class="px-5 py-3">Month</th>
                                <th class="px-5 py-3 text-right">Sales (Excl. GST)</th>
                                <th class="px-5 py-3 text-right">Sales Total</th>
                                <th class="px-5 py-3 text-right">Purchases</th>
                                <th class="px-5 py-3 text-right">Expenses</th>
                                <th class="px-5 py-3 text-right">MoM Sales Growth</th>
                            @elseif ($reportKey === 'customer-ledger')
                                <th class="px-5 py-3">Customer</th>
                                <th class="px-5 py-3">GSTIN</th>
                                <th class="px-5 py-3 text-right">Invoices</th>
                                <th class="px-5 py-3 text-right">Gross Sales</th>
                                <th class="px-5 py-3 text-right">Returns</th>
                                <th class="px-5 py-3 text-right">Net Sales</th>
                                <th class="px-5 py-3">Last Invoice</th>
                            @elseif ($reportKey === 'supplier-ledger')
                                <th class="px-5 py-3">Supplier</th>
                                <th class="px-5 py-3">GSTIN</th>
                                <th class="px-5 py-3 text-right">Invoices</th>
                                <th class="px-5 py-3 text-right">Gross Purchases</th>
                                <th class="px-5 py-3 text-right">Returns</th>
                                <th class="px-5 py-3 text-right">Net Purchases</th>
                                <th class="px-5 py-3">Last Invoice</th>
                            @endif
                        </x-slot:head>

                        <x-slot:body>
                            @foreach ($rows as $r)
                                <tr class="hover:bg-slate-50/70">
                                    @if (in_array($reportKey, ['daily-sales', 'monthly-sales', 'yearly-sales'], true))
                                        <td class="px-5 py-3 font-medium">{{ $r->period_date ?? $r->period_month ?? $r->period_year }}</td>
                                        <td class="px-5 py-3 text-right font-mono">{{ $r->invoice_count }}</td>
                                        <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $r->subtotal, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $r->discount_amount, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $r->taxable_amount, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $r->total_tax, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono font-medium">₹{{ number_format((float) $r->total_amount, 2) }}</td>
                                    @elseif ($reportKey === 'purchases')
                                        <td class="px-5 py-3 font-mono font-medium">{{ $r->invoice_number }}</td>
                                        <td class="px-5 py-3 text-ink-secondary">{{ $r->invoice_date }}</td>
                                        <td class="px-5 py-3">{{ $r->supplier_name }}</td>
                                        <td class="px-5 py-3 text-xs text-ink-secondary">{{ $r->branch_name }} / {{ $r->warehouse_name }}</td>
                                        <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $r->taxable_amount, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $r->total_tax, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono font-medium">₹{{ number_format((float) $r->total_amount, 2) }}</td>
                                    @elseif ($reportKey === 'stock')
                                        <td class="px-5 py-3 font-mono text-xs">{{ $r->sku }}</td>
                                        <td class="px-5 py-3 font-medium">{{ $r->product_name }} <span class="text-xs text-ink-muted">({{ $r->unit_name }})</span></td>
                                        <td class="px-5 py-3 text-xs text-ink-secondary">{{ $r->warehouse_name }}</td>
                                        <td class="px-5 py-3 text-right font-mono">{{ number_format((float) $r->quantity, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono text-ink-muted">{{ number_format((float) $r->reserved_quantity, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono font-medium">{{ number_format((float) $r->available_quantity, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $r->avg_cost, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono font-medium">₹{{ number_format((float) $r->stock_value, 2) }}</td>
                                    @elseif ($reportKey === 'inventory-valuation')
                                        <td class="px-5 py-3 font-mono text-xs">{{ $r->sku }}</td>
                                        <td class="px-5 py-3 font-medium">{{ $r->product_name }}</td>
                                        <td class="px-5 py-3 text-xs text-ink-secondary">{{ $r->warehouse_name }}</td>
                                        <td class="px-5 py-3 text-right font-mono">{{ number_format((float) $r->quantity, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $r->avg_cost, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono font-medium">₹{{ number_format((float) $r->wac_valuation, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $r->retail_valuation, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono text-emerald-700">₹{{ number_format((float) $r->potential_margin, 2) }}</td>
                                    @elseif ($reportKey === 'expenses')
                                        <td class="px-5 py-3 font-mono text-xs">{{ $r->expense_number }}</td>
                                        <td class="px-5 py-3 text-ink-secondary">{{ $r->expense_date }}</td>
                                        <td class="px-5 py-3 font-medium">{{ $r->title }}</td>
                                        <td class="px-5 py-3 text-xs">{{ $r->category_name }}</td>
                                        <td class="px-5 py-3 text-xs text-ink-secondary">{{ $r->branch_name }}</td>
                                        <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $r->amount, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $r->tax_amount, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono font-medium">₹{{ number_format((float) $r->total_amount, 2) }}</td>
                                    @elseif ($reportKey === 'product-sales')
                                        <td class="px-5 py-3 font-mono text-xs">{{ $r->sku }}</td>
                                        <td class="px-5 py-3 font-medium">{{ $r->product_name }}</td>
                                        <td class="px-5 py-3 text-xs text-ink-secondary">{{ $r->category_name }}</td>
                                        <td class="px-5 py-3 text-right font-mono">{{ number_format((float) $r->qty_sold, 2) }} {{ $r->unit_name }}</td>
                                        <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $r->taxable_amount, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $r->total_tax, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono font-medium">₹{{ number_format((float) $r->total_amount, 2) }}</td>
                                    @elseif ($reportKey === 'category-sales')
                                        <td class="px-5 py-3 font-medium">{{ $r->category_name }}</td>
                                        <td class="px-5 py-3 text-right font-mono">{{ $r->product_count }}</td>
                                        <td class="px-5 py-3 text-right font-mono">{{ number_format((float) $r->qty_sold, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $r->taxable_amount, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $r->total_tax, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono font-medium">₹{{ number_format((float) $r->total_amount, 2) }}</td>
                                    @elseif ($reportKey === 'branch-summary')
                                        <td class="px-5 py-3 font-medium">{{ $r->branch_name }} <span class="font-mono text-xs text-ink-muted">({{ $r->code }})</span></td>
                                        <td class="px-5 py-3 text-right font-mono">{{ $r->sales_count }}</td>
                                        <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $r->sales_excl_gst, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono font-medium">₹{{ number_format((float) $r->sales_total, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $r->purchase_total, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $r->expense_total, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $r->stock_value, 2) }}</td>
                                    @elseif ($reportKey === 'warehouse-summary')
                                        <td class="px-5 py-3 font-medium">{{ $r->warehouse_name }} <span class="font-mono text-xs text-ink-muted">({{ $r->code }})</span></td>
                                        <td class="px-5 py-3 text-xs text-ink-secondary">{{ $r->branch_name }}</td>
                                        <td class="px-5 py-3 text-right font-mono">{{ $r->sku_count }}</td>
                                        <td class="px-5 py-3 text-right font-mono">{{ number_format((float) $r->stock_qty, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono font-medium">₹{{ number_format((float) $r->stock_value, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $r->sales_total, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $r->purchase_total, 2) }}</td>
                                    @elseif ($reportKey === 'growth-analytics')
                                        <td class="px-5 py-3 font-mono font-medium">{{ $r->period_month }}</td>
                                        <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $r->sales_excl_gst, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono font-medium">₹{{ number_format((float) $r->sales_total, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $r->purchase_total, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $r->expense_total, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono">
                                            @if ($r->mom_growth_pct === null)
                                                <span class="text-ink-muted">—</span>
                                            @elseif ($r->mom_growth_pct >= 0)
                                                <span class="text-emerald-700">+{{ number_format($r->mom_growth_pct, 2) }}%</span>
                                            @else
                                                <span class="text-red-700">{{ number_format($r->mom_growth_pct, 2) }}%</span>
                                            @endif
                                        </td>
                                    @elseif ($reportKey === 'customer-ledger')
                                        <td class="px-5 py-3 font-medium">{{ $r->customer_name }}</td>
                                        <td class="px-5 py-3 font-mono text-xs text-ink-secondary">{{ $r->gstin }}</td>
                                        <td class="px-5 py-3 text-right font-mono">{{ $r->invoice_count }}</td>
                                        <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $r->gross_sales, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono text-red-700">₹{{ number_format((float) $r->returns_total, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono font-medium">₹{{ number_format((float) $r->net_sales, 2) }}</td>
                                        <td class="px-5 py-3 text-xs text-ink-secondary">{{ $r->last_invoice_date }}</td>
                                    @elseif ($reportKey === 'supplier-ledger')
                                        <td class="px-5 py-3 font-medium">{{ $r->supplier_name }}</td>
                                        <td class="px-5 py-3 font-mono text-xs text-ink-secondary">{{ $r->gstin }}</td>
                                        <td class="px-5 py-3 text-right font-mono">{{ $r->invoice_count }}</td>
                                        <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $r->gross_purchases, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono text-red-700">₹{{ number_format((float) $r->returns_total, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono font-medium">₹{{ number_format((float) $r->net_purchases, 2) }}</td>
                                        <td class="px-5 py-3 text-xs text-ink-secondary">{{ $r->last_invoice_date }}</td>
                                    @endif
                                </tr>
                            @endforeach
                        </x-slot:body>
                    </x-table>

                    @if ($rows instanceof \Illuminate\Pagination\LengthAwarePaginator)
                        <div class="p-4 border-t border-border">
                            <x-pagination :paginator="$rows" />
                        </div>
                    @endif
                @endif
            </x-card>
        @endif
    </div>
@endsection
