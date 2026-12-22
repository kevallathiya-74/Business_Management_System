@extends('layouts.app')

@section('title', 'New Stock Transfer')

@section('breadcrumbs')
    <a href="{{ route('stocks.index') }}" class="hover:text-ink">Inventory</a>
    <span>/</span>
    <a href="{{ route('stock-transfers.index') }}" class="hover:text-ink">Stock transfers</a>
    <span>/</span>
    <span class="text-ink font-medium">Create</span>
@endsection

@section('content')
    @php
        $initialItems = old('items', [['product_id' => '', 'quantity' => '', 'notes' => '']]);
    @endphp

    <div
        class="space-y-6"
        x-data="{
            fromWarehouseId: '{{ old('from_warehouse_id', $fromWarehouses->first()?->id ?? '') }}',
            snapshot: @js($stockSnapshot),
            items: @js(array_values($initialItems)),
            addItem() {
                this.items.push({ product_id: '', quantity: '', notes: '' });
            },
            removeItem(index) {
                if (this.items.length > 1) {
                    this.items.splice(index, 1);
                }
            },
            availableQty(productId) {
                if (!this.fromWarehouseId || !productId) return 0;
                const key = this.fromWarehouseId + ':' + productId;
                return this.snapshot[key] ? this.snapshot[key].quantity : 0;
            }
        }"
    >
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-ink">New stock transfer</h1>
                <p class="text-sm text-ink-muted">Transfer inventory between warehouses. Stock is deducted upon dispatch and added upon receipt.</p>
            </div>
            <x-button variant="secondary" size="sm" :href="route('stock-transfers.index')">Cancel</x-button>
        </div>

        <form method="POST" action="{{ route('stock-transfers.store') }}" class="space-y-6">
            @csrf

            <x-card title="Transfer route">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-ink mb-1">From warehouse *</label>
                        <select name="from_warehouse_id" x-model="fromWarehouseId" required class="w-full h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink">
                            @foreach ($fromWarehouses as $warehouse)
                                <option value="{{ $warehouse->id }}">{{ $warehouse->name }} ({{ $warehouse->branch?->code }})</option>
                            @endforeach
                        </select>
                        @error('from_warehouse_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-ink mb-1">To warehouse *</label>
                        <select name="to_warehouse_id" required class="w-full h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink">
                            <option value="">Select destination...</option>
                            @foreach ($toWarehouses as $warehouse)
                                <option value="{{ $warehouse->id }}" @selected(old('to_warehouse_id') == $warehouse->id)>
                                    {{ $warehouse->name }} ({{ $warehouse->branch?->code }})
                                </option>
                            @endforeach
                        </select>
                        @error('to_warehouse_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-ink mb-1">Transfer date *</label>
                        <input type="date" name="transfer_date" value="{{ old('transfer_date', now()->toDateString()) }}" required class="w-full h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink">
                        @error('transfer_date')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="mt-4">
                    <label class="block text-xs font-medium text-ink mb-1">Notes</label>
                    <textarea name="notes" rows="2" class="w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-ink">{{ old('notes') }}</textarea>
                </div>
            </x-card>

            <x-card title="Items to transfer" padding="none">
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
                                <th class="px-4 py-3 text-right">Available in source</th>
                                <th class="px-4 py-3 text-right">Transfer qty</th>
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
                                            required
                                            class="w-full h-9 rounded-lg border border-border bg-surface px-2.5 text-sm text-ink"
                                        >
                                            <option value="">Select product...</option>
                                            @foreach ($products as $product)
                                                <option value="{{ $product->id }}">{{ $product->sku }} — {{ $product->name }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-mono tabular-nums text-xs text-ink-muted">
                                        <span x-text="availableQty(item.product_id).toFixed(2)"></span>
                                    </td>
                                    <td class="px-4 py-2.5 w-36">
                                        <input
                                            type="number"
                                            step="0.0001"
                                            min="0.0001"
                                            :name="`items[${index}][quantity]`"
                                            x-model="item.quantity"
                                            required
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
            </x-card>

            <div class="flex justify-end gap-2">
                <x-button variant="secondary" :href="route('stock-transfers.index')">Cancel</x-button>
                <x-button type="submit">Save as draft</x-button>
            </div>
        </form>
    </div>
@endsection
