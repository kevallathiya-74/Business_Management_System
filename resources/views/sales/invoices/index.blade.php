@extends('layouts.app')

@section('title', 'Sales Invoices')

@section('breadcrumbs')
    <span class="text-ink font-medium">Sales Invoices</span>
@endsection

@section('header')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">Sales Invoices</h1>
            <p class="mt-1 text-sm text-ink-muted">Create, confirm, print, and export GST tax invoices with atomic stock deduction.</p>
        </div>
        @can('sales.create')
            <x-button :href="route('sales-invoices.create')">
                <x-lucide-plus class="w-4 h-4" stroke-width="1.75" />
                <span>New invoice</span>
            </x-button>
        @endcan
    </div>
@endsection

@section('content')
    <x-card padding="none">
        <div class="p-4 border-b border-border">
            <form method="GET" action="{{ route('sales-invoices.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <x-input name="search" :value="$filters['search']" placeholder="Invoice # or customer...">
                    <x-slot:leading>
                        <x-lucide-search class="w-4 h-4" stroke-width="1.5" />
                    </x-slot:leading>
                </x-input>

                <x-select name="branch_id" placeholder="All branches">
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((string) $filters['branch_id'] === (string) $branch->id)>
                            {{ $branch->name }}
                        </option>
                    @endforeach
                </x-select>

                <x-select name="warehouse_id" placeholder="All warehouses">
                    @foreach ($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected((string) $filters['warehouse_id'] === (string) $warehouse->id)>
                            {{ $warehouse->name }}
                        </option>
                    @endforeach
                </x-select>

                <x-select
                    name="status"
                    placeholder="All statuses"
                    :options="['draft' => 'Draft', 'confirmed' => 'Confirmed', 'cancelled' => 'Cancelled']"
                    :selected="$filters['status']"
                />

                <x-input type="date" name="date_from" :value="$filters['date_from']" aria-label="From date" />

                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="secondary" class="flex-1 sm:flex-none">Filter</x-button>
                    @if (array_filter($filters))
                        <x-button :href="route('sales-invoices.index')" variant="ghost">Reset</x-button>
                    @endif
                </div>
            </form>
        </div>

        @if ($invoices->isEmpty())
            <x-empty-state
                icon="file-text"
                title="No sales invoices found"
                description="Create a GST sales invoice to bill customers and deduct stock from a warehouse."
            >
                @can('sales.create')
                    <x-slot:action>
                        <x-button :href="route('sales-invoices.create')" size="sm">New invoice</x-button>
                    </x-slot:action>
                @endcan
            </x-empty-state>
        @else
            <x-table>
                <x-slot:head>
                    <th class="px-5 py-3">Invoice #</th>
                    <th class="px-5 py-3">Date</th>
                    <th class="px-5 py-3">Customer</th>
                    <th class="px-5 py-3">Branch / Warehouse</th>
                    <th class="px-5 py-3 text-right">Taxable</th>
                    <th class="px-5 py-3 text-right">GST</th>
                    <th class="px-5 py-3 text-right">Total</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </x-slot:head>

                <x-slot:body>
                    @foreach ($invoices as $invoice)
                        @php
                            $statusVariant = match ($invoice->status->value) {
                                'confirmed' => 'success',
                                'cancelled' => 'danger',
                                default => 'warning',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-3.5 font-mono text-xs font-medium text-ink">
                                <a href="{{ route('sales-invoices.show', $invoice) }}" class="hover:text-accent-strong transition-colors">
                                    {{ $invoice->invoice_number }}
                                </a>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-ink-secondary tabular-nums">
                                {{ $invoice->invoice_date?->format('d M Y') }}
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-medium text-ink">{{ $invoice->customer?->name ?? '—' }}</div>
                                @if ($invoice->customer?->gstin)
                                    <div class="text-xs font-mono text-ink-muted">{{ $invoice->customer->gstin }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs">
                                <div class="text-ink">{{ $invoice->branch?->name ?? '—' }}</div>
                                <div class="text-ink-muted">{{ $invoice->warehouse?->name ?? '—' }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-right font-mono text-xs tabular-nums text-ink-secondary">
                                ₹{{ number_format((float) $invoice->taxable_amount, 2) }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-mono text-xs tabular-nums text-ink-secondary">
                                ₹{{ number_format((float) $invoice->total_tax, 2) }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-mono text-sm font-medium tabular-nums text-ink">
                                ₹{{ number_format((float) $invoice->total_amount, 2) }}
                            </td>
                            <td class="px-5 py-3.5">
                                <x-badge :variant="$statusVariant" dot>{{ ucfirst($invoice->status->value) }}</x-badge>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-1">
                                    <a href="{{ route('sales-invoices.show', $invoice) }}" class="p-1.5 rounded-md text-ink-muted hover:text-ink hover:bg-slate-100 transition-colors" title="View">
                                        <x-lucide-eye class="w-4 h-4" stroke-width="1.5" />
                                    </a>
                                    @if ($invoice->status === \App\Enums\DocumentStatus::DRAFT)
                                        @can('sales.edit')
                                            <a href="{{ route('sales-invoices.edit', $invoice) }}" class="p-1.5 rounded-md text-ink-muted hover:text-ink hover:bg-slate-100 transition-colors" title="Edit">
                                                <x-lucide-pencil class="w-4 h-4" stroke-width="1.5" />
                                            </a>
                                        @endcan
                                    @endif
                                    <a href="{{ route('sales-invoices.print', $invoice) }}" target="_blank" rel="noopener noreferrer" class="p-1.5 rounded-md text-ink-muted hover:text-ink hover:bg-slate-100 transition-colors" title="Print">
                                        <x-lucide-printer class="w-4 h-4" stroke-width="1.5" />
                                    </a>
                                    <a href="{{ route('sales-invoices.pdf', $invoice) }}" class="p-1.5 rounded-md text-ink-muted hover:text-ink hover:bg-slate-100 transition-colors" title="Download PDF">
                                        <x-lucide-download class="w-4 h-4" stroke-width="1.5" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-slot:body>
            </x-table>

            <div class="px-5 pb-4">
                <x-pagination :paginator="$invoices" />
            </div>
        @endif
    </x-card>
@endsection
