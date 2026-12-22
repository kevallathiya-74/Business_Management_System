@extends('layouts.app')

@section('title', 'New Branch')

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}" class="text-ink-muted hover:text-ink">Dashboard</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <a href="{{ route('branches.index') }}" class="text-ink-muted hover:text-ink">Branches</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">New</span>
@endsection

@section('content')
    <div class="max-w-3xl space-y-6">
        <h1 class="text-xl font-semibold text-ink">Create Branch</h1>

        <x-card>
            <form method="POST" action="{{ route('branches.store') }}" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input name="name" label="Branch Name" required />
                    <x-input name="code" label="Branch Code" :mono="true" placeholder="GJ-HQ" required />
                    <x-input name="gstin" label="GSTIN" :mono="true" placeholder="24AABCA1234F1Z5" />
                    <x-input name="email" type="email" label="Email" />
                    <x-input name="phone" label="Phone" />
                    <x-input name="postal_code" label="Postal Code" :mono="true" />
                    <div class="sm:col-span-2">
                        <x-input name="address_line_1" label="Address Line 1" />
                    </div>
                    <div class="sm:col-span-2">
                        <x-input name="address_line_2" label="Address Line 2" />
                    </div>
                    <x-input name="city" label="City" />
                    <x-input name="state" label="State" />
                    <x-input name="state_code" label="State Code" :mono="true" placeholder="24" />
                </div>

                <div class="flex flex-wrap gap-6 pt-2">
                    <label class="inline-flex items-center gap-2 text-xs text-ink-secondary cursor-pointer">
                        <input type="checkbox" name="is_head_office" value="1" @checked(old('is_head_office')) class="rounded border-border text-accent-strong" />
                        <span>Head Office</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-xs text-ink-secondary cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="rounded border-border text-accent-strong" />
                        <span>Active</span>
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-border">
                    <x-button href="{{ route('branches.index') }}" variant="secondary">Cancel</x-button>
                    <x-button type="submit">Create Branch</x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
