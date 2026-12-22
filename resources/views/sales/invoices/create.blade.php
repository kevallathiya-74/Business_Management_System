@extends('layouts.app')

@section('title', 'New Sales Invoice')

@section('breadcrumbs')
    <a href="{{ route('sales-invoices.index') }}" class="text-ink-muted hover:text-ink transition-colors">Sales Invoices</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">New Invoice</span>
@endsection

@section('header')
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">New Sales Invoice</h1>
            <p class="mt-1 text-sm text-ink-muted">Build a GST tax invoice and optionally confirm to deduct warehouse stock.</p>
        </div>
        <x-button :href="route('sales-invoices.index')" variant="secondary">Cancel</x-button>
    </div>
@endsection

@section('content')
    <form method="POST" action="{{ route('sales-invoices.store') }}">
        @csrf
        @include('sales.invoices._form')
    </form>
@endsection
