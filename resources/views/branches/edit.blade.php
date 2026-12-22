@extends('layouts.app')

@section('title', 'Edit Branch')

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}" class="text-ink-muted hover:text-ink">Dashboard</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <a href="{{ route('branches.index') }}" class="text-ink-muted hover:text-ink">Branches</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">{{ $branch->name }}</span>
@endsection

@section('content')
    <div class="max-w-3xl space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-semibold text-ink">Edit Branch</h1>
            @can('delete', $branch)
                <form method="POST" action="{{ route('branches.destroy', $branch) }}" onsubmit="return confirm('Delete this branch?');">
                    @csrf
                    @method('DELETE')
                    <x-button type="submit" variant="danger" size="sm">Delete</x-button>
                </form>
            @endcan
        </div>

        <x-card>
            <form method="POST" action="{{ route('branches.update', $branch) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input name="name" label="Branch Name" :value="$branch->name" required />
                    <x-input name="code" label="Branch Code" :value="$branch->code" :mono="true" required />
                    <x-input name="gstin" label="GSTIN" :value="$branch->gstin" :mono="true" />
                    <x-input name="email" type="email" label="Email" :value="$branch->email" />
                    <x-input name="phone" label="Phone" :value="$branch->phone" />
                    <x-input name="postal_code" label="Postal Code" :value="$branch->postal_code" :mono="true" />
                    <div class="sm:col-span-2">
                        <x-input name="address_line_1" label="Address Line 1" :value="$branch->address_line_1" />
                    </div>
                    <div class="sm:col-span-2">
                        <x-input name="address_line_2" label="Address Line 2" :value="$branch->address_line_2" />
                    </div>
                    <x-input name="city" label="City" :value="$branch->city" />
                    <x-input name="state" label="State" :value="$branch->state" />
                    <x-input name="state_code" label="State Code" :value="$branch->state_code" :mono="true" />
                </div>

                <div class="flex flex-wrap gap-6 pt-2">
                    <label class="inline-flex items-center gap-2 text-xs text-ink-secondary cursor-pointer">
                        <input type="checkbox" name="is_head_office" value="1" @checked(old('is_head_office', $branch->is_head_office)) class="rounded border-border text-accent-strong" />
                        <span>Head Office</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-xs text-ink-secondary cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $branch->is_active)) class="rounded border-border text-accent-strong" />
                        <span>Active</span>
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-border">
                    <x-button href="{{ route('branches.index') }}" variant="secondary">Cancel</x-button>
                    <x-button type="submit">Save Changes</x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
