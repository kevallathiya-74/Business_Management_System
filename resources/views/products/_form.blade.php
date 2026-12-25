<div class="space-y-6">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <div class="sm:col-span-2">
            <x-input
                label="Product name"
                name="name"
                :value="$product->name ?? ''"
                required
                placeholder="e.g. Hex Bolt M10 x 50mm"
            />
        </div>

        <x-select label="Product type" name="product_type" required>
            @foreach ($productTypes as $type)
                <option value="{{ $type->value }}" @selected(old('product_type', $product->product_type->value ?? 'goods') === $type->value)>
                    {{ ucfirst($type->value) }}
                </option>
            @endforeach
        </x-select>

        <x-input
            label="SKU"
            name="sku"
            :value="$product->sku ?? ''"
            required
            mono
            placeholder="e.g. BOLT-M10-50"
        />

        <div
            class="sm:col-span-2 lg:col-span-3 rounded-xl border border-border bg-slate-50/60 p-4 space-y-4"
            x-data="{
                barcode: @js(old('barcode', $product->barcode ?? '')),
                format: @js(old('barcode_format', $product->barcode_format ?? 'CODE_128')),
                source: @js(old('barcode_source', $product->barcode_source ?? 'system')),
                productId: @js($product->id ?? null),
                previewSvg: '',
                previewCode: '',
                previewError: '',
                loading: false,
                isGenerated: false,
                timer: null,
                init() {
                    this.syncFromSkuInput();
                    const skuEl = document.getElementById('sku');
                    if (skuEl) {
                        skuEl.addEventListener('input', () => this.schedulePreview());
                    }
                    if (this.barcode) {
                        this.fetchPreview();
                    }
                },
                syncFromSkuInput() {
                    const barcodeEl = document.getElementById('barcode');
                    if (barcodeEl && !this.barcode) {
                        this.barcode = barcodeEl.value || '';
                    }
                },
                schedulePreview() {
                    clearTimeout(this.timer);
                    this.timer = setTimeout(() => this.fetchPreview(), 250);
                },
                async fetchPreview(forceGenerate = false) {
                    const skuEl = document.getElementById('sku');
                    const skuVal = skuEl ? skuEl.value.trim() : '';
                    const barcodeVal = forceGenerate ? '' : (this.barcode || '').trim();

                    if (!barcodeVal && !(this.source === 'system' && this.format === 'CODE_128')) {
                        this.previewSvg = '';
                        this.previewCode = '';
                        this.previewError = '';
                        this.isGenerated = false;
                        return;
                    }

                    this.loading = true;
                    this.previewError = '';

                    try {
                        const params = new URLSearchParams({
                            barcode: barcodeVal,
                            sku: skuVal,
                            barcode_format: this.format,
                            barcode_source: this.source,
                        });
                        if (this.productId) {
                            params.set('product_id', String(this.productId));
                        }

                        const response = await fetch(`{{ route('products.barcode-preview') }}?${params.toString()}`, {
                            headers: { 'Accept': 'application/json' },
                        });
                        const data = await response.json();

                        if (!response.ok) {
                            this.previewSvg = '';
                            this.previewCode = '';
                            this.previewError = data.message || 'Invalid barcode.';
                            this.isGenerated = false;
                            return;
                        }

                        this.previewSvg = data.svg || '';
                        this.previewCode = data.barcode || '';
                        this.isGenerated = Boolean(data.is_generated);
                        if (forceGenerate && data.barcode) {
                            this.barcode = data.barcode;
                        }
                    } catch (e) {
                        this.previewError = 'Unable to load barcode preview.';
                    } finally {
                        this.loading = false;
                    }
                }
            }"
        >
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Barcode &amp; Label Preview</h3>
                    <p class="text-xs text-ink-muted">Leave barcode blank on System + CODE_128 to auto-generate on save.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-amber-100 text-amber-800 border border-amber-200 self-start sm:self-auto">
                    Preview (Not Saved)
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <x-select
                    label="Barcode source"
                    name="barcode_source"
                    x-model="source"
                    @change="schedulePreview()"
                >
                    <option value="system" @selected(old('barcode_source', $product->barcode_source ?? 'system') === 'system')>
                        System (Internal)
                    </option>
                    <option value="manufacturer" @selected(old('barcode_source', $product->barcode_source ?? 'system') === 'manufacturer')>
                        Manufacturer (EAN / UPC)
                    </option>
                </x-select>

                <x-select
                    label="Barcode format"
                    name="barcode_format"
                    x-model="format"
                    @change="schedulePreview()"
                >
                    <option value="CODE_128" @selected(old('barcode_format', $product->barcode_format ?? 'CODE_128') === 'CODE_128')>
                        CODE 128
                    </option>
                    <option value="EAN_13" @selected(old('barcode_format', $product->barcode_format ?? 'CODE_128') === 'EAN_13')>
                        EAN-13 (13 digits)
                    </option>
                    <option value="EAN_8" @selected(old('barcode_format', $product->barcode_format ?? 'CODE_128') === 'EAN_8')>
                        EAN-8 (8 digits)
                    </option>
                </x-select>

                <div class="space-y-1.5">
                    <label for="barcode" class="block text-xs font-medium text-ink-secondary">Barcode</label>
                    <div class="flex items-center gap-2">
                        <input
                            id="barcode"
                            name="barcode"
                            type="text"
                            x-model="barcode"
                            @input="schedulePreview()"
                            value="{{ old('barcode', $product->barcode ?? '') }}"
                            placeholder="Auto-generated or enter code"
                            class="block w-full h-9 rounded-lg border bg-surface px-3 text-sm font-mono text-ink placeholder:text-slate-400 transition-colors focus:outline-none focus:ring-2 focus:ring-emerald-600/20 focus:border-emerald-700 {{ $errors->has('barcode') ? 'border-red-500' : 'border-border' }}"
                        />
                        <button
                            type="button"
                            x-show="source === 'system' && format === 'CODE_128'"
                            @click="fetchPreview(true)"
                            :disabled="loading"
                            :aria-busy="loading ? 'true' : 'false'"
                            class="h-9 px-3 rounded-lg border border-border bg-surface text-xs font-medium text-ink hover:bg-slate-100 disabled:opacity-50 disabled:cursor-not-allowed transition-colors whitespace-nowrap inline-flex items-center gap-1.5 cursor-pointer"
                        >
                            <span x-show="!loading">Generate</span>
                            <span x-show="loading" x-cloak class="inline-flex items-center gap-1.5">
                                <span class="bms-spinner" aria-hidden="true"></span>
                                <span>Generating...</span>
                            </span>
                        </button>
                    </div>
                    @error('barcode')
                        <p class="text-xs text-red-700">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="rounded-lg border border-dashed border-border bg-white p-3 min-h-[84px] flex flex-col items-center justify-center text-center">
                <template x-if="loading">
                    <span class="text-xs text-ink-muted">Generating preview...</span>
                </template>
                <template x-if="!loading && previewError">
                    <span class="text-xs text-red-700" x-text="previewError"></span>
                </template>
                <template x-if="!loading && !previewError && previewSvg">
                    <div class="flex flex-col items-center gap-1">
                        <div class="max-w-full overflow-x-auto" x-html="previewSvg"></div>
                        <span class="text-xs font-mono text-ink-secondary" x-text="previewCode"></span>
                    </div>
                </template>
                <template x-if="!loading && !previewError && !previewSvg">
                    <span class="text-xs text-ink-muted">Enter a barcode or click Generate to preview.</span>
                </template>
            </div>
        </div>

        <x-select label="Category" name="category_id" placeholder="Select category">
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id ?? '') === (string) $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </x-select>

        <x-select label="Unit of measure" name="unit_id" placeholder="Select unit" required>
            @foreach ($units as $unit)
                <option value="{{ $unit->id }}" @selected((string) old('unit_id', $product->unit_id ?? '') === (string) $unit->id)>
                    {{ $unit->name }} ({{ $unit->short_name }})
                </option>
            @endforeach
        </x-select>

        <x-select label="HSN / SAC code" name="hsn_code_id" placeholder="Select HSN code">
            @foreach ($hsnCodes as $hsnCode)
                <option value="{{ $hsnCode->id }}" @selected((string) old('hsn_code_id', $product->hsn_code_id ?? '') === (string) $hsnCode->id)>
                    {{ $hsnCode->code }}{{ $hsnCode->description ? ' — ' . \Illuminate\Support\Str::limit($hsnCode->description, 32) : '' }}
                </option>
            @endforeach
        </x-select>

        <x-select label="GST rate" name="gst_rate_id" placeholder="Select GST rate">
            @foreach ($gstRates as $gstRate)
                <option value="{{ $gstRate->id }}" @selected((string) old('gst_rate_id', $product->gst_rate_id ?? '') === (string) $gstRate->id)>
                    {{ $gstRate->name }} (IGST {{ number_format((float) $gstRate->igst_rate, 2) }}%)
                </option>
            @endforeach
        </x-select>
    </div>

    <div class="pt-4 border-t border-border">
        <h3 class="text-xs font-semibold uppercase tracking-wider text-ink-muted mb-3">Pricing &amp; Inventory</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-input
                label="Purchase price (₹)"
                name="purchase_price"
                type="number"
                step="0.01"
                min="0"
                mono
                :value="$product->purchase_price ?? '0.00'"
                required
            />

            <x-input
                label="Wholesale / Selling price (₹)"
                name="selling_price"
                type="number"
                step="0.01"
                min="0"
                mono
                :value="$product->selling_price ?? '0.00'"
                required
            />

            <x-input
                label="MRP (₹)"
                name="mrp"
                type="number"
                step="0.01"
                min="0"
                mono
                :value="$product->mrp ?? ''"
                placeholder="Optional"
            />

            <x-input
                label="Reorder / Min stock level"
                name="reorder_level"
                type="number"
                step="0.01"
                min="0"
                mono
                :value="$product->reorder_level ?? '0'"
                required
            />
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
        <div class="sm:col-span-2 space-y-1.5">
            <label for="description" class="block text-xs font-medium text-ink-secondary">Description</label>
            <textarea
                id="description"
                name="description"
                rows="3"
                class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-ink placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-600/20 focus:border-emerald-700"
                placeholder="Specifications, pack size, or internal notes..."
            >{{ old('description', $product->description ?? '') }}</textarea>
            @error('description')
                <p class="text-xs text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center gap-6">
            <label class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
                <input
                    type="checkbox"
                    name="track_inventory"
                    value="1"
                    @checked(old('track_inventory', $product->track_inventory ?? true))
                    class="w-4 h-4 rounded border-border text-accent-strong focus:ring-emerald-600/20"
                />
                <span>Track inventory</span>
            </label>

            <label class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
                <input
                    type="checkbox"
                    name="is_active"
                    value="1"
                    @checked(old('is_active', $product->is_active ?? true))
                    class="w-4 h-4 rounded border-border text-accent-strong focus:ring-emerald-600/20"
                />
                <span>Active product</span>
            </label>
        </div>
    </div>
</div>
