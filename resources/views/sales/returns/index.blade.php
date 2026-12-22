@extends('layouts.app')

@section('title', 'Sales Returns')

@section('breadcrumbs')
    <span class="text-ink font-medium">Sales Returns</span>
@endsection

@section('header')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">Sales Returns</h1>
            <p class="mt-1 text-sm text-ink-muted">Record customer returns, restore warehouse stock, and issue GST credit notes.</p>
        </div>
        @can('sales.return')
            <x-button :href="route('sales-returns.create')">
                <x-lucide-plus class="w-4 h-4" stroke-width="1.75" />
                <span>New return</span>
            </x-button>
        @endcan
    </div>
@endsection

@section('content')
    <x-card padding="none">
        <div class="p-4 border-b border-border">
            <form method="GET" action="{{ route('sales-returns.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <x-input name="search" :value="$filters['search']" placeholder="Return # or customer...">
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

                <x-select
                    name="status"
                    placeholder="All statuses"
                    :options="['draft' => 'Draft', 'confirmed' => 'Confirmed']"
                    :selected="$filters['status']"
                />

                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="secondary">Filter</x-button>
                    @if (array_filter($filters))
                        <x-button :href="route('sales-returns.index')" variant="ghost">Reset</x-button>
                    @endif
                </div>
            </form>
        </div>

        @if ($returns->isEmpty())
            <x-empty-state icon="rotate-ccw" title="No sales returns found" description="Create a sales return to restore stock and issue a credit note." />
        @else
            <x-table>
                <x-slot:head>
                    <th class="px-5 py-3">Return #</th>
                    <th class="px-5 py-3">Date</th>
                    <th class="px-5 py-3">Customer</th>
                    <th class="px-5 py-3">Invoice #</th>
                    <th class="px-5 py-3">Credit Note</th>
                    <th class="px-5 py-3 text-right">Total</th>
                    <th class="px-5 py-3">Status</th>
                </x-slot:head>
                <x-slot:body>
                    @foreach ($returns as $ret)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-3.5 font-mono text-xs font-medium text-ink">
                                <a href="{{ route('sales-returns.show', $ret) }}" class="hover:text-accent-strong">{{ $ret->return_number }}</a>
                            </td>
                            <td class="px-5 py-3.5 text-xs tabular-nums">{{ $ret->return_date?->format('d M Y') }}</td>
                            <td class="px-5 py-3.5 text-ink font-medium">{{ $ret->customer?->name ?? '—' }}</td>
                            <td class="px-5 py-3.5 font-mono text-xs">
                                @if ($ret->salesInvoice)
                                    <a href="{{ route('sales-invoices.show', $ret->salesInvoice) }}" class="text-accent-strong hover:underline">
                                        {{ $ret->salesInvoice->invoice_number }}
                                    </a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs">
                                @if ($cn = $ret->creditNotes->first())
                                    <a href="{{ route('sales-credit-notes.show', $cn) }}" class="text-accent-strong hover:underline">
                                        {{ $cn->credit_note_number }}
                                    </a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right font-mono text-sm font-medium text-ink tabular-nums">
                                ₹{{ number_format((float) $ret->total_amount, 2) }}
                            </td>
                            <td class="px-5 py-3.5">
                                <x-badge :variant="$ret->status->value === 'confirmed' ? 'success' : 'warning'" dot>
                                    {{ ucfirst($ret->status->value) }}
                                </x-badge>
                            </td>
                        </tr>
                    @endforeach
                </x-slot:body>
            </x-table>
            <div class="px-5 pb-4">
                <x-pagination :paginator="$returns" />
            </div>
        @endif
    </x-card>
@endsection
