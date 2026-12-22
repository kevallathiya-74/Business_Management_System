@extends('layouts.app')

@section('title', 'New Unit')

@section('breadcrumbs')
    <a href="{{ route('units.index') }}" class="text-ink-muted hover:text-ink transition-colors">Units</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">New unit</span>
@endsection

@section('header')
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">New unit</h1>
            <p class="mt-1 text-sm text-ink-muted">Define a unit of measure for products.</p>
        </div>
        <x-button :href="route('units.index')" variant="secondary">Back</x-button>
    </div>
@endsection

@section('content')
    <form method="POST" action="{{ route('units.store') }}">
        @csrf
        <x-card title="Unit details">
            @include('units._form')
            <x-slot:footer>
                <div class="flex items-center justify-end gap-2">
                    <x-button :href="route('units.index')" variant="secondary">Cancel</x-button>
                    <x-button type="submit">Create unit</x-button>
                </div>
            </x-slot:footer>
        </x-card>
    </form>
@endsection
