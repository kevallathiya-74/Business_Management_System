@extends('layouts.app')

@section('title', 'Categories')

@section('breadcrumbs')
    <span class="text-ink font-medium">Categories</span>
@endsection

@section('header')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">Categories</h1>
            <p class="mt-1 text-sm text-ink-muted">Organize products into hierarchical catalog categories.</p>
        </div>
        @can('categories.create')
            <x-button :href="route('categories.create')">
                <x-lucide-plus class="w-4 h-4" stroke-width="1.75" />
                <span>New category</span>
            </x-button>
        @endcan
    </div>
@endsection

@section('content')
    <x-card padding="none">
        <div class="p-4 border-b border-border">
            <form method="GET" action="{{ route('categories.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <x-input
                    name="search"
                    :value="$search"
                    placeholder="Search name or slug..."
                >
                    <x-slot:leading>
                        <x-lucide-search class="w-4 h-4" stroke-width="1.5" />
                    </x-slot:leading>
                </x-input>

                <x-select name="parent_id" placeholder="All parent categories">
                    @foreach ($parentCategories as $parent)
                        <option value="{{ $parent->id }}" @selected((string) $parentId === (string) $parent->id)>
                            {{ $parent->name }}
                        </option>
                    @endforeach
                </x-select>

                <x-select
                    name="status"
                    placeholder="All statuses"
                    :options="['active' => 'Active', 'inactive' => 'Inactive']"
                    :selected="$status"
                />

                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="secondary" class="flex-1 sm:flex-none">Filter</x-button>
                    @if ($search !== '' || $status !== '' || $parentId !== '')
                        <x-button :href="route('categories.index')" variant="ghost">Reset</x-button>
                    @endif
                </div>
            </form>
        </div>

        @if ($categories->isEmpty())
            <x-empty-state
                icon="tags"
                title="No categories found"
                description="Create your first product category to structure your inventory catalog."
            >
                @can('categories.create')
                    <x-slot:action>
                        <x-button :href="route('categories.create')" size="sm">Create category</x-button>
                    </x-slot:action>
                @endcan
            </x-empty-state>
        @else
            <x-table>
                <x-slot:head>
                    <th class="px-5 py-3">Name</th>
                    <th class="px-5 py-3">Slug</th>
                    <th class="px-5 py-3">Parent</th>
                    <th class="px-5 py-3 text-right">Products</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </x-slot:head>

                @foreach ($categories as $category)
                    <tr class="hover:bg-slate-50/60 transition-colors">
                        <td class="px-5 py-3.5 font-medium text-ink">
                            <a href="{{ route('categories.show', $category) }}" class="hover:text-accent-strong transition-colors">
                                {{ $category->name }}
                            </a>
                        </td>
                        <td class="px-5 py-3.5 font-mono text-xs text-ink-muted">{{ $category->slug }}</td>
                        <td class="px-5 py-3.5 text-ink-secondary">{{ $category->parent?->name ?? '—' }}</td>
                        <td class="px-5 py-3.5 text-right tabular-nums">{{ $category->products_count }}</td>
                        <td class="px-5 py-3.5">
                            <x-badge :variant="$category->is_active ? 'success' : 'neutral'" dot>
                                {{ $category->is_active ? 'Active' : 'Inactive' }}
                            </x-badge>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="inline-flex items-center justify-end gap-1">
                                <x-button :href="route('categories.show', $category)" variant="ghost" size="sm" title="View">
                                    <x-lucide-eye class="w-3.5 h-3.5" stroke-width="1.5" />
                                </x-button>
                                @can('categories.edit')
                                    <x-button :href="route('categories.edit', $category)" variant="ghost" size="sm" title="Edit">
                                        <x-lucide-pencil class="w-3.5 h-3.5" stroke-width="1.5" />
                                    </x-button>
                                @endcan
                                @can('categories.delete')
                                    <form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm('Delete this category?');">
                                        @csrf
                                        @method('DELETE')
                                        <x-button type="submit" variant="ghost" size="sm" class="text-red-700 hover:bg-red-50 hover:text-red-800" title="Delete">
                                            <x-lucide-trash-2 class="w-3.5 h-3.5" stroke-width="1.5" />
                                        </x-button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-table>

            @if ($categories->hasPages())
                <div class="px-5 pb-4">
                    <x-pagination :paginator="$categories" />
                </div>
            @endif
        @endif
    </x-card>
@endsection
