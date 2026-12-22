@extends('layouts.app')

@section('title', "Edit {$expense->expense_number}")

@section('breadcrumbs')
    <a href="{{ route('expenses.index') }}" class="hover:text-ink transition-colors">Expenses</a>
    <span class="mx-1.5 text-ink-muted">/</span>
    <a href="{{ route('expenses.show', $expense) }}" class="hover:text-ink transition-colors">{{ $expense->expense_number }}</a>
    <span class="mx-1.5 text-ink-muted">/</span>
    <span class="text-ink font-medium">Edit</span>
@endsection

@section('header')
    <h1 class="text-xl font-semibold text-ink tracking-tight">Edit Expense {{ $expense->expense_number }}</h1>
@endsection

@section('content')
    <x-card class="max-w-3xl">
        <form
            method="POST"
            action="{{ route('expenses.update', $expense) }}"
            enctype="multipart/form-data"
            x-data="{
                amount: {{ (float) old('amount', $expense->amount) }},
                gstApplicable: {{ old('gst_applicable', (float) $expense->tax_amount > 0) ? 'true' : 'false' }},
                gstRate: {{ (float) old('gst_rate', (float) $expense->amount > 0 && (float) $expense->tax_amount > 0 ? round(((float) $expense->tax_amount / (float) $expense->amount) * 100, 2) : 18) }},
                taxAmount: {{ (float) old('tax_amount', $expense->tax_amount) }},
                recalcTax() {
                    if (!this.gstApplicable) { this.taxAmount = 0; return; }
                    this.taxAmount = Math.round((Number(this.amount) || 0) * ((Number(this.gstRate) || 0) / 100) * 100) / 100;
                }
            }"
            class="space-y-5"
        >
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-select label="Branch" name="branch_id" required>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((int) old('branch_id', $expense->branch_id) === (int) $branch->id)>
                            {{ $branch->name }}
                        </option>
                    @endforeach
                </x-select>

                <x-select label="Expense Category" name="expense_category_id" required>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) old('expense_category_id', $expense->expense_category_id) === (int) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </x-select>

                <x-input label="Title" name="title" :value="$expense->title" required />
                <x-input label="Expense Date" name="expense_date" type="date" :value="$expense->expense_date->toDateString()" required />
                <x-input label="Base Amount (₹)" name="amount" type="number" step="0.01" min="0.01" x-model.number="amount" @input="recalcTax()" required />
                <x-input label="Reference / Bill #" name="reference_number" :value="$expense->reference_number" />

                <x-select label="Status" name="status" required>
                    @foreach ($statuses as $st)
                        <option value="{{ $st->value }}" @selected(old('status', $expense->status->value) === $st->value)>
                            {{ ucfirst($st->value) }}
                        </option>
                    @endforeach
                </x-select>
            </div>

            <div class="p-4 rounded-lg border border-border bg-slate-50/60 space-y-3">
                <label class="inline-flex items-center gap-2 text-sm font-medium text-ink cursor-pointer">
                    <input type="checkbox" name="gst_applicable" value="1" x-model="gstApplicable" @change="recalcTax()" class="rounded border-border text-accent-strong" />
                    <span>Apply GST treatment</span>
                </label>

                <div x-show="gstApplicable" x-cloak class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-1">
                    <div>
                        <label for="gst_rate" class="block text-xs font-medium text-ink-secondary mb-1.5">GST Rate (%)</label>
                        <input id="gst_rate" type="number" step="0.01" min="0" max="100" name="gst_rate" x-model.number="gstRate" @input="recalcTax()" class="block w-full h-9 rounded-lg border border-border bg-surface px-3 text-sm tabular-nums" />
                    </div>
                    <div>
                        <label for="tax_amount" class="block text-xs font-medium text-ink-secondary mb-1.5">Tax Amount (₹)</label>
                        <input id="tax_amount" type="number" step="0.01" min="0" name="tax_amount" x-model.number="taxAmount" class="block w-full h-9 rounded-lg border border-border bg-surface px-3 text-sm tabular-nums" />
                    </div>
                    <div>
                        <div class="text-xs font-medium text-ink-secondary mb-1.5">Total Amount</div>
                        <div class="h-9 flex items-center font-semibold text-ink tabular-nums" x-text="`₹${((Number(amount) || 0) + (gstApplicable ? (Number(taxAmount) || 0) : 0)).toFixed(2)}`"></div>
                    </div>
                </div>
            </div>

            <div class="space-y-2">
                <label for="document" class="block text-xs font-medium text-ink-secondary">Replace Document (PDF, JPG, PNG, WEBP — max 5 MB)</label>
                @if ($expense->document_path)
                    <div class="flex items-center justify-between text-xs text-ink-secondary bg-slate-50 border border-border rounded-lg px-3 py-2">
                        <span>Current: <span class="font-medium text-ink">{{ $expense->document_name ?? 'Attachment' }}</span></span>
                        <label class="inline-flex items-center gap-1.5 text-red-700 cursor-pointer">
                            <input type="checkbox" name="remove_document" value="1" class="rounded border-border" />
                            <span>Remove current document</span>
                        </label>
                    </div>
                @endif
                <input id="document" type="file" name="document" accept=".pdf,.jpg,.jpeg,.png,.webp" class="block w-full text-sm text-ink-secondary file:mr-4 file:py-2 file:px-3 file:rounded-lg file:border file:border-border file:text-xs file:font-medium file:bg-surface hover:file:bg-slate-50" />
                @error('document') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="notes" class="block text-xs font-medium text-ink-secondary mb-1.5">Notes</label>
                <textarea id="notes" name="notes" rows="3" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-ink">{{ old('notes', $expense->notes) }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <x-button :href="route('expenses.show', $expense)" variant="ghost">Cancel</x-button>
                <x-button type="submit">Save Changes</x-button>
            </div>
        </form>
    </x-card>
@endsection
