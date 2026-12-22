@extends('layouts.app')

@section('title', 'Warehouses')

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}" class="text-ink-muted hover:text-ink">Dashboard</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">Warehouses</span>
@endsection

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-ink">Warehouses</h1>
                <p class="mt-0.5 text-xs text-ink-muted">Storage locations scoped to your accessible branches.</p>
            </div>
            @can('warehouses.create')
                <x-button href="{{ route('warehouses.create') }}">
                    <x-lucide-plus class="w-4 h-4" stroke-width="1.5" />
                    New Warehouse
                </x-button>
            @endcan
        </div>

        <x-card padding="compact">
            <form method="GET" action="{{ route('warehouses.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[200px]">
                    <x-input name="search" label="Search" :value="request('search')" placeholder="Name, code, address..." />
                </div>
                <div class="w-48">
                    <x-select
                        name="branch_id"
                        label="Branch"
                        placeholder="All accessible"
                        :selected="request('branch_id')"
                        :options="$branches->pluck('name', 'id')->all()"
                    />
                </div>
                <x-button type="submit" variant="secondary">Filter</x-button>
                @if (request()->hasAny(['search', 'branch_id']))
                    <x-button href="{{ route('warehouses.index') }}" variant="ghost">Clear</x-button>
                @endif
            </form>
        </x-card>

        <x-card padding="none">
            @if ($warehouses->isEmpty())
                <x-empty-state icon="warehouse" title="No warehouses found" description="Create a warehouse under a branch to store inventory." />
            @else
                <x-table>
                    <x-slot:head>
                        <th class="px-4 py-3">Warehouse</th>
                        <th class="px-4 py-3">Branch</th>
                        <th class="px-4 py-3">Address</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </x-slot:head>
                    @foreach ($warehouses as $wh)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('warehouses.show', $wh) }}" class="font-medium text-ink hover:text-accent-strong">
                                        {{ $wh->name }}
                                    </a>
                                    @if ($wh->is_default)
                                        <x-badge variant="info">Default</x-badge>
                                    @endif
                                </div>
                                <div class="text-xs font-mono text-ink-muted">{{ $wh->code }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-ink">{{ $wh->branch?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs text-ink-muted">{{ $wh->address ?: '—' }}</td>
                            <td class="px-4 py-3">
                                <x-badge :variant="$wh->is_active ? 'success' : 'neutral'" :dot="true">
                                    {{ $wh->is_active ? 'Active' : 'Inactive' }}
                                </x-badge>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <x-button href="{{ route('warehouses.show', $wh) }}" variant="ghost" size="sm">View</x-button>
                                    @can('update', $wh)
                                        <x-button href="{{ route('warehouses.edit', $wh) }}" variant="ghost" size="sm">Edit</x-button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-table>
                <div class="px-4 pb-4">
                    <x-pagination :paginator="$warehouses" />
                </div>
            @endif
        </x-card>
    </div>
@endsection
