@extends('layouts.app')

@section('title', 'Products')

@section('breadcrumbs')
    <span class="text-ink font-medium">Products</span>
@endsection

@section('header')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">Products</h1>
            <p class="mt-1 text-sm text-ink-muted">Manage SKUs, wholesale pricing, HSN/GST mapping, and reorder thresholds.</p>
        </div>
        @can('products.create')
            <x-button :href="route('products.create')">
                <x-lucide-plus class="w-4 h-4" stroke-width="1.75" />
                <span>New product</span>
            </x-button>
        @endcan
    </div>
@endsection

@section('content')
    @php
        $pageProductIds = $products->pluck('id')->values()->all();
    @endphp
    <x-card
        padding="none"
        x-data="{
            selectedIds: [],
            pageIds: @js($pageProductIds),
            get allSelected() {
                return this.pageIds.length > 0 && this.pageIds.every(id => this.selectedIds.includes(id));
            },
            toggleAll(checked) {
                if (checked) {
                    this.selectedIds = [...new Set([...this.selectedIds, ...this.pageIds])];
                } else {
                    this.selectedIds = this.selectedIds.filter(id => !this.pageIds.includes(id));
                }
            }
        }"
    >
        <div class="p-4 border-b border-border space-y-3">
            <form method="GET" action="{{ route('products.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <x-input name="search" :value="$search" placeholder="Search name, SKU, barcode...">
                    <x-slot:leading>
                        <x-lucide-search class="w-4 h-4" stroke-width="1.5" />
                    </x-slot:leading>
                </x-input>

                <x-select name="category_id" placeholder="All categories">
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $categoryId === (string) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </x-select>

                <x-select name="product_type" placeholder="All types">
                    @foreach ($productTypes as $type)
                        <option value="{{ $type->value }}" @selected($productType === $type->value)>
                            {{ ucfirst($type->value) }}
                        </option>
                    @endforeach
                </x-select>

                <x-select
                    name="status"
                    placeholder="All statuses"
                    :options="['active' => 'Active', 'inactive' => 'Inactive']"
                    :selected="$status"
                />

                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="secondary" class="flex-1 sm:flex-none">Filter</x-button>
                    @if ($search !== '' || $categoryId !== '' || $productType !== '' || $status !== '')
                        <x-button :href="route('products.index')" variant="ghost">Reset</x-button>
                    @endif
                </div>
            </form>

            @if (!$products->isEmpty())
                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-border/60">
                    <span class="text-xs text-ink-muted" x-text="selectedIds.length ? selectedIds.length + ' product(s) selected' : 'Select products to print barcode labels'"></span>
                    <form method="GET" action="{{ route('products.labels') }}" class="inline-flex items-center">
                        <template x-for="id in selectedIds" :key="id">
                            <input type="hidden" name="ids[]" :value="id" />
                        </template>
                        <button
                            type="submit"
                            :disabled="selectedIds.length === 0"
                            class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg border border-border bg-surface text-xs font-medium text-ink hover:bg-slate-50 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                        >
                            <x-lucide-printer class="w-3.5 h-3.5" stroke-width="1.5" />
                            <span>Print Barcodes</span>
                        </button>
                    </form>
                </div>
            @endif
        </div>

        @if ($products->isEmpty())
            <x-empty-state
                icon="package"
                title="No products found"
                description="Add products with SKU, unit, HSN code, and GST slab to start trading."
            >
                @can('products.create')
                    <x-slot:action>
                        <x-button :href="route('products.create')" size="sm">Add product</x-button>
                    </x-slot:action>
                @endcan
            </x-empty-state>
        @else
            <x-table>
                <x-slot:head>
                    <th class="px-4 py-3 w-10">
                        <input
                            type="checkbox"
                            aria-label="Select all products"
                            :checked="allSelected"
                            @change="toggleAll($event.target.checked)"
                            class="w-4 h-4 rounded border-border text-accent-strong focus:ring-emerald-600/20"
                        />
                    </th>
                    <th class="px-5 py-3">SKU</th>
                    <th class="px-5 py-3">Product</th>
                    <th class="px-5 py-3">Category</th>
                    <th class="px-5 py-3">HSN / GST</th>
                    <th class="px-5 py-3 text-right">Purchase</th>
                    <th class="px-5 py-3 text-right">Wholesale</th>
                    <th class="px-5 py-3 text-right">Stock</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </x-slot:head>

                @foreach ($products as $product)
                    @php
                        $stockQty = (float) ($product->total_stock ?? 0);
                        $isLow = $product->track_inventory && $stockQty <= (float) $product->reorder_level;
                    @endphp
                    <tr class="hover:bg-slate-50/60 transition-colors">
                        <td class="px-4 py-3.5">
                            <input
                                type="checkbox"
                                value="{{ $product->id }}"
                                x-model.number="selectedIds"
                                aria-label="Select {{ $product->name }}"
                                class="w-4 h-4 rounded border-border text-accent-strong focus:ring-emerald-600/20"
                            />
                        </td>
                        <td class="px-5 py-3.5 font-mono text-xs font-medium text-ink">{{ $product->sku }}</td>
                        <td class="px-5 py-3.5">
                            <a href="{{ route('products.show', $product) }}" class="font-medium text-ink hover:text-accent-strong transition-colors">
                                {{ $product->name }}
                            </a>
                            <div class="text-xs text-ink-muted">
                                {{ ucfirst($product->product_type->value) }} · {{ $product->unit?->short_name ?? '—' }}
                            </div>
                        </td>
                        <td class="px-5 py-3.5 text-ink-secondary">{{ $product->category?->name ?? '—' }}</td>
                        <td class="px-5 py-3.5 text-xs">
                            <span class="font-mono text-ink">{{ $product->hsnCode?->code ?? '—' }}</span>
                            <span class="block text-ink-muted">{{ $product->gstRate?->name ?? 'No GST' }}</span>
                        </td>
                        <td class="px-5 py-3.5 text-right font-mono tabular-nums text-ink-secondary">
                            ₹{{ number_format((float) $product->purchase_price, 2) }}
                        </td>
                        <td class="px-5 py-3.5 text-right font-mono tabular-nums font-medium text-ink">
                            ₹{{ number_format((float) $product->selling_price, 2) }}
                        </td>
                        <td class="px-5 py-3.5 text-right font-mono tabular-nums">
                            @if ($product->track_inventory)
                                <span @class(['font-medium', 'text-amber-700' => $isLow, 'text-ink' => !$isLow])>
                                    {{ number_format($stockQty, 2) }}
                                </span>
                            @else
                                <span class="text-ink-muted">—</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5">
                            <x-badge :variant="$product->is_active ? 'success' : 'neutral'" dot>
                                {{ $product->is_active ? 'Active' : 'Inactive' }}
                            </x-badge>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="inline-flex items-center justify-end gap-1">
                                <x-button :href="route('products.show', $product)" variant="ghost" size="sm" title="View">
                                    <x-lucide-eye class="w-3.5 h-3.5" stroke-width="1.5" />
                                </x-button>
                                @can('products.edit')
                                    <x-button :href="route('products.edit', $product)" variant="ghost" size="sm" title="Edit">
                                        <x-lucide-pencil class="w-3.5 h-3.5" stroke-width="1.5" />
                                    </x-button>
                                @endcan
                                @can('products.delete')
                                    <form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Delete this product?');">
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

            @if ($products->hasPages())
                <div class="px-5 pb-4">
                    <x-pagination :paginator="$products" />
                </div>
            @endif
        @endif
    </x-card>
@endsection
