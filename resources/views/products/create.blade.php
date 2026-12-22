@extends('layouts.app')

@section('title', 'New Product')

@section('breadcrumbs')
    <a href="{{ route('products.index') }}" class="text-ink-muted hover:text-ink transition-colors">Products</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">New product</span>
@endsection

@section('header')
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">New product</h1>
            <p class="mt-1 text-sm text-ink-muted">Register a product or service in your catalog.</p>
        </div>
        <x-button :href="route('products.index')" variant="secondary">Back</x-button>
    </div>
@endsection

@section('content')
    <form method="POST" action="{{ route('products.store') }}">
        @csrf
        <x-card title="Product details">
            @include('products._form')
            <x-slot:footer>
                <div class="flex items-center justify-end gap-2">
                    <x-button :href="route('products.index')" variant="secondary">Cancel</x-button>
                    <x-button type="submit">Create product</x-button>
                </div>
            </x-slot:footer>
        </x-card>
    </form>
@endsection
