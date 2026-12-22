@extends('layouts.app')

@section('title', 'New User')

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}" class="text-ink-muted hover:text-ink">Dashboard</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <a href="{{ route('users.index') }}" class="text-ink-muted hover:text-ink">Users</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">New</span>
@endsection

@section('content')
    <div class="max-w-2xl space-y-6">
        <h1 class="text-xl font-semibold text-ink">Create User</h1>

        <x-card>
            <form method="POST" action="{{ route('users.store') }}" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input name="name" label="Full Name" required />
                    <x-input name="email" type="email" label="Email" required />
                    <x-input name="phone" label="Phone" />
                    <x-select
                        name="role_id"
                        label="Role"
                        placeholder="Select role"
                        :options="$roles->pluck('name', 'id')->all()"
                        required
                    />
                    <x-input name="password" type="password" label="Password" required />
                    <x-input name="password_confirmation" type="password" label="Confirm Password" required />
                </div>

                <div class="border-t border-border pt-4 space-y-2">
                    <label class="block text-xs font-medium text-ink-secondary">
                        Branch Access <span class="text-red-600">*</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        @foreach ($branches as $branch)
                            <div class="flex items-center justify-between p-2.5 rounded-lg border border-border bg-slate-50/50">
                                <label class="inline-flex items-center gap-2 text-xs text-ink cursor-pointer">
                                    <input
                                        type="checkbox"
                                        name="branch_ids[]"
                                        value="{{ $branch->id }}"
                                        @checked(in_array($branch->id, old('branch_ids', [])))
                                        class="rounded border-border text-accent-strong"
                                    />
                                    <span>{{ $branch->name }}</span>
                                </label>
                                <label class="inline-flex items-center gap-1 text-[11px] text-ink-muted cursor-pointer">
                                    <input
                                        type="radio"
                                        name="default_branch_id"
                                        value="{{ $branch->id }}"
                                        @checked((int) old('default_branch_id') === $branch->id)
                                    />
                                    <span>Default</span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                    @error('branch_ids')
                        <p class="text-xs text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <label class="inline-flex items-center gap-2 text-xs text-ink-secondary cursor-pointer pt-1">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="rounded border-border text-accent-strong" />
                    <span>Account Active</span>
                </label>

                <div class="flex justify-end gap-2 pt-3 border-t border-border">
                    <x-button href="{{ route('users.index') }}" variant="secondary">Cancel</x-button>
                    <x-button type="submit">Create User</x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
