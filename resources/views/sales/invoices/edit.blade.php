@extends('layouts.app')

@section('title', 'Edit ' . $invoice->invoice_number)

@section('breadcrumbs')
    <a href="{{ route('sales-invoices.index') }}" class="text-ink-muted hover:text-ink transition-colors">Sales Invoices</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <a href="{{ route('sales-invoices.show', $invoice) }}" class="text-ink-muted hover:text-ink transition-colors">{{ $invoice->invoice_number }}</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">Edit</span>
@endsection

@section('header')
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">Edit Draft Invoice {{ $invoice->invoice_number }}</h1>
            <p class="mt-1 text-sm text-ink-muted">Update line items or confirm the invoice to deduct stock.</p>
        </div>
        <x-button :href="route('sales-invoices.show', $invoice)" variant="secondary">Back</x-button>
    </div>
@endsection

@section('content')
    <form method="POST" action="{{ route('sales-invoices.update', $invoice) }}">
        @csrf
        @method('PUT')
        @include('sales.invoices._form')
    </form>
@endsection
