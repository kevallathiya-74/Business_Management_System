@php
    $isEdit = isset($invoice);
    $initialItems = old('items') ?? ($isEdit
        ? $invoice->items->map(fn ($item) => [
            'product_id' => (string) $item->product_id,
            'quantity' => (string) ((float) $item->quantity),
            'unit_price' => (string) ((float) $item->unit_price),
            'discount_percent' => (string) ((float) $item->discount_percent),
        ])->values()->all()
        : [[
            'product_id' => '',
            'quantity' => '1',
            'unit_price' => '0',
            'discount_percent' => '0',
        ]]);
@endphp

<div
    x-data="salesInvoiceForm({
        branches: @js($branchPayload),
        warehouses: @js($warehousePayload),
        customers: @js($customerPayload),
        products: @js($productPayload),
        barcodeLookupUrl: @js(route('sales-invoices.barcode-lookup')),
        initialBranchId: @js((string) old('branch_id', $isEdit ? $invoice->branch_id : $defaultBranchId)),
        initialWarehouseId: @js((string) old('warehouse_id', $isEdit ? $invoice->warehouse_id : $defaultWarehouseId)),
        initialCustomerId: @js((string) old('customer_id', $isEdit ? $invoice->customer_id : '')),
        initialDiscountPercent: @js((string) old('discount_percent', $isEdit ? $invoice->discount_percent : '0')),
        initialRoundOff: @js((string) old('round_off', $isEdit ? $invoice->round_off : '0')),
        initialItems: @js($initialItems),
    })"
    @keydown.escape.window="if (scannerModalOpen) closeScannerModal()"
    class="space-y-6"
>
    <x-card title="Invoice Details">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label for="branch_id" class="block text-xs font-medium text-ink-secondary mb-1.5">
                    Branch <span class="text-red-600">*</span>
                </label>
                <select
                    id="branch_id"
                    name="branch_id"
                    x-model="branchId"
                    @change="onBranchChange()"
                    required
                    class="block w-full h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-emerald-600/20 focus:border-emerald-700"
                >
                    <option value="">Select branch</option>
                    <template x-for="b in branches" :key="b.id">
                        <option :value="b.id" x-text="b.name + (b.state_code ? ' (' + b.state_code + ')' : '')"></option>
                    </template>
                </select>
                @error('branch_id')
                    <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="warehouse_id" class="block text-xs font-medium text-ink-secondary mb-1.5">
                    Warehouse <span class="text-red-600">*</span>
                </label>
                <select
                    id="warehouse_id"
                    name="warehouse_id"
                    x-model="warehouseId"
                    required
                    class="block w-full h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-emerald-600/20 focus:border-emerald-700"
                >
                    <option value="">Select warehouse</option>
                    <template x-for="w in filteredWarehouses()" :key="w.id">
                        <option :value="w.id" x-text="w.name"></option>
                    </template>
                </select>
                @error('warehouse_id')
                    <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="customer_id" class="block text-xs font-medium text-ink-secondary mb-1.5">
                    Customer <span class="text-red-600">*</span>
                </label>
                <select
                    id="customer_id"
                    name="customer_id"
                    x-model="customerId"
                    required
                    class="block w-full h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-emerald-600/20 focus:border-emerald-700"
                >
                    <option value="">Select customer</option>
                    <template x-for="c in customers" :key="c.id">
                        <option :value="c.id" x-text="c.name + (c.state_code ? ' (State ' + c.state_code + ')' : '')"></option>
                    </template>
                </select>
                @error('customer_id')
                    <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-end">
                <div class="w-full rounded-lg border border-border bg-slate-50 px-3 py-2 text-xs">
                    <span class="text-ink-muted block">GST Supply Type</span>
                    <span class="font-medium text-ink" x-text="isInterstate() ? 'Inter-state (IGST)' : 'Intra-state (CGST + SGST)'"></span>
                </div>
            </div>

            <x-input
                type="date"
                label="Invoice Date"
                name="invoice_date"
                :value="$isEdit ? $invoice->invoice_date?->format('Y-m-d') : now()->format('Y-m-d')"
                required
            />

            <x-input
                type="date"
                label="Due Date"
                name="due_date"
                :value="$isEdit ? $invoice->due_date?->format('Y-m-d') : ''"
            />

            <x-input
                type="number"
                step="0.01"
                min="0"
                max="100"
                label="Invoice Discount (%)"
                name="discount_percent"
                x-model="discountPercent"
                mono
            />

            <x-input
                type="number"
                step="0.01"
                min="-99.99"
                max="99.99"
                label="Round Off (₹)"
                name="round_off"
                x-model="roundOff"
                mono
            />
        </div>
    </x-card>

    <x-card title="Line Items" padding="none">
        <x-slot:actions>
            <div class="flex items-center gap-2">
                <x-button type="button" variant="secondary" size="sm" @click="openScannerModal()">
                    <x-lucide-camera class="w-3.5 h-3.5" stroke-width="1.75" />
                    <span>Scan Product</span>
                </x-button>
                <x-button type="button" variant="secondary" size="sm" @click="addItem()">
                    <x-lucide-plus class="w-3.5 h-3.5" stroke-width="1.75" />
                    <span>Add item</span>
                </x-button>
            </div>
        </x-slot:actions>

        <div class="px-4 py-3 border-b border-border bg-slate-50/50 flex flex-col sm:flex-row sm:items-center gap-2.5">
            <div class="flex items-center gap-2 flex-1 max-w-md">
                <input
                    type="text"
                    x-model="manualBarcode"
                    x-ref="manualBarcodeInput"
                    @keydown.enter.prevent="submitManualBarcode()"
                    maxlength="80"
                    autocomplete="off"
                    placeholder="Scan or type barcode and press Enter..."
                    aria-label="Barcode scanner input"
                    class="block w-full h-9 rounded-lg border border-border bg-surface px-3 text-sm text-ink placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-600/20 focus:border-emerald-700"
                />
                <x-button type="button" variant="secondary" size="sm" @click="submitManualBarcode()" ::disabled="isLookingUp">
                    <span x-show="!isLookingUp">Add</span>
                    <span x-show="isLookingUp" x-cloak class="inline-flex items-center gap-1.5">
                        <span class="bms-spinner" aria-hidden="true"></span>
                        <span>Finding product...</span>
                    </span>
                </x-button>
            </div>
            <div
                x-show="scanFeedback !== ''"
                x-cloak
                class="text-xs font-medium px-2.5 py-1 rounded-md"
                :class="{
                    'bg-emerald-50 text-emerald-700 border border-emerald-200': scanFeedbackType === 'success',
                    'bg-red-50 text-red-700 border border-red-200': scanFeedbackType === 'error',
                    'bg-slate-100 text-ink-secondary border border-border': scanFeedbackType === 'info',
                }"
                x-text="scanFeedback"
                role="status"
                aria-live="polite"
            ></div>
        </div>

        @error('items')
            <div class="px-5 py-2.5 bg-red-50 border-b border-red-200 text-xs text-red-700">{{ $message }}</div>
        @enderror

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-border text-sm">
                <thead class="bg-slate-50/80 border-b border-border text-xs font-medium text-ink-muted">
                    <tr>
                        <th class="px-4 py-3 text-left min-w-[220px]">Product</th>
                        <th class="px-3 py-3 text-left min-w-[92px]">HSN / Unit</th>
                        <th class="px-3 py-3 text-right min-w-[92px]">Qty</th>
                        <th class="px-3 py-3 text-right min-w-[116px]">Unit Price (₹)</th>
                        <th class="px-3 py-3 text-right min-w-[84px]">Disc %</th>
                        <th class="px-3 py-3 text-right min-w-[80px]">GST %</th>
                        <th class="px-3 py-3 text-right min-w-[112px]">Line Total (₹)</th>
                        <th class="px-3 py-3 w-12"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border bg-surface">
                    <template x-for="(item, index) in items" :key="index">
                        <tr>
                            <td class="px-4 py-3">
                                <select
                                    :name="`items[${index}][product_id]`"
                                    x-model="item.product_id"
                                    @change="onProductChange(index)"
                                    required
                                    class="block w-full h-9 rounded-lg border border-border bg-surface px-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-emerald-600/20 focus:border-emerald-700"
                                >
                                    <option value="">Select product...</option>
                                    <template x-for="p in products" :key="p.id">
                                        <option :value="p.id" x-text="p.sku + ' — ' + p.name"></option>
                                    </template>
                                </select>
                            </td>
                            <td class="px-3 py-3 text-xs text-ink-muted font-mono">
                                <div x-text="productMeta(item.product_id)?.hsn_code || '—'"></div>
                                <div x-text="productMeta(item.product_id)?.unit || ''"></div>
                            </td>
                            <td class="px-3 py-3">
                                <input
                                    type="number"
                                    step="0.0001"
                                    min="0.0001"
                                    :name="`items[${index}][quantity]`"
                                    x-model="item.quantity"
                                    required
                                    class="block w-full min-w-[72px] h-9 rounded-lg border border-border bg-surface px-2.5 text-right font-mono text-sm text-ink tabular-nums focus:outline-none focus:ring-2 focus:ring-emerald-600/20 focus:border-emerald-700"
                                />
                            </td>
                            <td class="px-3 py-3">
                                <input
                                    type="number"
                                    step="0.0001"
                                    min="0"
                                    :name="`items[${index}][unit_price]`"
                                    x-model="item.unit_price"
                                    required
                                    class="block w-full min-w-[96px] h-9 rounded-lg border border-border bg-surface px-2.5 text-right font-mono text-sm text-ink tabular-nums focus:outline-none focus:ring-2 focus:ring-emerald-600/20 focus:border-emerald-700"
                                />
                            </td>
                            <td class="px-3 py-3">
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    max="100"
                                    :name="`items[${index}][discount_percent]`"
                                    x-model="item.discount_percent"
                                    class="block w-full min-w-[68px] h-9 rounded-lg border border-border bg-surface px-2.5 text-right font-mono text-sm text-ink tabular-nums focus:outline-none focus:ring-2 focus:ring-emerald-600/20 focus:border-emerald-700"
                                />
                            </td>
                            <td class="px-3 py-3 text-right font-mono text-xs text-ink-secondary tabular-nums">
                                <span x-text="lineGstRate(item).toFixed(2) + '%'"></span>
                            </td>
                            <td class="px-3 py-3 text-right font-mono text-sm font-medium text-ink tabular-nums">
                                <span x-text="'₹' + lineTotal(item).toFixed(2)"></span>
                            </td>
                            <td class="px-3 py-3 text-right">
                                <button
                                    type="button"
                                    @click="removeItem(index)"
                                    x-show="items.length > 1"
                                    class="p-1.5 rounded-md text-ink-muted hover:text-red-700 hover:bg-red-50 transition-colors cursor-pointer"
                                    title="Remove item"
                                >
                                    <x-lucide-trash-2 class="w-4 h-4" stroke-width="1.5" />
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </x-card>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2">
            <x-card title="Notes">
                <textarea
                    name="notes"
                    rows="4"
                    placeholder="Delivery instructions, dispatch reference, or terms..."
                    class="block w-full rounded-lg border border-border bg-surface p-3 text-sm text-ink placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-600/20 focus:border-emerald-700"
                >{{ old('notes', $isEdit ? $invoice->notes : '') }}</textarea>
            </x-card>
        </div>

        <x-card title="Summary">
            <dl class="space-y-2.5 text-sm">
                <div class="flex justify-between">
                    <dt class="text-ink-muted">Subtotal</dt>
                    <dd class="font-mono tabular-nums text-ink" x-text="'₹' + totals().subtotal.toFixed(2)"></dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-ink-muted">Discount</dt>
                    <dd class="font-mono tabular-nums text-ink" x-text="'-₹' + totals().discount.toFixed(2)"></dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-ink-muted">Taxable Amount</dt>
                    <dd class="font-mono tabular-nums text-ink" x-text="'₹' + totals().taxable.toFixed(2)"></dd>
                </div>
                <template x-if="!isInterstate()">
                    <div class="space-y-2">
                        <div class="flex justify-between">
                            <dt class="text-ink-muted">CGST</dt>
                            <dd class="font-mono tabular-nums text-ink" x-text="'₹' + totals().cgst.toFixed(2)"></dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-ink-muted">SGST</dt>
                            <dd class="font-mono tabular-nums text-ink" x-text="'₹' + totals().sgst.toFixed(2)"></dd>
                        </div>
                    </div>
                </template>
                <template x-if="isInterstate()">
                    <div class="flex justify-between">
                        <dt class="text-ink-muted">IGST</dt>
                        <dd class="font-mono tabular-nums text-ink" x-text="'₹' + totals().igst.toFixed(2)"></dd>
                    </div>
                </template>
                <div class="flex justify-between">
                    <dt class="text-ink-muted">Round Off</dt>
                    <dd class="font-mono tabular-nums text-ink" x-text="'₹' + (parseFloat(roundOff) || 0).toFixed(2)"></dd>
                </div>
                <div class="pt-2.5 border-t border-border flex justify-between text-base font-semibold text-ink">
                    <dt>Grand Total</dt>
                    <dd class="font-mono tabular-nums" x-text="'₹' + totals().grandTotal.toFixed(2)"></dd>
                </div>
            </dl>

            <div class="mt-5 pt-4 border-t border-border flex flex-col sm:flex-row gap-2 justify-end">
                <x-button type="submit" name="action" value="draft" variant="secondary">Save as Draft</x-button>
                <x-button type="submit" name="action" value="confirm">Confirm &amp; Deduct Stock</x-button>
            </div>
        </x-card>
    </div>

    <div
        x-show="scannerModalOpen"
        x-cloak
        @click.self="closeScannerModal()"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
        role="dialog"
        aria-modal="true"
        aria-labelledby="pos-scanner-modal-title"
    >
        <div class="w-full max-w-md rounded-xl border border-border bg-surface shadow-xl overflow-hidden">
            <div class="flex items-center justify-between px-4 py-3 border-b border-border">
                <h3 id="pos-scanner-modal-title" class="text-sm font-semibold text-ink">
                    Scan Product
                </h3>
                <button
                    type="button"
                    @click="closeScannerModal()"
                    class="p-1.5 rounded-md text-ink-muted hover:text-ink hover:bg-slate-100 transition-colors cursor-pointer"
                    aria-label="Close scanner"
                >
                    <x-lucide-x class="w-4 h-4" stroke-width="1.75" />
                </button>
            </div>

            <div class="p-4 space-y-3">
                <div
                    id="pos-barcode-reader"
                    class="w-full min-h-[260px] rounded-lg bg-slate-950 overflow-hidden"
                ></div>

                <div class="flex items-center justify-between gap-2 text-xs">
                    <span
                        class="font-medium"
                        :class="{
                            'text-red-700': scannerState === 'error' || scanFeedbackType === 'error',
                            'text-emerald-700': scannerState === 'scanning' || scanFeedbackType === 'success',
                            'text-ink-secondary': scannerState !== 'error' && scannerState !== 'scanning' && scanFeedbackType === 'info',
                        }"
                        x-text="scannerStatusText"
                        role="status"
                        aria-live="polite"
                    ></span>

                    <button
                        type="button"
                        x-show="scannerState === 'error'"
                        @click="startCameraScanner()"
                        class="font-medium text-emerald-700 hover:text-emerald-800 cursor-pointer"
                    >
                        Try again
                    </button>
                </div>
            </div>

            <div class="px-4 py-3 border-t border-border bg-slate-50/70 flex justify-end">
                <x-button type="button" variant="secondary" size="sm" @click="closeScannerModal()">
                    Close
                </x-button>
            </div>
        </div>
    </div>
</div>

<script>
    function salesInvoiceForm(config) {
        return {
            branches: config.branches,
            warehouses: config.warehouses,
            customers: config.customers,
            products: config.products,
            barcodeLookupUrl: config.barcodeLookupUrl,
            branchId: config.initialBranchId,
            warehouseId: config.initialWarehouseId,
            customerId: config.initialCustomerId,
            discountPercent: config.initialDiscountPercent,
            roundOff: config.initialRoundOff,
            items: config.initialItems,
            manualBarcode: '',
            isLookingUp: false,
            scanFeedback: '',
            scanFeedbackType: 'info',
            scannerModalOpen: false,
            scannerState: 'idle',
            scannerStatusText: 'Ready to scan',
            scannerInstance: null,
            feedbackTimer: null,
            audioCtx: null,

            unlockAudio() {
                try {
                    const Ctx = window.AudioContext || window.webkitAudioContext;
                    if (!Ctx) return;
                    if (!this.audioCtx) {
                        this.audioCtx = new Ctx();
                    }
                    if (this.audioCtx.state === 'suspended') {
                        this.audioCtx.resume();
                    }
                } catch (_) {}
            },

            playSuccessFeedback() {
                try {
                    if (typeof navigator !== 'undefined' && typeof navigator.vibrate === 'function') {
                        navigator.vibrate(70);
                    }
                } catch (_) {}

                try {
                    const Ctx = window.AudioContext || window.webkitAudioContext;
                    if (!Ctx) return;
                    if (!this.audioCtx) {
                        this.audioCtx = new Ctx();
                    }
                    if (this.audioCtx.state === 'suspended') {
                        this.audioCtx.resume();
                    }
                    const osc = this.audioCtx.createOscillator();
                    const gain = this.audioCtx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(880, this.audioCtx.currentTime);
                    gain.gain.setValueAtTime(0.18, this.audioCtx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.001, this.audioCtx.currentTime + 0.1);
                    osc.connect(gain);
                    gain.connect(this.audioCtx.destination);
                    osc.start();
                    osc.stop(this.audioCtx.currentTime + 0.1);
                } catch (_) {}
            },

            destroy() {
                if (this.feedbackTimer) {
                    clearTimeout(this.feedbackTimer);
                    this.feedbackTimer = null;
                }
                if (this.scannerInstance) {
                    this.scannerInstance.destroy();
                    this.scannerInstance = null;
                }
            },

            setFeedback(message, type = 'info') {
                this.scanFeedback = message;
                this.scanFeedbackType = type;
                if (this.scannerModalOpen) {
                    this.scannerStatusText = message;
                }
                if (this.feedbackTimer) {
                    clearTimeout(this.feedbackTimer);
                }
                this.feedbackTimer = setTimeout(() => {
                    this.scanFeedback = '';
                }, 4000);
            },

            openScannerModal() {
                this.unlockAudio();
                this.scannerModalOpen = true;
                this.scannerStatusText = 'Opening camera';
                this.$nextTick(() => {
                    this.startCameraScanner();
                });
            },

            async closeScannerModal() {
                this.scannerModalOpen = false;
                if (this.scannerInstance) {
                    await this.scannerInstance.stop();
                }
            },

            async startCameraScanner() {
                if (typeof window.createBarcodeScanner !== 'function') {
                    this.scannerState = 'error';
                    this.scannerStatusText = 'Camera is unavailable';
                    return;
                }

                if (!this.scannerInstance) {
                    this.scannerInstance = window.createBarcodeScanner({
                        elementId: 'pos-barcode-reader',
                        onScan: (code) => this.lookupAndApplyBarcode(code, true),
                        onStateChange: (nextState, message) => {
                            this.scannerState = nextState;
                            if (message) {
                                this.scannerStatusText = message;
                                this.scanFeedbackType = nextState === 'error' ? 'error' : 'info';
                            }
                        },
                    });
                }

                await this.scannerInstance.start();
            },

            async submitManualBarcode() {
                const code = String(this.manualBarcode || '').trim();
                if (!code || code.length > 80 || /[\x00-\x1F\x7F]/.test(code)) {
                    this.setFeedback('Invalid barcode', 'error');
                    return;
                }

                this.manualBarcode = '';
                await this.lookupAndApplyBarcode(code);
            },

            async lookupAndApplyBarcode(barcode, fromCamera = false) {
                if (!this.branchId) {
                    this.setFeedback('Select a branch first', 'error');
                    return;
                }

                if (this.isLookingUp) {
                    return;
                }

                this.isLookingUp = true;
                this.setFeedback('Finding product...', 'info');

                try {
                    const response = await window.axios.get(this.barcodeLookupUrl, {
                        params: {
                            barcode,
                            branch_id: this.branchId,
                        },
                    });

                    const product = response?.data?.product;
                    if (!product || !product.id) {
                        this.setFeedback('Product not found', 'error');
                        return;
                    }

                    const statusMessage = this.applyScannedProduct(product);
                    this.playSuccessFeedback();
                    if (fromCamera) {
                        await this.closeScannerModal();
                    }
                    this.setFeedback(statusMessage, 'success');
                } catch (error) {
                    const status = error?.response?.status;
                    if (!error?.response || status >= 500) {
                        this.setFeedback('Connection lost. Try again', 'error');
                        return;
                    }
                    if (status === 404) {
                        this.setFeedback('Product not found', 'error');
                        return;
                    }
                    if (status === 422) {
                        const hasBarcodeError = Boolean(error?.response?.data?.errors?.barcode);
                        this.setFeedback(hasBarcodeError ? 'Invalid barcode' : 'This product is unavailable', 'error');
                        return;
                    }
                    this.setFeedback('Connection lost. Try again', 'error');
                } finally {
                    this.isLookingUp = false;
                }
            },

            applyScannedProduct(product) {
                if (!this.products.some(p => String(p.id) === String(product.id))) {
                    this.products.push(product);
                }

                const existingIndex = this.items.findIndex(
                    item => String(item.product_id) === String(product.id)
                );

                if (existingIndex !== -1) {
                    const currentQty = Number(this.items[existingIndex].quantity) || 0;
                    this.items[existingIndex].quantity = String(currentQty + 1);
                    return 'Quantity updated';
                }

                if (this.items.length === 1 && !this.items[0].product_id) {
                    this.items[0].product_id = String(product.id);
                    this.items[0].quantity = '1';
                    this.items[0].unit_price = String(product.selling_price);
                    this.items[0].discount_percent = '0';
                } else {
                    this.items.push({
                        product_id: String(product.id),
                        quantity: '1',
                        unit_price: String(product.selling_price),
                        discount_percent: '0',
                    });
                }

                return 'Product added';
            },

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

            productMeta(productId) {
                return this.products.find(p => String(p.id) === String(productId)) || null;
            },

            onProductChange(index) {
                const meta = this.productMeta(this.items[index].product_id);
                if (meta) {
                    this.items[index].unit_price = String(meta.selling_price);
                }
            },

            addItem() {
                this.items.push({ product_id: '', quantity: '1', unit_price: '0', discount_percent: '0' });
            },

            removeItem(index) {
                if (this.items.length > 1) {
                    this.items.splice(index, 1);
                }
            },

            isInterstate() {
                const branch = this.branches.find(b => String(b.id) === String(this.branchId));
                const customer = this.customers.find(c => String(c.id) === String(this.customerId));
                if (!branch?.state_code || !customer?.state_code) return false;
                return String(branch.state_code) !== String(customer.state_code);
            },

            lineGstRate(item) {
                const meta = this.productMeta(item.product_id);
                if (!meta) return 0;
                return Number(meta.igst_rate || 0) + Number(meta.cess_rate || 0);
            },

            lineCalc(item) {
                const qty = Math.max(0, Number(item.quantity) || 0);
                const price = Math.max(0, Number(item.unit_price) || 0);
                const discPct = Math.min(100, Math.max(0, Number(item.discount_percent) || 0));
                const gross = qty * price;
                const lineDisc = gross * (discPct / 100);
                const taxable = gross - lineDisc;
                const invDiscPct = Math.min(100, Math.max(0, Number(this.discountPercent) || 0));
                const invDisc = taxable * (invDiscPct / 100);
                const netTaxable = taxable - invDisc;
                const meta = this.productMeta(item.product_id);
                const interstate = this.isInterstate();
                const cgst = (!interstate && meta) ? netTaxable * (Number(meta.cgst_rate) / 100) : 0;
                const sgst = (!interstate && meta) ? netTaxable * (Number(meta.sgst_rate) / 100) : 0;
                const igst = (interstate && meta) ? netTaxable * (Number(meta.igst_rate) / 100) : 0;
                const cess = meta ? netTaxable * (Number(meta.cess_rate) / 100) : 0;
                return {
                    gross,
                    discount: lineDisc + invDisc,
                    taxable: netTaxable,
                    cgst,
                    sgst,
                    igst,
                    cess,
                    total: netTaxable + cgst + sgst + igst + cess,
                };
            },

            lineTotal(item) {
                return this.lineCalc(item).total;
            },

            totals() {
                let subtotal = 0, discount = 0, taxable = 0, cgst = 0, sgst = 0, igst = 0, cess = 0;
                for (const item of this.items) {
                    const c = this.lineCalc(item);
                    subtotal += c.gross;
                    discount += c.discount;
                    taxable += c.taxable;
                    cgst += c.cgst;
                    sgst += c.sgst;
                    igst += c.igst;
                    cess += c.cess;
                }
                const ro = Number(this.roundOff) || 0;
                return {
                    subtotal,
                    discount,
                    taxable,
                    cgst,
                    sgst,
                    igst,
                    cess,
                    grandTotal: taxable + cgst + sgst + igst + cess + ro,
                };
            },
        };
    }
</script>
