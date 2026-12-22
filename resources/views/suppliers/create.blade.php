@extends('layouts.app')

@section('title', 'New Supplier')

@section('breadcrumbs')
    <a href="{{ route('suppliers.index') }}" class="text-ink-muted hover:text-ink transition-colors">Suppliers</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">New supplier</span>
@endsection

@section('header')
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">New supplier</h1>
            <p class="mt-1 text-sm text-ink-muted">Register a supplier with GSTIN and billing/shipping addresses.</p>
        </div>
        <x-button :href="route('suppliers.index')" variant="secondary">Back</x-button>
    </div>
@endsection

@section('content')
    <form method="POST" action="{{ route('suppliers.store') }}">
        @csrf
        <x-card title="Supplier details">
            @include('customers._form')
            <x-slot:footer>
                <div class="flex items-center justify-end gap-2">
                    <x-button :href="route('suppliers.index')" variant="secondary">Cancel</x-button>
                    <x-button type="submit">Create supplier</x-button>
                </div>
            </x-slot:footer>
        </x-card>
    </form>
@endsection
