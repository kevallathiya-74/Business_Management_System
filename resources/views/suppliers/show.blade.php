@extends('layouts.app')

@section('title', $supplier->name)

@section('breadcrumbs')
    <a href="{{ route('suppliers.index') }}" class="text-ink-muted hover:text-ink transition-colors">Suppliers</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">{{ $supplier->name }}</span>
@endsection

@section('header')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-xl font-semibold text-ink tracking-tight">{{ $supplier->name }}</h1>
                <x-badge :variant="$supplier->is_active ? 'success' : 'neutral'" dot>
                    {{ $supplier->is_active ? 'Active' : 'Inactive' }}
                </x-badge>
            </div>
            @if ($supplier->company_name)
                <p class="mt-1 text-sm text-ink-muted">{{ $supplier->company_name }}</p>
            @endif
        </div>
        <div class="flex items-center gap-2">
            <x-button :href="route('suppliers.index')" variant="secondary">Back</x-button>
            @can('suppliers.edit')
                <x-button :href="route('suppliers.edit', $supplier)">
                    <x-lucide-pencil class="w-4 h-4" stroke-width="1.5" />
                    <span>Edit</span>
                </x-button>
            @endcan
        </div>
    </div>
@endsection

@section('content')
    <div class="space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-stat-card label="Total purchased value" :value="'₹' . number_format($totalPurchasedValue, 2)" mono />
            <x-stat-card label="Purchase returns value" :value="'₹' . number_format($totalReturnsValue, 2)" mono />
            <x-stat-card label="Ledger documents" :value="$ledgerEntries->count()" mono />
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <x-card title="Tax &amp; Contact">
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-xs font-medium text-ink-muted">GSTIN</dt>
                        <dd class="mt-0.5 font-mono text-ink">{{ $supplier->gstin ?? 'Unregistered' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-ink-muted">PAN</dt>
                        <dd class="mt-0.5 font-mono text-ink">{{ $supplier->pan ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-ink-muted">Phone</dt>
                        <dd class="mt-0.5 text-ink">{{ $supplier->phone ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-ink-muted">Email</dt>
                        <dd class="mt-0.5 text-ink">{{ $supplier->email ?? '—' }}</dd>
                    </div>
                    @if ($supplier->notes)
                        <div>
                            <dt class="text-xs font-medium text-ink-muted">Notes</dt>
                            <dd class="mt-0.5 text-ink-secondary">{{ $supplier->notes }}</dd>
                        </div>
                    @endif
                </dl>
            </x-card>

            <x-card title="Billing Address">
                @if ($billingAddress)
                    <address class="not-italic text-sm text-ink-secondary space-y-1">
                        <p class="font-medium text-ink">{{ $billingAddress->address_line_1 }}</p>
                        @if ($billingAddress->address_line_2)
                            <p>{{ $billingAddress->address_line_2 }}</p>
                        @endif
                        <p>{{ $billingAddress->city }}, {{ $billingAddress->state }} {{ $billingAddress->postal_code }}</p>
                        <p class="text-xs text-ink-muted">
                            State Code: <span class="font-mono text-ink">{{ $billingAddress->state_code ?? '—' }}</span> · {{ $billingAddress->country }}
                        </p>
                    </address>
                @else
                    <p class="text-sm text-ink-muted">No billing address recorded.</p>
                @endif
            </x-card>

            <x-card title="Shipping Address">
                @if ($shippingAddress)
                    <address class="not-italic text-sm text-ink-secondary space-y-1">
                        <p class="font-medium text-ink">{{ $shippingAddress->address_line_1 }}</p>
                        @if ($shippingAddress->address_line_2)
                            <p>{{ $shippingAddress->address_line_2 }}</p>
                        @endif
                        <p>{{ $shippingAddress->city }}, {{ $shippingAddress->state }} {{ $shippingAddress->postal_code }}</p>
                        <p class="text-xs text-ink-muted">
                            State Code: <span class="font-mono text-ink">{{ $shippingAddress->state_code ?? '—' }}</span> · {{ $shippingAddress->country }}
                        </p>
                    </address>
                @else
                    <p class="text-sm text-ink-muted">No shipping address recorded.</p>
                @endif
            </x-card>
        </div>

        <x-card title="Supplier Purchase Ledger" subtitle="Chronological purchase invoices and purchase returns." padding="none">
            @if ($ledgerEntries->isEmpty())
                <x-empty-state icon="file-text" title="No purchase ledger entries" description="Purchase invoices and returns for this supplier will appear here chronologically." />
            @else
                <x-table>
                    <x-slot:head>
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Document Type</th>
                        <th class="px-5 py-3">Document #</th>
                        <th class="px-5 py-3">Supplier Ref</th>
                        <th class="px-5 py-3">Branch</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Taxable</th>
                        <th class="px-5 py-3 text-right">GST</th>
                        <th class="px-5 py-3 text-right">Document Total</th>
                    </x-slot:head>

                    @foreach ($ledgerEntries as $entry)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="px-5 py-3.5 font-mono text-xs text-ink-secondary">
                                {{ $entry['date']?->format('d M Y') ?? '—' }}
                            </td>
                            <td class="px-5 py-3.5">
                                <x-badge :variant="$entry['variant']">{{ $entry['type'] }}</x-badge>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs font-medium text-ink">{{ $entry['number'] }}</td>
                            <td class="px-5 py-3.5 font-mono text-xs text-ink-muted">{{ $entry['reference'] ?? '—' }}</td>
                            <td class="px-5 py-3.5 text-ink-secondary">{{ $entry['branch'] }}</td>
                            <td class="px-5 py-3.5">
                                <x-badge :variant="$entry['status'] === 'posted' ? 'success' : ($entry['status'] === 'cancelled' ? 'danger' : 'neutral')">
                                    {{ ucfirst($entry['status']) }}
                                </x-badge>
                            </td>
                            <td class="px-5 py-3.5 text-right font-mono tabular-nums text-ink-secondary">
                                ₹{{ number_format($entry['taxable_amount'], 2) }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-mono tabular-nums text-ink-secondary">
                                ₹{{ number_format($entry['total_tax'], 2) }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-mono tabular-nums font-medium {{ $entry['is_return'] ? 'text-amber-700' : 'text-ink' }}">
                                {{ $entry['is_return'] ? '−' : '' }}₹{{ number_format($entry['total_amount'], 2) }}
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </x-card>
    </div>
@endsection
