@extends('layouts.app')

@section('title', 'Expenses')

@section('breadcrumbs')
    <span class="text-ink font-medium">Expenses</span>
@endsection

@section('header')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">Expenses</h1>
            <p class="mt-1 text-sm text-ink-muted">Track branch-scoped operational expenses, optional GST, and supporting documents.</p>
        </div>
        @can('expenses.create')
            <x-button :href="route('expenses.create')">
                <x-lucide-plus class="w-4 h-4" stroke-width="1.75" />
                <span>Record expense</span>
            </x-button>
        @endcan
    </div>
@endsection

@section('content')
    <x-card padding="none">
        <div class="p-4 border-b border-border">
            <form method="GET" action="{{ route('expenses.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <x-input name="search" :value="$search" placeholder="Expense #, title, ref..." />

                <x-select name="branch_id" placeholder="All branches">
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((string) $branchId === (string) $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </x-select>

                <x-select name="expense_category_id" placeholder="All categories">
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected((string) $categoryId === (string) $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </x-select>

                <x-select name="status" placeholder="All statuses">
                    @foreach ($statuses as $st)
                        <option value="{{ $st->value }}" @selected($status === $st->value)>{{ ucfirst($st->value) }}</option>
                    @endforeach
                </x-select>

                <x-input type="date" name="from_date" :value="$fromDate" />

                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="secondary">Filter</x-button>
                    @if ($search !== '' || $branchId !== null || $categoryId !== null || $status !== '' || $fromDate !== '' || $toDate !== '')
                        <x-button :href="route('expenses.index')" variant="ghost">Reset</x-button>
                    @endif
                </div>
            </form>
        </div>

        @if ($expenses->isEmpty())
            <x-empty-state icon="receipt" title="No expenses found" description="Record your first branch expense with optional GST and receipt attachment." />
        @else
            <x-table>
                <x-slot:head>
                    <th class="px-5 py-3">Expense #</th>
                    <th class="px-5 py-3">Date</th>
                    <th class="px-5 py-3">Title &amp; Category</th>
                    <th class="px-5 py-3">Branch</th>
                    <th class="px-5 py-3 text-right">Tax</th>
                    <th class="px-5 py-3 text-right">Total</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </x-slot:head>

                @foreach ($expenses as $expense)
                    <tr class="hover:bg-slate-50/60 transition-colors">
                        <td class="px-5 py-3.5 font-mono text-xs font-medium text-ink">
                            <a href="{{ route('expenses.show', $expense) }}" class="hover:text-accent-strong">{{ $expense->expense_number }}</a>
                        </td>
                        <td class="px-5 py-3.5 text-ink-secondary tabular-nums">{{ $expense->expense_date->format('d M Y') }}</td>
                        <td class="px-5 py-3.5">
                            <div class="font-medium text-ink">{{ $expense->title }}</div>
                            <div class="text-xs text-ink-muted">{{ $expense->category?->name }}</div>
                        </td>
                        <td class="px-5 py-3.5 text-ink-secondary">{{ $expense->branch?->name }}</td>
                        <td class="px-5 py-3.5 text-right tabular-nums text-ink-secondary">₹{{ number_format((float) $expense->tax_amount, 2) }}</td>
                        <td class="px-5 py-3.5 text-right tabular-nums font-medium text-ink">₹{{ number_format((float) $expense->total_amount, 2) }}</td>
                        <td class="px-5 py-3.5">
                            <x-badge :variant="$expense->status->value === 'recorded' ? 'success' : 'danger'" dot>
                                {{ ucfirst($expense->status->value) }}
                            </x-badge>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="inline-flex items-center gap-1">
                                <x-button :href="route('expenses.show', $expense)" variant="ghost" size="sm">View</x-button>
                                @can('expenses.edit')
                                    <x-button :href="route('expenses.edit', $expense)" variant="ghost" size="sm">Edit</x-button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-table>

            <x-pagination :paginator="$expenses" />
        @endif
    </x-card>
@endsection
