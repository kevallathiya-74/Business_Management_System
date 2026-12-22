@php
    $isEdit = isset($category);
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <x-input
        label="Category name"
        name="name"
        :value="$category->name ?? ''"
        required
        placeholder="e.g. Fasteners & Bolts"
    />

    <x-input
        label="Slug"
        name="slug"
        :value="$category->slug ?? ''"
        mono
        hint="Leave blank to auto-generate from name."
        placeholder="fasteners-bolts"
    />

    <x-select
        label="Parent category"
        name="parent_id"
        placeholder="None (top-level category)"
    >
        @foreach ($parentCategories as $parent)
            <option value="{{ $parent->id }}" @selected((string) old('parent_id', $category->parent_id ?? '') === (string) $parent->id)>
                {{ $parent->name }}
            </option>
        @endforeach
    </x-select>

    <div class="flex items-end pb-1.5">
        <label class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
            <input
                type="checkbox"
                name="is_active"
                value="1"
                @checked(old('is_active', $category->is_active ?? true))
                class="w-4 h-4 rounded border-border text-accent-strong focus:ring-emerald-600/20"
            />
            <span>Active category</span>
        </label>
    </div>

    <div class="sm:col-span-2 space-y-1.5">
        <label for="description" class="block text-xs font-medium text-ink-secondary">Description</label>
        <textarea
            id="description"
            name="description"
            rows="3"
            class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-ink placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-600/20 focus:border-emerald-700"
            placeholder="Optional notes about this category..."
        >{{ old('description', $category->description ?? '') }}</textarea>
        @error('description')
            <p class="text-xs text-red-700">{{ $message }}</p>
        @enderror
    </div>
</div>
