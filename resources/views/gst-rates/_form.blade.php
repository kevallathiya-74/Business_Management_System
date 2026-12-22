<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
    <div class="sm:col-span-2 lg:col-span-3">
        <x-input
            label="GST slab name"
            name="name"
            :value="$gstRate->name ?? ''"
            required
            placeholder="e.g. GST 18%"
        />
    </div>

    <x-input
        label="CGST rate (%)"
        name="cgst_rate"
        type="number"
        step="0.01"
        min="0"
        max="100"
        mono
        :value="$gstRate->cgst_rate ?? '0.00'"
        required
    />

    <x-input
        label="SGST rate (%)"
        name="sgst_rate"
        type="number"
        step="0.01"
        min="0"
        max="100"
        mono
        :value="$gstRate->sgst_rate ?? '0.00'"
        required
    />

    <x-input
        label="IGST rate (%)"
        name="igst_rate"
        type="number"
        step="0.01"
        min="0"
        max="100"
        mono
        :value="$gstRate->igst_rate ?? '0.00'"
        required
    />

    <x-input
        label="Cess rate (%)"
        name="cess_rate"
        type="number"
        step="0.01"
        min="0"
        max="100"
        mono
        :value="$gstRate->cess_rate ?? '0.00'"
    />

    <div class="flex items-end pb-1.5">
        <label class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
            <input
                type="checkbox"
                name="is_active"
                value="1"
                @checked(old('is_active', $gstRate->is_active ?? true))
                class="w-4 h-4 rounded border-border text-accent-strong focus:ring-emerald-600/20"
            />
            <span>Active GST rate</span>
        </label>
    </div>
</div>
