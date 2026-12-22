@extends('layouts.app')

@section('title', 'Record Expense')

@section('breadcrumbs')
    <a href="{{ route('expenses.index') }}" class="hover:text-ink transition-colors">Expenses</a>
    <span class="mx-1.5 text-ink-muted">/</span>
    <span class="text-ink font-medium">New</span>
@endsection

@section('header')
    <h1 class="text-xl font-semibold text-ink tracking-tight">Record Expense</h1>
@endsection

@section('content')
    <x-card class="max-w-3xl">
        <form
            method="POST"
            action="{{ route('expenses.store') }}"
            enctype="multipart/form-data"
            x-data="{
                amount: {{ (float) old('amount', 0) }},
                gstApplicable: {{ old('gst_applicable') ? 'true' : 'false' }},
                gstRate: {{ (float) old('gst_rate', 18) }},
                taxAmount: {{ (float) old('tax_amount', 0) }},
                recalcTax() {
                    if (!this.gstApplicable) { this.taxAmount = 0; return; }
                    this.taxAmount = Math.round((Number(this.amount) || 0) * ((Number(this.gstRate) || 0) / 100) * 100) / 100;
                }
            }"
            class="space-y-5"
        >
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-select label="Branch" name="branch_id" required>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((int) old('branch_id', $defaultBranchId) === (int) $branch->id)>
                            {{ $branch->name }}
                        </option>
                    @endforeach
                </x-select>

                <x-select label="Expense Category" name="expense_category_id" placeholder="Select category" required>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('expense_category_id') === (string) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </x-select>

                <x-input label="Title" name="title" required placeholder="e.g. Monthly Warehouse Electricity" />
                <x-input label="Expense Date" name="expense_date" type="date" :value="old('expense_date', now()->toDateString())" required />
                <x-input label="Base Amount (₹)" name="amount" type="number" step="0.01" min="0.01" x-model.number="amount" @input="recalcTax()" required />
                <x-input label="Reference / Bill #" name="reference_number" placeholder="Optional bill reference" />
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

            <div>
                <label for="document" class="block text-xs font-medium text-ink-secondary mb-1.5">Supporting Document (PDF, JPG, PNG, WEBP — max 5 MB)</label>
                <input id="document" type="file" name="document" accept=".pdf,.jpg,.jpeg,.png,.webp" class="block w-full text-sm text-ink-secondary file:mr-4 file:py-2 file:px-3 file:rounded-lg file:border file:border-border file:text-xs file:font-medium file:bg-surface hover:file:bg-slate-50" />
                @error('document') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="notes" class="block text-xs font-medium text-ink-secondary mb-1.5">Notes</label>
                <textarea id="notes" name="notes" rows="3" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-ink">{{ old('notes') }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <x-button :href="route('expenses.index')" variant="ghost">Cancel</x-button>
                <x-button type="submit">Record Expense</x-button>
            </div>
        </form>
    </x-card>
@endsection
