@extends('layouts.app')

@section('title', 'New Warehouse')

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}" class="text-ink-muted hover:text-ink">Dashboard</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <a href="{{ route('warehouses.index') }}" class="text-ink-muted hover:text-ink">Warehouses</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">New</span>
@endsection

@section('content')
    <div class="max-w-2xl space-y-6">
        <h1 class="text-xl font-semibold text-ink">Create Warehouse</h1>

        <x-card>
            <form method="POST" action="{{ route('warehouses.store') }}" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-select
                        name="branch_id"
                        label="Branch"
                        placeholder="Select branch"
                        :options="$branches->pluck('name', 'id')->all()"
                        required
                    />
                    <x-input name="code" label="Warehouse Code" :mono="true" placeholder="WH-AMD-01" required />
                    <div class="sm:col-span-2">
                        <x-input name="name" label="Warehouse Name" required />
                    </div>
                    <div class="sm:col-span-2">
                        <x-input name="address" label="Address" />
                    </div>
                </div>

                <div class="flex flex-wrap gap-6 pt-2">
                    <label class="inline-flex items-center gap-2 text-xs text-ink-secondary cursor-pointer">
                        <input type="checkbox" name="is_default" value="1" @checked(old('is_default')) class="rounded border-border text-accent-strong" />
                        <span>Default Warehouse for Branch</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-xs text-ink-secondary cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="rounded border-border text-accent-strong" />
                        <span>Active</span>
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-border">
                    <x-button href="{{ route('warehouses.index') }}" variant="secondary">Cancel</x-button>
                    <x-button type="submit">Create Warehouse</x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
