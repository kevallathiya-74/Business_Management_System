@extends('layouts.app')

@section('title', 'Units')

@section('breadcrumbs')
    <span class="text-ink font-medium">Units</span>
@endsection

@section('header')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">Units of measure</h1>
            <p class="mt-1 text-sm text-ink-muted">Standardized quantity units for inventory and invoicing.</p>
        </div>
        @can('units.create')
            <x-button :href="route('units.create')">
                <x-lucide-plus class="w-4 h-4" stroke-width="1.75" />
                <span>New unit</span>
            </x-button>
        @endcan
    </div>
@endsection

@section('content')
    <x-card padding="none">
        <div class="p-4 border-b border-border">
            <form method="GET" action="{{ route('units.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <x-input name="search" :value="$search" placeholder="Search name or short name...">
                    <x-slot:leading>
                        <x-lucide-search class="w-4 h-4" stroke-width="1.5" />
                    </x-slot:leading>
                </x-input>

                <x-select
                    name="status"
                    placeholder="All statuses"
                    :options="['active' => 'Active', 'inactive' => 'Inactive']"
                    :selected="$status"
                />

                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="secondary">Filter</x-button>
                    @if ($search !== '' || $status !== '')
                        <x-button :href="route('units.index')" variant="ghost">Reset</x-button>
                    @endif
                </div>
            </form>
        </div>

        @if ($units->isEmpty())
            <x-empty-state icon="scale" title="No units found" description="Add units like Pieces (PCS), Kilograms (KG), or Boxes (BOX)." />
        @else
            <x-table>
                <x-slot:head>
                    <th class="px-5 py-3">Unit Name</th>
                    <th class="px-5 py-3">Short Name</th>
                    <th class="px-5 py-3">Decimals</th>
                    <th class="px-5 py-3 text-right">Products</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </x-slot:head>

                @foreach ($units as $unit)
                    <tr class="hover:bg-slate-50/60 transition-colors">
                        <td class="px-5 py-3.5 font-medium text-ink">{{ $unit->name }}</td>
                        <td class="px-5 py-3.5 font-mono text-xs text-ink">{{ $unit->short_name }}</td>
                        <td class="px-5 py-3.5 text-ink-secondary">{{ $unit->allow_decimal ? 'Allowed' : 'Integer only' }}</td>
                        <td class="px-5 py-3.5 text-right tabular-nums">{{ $unit->products_count }}</td>
                        <td class="px-5 py-3.5">
                            <x-badge :variant="$unit->is_active ? 'success' : 'neutral'" dot>
                                {{ $unit->is_active ? 'Active' : 'Inactive' }}
                            </x-badge>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="inline-flex items-center justify-end gap-1">
                                @can('units.edit')
                                    <x-button :href="route('units.edit', $unit)" variant="ghost" size="sm" title="Edit">
                                        <x-lucide-pencil class="w-3.5 h-3.5" stroke-width="1.5" />
                                    </x-button>
                                @endcan
                                @can('units.delete')
                                    <form method="POST" action="{{ route('units.destroy', $unit) }}" onsubmit="return confirm('Delete this unit?');">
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

            @if ($units->hasPages())
                <div class="px-5 pb-4">
                    <x-pagination :paginator="$units" />
                </div>
            @endif
        @endif
    </x-card>
@endsection
