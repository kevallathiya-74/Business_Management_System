@extends('layouts.app')

@section('title', 'HSN Codes')

@section('breadcrumbs')
    <span class="text-ink font-medium">HSN Codes</span>
@endsection

@section('header')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">HSN / SAC Codes</h1>
            <p class="mt-1 text-sm text-ink-muted">Harmonized System of Nomenclature codes for GST classification.</p>
        </div>
        <div class="flex items-center gap-2">
            <x-button :href="route('gst-rates.index')" variant="secondary">
                <x-lucide-percent class="w-4 h-4" stroke-width="1.5" />
                <span>GST rates</span>
            </x-button>
            @can('hsn_codes.create')
                <x-button :href="route('hsn-codes.create')">
                    <x-lucide-plus class="w-4 h-4" stroke-width="1.75" />
                    <span>New HSN code</span>
                </x-button>
            @endcan
        </div>
    </div>
@endsection

@section('content')
    <x-card padding="none">
        <div class="p-4 border-b border-border">
            <form method="GET" action="{{ route('hsn-codes.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <x-input name="search" :value="$search" placeholder="Search HSN code or description...">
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
                        <x-button :href="route('hsn-codes.index')" variant="ghost">Reset</x-button>
                    @endif
                </div>
            </form>
        </div>

        @if ($hsnCodes->isEmpty())
            <x-empty-state icon="hash" title="No HSN codes found" description="Add HSN or SAC codes used across your product catalog." />
        @else
            <x-table>
                <x-slot:head>
                    <th class="px-5 py-3">HSN / SAC Code</th>
                    <th class="px-5 py-3">Description</th>
                    <th class="px-5 py-3 text-right">Products</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </x-slot:head>

                @foreach ($hsnCodes as $hsnCode)
                    <tr class="hover:bg-slate-50/60 transition-colors">
                        <td class="px-5 py-3.5 font-mono font-medium text-ink">{{ $hsnCode->code }}</td>
                        <td class="px-5 py-3.5 text-ink-secondary">{{ $hsnCode->description ?? '—' }}</td>
                        <td class="px-5 py-3.5 text-right tabular-nums">{{ $hsnCode->products_count }}</td>
                        <td class="px-5 py-3.5">
                            <x-badge :variant="$hsnCode->is_active ? 'success' : 'neutral'" dot>
                                {{ $hsnCode->is_active ? 'Active' : 'Inactive' }}
                            </x-badge>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="inline-flex items-center justify-end gap-1">
                                @can('hsn_codes.edit')
                                    <x-button :href="route('hsn-codes.edit', $hsnCode)" variant="ghost" size="sm" title="Edit">
                                        <x-lucide-pencil class="w-3.5 h-3.5" stroke-width="1.5" />
                                    </x-button>
                                @endcan
                                @can('hsn_codes.delete')
                                    <form method="POST" action="{{ route('hsn-codes.destroy', $hsnCode) }}" onsubmit="return confirm('Delete this HSN code?');">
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

            @if ($hsnCodes->hasPages())
                <div class="px-5 pb-4">
                    <x-pagination :paginator="$hsnCodes" />
                </div>
            @endif
        @endif
    </x-card>
@endsection
