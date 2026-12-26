<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@hasSection('title')@yield('title') — {{ config('app.name', 'Aarambh Billing') }}@else{{ $title ?? config('app.name', 'Aarambh Billing') }}@endif</title>
    <meta name="description" content="Aarambh Billing — Multi-branch wholesale inventory, GST invoicing, stock ledgers, and barcode billing.">
    <meta name="theme-color" content="#047857">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Aarambh Billing">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('pwa-icons/apple-touch-icon.png') }}">
    <link rel="icon" type="image/jpeg" href="{{ asset('aarambh-logo.jpeg') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500;600&family=Fira+Sans:wght@400;500;600&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500;600&family=Fira+Sans:wght@400;500;600&display=swap" rel="stylesheet"></noscript>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-canvas text-ink antialiased" x-data>
    <div
        x-show="!$store.pwa.online"
        x-cloak
        class="bg-amber-50 border-b border-amber-200 px-4 py-2 text-center text-xs text-amber-900"
        role="status"
    >
        You are offline. Sign in and live business operations require connectivity.
    </div>

    <main class="min-h-screen flex flex-col justify-center items-center px-4 py-10">
        {{-- Brand mark --}}
        <div class="mb-6 flex flex-col items-center text-center gap-2">
            <a href="{{ route('home') }}" class="inline-flex items-center justify-center rounded-xl bg-surface border border-border px-4 py-2.5 shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent">
                <img
                    src="{{ asset('aarambh-logo.jpeg') }}"
                    alt="Aarambh Billing"
                    fetchpriority="high"
                    decoding="async"
                    class="h-10 w-auto object-contain"
                />
            </a>
            <div class="leading-tight">
                <span class="block text-base font-semibold tracking-tight text-ink">Aarambh Billing</span>
                <span class="block text-xs text-ink-muted">Wholesale Inventory &amp; GST Billing</span>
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
            Aarambh Billing &middot; Multi-branch inventory &amp; GST invoicing
        </p>
    </main>
</body>
</html>
