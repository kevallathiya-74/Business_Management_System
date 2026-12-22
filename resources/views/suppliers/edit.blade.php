@extends('layouts.app')

@section('title', 'Edit Supplier')

@section('breadcrumbs')
    <a href="{{ route('suppliers.index') }}" class="text-ink-muted hover:text-ink transition-colors">Suppliers</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <a href="{{ route('suppliers.show', $supplier) }}" class="text-ink-muted hover:text-ink transition-colors">{{ $supplier->name }}</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">Edit</span>
@endsection

@section('header')
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">Edit supplier</h1>
            <p class="mt-1 text-sm text-ink-muted">Update contact details, GSTIN, and addresses.</p>
        </div>
        <x-button :href="route('suppliers.show', $supplier)" variant="secondary">Back</x-button>
    </div>
@endsection

@section('content')
    <form method="POST" action="{{ route('suppliers.update', $supplier) }}">
        @csrf
        @method('PUT')
        <x-card title="Supplier details">
            @include('customers._form', ['supplier' => $supplier])
            <x-slot:footer>
                <div class="flex items-center justify-end gap-2">
                    <x-button :href="route('suppliers.show', $supplier)" variant="secondary">Cancel</x-button>
                    <x-button type="submit">Save changes</x-button>
                </div>
            </x-slot:footer>
        </x-card>
    </form>
@endsection
