@extends('layouts.app')

@section('title', 'Edit Customer')

@section('breadcrumbs')
    <a href="{{ route('customers.index') }}" class="text-ink-muted hover:text-ink transition-colors">Customers</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <a href="{{ route('customers.show', $customer) }}" class="text-ink-muted hover:text-ink transition-colors">{{ $customer->name }}</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">Edit</span>
@endsection

@section('header')
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">Edit customer</h1>
            <p class="mt-1 text-sm text-ink-muted">Update contact details, GSTIN, and addresses.</p>
        </div>
        <x-button :href="route('customers.show', $customer)" variant="secondary">Back</x-button>
    </div>
@endsection

@section('content')
    <form method="POST" action="{{ route('customers.update', $customer) }}">
        @csrf
        @method('PUT')
        <x-card title="Customer details">
            @include('customers._form', ['customer' => $customer])
            <x-slot:footer>
                <div class="flex items-center justify-end gap-2">
                    <x-button :href="route('customers.show', $customer)" variant="secondary">Cancel</x-button>
                    <x-button type="submit">Save changes</x-button>
                </div>
            </x-slot:footer>
        </x-card>
    </form>
@endsection
