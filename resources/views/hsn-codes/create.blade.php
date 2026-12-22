@extends('layouts.app')

@section('title', 'New HSN Code')

@section('breadcrumbs')
    <a href="{{ route('hsn-codes.index') }}" class="text-ink-muted hover:text-ink transition-colors">HSN Codes</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">New HSN code</span>
@endsection

@section('header')
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">New HSN code</h1>
            <p class="mt-1 text-sm text-ink-muted">Register a new HSN or SAC code.</p>
        </div>
        <x-button :href="route('hsn-codes.index')" variant="secondary">Back</x-button>
    </div>
@endsection

@section('content')
    <form method="POST" action="{{ route('hsn-codes.store') }}">
        @csrf
        <x-card title="HSN code details">
            @include('hsn-codes._form')
            <x-slot:footer>
                <div class="flex items-center justify-end gap-2">
                    <x-button :href="route('hsn-codes.index')" variant="secondary">Cancel</x-button>
                    <x-button type="submit">Create HSN code</x-button>
                </div>
            </x-slot:footer>
        </x-card>
    </form>
@endsection
