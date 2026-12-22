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

        <x-input
            label="Barcode"
            name="barcode"
            :value="$product->barcode ?? ''"
            mono
            placeholder="Optional EAN / UPC"
        />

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
