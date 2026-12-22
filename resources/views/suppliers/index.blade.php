@extends('layouts.app')

@section('title', 'Suppliers')

@section('breadcrumbs')
    <span class="text-ink font-medium">Suppliers</span>
@endsection

@section('header')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">Suppliers</h1>
            <p class="mt-1 text-sm text-ink-muted">Manage vendors, GSTINs, billing/shipping addresses, and purchase ledgers.</p>
        </div>
        @can('suppliers.create')
            <x-button :href="route('suppliers.create')">
                <x-lucide-plus class="w-4 h-4" stroke-width="1.75" />
                <span>New supplier</span>
            </x-button>
        @endcan
    </div>
@endsection

@section('content')
    <x-card padding="none">
        <div class="p-4 border-b border-border">
            <form method="GET" action="{{ route('suppliers.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <x-input name="search" :value="$search" placeholder="Search name, company, GSTIN, phone...">
                    <x-slot:leading>
                        <x-lucide-search class="w-4 h-4" stroke-width="1.5" />
                    </x-slot:leading>
                </x-input>

                <x-input name="state" :value="$state" placeholder="Filter by state..." />

                <x-select
                    name="status"
                    placeholder="All statuses"
                    :options="['active' => 'Active', 'inactive' => 'Inactive']"
                    :selected="$status"
                />

                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="secondary" class="flex-1 sm:flex-none">Filter</x-button>
                    @if ($search !== '' || $state !== '' || $status !== '')
                        <x-button :href="route('suppliers.index')" variant="ghost">Reset</x-button>
                    @endif
                </div>
            </form>
        </div>

        @if ($suppliers->isEmpty())
            <x-empty-state icon="truck" title="No suppliers found" description="Add your wholesale suppliers with GSTIN and state details.">
                @can('suppliers.create')
                    <x-slot:action>
                        <x-button :href="route('suppliers.create')" size="sm">Add supplier</x-button>
                    </x-slot:action>
                @endcan
            </x-empty-state>
        @else
            <x-table>
                <x-slot:head>
                    <th class="px-5 py-3">Supplier / Company</th>
                    <th class="px-5 py-3">GSTIN</th>
                    <th class="px-5 py-3">Contact</th>
                    <th class="px-5 py-3">State</th>
                    <th class="px-5 py-3 text-right">Invoices</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </x-slot:head>

                @foreach ($suppliers as $supplier)
                    @php
                        $primaryAddress = $supplier->addresses->firstWhere('is_default', true) ?? $supplier->addresses->first();
                    @endphp
                    <tr class="hover:bg-slate-50/60 transition-colors">
                        <td class="px-5 py-3.5">
                            <a href="{{ route('suppliers.show', $supplier) }}" class="font-medium text-ink hover:text-accent-strong transition-colors">
                                {{ $supplier->name }}
                            </a>
                            @if ($supplier->company_name)
                                <div class="text-xs text-ink-muted">{{ $supplier->company_name }}</div>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 font-mono text-xs text-ink">{{ $supplier->gstin ?? 'Unregistered' }}</td>
                        <td class="px-5 py-3.5 text-xs">
                            <span class="block text-ink">{{ $supplier->phone ?? '—' }}</span>
                            <span class="block text-ink-muted">{{ $supplier->email ?? '' }}</span>
                        </td>
                        <td class="px-5 py-3.5 text-ink-secondary">
                            @if ($primaryAddress)
                                {{ $primaryAddress->state }}
                                @if ($primaryAddress->state_code)
                                    <span class="font-mono text-xs text-ink-muted">({{ $primaryAddress->state_code }})</span>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-right tabular-nums">{{ $supplier->purchase_invoices_count }}</td>
                        <td class="px-5 py-3.5">
                            <x-badge :variant="$supplier->is_active ? 'success' : 'neutral'" dot>
                                {{ $supplier->is_active ? 'Active' : 'Inactive' }}
                            </x-badge>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="inline-flex items-center justify-end gap-1">
                                <x-button :href="route('suppliers.show', $supplier)" variant="ghost" size="sm" title="View ledger">
                                    <x-lucide-eye class="w-3.5 h-3.5" stroke-width="1.5" />
                                </x-button>
                                @can('suppliers.edit')
                                    <x-button :href="route('suppliers.edit', $supplier)" variant="ghost" size="sm" title="Edit">
                                        <x-lucide-pencil class="w-3.5 h-3.5" stroke-width="1.5" />
                                    </x-button>
                                @endcan
                                @can('suppliers.delete')
                                    <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}" onsubmit="return confirm('Delete this supplier?');">
                                        @csrf
                                        @method('DELETE')
                                        <x-button type="submit" variant="ghost" size="sm" class="text-red-700 hover:bg-red-50 hover:text-red-800" title="Delete">
                                            <x-lucide-trash-2 class="w-3.5 h-3.5" stroke-width="1.5" />
                                        </x-button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-table>

            @if ($suppliers->hasPages())
                <div class="px-5 pb-4">
                    <x-pagination :paginator="$suppliers" />
                </div>
            @endif
        @endif
    </x-card>
@endsection
