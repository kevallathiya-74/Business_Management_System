<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <x-input
        label="HSN / SAC code"
        name="code"
        :value="$hsnCode->code ?? ''"
        required
        mono
        placeholder="e.g. 73181500"
    />

    <div class="flex items-end pb-1.5">
        <label class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
            <input
                type="checkbox"
                name="is_active"
                value="1"
                @checked(old('is_active', $hsnCode->is_active ?? true))
                class="w-4 h-4 rounded border-border text-accent-strong focus:ring-emerald-600/20"
            />
            <span>Active HSN code</span>
        </label>
    </div>

    <div class="sm:col-span-2">
        <x-input
            label="Description"
            name="description"
            :value="$hsnCode->description ?? ''"
            placeholder="e.g. Screws, bolts, nuts and similar articles of iron or steel"
        />
    </div>
</div>
