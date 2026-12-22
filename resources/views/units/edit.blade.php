@extends('layouts.app')

@section('title', 'Edit Unit')

@section('breadcrumbs')
    <a href="{{ route('units.index') }}" class="text-ink-muted hover:text-ink transition-colors">Units</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">Edit {{ $unit->name }}</span>
@endsection

@section('header')
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">Edit unit</h1>
            <p class="mt-1 text-sm text-ink-muted">Update unit configuration.</p>
        </div>
        <x-button :href="route('units.index')" variant="secondary">Back</x-button>
    </div>
@endsection

@section('content')
    <form method="POST" action="{{ route('units.update', $unit) }}">
        @csrf
        @method('PUT')
        <x-card title="Unit details">
            @include('units._form', ['unit' => $unit])
            <x-slot:footer>
                <div class="flex items-center justify-end gap-2">
                    <x-button :href="route('units.index')" variant="secondary">Cancel</x-button>
                    <x-button type="submit">Save changes</x-button>
                </div>
            </x-slot:footer>
        </x-card>
    </form>
@endsection
