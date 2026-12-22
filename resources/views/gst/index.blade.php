@extends('layouts.app')

@section('title', 'GST Report & HSN Summary')

@section('breadcrumbs')
    <a href="{{ route('reports.index') }}" class="text-ink-muted hover:text-ink transition-colors">Reports</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400 shrink-0" stroke-width="1.5" />
    <span class="text-ink font-medium">GST Report</span>
@endsection

@section('header')
    @php $qs = request()->query(); @endphp
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">GST Summary &amp; HSN Report</h1>
            <p class="mt-1 text-sm text-ink-muted">Output vs Input CGST, SGST, IGST, Cess, net GST liability, and HSN-wise summary.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <x-button :href="route('reports.gst.export', array_merge(['format' => 'xlsx'], $qs))" variant="secondary" size="sm">
                <x-lucide-file-spreadsheet class="w-4 h-4" stroke-width="1.5" />
                <span>Excel</span>
            </x-button>
            <x-button :href="route('reports.gst.export', array_merge(['format' => 'csv'], $qs))" variant="secondary" size="sm">
                <x-lucide-file-text class="w-4 h-4" stroke-width="1.5" />
                <span>CSV</span>
            </x-button>
            <x-button :href="route('reports.gst.export', array_merge(['format' => 'pdf'], $qs))" variant="secondary" size="sm">
                <x-lucide-printer class="w-4 h-4" stroke-width="1.5" />
                <span>PDF</span>
            </x-button>
        </div>
    </div>
@endsection

@section('content')
    <div class="space-y-6">
        <x-card>
            <form method="GET" action="{{ route('reports.gst') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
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

                <div class="flex items-end gap-2">
                    <x-button type="submit" class="flex-1 sm:flex-none">Apply</x-button>
                    @if (array_filter($filters))
                        <x-button :href="route('reports.gst')" variant="ghost">Reset</x-button>
                    @endif
                </div>
            </form>
        </x-card>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-stat-card label="Net Output GST (Sales - Returns)" :value="'₹' . number_format($gst['output']['total_tax'], 2)" :hint="'CGST ₹' . number_format($gst['output']['cgst_amount'], 2) . ' | SGST ₹' . number_format($gst['output']['sgst_amount'], 2) . ' | IGST ₹' . number_format($gst['output']['igst_amount'], 2)" icon="arrow-up-right" />
            <x-stat-card label="Net Input GST (Purchases - Returns)" :value="'₹' . number_format($gst['input']['total_tax'], 2)" :hint="'CGST ₹' . number_format($gst['input']['cgst_amount'], 2) . ' | SGST ₹' . number_format($gst['input']['sgst_amount'], 2) . ' | IGST ₹' . number_format($gst['input']['igst_amount'], 2)" icon="arrow-down-left" />
            <x-stat-card label="Net GST Liability" :value="'₹' . number_format($gst['net_liability'], 2)" hint="Output GST minus Input Tax Credit" icon="percent" />
        </div>

        {{-- Branch-wise & Date-wise Register --}}
        <x-card padding="none">
            <div class="px-5 py-3.5 border-b border-border flex items-center justify-between">
                <h2 class="text-sm font-semibold text-ink">Branch-wise &amp; Date-wise Output GST Register</h2>
            </div>
            @if ($gst['rows']->isEmpty())
                <x-empty-state icon="percent" title="No GST invoices found" description="No confirmed sales invoices match the selected filters." />
            @else
                <x-table>
                    <x-slot:head>
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Branch</th>
                        <th class="px-5 py-3">GSTIN</th>
                        <th class="px-5 py-3 text-right">Invoices</th>
                        <th class="px-5 py-3 text-right">Taxable</th>
                        <th class="px-5 py-3 text-right">CGST</th>
                        <th class="px-5 py-3 text-right">SGST</th>
                        <th class="px-5 py-3 text-right">IGST</th>
                        <th class="px-5 py-3 text-right">Total Tax</th>
                    </x-slot:head>
                    <x-slot:body>
                        @foreach ($gst['rows'] as $row)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3 font-medium">{{ $row->period_date }}</td>
                                <td class="px-5 py-3">{{ $row->branch_name }}</td>
                                <td class="px-5 py-3 font-mono text-xs text-ink-secondary">{{ $row->branch_gstin }}</td>
                                <td class="px-5 py-3 text-right font-mono">{{ $row->invoice_count }}</td>
                                <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $row->taxable_amount, 2) }}</td>
                                <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $row->cgst_amount, 2) }}</td>
                                <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $row->sgst_amount, 2) }}</td>
                                <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $row->igst_amount, 2) }}</td>
                                <td class="px-5 py-3 text-right font-mono font-medium">₹{{ number_format((float) $row->total_tax, 2) }}</td>
                            </tr>
                        @endforeach
                    </x-slot:body>
                </x-table>
                <div class="p-4 border-t border-border">
                    <x-pagination :paginator="$gst['rows']" />
                </div>
            @endif
        </x-card>

        {{-- HSN Summary --}}
        <x-card padding="none">
            <div class="px-5 py-3.5 border-b border-border flex items-center justify-between gap-3">
                <h2 class="text-sm font-semibold text-ink">HSN-wise Outward Supply Summary</h2>
                <div class="flex items-center gap-2">
                    <x-button :href="route('reports.gst.export', array_merge(['format' => 'xlsx', 'section' => 'hsn'], $qs))" variant="ghost" size="sm">Export HSN Excel</x-button>
                    <x-button :href="route('reports.gst.export', array_merge(['format' => 'csv', 'section' => 'hsn'], $qs))" variant="ghost" size="sm">Export HSN CSV</x-button>
                </div>
            </div>
            @if ($gst['hsn_rows']->isEmpty())
                <x-empty-state icon="hash" title="No HSN summary data" description="No confirmed invoice line items match the selected filters." />
            @else
                <x-table>
                    <x-slot:head>
                        <th class="px-5 py-3">HSN Code</th>
                        <th class="px-5 py-3">Description</th>
                        <th class="px-5 py-3 text-right">Qty</th>
                        <th class="px-5 py-3 text-right">Taxable</th>
                        <th class="px-5 py-3 text-right">CGST</th>
                        <th class="px-5 py-3 text-right">SGST</th>
                        <th class="px-5 py-3 text-right">IGST</th>
                        <th class="px-5 py-3 text-right">Total Tax</th>
                        <th class="px-5 py-3 text-right">Total</th>
                    </x-slot:head>
                    <x-slot:body>
                        @foreach ($gst['hsn_rows'] as $hsn)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3 font-mono font-medium">{{ $hsn->hsn_code }}</td>
                                <td class="px-5 py-3 text-xs text-ink-secondary">{{ $hsn->hsn_description }}</td>
                                <td class="px-5 py-3 text-right font-mono">{{ number_format((float) $hsn->total_qty, 2) }}</td>
                                <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $hsn->taxable_amount, 2) }}</td>
                                <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $hsn->cgst_amount, 2) }}</td>
                                <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $hsn->sgst_amount, 2) }}</td>
                                <td class="px-5 py-3 text-right font-mono">₹{{ number_format((float) $hsn->igst_amount, 2) }}</td>
                                <td class="px-5 py-3 text-right font-mono font-medium">₹{{ number_format((float) $hsn->total_tax, 2) }}</td>
                                <td class="px-5 py-3 text-right font-mono font-medium">₹{{ number_format((float) $hsn->total_amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </x-slot:body>
                </x-table>
            @endif
        </x-card>
    </div>
@endsection
