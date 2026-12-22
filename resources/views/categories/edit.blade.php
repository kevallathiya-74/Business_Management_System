@extends('layouts.app')

@section('title', 'Edit Category')

@section('breadcrumbs')
    <a href="{{ route('categories.index') }}" class="text-ink-muted hover:text-ink transition-colors">Categories</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <a href="{{ route('categories.show', $category) }}" class="text-ink-muted hover:text-ink transition-colors">{{ $category->name }}</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">Edit</span>
@endsection

@section('header')
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">Edit category</h1>
            <p class="mt-1 text-sm text-ink-muted">Update category metadata and hierarchy.</p>
        </div>
        <x-button :href="route('categories.show', $category)" variant="secondary">
            <x-lucide-arrow-left class="w-4 h-4" stroke-width="1.5" />
            <span>Back</span>
        </x-button>
    </div>
@endsection

@section('content')
    <form method="POST" action="{{ route('categories.update', $category) }}">
        @csrf
        @method('PUT')
        <x-card title="Category details">
            @include('categories._form', ['category' => $category])

            <x-slot:footer>
                <div class="flex items-center justify-end gap-2">
                    <x-button :href="route('categories.show', $category)" variant="secondary">Cancel</x-button>
                    <x-button type="submit">Save changes</x-button>
                </div>
            </x-slot:footer>
        </x-card>
    </form>
@endsection
