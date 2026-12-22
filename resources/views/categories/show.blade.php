@extends('layouts.app')

@section('title', $category->name)

@section('breadcrumbs')
    <a href="{{ route('categories.index') }}" class="text-ink-muted hover:text-ink transition-colors">Categories</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">{{ $category->name }}</span>
@endsection

@section('header')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <h1 class="text-xl font-semibold text-ink tracking-tight">{{ $category->name }}</h1>
            <x-badge :variant="$category->is_active ? 'success' : 'neutral'" dot>
                {{ $category->is_active ? 'Active' : 'Inactive' }}
            </x-badge>
        </div>
        <div class="flex items-center gap-2">
            <x-button :href="route('categories.index')" variant="secondary">Back</x-button>
            @can('categories.edit')
                <x-button :href="route('categories.edit', $category)">
                    <x-lucide-pencil class="w-4 h-4" stroke-width="1.5" />
                    <span>Edit</span>
                </x-button>
            @endcan
        </div>
    </div>
@endsection

@section('content')
    <div class="space-y-6">
        <x-card title="Category overview">
            <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Slug</dt>
                    <dd class="mt-1 font-mono text-xs text-ink">{{ $category->slug }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Parent category</dt>
                    <dd class="mt-1 text-ink">{{ $category->parent?->name ?? 'None' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Assigned products</dt>
                    <dd class="mt-1 font-medium tabular-nums text-ink">{{ $category->products_count }}</dd>
                </div>
                @if ($category->description)
                    <div class="sm:col-span-3">
                        <dt class="text-xs font-medium text-ink-muted">Description</dt>
                        <dd class="mt-1 text-ink-secondary">{{ $category->description }}</dd>
                    </div>
                @endif
            </dl>
        </x-card>

        @if ($category->children->isNotEmpty())
            <x-card title="Sub-categories" padding="none">
                <x-table>
                    <x-slot:head>
                        <th class="px-5 py-3">Name</th>
                        <th class="px-5 py-3">Slug</th>
                        <th class="px-5 py-3 text-right">Products</th>
                        <th class="px-5 py-3">Status</th>
                    </x-slot:head>
                    @foreach ($category->children as $child)
                        <tr>
                            <td class="px-5 py-3 font-medium text-ink">
                                <a href="{{ route('categories.show', $child) }}" class="hover:text-accent-strong">{{ $child->name }}</a>
                            </td>
                            <td class="px-5 py-3 font-mono text-xs text-ink-muted">{{ $child->slug }}</td>
                            <td class="px-5 py-3 text-right tabular-nums">{{ $child->products_count }}</td>
                            <td class="px-5 py-3">
                                <x-badge :variant="$child->is_active ? 'success' : 'neutral'" dot>
                                    {{ $child->is_active ? 'Active' : 'Inactive' }}
                                </x-badge>
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            </x-card>
        @endif

        <x-card title="Products in this category" padding="none">
            @if ($products->isEmpty())
                <x-empty-state icon="package" title="No products in this category" />
            @else
                <x-table>
                    <x-slot:head>
                        <th class="px-5 py-3">SKU</th>
                        <th class="px-5 py-3">Product</th>
                        <th class="px-5 py-3">Unit</th>
                        <th class="px-5 py-3">GST Rate</th>
                        <th class="px-5 py-3 text-right">Selling Price</th>
                    </x-slot:head>
                    @foreach ($products as $product)
                        <tr>
                            <td class="px-5 py-3 font-mono text-xs text-ink-muted">{{ $product->sku }}</td>
                            <td class="px-5 py-3 font-medium text-ink">
                                <a href="{{ route('products.show', $product) }}" class="hover:text-accent-strong">{{ $product->name }}</a>
                            </td>
                            <td class="px-5 py-3 text-ink-secondary">{{ $product->unit?->short_name ?? '—' }}</td>
                            <td class="px-5 py-3 text-ink-secondary">{{ $product->gstRate?->name ?? '—' }}</td>
                            <td class="px-5 py-3 text-right font-mono tabular-nums">₹{{ number_format((float) $product->selling_price, 2) }}</td>
                        </tr>
                    @endforeach
                </x-table>

                @if ($products->hasPages())
                    <div class="px-5 pb-4">
                        <x-pagination :paginator="$products" />
                    </div>
                @endif
            @endif
        </x-card>
    </div>
@endsection
