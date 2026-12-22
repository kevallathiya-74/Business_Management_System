@extends('layouts.app')

@section('title', 'New Sales Return')

@section('breadcrumbs')
    <a href="{{ route('sales-returns.index') }}" class="text-ink-muted hover:text-ink transition-colors">Sales Returns</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">New Return</span>
@endsection

@section('header')
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">New Sales Return</h1>
            <p class="mt-1 text-sm text-ink-muted">Restore returned items to warehouse stock and optionally generate a credit note.</p>
        </div>
        <x-button :href="route('sales-returns.index')" variant="secondary">Cancel</x-button>
    </div>
@endsection

@section('content')
    @php
        $initialItems = old('items') ?? ($sourceInvoice
            ? $sourceInvoice->items->map(fn ($item) => [
                'product_id' => (string) $item->product_id,
                'quantity' => (string) ((float) $item->quantity),
                'unit_price' => (string) ((float) $item->unit_price),
            ])->values()->all()
            : [['product_id' => '', 'quantity' => '1', 'unit_price' => '0']]);
    @endphp

    <script>
        function salesReturnForm(config) {
            return {
                branches: config.branches,
                warehouses: config.warehouses,
                products: config.products,
                branchId: config.initialBranchId,
                warehouseId: config.initialWarehouseId,
                items: config.initialItems,
                filteredWarehouses() {
                    if (!this.branchId) return this.warehouses;
                    return this.warehouses.filter(w => String(w.branch_id) === String(this.branchId));
                },
                onBranchChange() {
                    const list = this.filteredWarehouses();
                    if (!list.some(w => String(w.id) === String(this.warehouseId))) {
                        this.warehouseId = list.length ? String(list[0].id) : '';
                    }
                },
                onProductChange(index) {
                    const meta = this.products.find(p => String(p.id) === String(this.items[index].product_id));
                    if (meta) this.items[index].unit_price = String(meta.selling_price);
                },
                addItem() {
                    this.items.push({ product_id: '', quantity: '1', unit_price: '0' });
                },
                removeItem(index) {
                    if (this.items.length > 1) this.items.splice(index, 1);
                },
            };
        }
    </script>

    <form method="POST" action="{{ route('sales-returns.store') }}" class="space-y-6"
        x-data="salesReturnForm({
            branches: @js($branchPayload),
            warehouses: @js($warehousePayload),
            products: @js($productPayload),
            initialBranchId: @js((string) old('branch_id', $sourceInvoice?->branch_id ?? $defaultBranchId)),
            initialWarehouseId: @js((string) old('warehouse_id', $sourceInvoice?->warehouse_id ?? $defaultWarehouseId)),
            initialItems: @js($initialItems),
        })"
    >
        @csrf
        @if ($sourceInvoice)
            <input type="hidden" name="sales_invoice_id" value="{{ $sourceInvoice->id }}">
        @endif

        <x-card title="Return Details">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label for="branch_id" class="block text-xs font-medium text-ink-secondary mb-1.5">Branch <span class="text-red-600">*</span></label>
                    <select id="branch_id" name="branch_id" x-model="branchId" @change="onBranchChange()" required class="block w-full h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink">
                        <template x-for="b in branches" :key="b.id">
                            <option :value="b.id" x-text="b.name"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label for="warehouse_id" class="block text-xs font-medium text-ink-secondary mb-1.5">Warehouse <span class="text-red-600">*</span></label>
                    <select id="warehouse_id" name="warehouse_id" x-model="warehouseId" required class="block w-full h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink">
                        <template x-for="w in filteredWarehouses()" :key="w.id">
                            <option :value="w.id" x-text="w.name"></option>
                        </template>
                    </select>
                </div>

                <x-select label="Customer" name="customer_id" required :selected="old('customer_id', $sourceInvoice?->customer_id)">
                    <option value="">Select customer</option>
                    @foreach ($customerPayload as $c)
                        <option value="{{ $c['id'] }}" @selected((string) old('customer_id', $sourceInvoice?->customer_id) === $c['id'])>{{ $c['name'] }}</option>
                    @endforeach
                </x-select>

                <x-input type="date" label="Return Date" name="return_date" :value="now()->format('Y-m-d')" required />

                <div class="sm:col-span-2">
                    <x-input label="Reason" name="reason" placeholder="Damaged goods, excess quantity, specification mismatch..." />
                </div>

                <div class="sm:col-span-2 flex items-end pb-1">
                    <label class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
                        <input type="checkbox" name="generate_credit_note" value="1" checked class="rounded border-border text-accent-strong focus:ring-emerald-600">
                        <span>Generate Sales Credit Note automatically on confirmation</span>
                    </label>
                </div>
            </div>
        </x-card>

        <x-card title="Returned Items" padding="none">
            <x-slot:actions>
                <x-button type="button" variant="secondary" size="sm" @click="addItem()">
                    <x-lucide-plus class="w-3.5 h-3.5" stroke-width="1.75" />
                    <span>Add item</span>
                </x-button>
            </x-slot:actions>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-border text-sm">
                    <thead class="bg-slate-50/80 border-b border-border text-xs font-medium text-ink-muted">
                        <tr>
                            <th class="px-4 py-3 text-left">Product</th>
                            <th class="px-3 py-3 text-right w-32">Quantity</th>
                            <th class="px-3 py-3 text-right w-36">Unit Price (₹)</th>
                            <th class="px-3 py-3 w-12"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border bg-surface">
                        <template x-for="(item, index) in items" :key="index">
                            <tr>
                                <td class="px-4 py-3">
                                    <select :name="`items[${index}][product_id]`" x-model="item.product_id" @change="onProductChange(index)" required class="block w-full h-9 rounded-lg border border-border bg-surface px-2.5 text-sm text-ink">
                                        <option value="">Select product...</option>
                                        <template x-for="p in products" :key="p.id">
                                            <option :value="p.id" x-text="p.sku + ' — ' + p.name"></option>
                                        </template>
                                    </select>
                                </td>
                                <td class="px-3 py-3">
                                    <input type="number" step="0.0001" min="0.0001" :name="`items[${index}][quantity]`" x-model="item.quantity" required class="block w-full h-9 rounded-lg border border-border bg-surface px-2.5 text-right font-mono text-sm tabular-nums" />
                                </td>
                                <td class="px-3 py-3">
                                    <input type="number" step="0.0001" min="0" :name="`items[${index}][unit_price]`" x-model="item.unit_price" required class="block w-full h-9 rounded-lg border border-border bg-surface px-2.5 text-right font-mono text-sm tabular-nums" />
                                </td>
                                <td class="px-3 py-3 text-right">
                                    <button type="button" @click="removeItem(index)" x-show="items.length > 1" class="p-1.5 rounded-md text-ink-muted hover:text-red-700 cursor-pointer">
                                        <x-lucide-trash-2 class="w-4 h-4" stroke-width="1.5" />
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </x-card>

        <div class="flex justify-end gap-2">
            <x-button type="submit" name="action" value="draft" variant="secondary">Save as Draft</x-button>
            <x-button type="submit" name="action" value="confirm">Confirm &amp; Restore Stock</x-button>
        </div>
    </form>
@endsection
