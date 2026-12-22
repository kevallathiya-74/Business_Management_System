@extends('layouts.app')

@section('title', 'Expense Categories')

@section('breadcrumbs')
    <span class="text-ink font-medium">Expense Categories</span>
@endsection

@section('header')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">Expense Categories</h1>
            <p class="mt-1 text-sm text-ink-muted">Organize operating and administrative expenses.</p>
        </div>
        @can('expenses.create')
            <x-button :href="route('expense-categories.create')">
                <x-lucide-plus class="w-4 h-4" stroke-width="1.75" />
                <span>New category</span>
            </x-button>
        @endcan
    </div>
@endsection

@section('content')
    <x-card padding="none">
        <div class="p-4 border-b border-border">
            <form method="GET" action="{{ route('expense-categories.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <x-input name="search" :value="$search" placeholder="Search name or description..." />
                <x-select name="status" placeholder="All statuses" :options="['active' => 'Active', 'inactive' => 'Inactive']" :selected="$status" />
                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="secondary">Filter</x-button>
                    @if ($search !== '' || $status !== '')
                        <x-button :href="route('expense-categories.index')" variant="ghost">Reset</x-button>
                    @endif
                </div>
            </form>
        </div>

        @if ($categories->isEmpty())
            <x-empty-state icon="folder-kanban" title="No expense categories found" description="Create an expense category to classify branch expenses." />
        @else
            <x-table>
                <x-slot:head>
                    <th class="px-5 py-3">Name</th>
                    <th class="px-5 py-3">Description</th>
                    <th class="px-5 py-3 text-right">Expenses</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </x-slot:head>

                @foreach ($categories as $category)
                    <tr class="hover:bg-slate-50/60 transition-colors">
                        <td class="px-5 py-3.5 font-medium text-ink">{{ $category->name }}</td>
                        <td class="px-5 py-3.5 text-ink-secondary">{{ $category->description ?? '—' }}</td>
                        <td class="px-5 py-3.5 text-right tabular-nums">{{ $category->expenses_count }}</td>
                        <td class="px-5 py-3.5">
                            <x-badge :variant="$category->is_active ? 'success' : 'neutral'" dot>
                                {{ $category->is_active ? 'Active' : 'Inactive' }}
                            </x-badge>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="inline-flex items-center gap-1">
                                @can('expenses.edit')
                                    <x-button :href="route('expense-categories.edit', $category)" variant="ghost" size="sm">Edit</x-button>
                                @endcan
                                @can('expenses.delete')
                                    <form method="POST" action="{{ route('expense-categories.destroy', $category) }}" onsubmit="return confirm('Delete this expense category?')">
                                        @csrf
                                        @method('DELETE')
                                        <x-button type="submit" variant="ghost" size="sm" class="text-red-700 hover:bg-red-50">Delete</x-button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-table>

            <x-pagination :paginator="$categories" />
        @endif
    </x-card>
@endsection
