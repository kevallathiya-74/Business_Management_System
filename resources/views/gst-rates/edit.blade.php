@extends('layouts.app')

@section('title', 'Edit GST Rate')

@section('breadcrumbs')
    <a href="{{ route('gst-rates.index') }}" class="text-ink-muted hover:text-ink transition-colors">GST Rates</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">Edit {{ $gstRate->name }}</span>
@endsection

@section('header')
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">Edit GST rate</h1>
            <p class="mt-1 text-sm text-ink-muted">Update tax percentages for {{ $gstRate->name }}.</p>
        </div>
        <x-button :href="route('gst-rates.index')" variant="secondary">Back</x-button>
    </div>
@endsection

@section('content')
    <form method="POST" action="{{ route('gst-rates.update', $gstRate) }}">
        @csrf
        @method('PUT')
        <x-card title="GST slab details">
            @include('gst-rates._form', ['gstRate' => $gstRate])
            <x-slot:footer>
                <div class="flex items-center justify-end gap-2">
                    <x-button :href="route('gst-rates.index')" variant="secondary">Cancel</x-button>
                    <x-button type="submit">Save changes</x-button>
                </div>
            </x-slot:footer>
        </x-card>
    </form>
@endsection
