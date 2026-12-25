@extends('layouts.app')

@section('title', $product->name)

@section('breadcrumbs')
    <a href="{{ route('products.index') }}" class="text-ink-muted hover:text-ink transition-colors">Products</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">{{ $product->name }}</span>
@endsection

@section('header')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-xl font-semibold text-ink tracking-tight">{{ $product->name }}</h1>
                <x-badge :variant="$product->is_active ? 'success' : 'neutral'" dot>
                    {{ $product->is_active ? 'Active' : 'Inactive' }}
                </x-badge>
            </div>
            <p class="mt-1 text-sm text-ink-muted font-mono">SKU: {{ $product->sku }}</p>
        </div>
        <div class="flex items-center gap-2">
            <x-button :href="route('products.index')" variant="secondary">Back</x-button>
            @if ($product->barcode)
                <x-button :href="route('products.labels', ['ids' => [$product->id]])" variant="secondary">
                    <x-lucide-printer class="w-4 h-4" stroke-width="1.5" />
                    <span>Print Label</span>
                </x-button>
            @endif
            @can('products.edit')
                <x-button :href="route('products.edit', $product)">
                    <x-lucide-pencil class="w-4 h-4" stroke-width="1.5" />
                    <span>Edit</span>
                </x-button>
            @endcan
        </div>
    </div>
@endsection

@section('content')
    <div class="space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-stat-card label="Purchase price" :value="'₹' . number_format((float) $product->purchase_price, 2)" mono />
            <x-stat-card label="Wholesale / Selling price" :value="'₹' . number_format((float) $product->selling_price, 2)" mono />
            <x-stat-card label="Reorder level" :value="number_format((float) $product->reorder_level, 2) . ' ' . ($product->unit?->short_name ?? '')" mono />
            <x-stat-card
                label="Total stock on hand"
                :value="$product->track_inventory ? number_format($totalStock, 2) . ' ' . ($product->unit?->short_name ?? '') : 'Not tracked'"
                mono
            />
        </div>

        <x-card title="Specifications & Tax Classification">
            <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 text-sm">
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Category</dt>
                    <dd class="mt-1 text-ink">{{ $product->category?->name ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Product type</dt>
                    <dd class="mt-1 text-ink">{{ ucfirst($product->product_type->value) }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Unit</dt>
                    <dd class="mt-1 text-ink">{{ $product->unit?->name ?? '—' }} ({{ $product->unit?->short_name ?? '—' }})</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-muted">HSN / SAC code</dt>
                    <dd class="mt-1 font-mono text-ink">{{ $product->hsnCode?->code ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-muted">GST slab</dt>
                    <dd class="mt-1 text-ink">
                        @if ($product->gstRate)
                            {{ $product->gstRate->name }} (CGST {{ $product->gstRate->cgst_rate }}% + SGST {{ $product->gstRate->sgst_rate }}% / IGST {{ $product->gstRate->igst_rate }}%)
                        @else
                            —
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Barcode / MRP</dt>
                    <dd class="mt-1 font-mono text-ink">
                        {{ $product->barcode ?? '—' }}
                        @if ($product->barcode)
                            <span class="text-xs text-ink-muted font-sans">({{ $product->barcode_format ?? 'CODE_128' }} · {{ ucfirst($product->barcode_source ?? 'system') }})</span>
                        @endif
                        @if ($product->mrp)
                            · MRP ₹{{ number_format((float) $product->mrp, 2) }}
                        @endif
                    </dd>
                    @if ($barcodeSvg)
                        <div class="mt-3 inline-flex flex-col items-center rounded-lg border border-border bg-white p-2.5">
                            <div class="max-w-full overflow-x-auto">{!! $barcodeSvg !!}</div>
                            <span class="mt-1 text-xs font-mono text-ink-secondary">{{ $product->barcode }}</span>
                        </div>
                    @endif
                </div>
                @if ($product->description)
                    <div class="sm:col-span-2 lg:col-span-3">
                        <dt class="text-xs font-medium text-ink-muted">Description</dt>
                        <dd class="mt-1 text-ink-secondary">{{ $product->description }}</dd>
                    </div>
                @endif
            </dl>
        </x-card>

        @if ($product->track_inventory)
            <x-card title="Warehouse stock breakdown" padding="none">
                @if ($product->stocks->isEmpty())
                    <x-empty-state icon="boxes" title="No warehouse stock recorded" description="Stock quantities will appear here once purchases or adjustments are posted." />
                @else
                    <x-table>
                        <x-slot:head>
                            <th class="px-5 py-3">Warehouse</th>
                            <th class="px-5 py-3">Branch</th>
                            <th class="px-5 py-3 text-right">Quantity</th>
                            <th class="px-5 py-3 text-right">Avg Cost</th>
                        </x-slot:head>
                        @foreach ($product->stocks as $stock)
                            <tr>
                                <td class="px-5 py-3 font-medium text-ink">{{ $stock->warehouse?->name ?? '—' }}</td>
                                <td class="px-5 py-3 text-ink-secondary">{{ $stock->warehouse?->branch?->name ?? '—' }}</td>
                                <td class="px-5 py-3 text-right font-mono tabular-nums">
                                    {{ number_format((float) $stock->quantity, 2) }} {{ $product->unit?->short_name ?? '' }}
                                </td>
                                <td class="px-5 py-3 text-right font-mono tabular-nums">₹{{ number_format((float) $stock->avg_cost, 2) }}</td>
                            </tr>
                        @endforeach
                    </x-table>
                @endif
            </x-card>
        @endif
    </div>
@endsection
