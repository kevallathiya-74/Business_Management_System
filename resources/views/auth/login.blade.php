@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
    <div class="mb-6">
        <h1 class="text-lg font-semibold text-ink">Sign in to Aarambh Billing</h1>
        <p class="mt-1 text-xs text-ink-muted">
            Access branch inventory, GST invoicing, and stock ledgers
        </p>
    </div>

    @if (session('status'))
        <div class="mb-4 p-3 rounded-lg bg-accent-soft border border-emerald-200 text-xs text-emerald-900">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ \Illuminate\Support\Facades\Route::has('login') ? route('login') : url('/login') }}" class="space-y-4">
        @csrf

        <x-input
            name="email"
            type="email"
            label="Email address"
            placeholder="name@company.com"
            autocomplete="email"
            autocapitalize="none"
            spellcheck="false"
            required
            autofocus
        >
            <x-slot:leading>
                <x-lucide-mail class="w-4 h-4" stroke-width="1.5" />
            </x-slot:leading>
        </x-input>

        <div class="space-y-1.5" x-data="{ showPassword: false }">
            <label for="password" class="block text-xs font-medium text-ink-secondary">
                Password <span class="text-red-600" aria-hidden="true">*</span>
            </label>
            <div class="relative">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-ink-muted">
                    <x-lucide-lock class="w-4 h-4" stroke-width="1.5" />
                </div>
                <input
                    id="password"
                    name="password"
                    :type="showPassword ? 'text' : 'password'"
                    autocomplete="current-password"
                    required
                    placeholder="Enter your password"
                    @class([
                        'block w-full h-9 rounded-lg border bg-surface pl-9 pr-9 text-sm text-ink placeholder:text-slate-400 transition-colors focus:outline-none focus:ring-2 focus:ring-emerald-600/20 focus:border-emerald-700',
                        'border-red-500 focus:border-red-600 focus:ring-red-600/20' => $errors->has('password'),
                        'border-border' => !$errors->has('password'),
                    ])
                />
                <button
                    type="button"
                    @click="showPassword = !showPassword"
                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-ink-muted hover:text-ink cursor-pointer transition-colors"
                    :aria-label="showPassword ? 'Hide password' : 'Show password'"
                >
                    <x-lucide-eye x-show="!showPassword" class="w-4 h-4" stroke-width="1.5" />
                    <x-lucide-eye-off x-show="showPassword" x-cloak class="w-4 h-4" stroke-width="1.5" />
                </button>
            </div>
            @error('password')
                <p class="text-xs text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center justify-between pt-0.5">
            <label for="remember" class="inline-flex items-center gap-2 text-xs text-ink-secondary cursor-pointer select-none">
                <input
                    id="remember"
                    name="remember"
                    type="checkbox"
                    class="w-4 h-4 rounded border-border text-accent-strong focus:ring-emerald-600/30"
                />
                <span>Keep me signed in</span>
            </label>
        </div>

        <div class="pt-1">
            <x-button type="submit" class="w-full" data-loading-text="Signing in...">
                Sign in
            </x-button>
        </div>
    </form>
@endsection
