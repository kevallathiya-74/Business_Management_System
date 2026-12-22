@extends('layouts.app')

@section('title', 'New Purchase Return')

@section('breadcrumbs')
    <a href="{{ route('purchase-returns.index') }}" class="hover:text-ink transition-colors">Purchase Returns</a>
    <span class="mx-1.5 text-ink-muted">/</span>
    <span class="text-ink font-medium">New</span>
@endsection

@section('header')
    <div>
        <h1 class="text-xl font-semibold text-ink tracking-tight">New Purchase Return</h1>
        <p class="mt-1 text-sm text-ink-muted">Confirming deducts returned quantities from warehouse stock (negative stock prevented).</p>
    </div>
@endsection

@section('content')
    @php
        $branchesJson = $branches->map(fn ($b) => ['id' => $b->id, 'name' => $b->name, 'state_code' => $b->state_code])->values();
        $warehousesJson = $warehouses->map(fn ($w) => ['id' => $w->id, 'branch_id' => $w->branch_id, 'name' => $w->name, 'is_default' => $w->is_default])->values();
    @endphp

    <form
        method="POST"
        action="{{ route('purchase-returns.store') }}"
        x-data="purchaseReturnForm({
            branches: @js($branchesJson),
            warehouses: @js($warehousesJson),
            suppliers: @js($suppliers),
            products: @js($products),
            initialBranchId: @js((int) old('branch_id', $defaultBranchId ?? ($branches->first()?->id ?? 0))),
            initialWarehouseId: @js((int) old('warehouse_id', 0)),
            initialSupplierId: @js((int) old('supplier_id', 0)),
            initialItems: @js(old('items', [['product_id' => '', 'quantity' => 1, 'unit_cost' => 0]]))
        })"
        class="space-y-6"
    >
        @csrf

        <x-card title="Return Details">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label for="branch_id" class="block text-xs font-medium text-ink-secondary mb-1.5">Branch <span class="text-red-600">*</span></label>
                    <select id="branch_id" name="branch_id" x-model.number="branchId" @change="onBranchChange()" required class="block w-full h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink">
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="warehouse_id" class="block text-xs font-medium text-ink-secondary mb-1.5">Warehouse <span class="text-red-600">*</span></label>
                    <select id="warehouse_id" name="warehouse_id" x-model.number="warehouseId" required class="block w-full h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink">
                        <template x-for="wh in filteredWarehouses()" :key="wh.id">
                            <option :value="wh.id" x-text="wh.name" :selected="wh.id === warehouseId"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label for="supplier_id" class="block text-xs font-medium text-ink-secondary mb-1.5">Supplier <span class="text-red-600">*</span></label>
                    <select id="supplier_id" name="supplier_id" x-model.number="supplierId" required class="block w-full h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink">
                        <option value="">Select supplier</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier['id'] }}">{{ $supplier['name'] }}</option>
                        @endforeach
                    </select>
                </div>

                <x-select label="Linked Purchase Invoice (Optional)" name="purchase_invoice_id" placeholder="None">
                    @foreach ($invoices as $inv)
                        <option value="{{ $inv->id }}" @selected((string) old('purchase_invoice_id') === (string) $inv->id)>{{ $inv->invoice_number }}</option>
                    @endforeach
                </x-select>

                <x-input label="Return Date" name="return_date" type="date" :value="old('return_date', now()->toDateString())" required />
                <x-input label="Reason" name="reason" :value="old('reason')" placeholder="e.g. Damaged on arrival" />
            </div>
        </x-card>

        <x-card title="Returned Items" padding="none">
            <x-slot:actions>
                <x-button type="button" variant="secondary" size="sm" @click="addItem()">
                    <x-lucide-plus class="w-4 h-4" />
                    <span>Add item</span>
                </x-button>
            </x-slot:actions>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-border text-sm">
                    <thead class="bg-slate-50/80 text-xs font-medium text-ink-muted">
                        <tr>
                            <th class="px-4 py-2.5 text-left w-80">Product</th>
                            <th class="px-3 py-2.5 text-right w-28">Qty</th>
                            <th class="px-3 py-2.5 text-right w-32">Unit Cost</th>
                            <th class="px-3 py-2.5 text-right w-24">GST %</th>
                            <th class="px-3 py-2.5 text-right w-32">Line Total</th>
                            <th class="px-3 py-2.5 text-right w-14"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border bg-surface">
                        <template x-for="(item, index) in items" :key="index">
                            <tr>
                                <td class="px-4 py-2.5">
                                    <select :name="`items[${index}][product_id]`" x-model.number="item.product_id" @change="onProductChange(index)" required class="block w-full h-9 rounded-lg border border-border bg-surface px-2.5 text-sm text-ink">
                                        <option value="">Select product</option>
                                        <template x-for="p in products" :key="p.id">
                                            <option :value="p.id" x-text="`${p.sku} — ${p.name}`" :selected="p.id === item.product_id"></option>
                                        </template>
                                    </select>
                                </td>
                                <td class="px-3 py-2.5">
                                    <input type="number" step="0.0001" min="0.0001" :name="`items[${index}][quantity]`" x-model.number="item.quantity" required class="block w-full h-9 rounded-lg border border-border px-2.5 text-right text-sm tabular-nums" />
                                </td>
                                <td class="px-3 py-2.5">
                                    <input type="number" step="0.0001" min="0" :name="`items[${index}][unit_cost]`" x-model.number="item.unit_cost" required class="block w-full h-9 rounded-lg border border-border px-2.5 text-right text-sm tabular-nums" />
                                </td>
                                <td class="px-3 py-2.5 text-right tabular-nums text-ink-muted" x-text="`${productGst(item.product_id).toFixed(2)}%`"></td>
                                <td class="px-3 py-2.5 text-right tabular-nums font-medium text-ink" x-text="`₹${lineTotal(item).toFixed(2)}`"></td>
                                <td class="px-3 py-2.5 text-right">
                                    <button type="button" @click="removeItem(index)" x-show="items.length > 1" class="p-1.5 text-ink-muted hover:text-red-600 cursor-pointer">
                                        <x-lucide-trash-2 class="w-4 h-4" />
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="p-5 border-t border-border bg-slate-50/40 grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="notes" class="block text-xs font-medium text-ink-secondary mb-1.5">Notes</label>
                    <textarea id="notes" name="notes" rows="3" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-ink">{{ old('notes') }}</textarea>
                </div>
                <div class="space-y-2 text-sm md:max-w-xs md:ml-auto w-full">
                    <div class="flex justify-between font-semibold text-ink text-base pt-2">
                        <span>Estimated Return Total</span>
                        <span class="tabular-nums" x-text="`₹${totalAmount().toFixed(2)}`"></span>
                    </div>
                </div>
            </div>
        </x-card>

        <div class="flex items-center justify-end gap-3">
            <x-button :href="route('purchase-returns.index')" variant="ghost">Cancel</x-button>
            <x-button type="submit" name="action" value="draft" variant="secondary">Save as Draft</x-button>
            <x-button type="submit" name="action" value="confirm">Confirm &amp; Deduct Stock</x-button>
        </div>
    </form>

    <script>
        function purchaseReturnForm(config) {
            return {
                branches: config.branches,
                warehouses: config.warehouses,
                suppliers: config.suppliers,
                products: config.products,
                branchId: config.initialBranchId,
                warehouseId: config.initialWarehouseId,
                supplierId: config.initialSupplierId,
                items: config.initialItems,
                init() {
                    if (!this.warehouseId) this.onBranchChange();
                },
                filteredWarehouses() {
                    return this.warehouses.filter(w => Number(w.branch_id) === Number(this.branchId));
                },
                onBranchChange() {
                    const list = this.filteredWarehouses();
                    const def = list.find(w => w.is_default) || list[0];
                    this.warehouseId = def ? def.id : 0;
                },
                productById(id) {
                    return this.products.find(p => Number(p.id) === Number(id));
                },
                productGst(id) {
                    const p = this.productById(id);
                    return p ? Number(p.gst_percent || 0) : 0;
                },
                onProductChange(index) {
                    const p = this.productById(this.items[index].product_id);
                    if (p) this.items[index].unit_cost = p.purchase_price;
                },
                addItem() {
                    this.items.push({ product_id: '', quantity: 1, unit_cost: 0 });
                },
                removeItem(index) {
                    if (this.items.length > 1) this.items.splice(index, 1);
                },
                lineTotal(item) {
                    const taxable = (Number(item.quantity) || 0) * (Number(item.unit_cost) || 0);
                    const p = this.productById(item.product_id);
                    const rate = p ? (Number(p.gst_percent || 0) + Number(p.cess_percent || 0)) : 0;
                    return taxable * (1 + rate / 100);
                },
                totalAmount() {
                    return this.items.reduce((sum, item) => sum + this.lineTotal(item), 0);
                }
            };
        }
    </script>
@endsection
