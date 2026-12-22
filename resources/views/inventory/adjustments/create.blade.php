@extends('layouts.app')

@section('title', 'New Stock Adjustment')

@section('breadcrumbs')
    <a href="{{ route('stocks.index') }}" class="hover:text-ink">Inventory</a>
    <span>/</span>
    <a href="{{ route('stock-adjustments.index') }}" class="hover:text-ink">Stock adjustments</a>
    <span>/</span>
    <span class="text-ink font-medium">Create</span>
@endsection

@section('content')
    @php
        $initialItems = old('items', [['product_id' => '', 'quantity_change' => '', 'unit_cost' => '', 'notes' => '']]);
    @endphp

    <div
        class="space-y-6"
        x-data="{
            warehouseId: '{{ old('warehouse_id', $warehouses->first()?->id ?? '') }}',
            snapshot: @js($stockSnapshot),
            products: @js($products->mapWithKeys(fn ($p) => [$p->id => ['purchase_price' => (float) $p->purchase_price, 'unit' => $p->unit?->short_name ?? '']])),
            items: @js(array_values($initialItems)),
            addItem() {
                this.items.push({ product_id: '', quantity_change: '', unit_cost: '', notes: '' });
            },
            removeItem(index) {
                if (this.items.length > 1) {
                    this.items.splice(index, 1);
                }
            },
            currentQty(productId) {
                if (!this.warehouseId || !productId) return 0;
                const key = this.warehouseId + ':' + productId;
                return this.snapshot[key] ? this.snapshot[key].quantity : 0;
            },
            onProductChange(item) {
                if (!item.product_id) return;
                const key = this.warehouseId + ':' + item.product_id;
                if (this.snapshot[key] && this.snapshot[key].avg_cost > 0) {
                    item.unit_cost = this.snapshot[key].avg_cost;
                } else if (this.products[item.product_id]) {
                    item.unit_cost = this.products[item.product_id].purchase_price;
                }
            }
        }"
    >
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-ink">New stock adjustment</h1>
                <p class="text-sm text-ink-muted">Use positive quantities to add stock and negative quantities to deduct stock.</p>
            </div>
            <x-button variant="secondary" size="sm" :href="route('stock-adjustments.index')">Cancel</x-button>
        </div>

        <form method="POST" action="{{ route('stock-adjustments.store') }}" class="space-y-6">
            @csrf

            <x-card title="Adjustment details">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-ink mb-1">Warehouse *</label>
                        <select name="warehouse_id" x-model="warehouseId" required class="w-full h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink">
                            @foreach ($warehouses as $warehouse)
                                <option value="{{ $warehouse->id }}">{{ $warehouse->name }} ({{ $warehouse->branch?->code }})</option>
                            @endforeach
                        </select>
                        @error('warehouse_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-ink mb-1">Adjustment date *</label>
                        <input type="date" name="adjustment_date" value="{{ old('adjustment_date', now()->toDateString()) }}" required class="w-full h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink">
                        @error('adjustment_date')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-ink mb-1">Reason *</label>
                        <input type="text" name="reason" value="{{ old('reason') }}" placeholder="e.g. Opening stock, Physical count, Damage" required class="w-full h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink">
                        @error('reason')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="mt-4">
                    <label class="block text-xs font-medium text-ink mb-1">Notes</label>
                    <textarea name="notes" rows="2" class="w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-ink">{{ old('notes') }}</textarea>
                </div>
            </x-card>

            <x-card title="Line items" padding="none">
                <x-slot:actions>
                    <x-button type="button" variant="secondary" size="sm" @click="addItem()">
                        <x-lucide-plus class="w-4 h-4" />
                        Add row
                    </x-button>
                </x-slot:actions>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-border text-sm">
                        <thead class="bg-slate-50/80 text-xs font-medium text-ink-muted">
                            <tr>
                                <th class="px-4 py-3 text-left">Product</th>
                                <th class="px-4 py-3 text-right">Current stock</th>
                                <th class="px-4 py-3 text-right">Qty change (+/-)</th>
                                <th class="px-4 py-3 text-right">Unit cost (₹)</th>
                                <th class="px-4 py-3 text-left">Notes</th>
                                <th class="px-4 py-3 w-12"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <template x-for="(item, index) in items" :key="index">
                                <tr>
                                    <td class="px-4 py-2.5 min-w-56">
                                        <select
                                            :name="`items[${index}][product_id]`"
                                            x-model="item.product_id"
                                            @change="onProductChange(item)"
                                            required
                                            class="w-full h-9 rounded-lg border border-border bg-surface px-2.5 text-sm text-ink"
                                        >
                                            <option value="">Select product...</option>
                                            @foreach ($products as $product)
                                                <option value="{{ $product->id }}">{{ $product->sku }} — {{ $product->name }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-mono tabular-nums text-xs text-ink-muted whitespace-nowrap">
                                        <span x-text="currentQty(item.product_id).toFixed(2)"></span>
                                    </td>
                                    <td class="px-4 py-2.5 w-36">
                                        <input
                                            type="number"
                                            step="0.0001"
                                            :name="`items[${index}][quantity_change]`"
                                            x-model="item.quantity_change"
                                            placeholder="e.g. 10 or -2"
                                            required
                                            class="w-full h-9 rounded-lg border border-border bg-surface px-2.5 text-sm text-right font-mono"
                                        >
                                    </td>
                                    <td class="px-4 py-2.5 w-36">
                                        <input
                                            type="number"
                                            step="0.0001"
                                            min="0"
                                            :name="`items[${index}][unit_cost]`"
                                            x-model="item.unit_cost"
                                            placeholder="0.00"
                                            class="w-full h-9 rounded-lg border border-border bg-surface px-2.5 text-sm text-right font-mono"
                                        >
                                    </td>
                                    <td class="px-4 py-2.5">
                                        <input
                                            type="text"
                                            :name="`items[${index}][notes]`"
                                            x-model="item.notes"
                                            placeholder="Optional"
                                            class="w-full h-9 rounded-lg border border-border bg-surface px-2.5 text-sm"
                                        >
                                    </td>
                                    <td class="px-4 py-2.5 text-right">
                                        <button
                                            type="button"
                                            @click="removeItem(index)"
                                            :disabled="items.length === 1"
                                            class="p-1.5 rounded-md text-ink-muted hover:text-red-600 disabled:opacity-40 cursor-pointer"
                                            aria-label="Remove row"
                                        >
                                            <x-lucide-trash-2 class="w-4 h-4" />
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                @if ($errors->has('items') || $errors->has('items.*'))
                    <div class="px-4 py-2 text-xs text-red-600 border-t border-border">
                        {{ $errors->first('items') ?: $errors->first('items.*') }}
                    </div>
                @endif
            </x-card>

            <div class="flex justify-end gap-2">
                <x-button variant="secondary" :href="route('stock-adjustments.index')">Cancel</x-button>
                <x-button type="submit">Save as draft</x-button>
            </div>
        </form>
    </div>
@endsection
