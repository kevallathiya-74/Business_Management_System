@extends('layouts.app')

@section('title', 'Change Password')

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}" class="text-ink-muted hover:text-ink">Dashboard</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">Change Password</span>
@endsection

@section('content')
    <div class="max-w-lg space-y-6">
        <div>
            <h1 class="text-xl font-semibold text-ink">Change Password</h1>
            <p class="mt-1 text-xs text-ink-muted">Update your account password. Use at least 8 characters.</p>
        </div>

        <x-card>
            <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <x-input
                    name="current_password"
                    type="password"
                    label="Current Password"
                    autocomplete="current-password"
                    required
                />

                <x-input
                    name="password"
                    type="password"
                    label="New Password"
                    hint="Minimum 8 characters"
                    autocomplete="new-password"
                    required
                />

                <x-input
                    name="password_confirmation"
                    type="password"
                    label="Confirm New Password"
                    autocomplete="new-password"
                    required
                />

                <div class="flex justify-end gap-2 pt-3 border-t border-border">
                    <x-button href="{{ route('dashboard') }}" variant="secondary">Cancel</x-button>
                    <x-button type="submit">Update Password</x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
