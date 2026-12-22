@extends('layouts.app')

@section('title', 'New Customer')

@section('breadcrumbs')
    <a href="{{ route('customers.index') }}" class="text-ink-muted hover:text-ink transition-colors">Customers</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">New customer</span>
@endsection

@section('header')
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">New customer</h1>
            <p class="mt-1 text-sm text-ink-muted">Register a customer with GSTIN and billing/shipping addresses.</p>
        </div>
        <x-button :href="route('customers.index')" variant="secondary">Back</x-button>
    </div>
@endsection

@section('content')
    <form method="POST" action="{{ route('customers.store') }}">
        @csrf
        <x-card title="Customer details">
            @include('customers._form')
            <x-slot:footer>
                <div class="flex items-center justify-end gap-2">
                    <x-button :href="route('customers.index')" variant="secondary">Cancel</x-button>
                    <x-button type="submit">Create customer</x-button>
                </div>
            </x-slot:footer>
        </x-card>
    </form>
@endsection
