<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <x-input
        label="Unit name"
        name="name"
        :value="$unit->name ?? ''"
        required
        placeholder="e.g. Kilograms"
    />

    <x-input
        label="Short name / Symbol"
        name="short_name"
        :value="$unit->short_name ?? ''"
        required
        mono
        placeholder="e.g. KG"
    />

    <div class="flex items-center gap-6 pt-2">
        <label class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
            <input
                type="checkbox"
                name="allow_decimal"
                value="1"
                @checked(old('allow_decimal', $unit->allow_decimal ?? true))
                class="w-4 h-4 rounded border-border text-accent-strong focus:ring-emerald-600/20"
            />
            <span>Allow decimal quantities</span>
        </label>

        <label class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
            <input
                type="checkbox"
                name="is_active"
                value="1"
                @checked(old('is_active', $unit->is_active ?? true))
                class="w-4 h-4 rounded border-border text-accent-strong focus:ring-emerald-600/20"
            />
            <span>Active</span>
        </label>
    </div>
</div>
