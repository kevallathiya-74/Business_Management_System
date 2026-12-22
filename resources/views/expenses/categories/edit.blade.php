@extends('layouts.app')

@section('title', "Edit {$category->name}")

@section('breadcrumbs')
    <a href="{{ route('expense-categories.index') }}" class="hover:text-ink transition-colors">Expense Categories</a>
    <span class="mx-1.5 text-ink-muted">/</span>
    <span class="text-ink font-medium">Edit</span>
@endsection

@section('header')
    <h1 class="text-xl font-semibold text-ink tracking-tight">Edit Expense Category</h1>
@endsection

@section('content')
    <x-card class="max-w-xl">
        <form method="POST" action="{{ route('expense-categories.update', $category) }}" class="space-y-4">
            @csrf
            @method('PUT')
            <x-input label="Name" name="name" :value="$category->name" required />
            <x-input label="Description" name="description" :value="$category->description" />

            <label class="inline-flex items-center gap-2 text-sm text-ink-secondary cursor-pointer">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active)) class="rounded border-border text-accent-strong focus:ring-emerald-600/20" />
                <span>Active</span>
            </label>

            <div class="flex items-center justify-end gap-2 pt-2">
                <x-button :href="route('expense-categories.index')" variant="ghost">Cancel</x-button>
                <x-button type="submit">Save Changes</x-button>
            </div>
        </form>
    </x-card>
@endsection
