@extends('layouts.app')

@section('title', 'GST Rates')

@section('breadcrumbs')
    <span class="text-ink font-medium">GST Rates</span>
@endsection

@section('header')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">GST Tax Slabs</h1>
            <p class="mt-1 text-sm text-ink-muted">Configure CGST, SGST, IGST, and Cess rates for products.</p>
        </div>
        <div class="flex items-center gap-2">
            <x-button :href="route('hsn-codes.index')" variant="secondary">
                <x-lucide-hash class="w-4 h-4" stroke-width="1.5" />
                <span>HSN codes</span>
            </x-button>
            @can('gst_rates.create')
                <x-button :href="route('gst-rates.create')">
                    <x-lucide-plus class="w-4 h-4" stroke-width="1.75" />
                    <span>New GST rate</span>
                </x-button>
            @endcan
        </div>
    </div>
@endsection

@section('content')
    <x-card padding="none">
        <div class="p-4 border-b border-border">
            <form method="GET" action="{{ route('gst-rates.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <x-input name="search" :value="$search" placeholder="Search rate name...">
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
                        <x-button :href="route('gst-rates.index')" variant="ghost">Reset</x-button>
                    @endif
                </div>
            </form>
        </div>

        @if ($gstRates->isEmpty())
            <x-empty-state icon="percent" title="No GST rates found" description="Create GST slabs like 0%, 5%, 12%, 18%, or 28%." />
        @else
            <x-table>
                <x-slot:head>
                    <th class="px-5 py-3">Slab Name</th>
                    <th class="px-5 py-3 text-right">CGST %</th>
                    <th class="px-5 py-3 text-right">SGST %</th>
                    <th class="px-5 py-3 text-right">IGST %</th>
                    <th class="px-5 py-3 text-right">Cess %</th>
                    <th class="px-5 py-3 text-right">Products</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </x-slot:head>

                @foreach ($gstRates as $gstRate)
                    <tr class="hover:bg-slate-50/60 transition-colors">
                        <td class="px-5 py-3.5 font-medium text-ink">{{ $gstRate->name }}</td>
                        <td class="px-5 py-3.5 text-right font-mono tabular-nums">{{ number_format((float) $gstRate->cgst_rate, 2) }}%</td>
                        <td class="px-5 py-3.5 text-right font-mono tabular-nums">{{ number_format((float) $gstRate->sgst_rate, 2) }}%</td>
                        <td class="px-5 py-3.5 text-right font-mono tabular-nums font-medium text-ink">{{ number_format((float) $gstRate->igst_rate, 2) }}%</td>
                        <td class="px-5 py-3.5 text-right font-mono tabular-nums">{{ number_format((float) $gstRate->cess_rate, 2) }}%</td>
                        <td class="px-5 py-3.5 text-right tabular-nums">{{ $gstRate->products_count }}</td>
                        <td class="px-5 py-3.5">
                            <x-badge :variant="$gstRate->is_active ? 'success' : 'neutral'" dot>
                                {{ $gstRate->is_active ? 'Active' : 'Inactive' }}
                            </x-badge>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="inline-flex items-center justify-end gap-1">
                                @can('gst_rates.edit')
                                    <x-button :href="route('gst-rates.edit', $gstRate)" variant="ghost" size="sm" title="Edit">
                                        <x-lucide-pencil class="w-3.5 h-3.5" stroke-width="1.5" />
                                    </x-button>
                                @endcan
                                @can('gst_rates.delete')
                                    <form method="POST" action="{{ route('gst-rates.destroy', $gstRate) }}" onsubmit="return confirm('Delete this GST rate?');">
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

            @if ($gstRates->hasPages())
                <div class="px-5 pb-4">
                    <x-pagination :paginator="$gstRates" />
                </div>
            @endif
        @endif
    </x-card>
@endsection
