<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@hasSection('title')@yield('title') — {{ config('app.name', 'Business Management System') }}@else{{ $title ?? config('app.name', 'Business Management System') }}@endif</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500;600&family=Fira+Sans:wght@400;500;600&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-canvas text-ink antialiased">
    <div class="min-h-screen flex flex-col justify-center items-center px-4 py-10">
        {{-- Brand mark --}}
        <div class="mb-6 flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg bg-accent-strong flex items-center justify-center">
                <x-lucide-boxes class="w-4 h-4 text-white" stroke-width="1.75" />
            </span>
            <div class="leading-tight">
                <span class="block text-base font-semibold text-ink">BMS Ledger</span>
                <span class="block text-xs text-ink-muted">Wholesale Inventory &amp; GST ERP</span>
            </div>
        </div>

        {{-- Auth card --}}
        <div class="w-full max-w-md bg-surface border border-border rounded-xl p-6 sm:p-8 shadow-xs">
            @isset($slot)
                {{ $slot }}
            @else
                @yield('content')
            @endisset
        </div>

        <p class="mt-6 text-xs text-ink-muted">
            {{ config('app.name', 'Business Management System') }} &middot; Multi-branch inventory &amp; invoicing
        </p>
    </div>
</body>
</html>
