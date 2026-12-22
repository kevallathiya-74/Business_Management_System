@extends('layouts.app')

@section('title', $expense->expense_number)

@section('breadcrumbs')
    <a href="{{ route('expenses.index') }}" class="hover:text-ink transition-colors">Expenses</a>
    <span class="mx-1.5 text-ink-muted">/</span>
    <span class="text-ink font-medium">{{ $expense->expense_number }}</span>
@endsection

@section('header')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <h1 class="text-xl font-semibold text-ink tracking-tight font-mono">{{ $expense->expense_number }}</h1>
            <x-badge :variant="$expense->status->value === 'recorded' ? 'success' : 'danger'" dot>
                {{ ucfirst($expense->status->value) }}
            </x-badge>
        </div>

        <div class="flex items-center gap-2">
            @can('expenses.edit')
                <x-button :href="route('expenses.edit', $expense)" variant="secondary">Edit</x-button>
            @endcan
            @can('expenses.delete')
                <form method="POST" action="{{ route('expenses.destroy', $expense) }}" onsubmit="return confirm('Delete this expense?')">
                    @csrf
                    @method('DELETE')
                    <x-button type="submit" variant="danger">Delete</x-button>
                </form>
            @endcan
        </div>
    </div>
@endsection

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <x-card title="Expense Summary" class="lg:col-span-2 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <div class="text-xs text-ink-muted">Title</div>
                    <div class="font-medium text-ink mt-0.5">{{ $expense->title }}</div>
                </div>
                <div>
                    <div class="text-xs text-ink-muted">Category</div>
                    <div class="text-ink mt-0.5">{{ $expense->category?->name }}</div>
                </div>
                <div>
                    <div class="text-xs text-ink-muted">Branch</div>
                    <div class="text-ink mt-0.5">{{ $expense->branch?->name }}</div>
                </div>
                <div>
                    <div class="text-xs text-ink-muted">Expense Date</div>
                    <div class="text-ink mt-0.5">{{ $expense->expense_date->format('d M Y') }}</div>
                </div>
                <div>
                    <div class="text-xs text-ink-muted">Reference #</div>
                    <div class="font-mono text-xs text-ink mt-0.5">{{ $expense->reference_number ?? '—' }}</div>
                </div>
                <div>
                    <div class="text-xs text-ink-muted">Recorded By</div>
                    <div class="text-ink mt-0.5">{{ $expense->creator?->name ?? '—' }}</div>
                </div>
            </div>

            @if ($expense->notes)
                <div class="pt-4 border-t border-border">
                    <div class="text-xs text-ink-muted mb-1">Notes</div>
                    <p class="text-sm text-ink-secondary whitespace-pre-line">{{ $expense->notes }}</p>
                </div>
            @endif
        </x-card>

        <div class="space-y-6">
            <x-card title="Amount &amp; GST">
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between text-ink-secondary">
                        <span>Base Amount</span>
                        <span class="tabular-nums">₹{{ number_format((float) $expense->amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-ink-secondary">
                        <span>GST / Tax</span>
                        <span class="tabular-nums">₹{{ number_format((float) $expense->tax_amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between font-semibold text-ink text-base pt-2 border-t border-border">
                        <span>Total Amount</span>
                        <span class="tabular-nums">₹{{ number_format((float) $expense->total_amount, 2) }}</span>
                    </div>
                </div>
            </x-card>

            <x-card title="Supporting Document">
                @if ($expense->document_path)
                    <div class="flex items-center justify-between gap-3 text-sm">
                        <span class="truncate text-ink-secondary">{{ $expense->document_name ?? 'Attachment' }}</span>
                        <x-button :href="route('expenses.document', $expense)" variant="secondary" size="sm">Download</x-button>
                    </div>
                @else
                    <p class="text-sm text-ink-muted">No document attached.</p>
                @endif
            </x-card>
        </div>
    </div>
@endsection
