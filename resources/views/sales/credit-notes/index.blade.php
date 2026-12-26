@extends('layouts.app')

@section('title', 'Sales Credit Notes')

@section('breadcrumbs')
    <span class="text-ink font-medium">Credit Notes</span>
@endsection

@section('header')
    <div>
        <h1 class="text-xl font-semibold text-ink tracking-tight">Sales Credit Notes</h1>
        <p class="mt-1 text-sm text-ink-muted">GST credit notes generated from confirmed sales returns.</p>
    </div>
@endsection

@section('content')
    <x-card padding="none">
        <div class="p-4 border-b border-border">
            <form method="GET" action="{{ route('sales-credit-notes.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <x-input name="search" :value="$filters['search']" placeholder="Credit note # or customer...">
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

                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="secondary">Filter</x-button>
                    @if (array_filter($filters))
                        <x-button :href="route('sales-credit-notes.index')" variant="ghost">Reset</x-button>
                    @endif
                </div>
            </form>
        </div>

        @if ($creditNotes->isEmpty())
            <x-empty-state icon="file-minus" title="No credit notes found" description="Credit notes are generated automatically when sales returns are confirmed." />
        @else
            <x-table>
                <x-slot:head>
                    <th class="px-5 py-3">Credit Note #</th>
                    <th class="px-5 py-3">Date</th>
                    <th class="px-5 py-3">Customer</th>
                    <th class="px-5 py-3">Sales Return</th>
                    <th class="px-5 py-3">Invoice</th>
                    <th class="px-5 py-3 text-right">Amount</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </x-slot:head>
                <x-slot:body>
                    @foreach ($creditNotes as $cn)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-3.5 font-mono text-xs font-medium text-ink">
                                <a href="{{ route('sales-credit-notes.show', $cn) }}" class="hover:text-accent-strong">{{ $cn->credit_note_number }}</a>
                            </td>
                            <td class="px-5 py-3.5 text-xs tabular-nums">{{ $cn->credit_note_date?->format('d M Y') }}</td>
                            <td class="px-5 py-3.5 text-ink font-medium">{{ $cn->customer?->name ?? '—' }}</td>
                            <td class="px-5 py-3.5 font-mono text-xs">
                                @if ($cn->salesReturn)
                                    <a href="{{ route('sales-returns.show', $cn->salesReturn) }}" class="text-accent-strong hover:underline">{{ $cn->salesReturn->return_number }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs">
                                @if ($cn->salesInvoice)
                                    <a href="{{ route('sales-invoices.show', $cn->salesInvoice) }}" class="text-accent-strong hover:underline">{{ $cn->salesInvoice->invoice_number }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right font-mono text-sm font-medium text-ink tabular-nums">
                                ₹{{ number_format((float) $cn->total_amount, 2) }}
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('sales-credit-notes.print', $cn) }}" target="_blank" rel="noopener noreferrer" class="p-1.5 rounded-md text-ink-muted hover:text-ink hover:bg-slate-100" title="Print">
                                        <x-lucide-printer class="w-4 h-4" stroke-width="1.5" />
                                    </a>
                                    <a href="{{ route('sales-credit-notes.pdf', $cn) }}" class="p-1.5 rounded-md text-ink-muted hover:text-ink hover:bg-slate-100" title="PDF">
                                        <x-lucide-download class="w-4 h-4" stroke-width="1.5" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-slot:body>
            </x-table>
            <div class="px-5 pb-4">
                <x-pagination :paginator="$creditNotes" />
            </div>
        @endif
    </x-card>
@endsection
