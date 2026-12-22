@extends('layouts.app')

@section('title', 'Customers')

@section('breadcrumbs')
    <span class="text-ink font-medium">Customers</span>
@endsection

@section('header')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">Customers</h1>
            <p class="mt-1 text-sm text-ink-muted">Manage B2B buyers, GSTINs, billing/shipping addresses, and sales ledgers.</p>
        </div>
        @can('customers.create')
            <x-button :href="route('customers.create')">
                <x-lucide-plus class="w-4 h-4" stroke-width="1.75" />
                <span>New customer</span>
            </x-button>
        @endcan
    </div>
@endsection

@section('content')
    <x-card padding="none">
        <div class="p-4 border-b border-border">
            <form method="GET" action="{{ route('customers.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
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
                        <x-button :href="route('customers.index')" variant="ghost">Reset</x-button>
                    @endif
                </div>
            </form>
        </div>

        @if ($customers->isEmpty())
            <x-empty-state icon="users" title="No customers found" description="Add your wholesale customers with GSTIN and state details.">
                @can('customers.create')
                    <x-slot:action>
                        <x-button :href="route('customers.create')" size="sm">Add customer</x-button>
                    </x-slot:action>
                @endcan
            </x-empty-state>
        @else
            <x-table>
                <x-slot:head>
                    <th class="px-5 py-3">Customer / Company</th>
                    <th class="px-5 py-3">GSTIN</th>
                    <th class="px-5 py-3">Contact</th>
                    <th class="px-5 py-3">State</th>
                    <th class="px-5 py-3 text-right">Invoices</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </x-slot:head>

                @foreach ($customers as $customer)
                    @php
                        $primaryAddress = $customer->addresses->firstWhere('is_default', true) ?? $customer->addresses->first();
                    @endphp
                    <tr class="hover:bg-slate-50/60 transition-colors">
                        <td class="px-5 py-3.5">
                            <a href="{{ route('customers.show', $customer) }}" class="font-medium text-ink hover:text-accent-strong transition-colors">
                                {{ $customer->name }}
                            </a>
                            @if ($customer->company_name)
                                <div class="text-xs text-ink-muted">{{ $customer->company_name }}</div>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 font-mono text-xs text-ink">{{ $customer->gstin ?? 'Unregistered' }}</td>
                        <td class="px-5 py-3.5 text-xs">
                            <span class="block text-ink">{{ $customer->phone ?? '—' }}</span>
                            <span class="block text-ink-muted">{{ $customer->email ?? '' }}</span>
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
                        <td class="px-5 py-3.5 text-right tabular-nums">{{ $customer->sales_invoices_count }}</td>
                        <td class="px-5 py-3.5">
                            <x-badge :variant="$customer->is_active ? 'success' : 'neutral'" dot>
                                {{ $customer->is_active ? 'Active' : 'Inactive' }}
                            </x-badge>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="inline-flex items-center justify-end gap-1">
                                <x-button :href="route('customers.show', $customer)" variant="ghost" size="sm" title="View ledger">
                                    <x-lucide-eye class="w-3.5 h-3.5" stroke-width="1.5" />
                                </x-button>
                                @can('customers.edit')
                                    <x-button :href="route('customers.edit', $customer)" variant="ghost" size="sm" title="Edit">
                                        <x-lucide-pencil class="w-3.5 h-3.5" stroke-width="1.5" />
                                    </x-button>
                                @endcan
                                @can('customers.delete')
                                    <form method="POST" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm('Delete this customer?');">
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

            @if ($customers->hasPages())
                <div class="px-5 pb-4">
                    <x-pagination :paginator="$customers" />
                </div>
            @endif
        @endif
    </x-card>
@endsection
