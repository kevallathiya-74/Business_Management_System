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
<body class="bg-canvas text-ink antialiased" x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false">
    @php
        $navGroups = [
            [
                'label' => 'Overview',
                'items' => [
                    ['label' => 'Dashboard', 'route' => 'dashboard', 'match' => 'dashboard', 'icon' => 'layout-dashboard', 'permission' => 'dashboard.view'],
                ],
            ],
            [
                'label' => 'Inventory',
                'items' => [
                    ['label' => 'Stock on hand', 'route' => 'stocks.index', 'match' => 'stocks.*', 'icon' => 'boxes', 'permission' => 'stocks.view'],
                    ['label' => 'Stock movements', 'route' => 'stock-movements.index', 'match' => 'stock-movements.*', 'icon' => 'history', 'permission' => 'stocks.view'],
                    ['label' => 'Adjustments', 'route' => 'stock-adjustments.index', 'match' => 'stock-adjustments.*', 'icon' => 'sliders-horizontal', 'permission' => 'stocks.view'],
                    ['label' => 'Transfers', 'route' => 'stock-transfers.index', 'match' => 'stock-transfers.*', 'icon' => 'arrow-left-right', 'permission' => 'stocks.view'],
                ],
            ],
            [
                'label' => 'Sales',
                'items' => [
                    ['label' => 'Sales invoices', 'route' => 'sales-invoices.index', 'match' => 'sales-invoices.*', 'icon' => 'file-text', 'permission' => 'sales.view'],
                    ['label' => 'Sales returns', 'route' => 'sales-returns.index', 'match' => 'sales-returns.*', 'icon' => 'rotate-ccw', 'permission' => 'sales.view|sales.return'],
                    ['label' => 'Credit notes', 'route' => 'sales-credit-notes.index', 'match' => 'sales-credit-notes.*', 'icon' => 'file-minus', 'permission' => 'sales.view|sales.return'],
                ],
            ],
            [
                'label' => 'Purchases',
                'items' => [
                    ['label' => 'Purchase invoices', 'route' => 'purchase-invoices.index', 'match' => 'purchase-invoices.*', 'icon' => 'shopping-cart', 'permission' => 'purchases.view'],
                    ['label' => 'Purchase returns', 'route' => 'purchase-returns.index', 'match' => 'purchase-returns.*', 'icon' => 'rotate-ccw', 'permission' => 'purchases.view'],
                ],
            ],
            [
                'label' => 'Expenses',
                'items' => [
                    ['label' => 'Expenses', 'route' => 'expenses.index', 'match' => 'expenses.*', 'icon' => 'receipt', 'permission' => 'expenses.view'],
                    ['label' => 'Expense categories', 'route' => 'expense-categories.index', 'match' => 'expense-categories.*', 'icon' => 'folder-kanban', 'permission' => 'expenses.view'],
                ],
            ],
            [
                'label' => 'Catalog & parties',
                'items' => [
                    ['label' => 'Products', 'route' => 'products.index', 'match' => 'products.*', 'icon' => 'package', 'permission' => 'products.view'],
                    ['label' => 'Categories', 'route' => 'categories.index', 'match' => 'categories.*', 'icon' => 'tags', 'permission' => 'categories.view'],
                    ['label' => 'Units', 'route' => 'units.index', 'match' => 'units.*', 'icon' => 'scale', 'permission' => 'units.view'],
                    ['label' => 'HSN & GST rates', 'route' => 'hsn-codes.index', 'match' => 'hsn-codes.*|gst-rates.*', 'icon' => 'percent', 'permission' => 'hsn_codes.view|gst_rates.view'],
                    ['label' => 'Customers', 'route' => 'customers.index', 'match' => 'customers.*', 'icon' => 'users', 'permission' => 'customers.view'],
                    ['label' => 'Suppliers', 'route' => 'suppliers.index', 'match' => 'suppliers.*', 'icon' => 'truck', 'permission' => 'suppliers.view'],
                ],
            ],
            [
                'label' => 'Organization',
                'items' => [
                    ['label' => 'Businesses', 'route' => 'businesses.index', 'match' => 'businesses.*', 'icon' => 'building-2', 'permission' => 'settings.view'],
                    ['label' => 'Branches', 'route' => 'branches.index', 'match' => 'branches.*', 'icon' => 'building-2', 'permission' => 'branches.view'],
                    ['label' => 'Warehouses', 'route' => 'warehouses.index', 'match' => 'warehouses.*', 'icon' => 'warehouse', 'permission' => 'warehouses.view'],
                    ['label' => 'Reports', 'route' => 'reports.index', 'match' => 'reports.*', 'icon' => 'bar-chart-3', 'permission' => 'reports.view'],
                    ['label' => 'Users & roles', 'route' => 'users.index', 'match' => 'users.*|roles.*', 'icon' => 'shield-check', 'permission' => 'users.view'],
                ],
            ],
        ];

        $navGroups = collect($navGroups)
            ->map(function (array $group): array {
                $group['items'] = array_values(array_filter(
                    $group['items'],
                    fn (array $item): bool => auth()->check()
                        && \Illuminate\Support\Facades\Gate::any(explode('|', $item['permission']))
                ));

                return $group;
            })
            ->filter(fn (array $group): bool => $group['items'] !== [])
            ->values()
            ->all();

        $activeBranchName = session('active_branch_name')
            ?? (auth()->check() && method_exists(auth()->user(), 'defaultBranch') ? auth()->user()->defaultBranch()?->name : null)
            ?? 'Main Branch';
    @endphp

    <div class="min-h-screen flex bg-canvas">
        {{-- Mobile sidebar backdrop --}}
        <div
            x-show="sidebarOpen"
            x-cloak
            x-transition:enter="transition-opacity ease-out duration-150"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-in duration-100"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-slate-900/30 lg:hidden"
            aria-hidden="true"
        ></div>

        {{-- Sidebar --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-50 w-64 bg-surface border-r border-border flex flex-col -translate-x-full transition-transform duration-200 ease-out lg:translate-x-0 lg:static lg:inset-auto"
            aria-label="Primary navigation"
        >
            {{-- Brand header --}}
            <div class="h-14 px-4 flex items-center justify-between border-b border-border shrink-0">
                <a href="{{ \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : url('/') }}" class="flex items-center gap-2.5 min-w-0">
                    <img
                        src="{{ asset('aarambh-logo.jpeg') }}"
                        alt="Aarambh Billing"
                        class="h-8 w-auto max-w-[96px] object-contain rounded shrink-0"
                    />
                    <div class="min-w-0 leading-tight">
                        <span class="block text-sm font-semibold text-ink truncate">Aarambh Billing</span>
                        <span class="block text-[11px] text-ink-muted truncate">Wholesale &amp; GST ERP</span>
                    </div>
                </a>
                <button
                    type="button"
                    @click="sidebarOpen = false"
                    class="lg:hidden p-1.5 rounded-md text-ink-muted hover:text-ink hover:bg-muted cursor-pointer transition-colors"
                    aria-label="Close navigation"
                >
                    <x-lucide-x class="w-4 h-4" stroke-width="1.5" />
                </button>
            </div>

            {{-- Navigation groups --}}
            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
                @foreach ($navGroups as $group)
                    <div>
                        <p class="px-2.5 mb-1.5 text-xs font-medium text-ink-muted">
                            {{ $group['label'] }}
                        </p>
                        <ul class="space-y-0.5">
                            @foreach ($group['items'] as $item)
                                @php
                                    $patterns = explode('|', $item['match']);
                                    $isActive = request()->routeIs(...$patterns);
                                    $href = \Illuminate\Support\Facades\Route::has($item['route']) ? route($item['route']) : '#';
                                @endphp
                                <li>
                                    <a
                                        href="{{ $href }}"
                                        @click="sidebarOpen = false"
                                        @class([
                                            'group flex items-center gap-2.5 h-8 px-2.5 rounded-md text-[13px] transition-colors',
                                            'bg-slate-100 text-ink font-medium border border-slate-200/80' => $isActive,
                                            'text-ink-secondary hover:text-ink hover:bg-slate-50 border border-transparent' => !$isActive,
                                        ])
                                    >
                                        <span class="w-4 h-4 flex items-center justify-center shrink-0">
                                            <x-dynamic-component
                                                :component="'lucide-' . $item['icon']"
                                                @class([
                                                    'w-4 h-4',
                                                    'text-accent-strong' => $isActive,
                                                    'text-ink-muted group-hover:text-ink-secondary' => !$isActive,
                                                ])
                                                stroke-width="1.5"
                                            />
                                        </span>
                                        <span class="truncate">{{ $item['label'] }}</span>
                                        @if ($isActive)
                                            <span class="ml-auto w-1.5 h-1.5 rounded-full bg-accent shrink-0" aria-hidden="true"></span>
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>

            {{-- Sidebar footer --}}
            @php
                $buildVersionPath = public_path('build/version.json');
                $appBuildVersion = 'v1.0';
                if (is_file($buildVersionPath)) {
                    $decodedVersion = json_decode((string) file_get_contents($buildVersionPath), true);
                    if (is_array($decodedVersion) && ! empty($decodedVersion['version'])) {
                        $appBuildVersion = (string) $decodedVersion['version'];
                    }
                }
            @endphp
            <div class="px-4 py-3 border-t border-border text-xs text-ink-muted flex items-center justify-between shrink-0">
                <span>FY {{ now()->format('Y') }}–{{ now()->addYear()->format('y') }}</span>
                <span class="font-mono text-[11px]" data-app-version x-text="$store.pwa.runningVersion">{{ $appBuildVersion }}</span>
            </div>
        </aside>

        {{-- Main content column --}}
        <div class="flex-1 flex flex-col min-w-0">
            {{-- Topbar --}}
            <header class="h-14 bg-surface border-b border-border px-4 sm:px-6 flex items-center justify-between gap-4 sticky top-0 z-30">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        @click="sidebarOpen = true"
                        class="lg:hidden p-1.5 -ml-1.5 rounded-md text-ink-secondary hover:text-ink hover:bg-muted cursor-pointer transition-colors"
                        aria-label="Open navigation"
                    >
                        <x-lucide-menu class="w-5 h-5" stroke-width="1.5" />
                    </button>

                    {{-- Breadcrumbs --}}
                    @hasSection('breadcrumbs')
                        <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-sm min-w-0">
                            @yield('breadcrumbs')
                        </nav>
                    @elseif (!empty($breadcrumbs ?? []))
                        <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-sm min-w-0">
                            @foreach ($breadcrumbs as $index => $crumb)
                                @if ($index > 0)
                                    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400 shrink-0" stroke-width="1.5" />
                                @endif
                                @if (!empty($crumb['url']) && !$loop->last)
                                    <a href="{{ $crumb['url'] }}" class="text-ink-muted hover:text-ink truncate transition-colors">
                                        {{ $crumb['label'] }}
                                    </a>
                                @else
                                    <span class="text-ink font-medium truncate">{{ $crumb['label'] }}</span>
                                @endif
                            @endforeach
                        </nav>
                    @else
                        <div class="text-sm font-medium text-ink truncate">
                            @yield('title', $title ?? 'Dashboard')
                        </div>
                    @endif
                </div>

                {{-- Right utilities: PWA Install + Branch indicator + User menu --}}
                <div class="flex items-center gap-3 shrink-0">
                    {{-- Install App button (Chrome/Edge/Android) --}}
                    <button
                        type="button"
                        x-show="($store.pwa.canInstall || $store.pwa.installing) && !$store.pwa.isInstalled"
                        x-cloak
                        @click="$store.pwa.install()"
                        :disabled="$store.pwa.installing"
                        :aria-busy="$store.pwa.installing ? 'true' : 'false'"
                        class="inline-flex items-center gap-1.5 h-8 px-2.5 rounded-md border border-emerald-200 bg-accent-soft text-xs font-medium text-emerald-900 hover:bg-emerald-100 disabled:opacity-60 disabled:cursor-not-allowed transition-colors cursor-pointer"
                    >
                        <x-lucide-download x-show="!$store.pwa.installing" class="w-3.5 h-3.5 text-accent-strong" stroke-width="1.5" />
                        <span x-show="$store.pwa.installing" x-cloak class="bms-spinner" aria-hidden="true"></span>
                        <span class="hidden sm:inline" x-text="$store.pwa.installing ? 'Waiting for browser...' : 'Install app'"></span>
                    </button>

                    {{-- Installation status feedback --}}
                    <span
                        x-show="!$store.pwa.installing && ($store.pwa.installState === 'installed' || $store.pwa.installState === 'dismissed' || $store.pwa.installState === 'failed') && $store.pwa.installStatusText"
                        x-cloak
                        class="hidden sm:inline-flex items-center h-8 px-2.5 rounded-md border text-xs font-medium"
                        :class="{
                            'border-emerald-200 bg-accent-soft text-emerald-900': $store.pwa.installState === 'installed',
                            'border-border bg-surface text-ink-muted': $store.pwa.installState === 'dismissed',
                            'border-red-200 bg-red-50 text-red-700': $store.pwa.installState === 'failed',
                        }"
                        x-text="$store.pwa.installStatusText"
                        role="status"
                    ></span>

                    {{-- iOS install guidance trigger --}}
                    <button
                        type="button"
                        x-show="$store.pwa.isIos && !$store.pwa.isInstalled"
                        x-cloak
                        @click="$store.pwa.showIosHelp = !$store.pwa.showIosHelp"
                        class="inline-flex items-center gap-1.5 h-8 px-2.5 rounded-md border border-border bg-surface text-xs font-medium text-ink-secondary hover:bg-slate-50 transition-colors cursor-pointer"
                    >
                        <x-lucide-smartphone class="w-3.5 h-3.5" stroke-width="1.5" />
                        <span class="hidden sm:inline">Add to Home</span>
                    </button>

                    {{-- Active Branch Indicator --}}
                    <div
                        class="hidden sm:inline-flex items-center gap-1.5 h-8 px-2.5 rounded-md bg-accent-soft border border-emerald-200/80 text-xs font-medium text-emerald-900"
                        title="Active branch"
                    >
                        <x-lucide-building-2 class="w-3.5 h-3.5 text-accent-strong shrink-0" stroke-width="1.5" />
                        <span class="max-w-[160px] truncate">{{ $activeBranchName }}</span>
                    </div>

                    {{-- User dropdown --}}
                    <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
                        <button
                            type="button"
                            @click="open = !open"
                            class="flex items-center gap-2 h-8 pl-2 pr-2.5 rounded-md border border-border bg-surface hover:bg-slate-50 text-sm text-ink transition-colors cursor-pointer"
                            aria-haspopup="true"
                            :aria-expanded="open"
                        >
                            <span class="w-5 h-5 rounded bg-slate-800 text-white text-[11px] font-medium flex items-center justify-center shrink-0">
                                {{ strtoupper(substr(auth()->user()?->name ?? 'U', 0, 1)) }}
                            </span>
                            <span class="hidden md:inline max-w-[120px] truncate text-[13px] font-medium">
                                {{ auth()->user()?->name ?? 'User' }}
                            </span>
                            <x-lucide-chevron-down class="w-3.5 h-3.5 text-ink-muted" stroke-width="1.5" />
                        </button>

                        <div
                            x-show="open"
                            x-cloak
                            @click.outside="open = false"
                            x-transition:enter="transition-[transform,opacity] ease-out duration-150"
                            x-transition:enter-start="opacity-0 translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition-[transform,opacity] ease-in duration-100"
                            x-transition:leave-start="opacity-100 translate-y-0"
                            x-transition:leave-end="opacity-0 translate-y-1"
                            class="absolute right-0 mt-1.5 w-56 rounded-lg bg-surface border border-border shadow-sm py-1.5 z-50"
                        >
                            <div class="px-3 py-2 border-b border-border">
                                <p class="text-xs font-medium text-ink truncate">{{ auth()->user()?->name ?? 'Authenticated User' }}</p>
                                <p class="text-[11px] text-ink-muted truncate">{{ auth()->user()?->email ?? '' }}</p>
                            </div>
                            <div class="sm:hidden px-3 py-1.5 border-b border-border text-xs text-ink-muted flex items-center gap-1.5">
                                <x-lucide-building-2 class="w-3.5 h-3.5 text-accent-strong" stroke-width="1.5" />
                                <span class="truncate">{{ $activeBranchName }}</span>
                            </div>
                            @if (\Illuminate\Support\Facades\Route::has('password.edit'))
                                <a
                                    href="{{ route('password.edit') }}"
                                    class="w-full flex items-center gap-2 px-3 py-1.5 mt-1 text-xs text-ink-secondary hover:bg-slate-50 hover:text-ink transition-colors"
                                >
                                    <x-lucide-key-round class="w-3.5 h-3.5" stroke-width="1.5" />
                                    <span>Change password</span>
                                </a>
                            @endif
                            @if (\Illuminate\Support\Facades\Route::has('logout'))
                                <form method="POST" action="{{ route('logout') }}" class="mt-1">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="w-full flex items-center gap-2 px-3 py-1.5 text-xs text-red-700 hover:bg-red-50 transition-colors cursor-pointer"
                                    >
                                        <x-lucide-log-out class="w-3.5 h-3.5" stroke-width="1.5" />
                                        <span>Sign out</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </header>

            {{-- Network & Update status bars --}}
            <div
                x-show="!$store.pwa.online"
                x-cloak
                class="bg-amber-50 border-b border-amber-200 px-4 sm:px-6 py-2 text-xs text-amber-900 flex items-center justify-between gap-3"
                role="status"
            >
                <span>Offline mode: live inventory, GST invoicing, and reports require connectivity.</span>
                <button type="button" onclick="window.location.reload()" class="font-medium underline cursor-pointer shrink-0">Retry</button>
            </div>
            <div
                x-show="$store.pwa.justReconnected"
                x-cloak
                class="bg-accent-soft border-b border-emerald-200 px-4 sm:px-6 py-2 text-xs text-emerald-900"
                role="status"
            >
                Connection restored.
            </div>
            <div
                x-show="$store.pwa.isInstalled && $store.pwa.updateAvailable"
                x-cloak
                class="bg-slate-900 text-white px-4 sm:px-6 py-2 text-xs flex items-center justify-between gap-3"
                role="status"
            >
                <div class="min-w-0">
                    <span>
                        A new version of Aarambh Billing is ready<span x-show="$store.pwa.availableVersion" x-cloak class="font-mono" x-text="' (' + $store.pwa.availableVersion + ')'"></span>.
                    </span>
                    <span x-show="$store.pwa.updateError" x-cloak class="ml-2 text-amber-300" x-text="$store.pwa.updateError"></span>
                </div>
                <button
                    type="button"
                    @click="$store.pwa.applyUpdate()"
                    :disabled="$store.pwa.updating"
                    :aria-busy="$store.pwa.updating ? 'true' : 'false'"
                    class="px-2.5 py-1 rounded bg-emerald-600 hover:bg-emerald-500 disabled:opacity-60 disabled:cursor-not-allowed font-medium cursor-pointer shrink-0 inline-flex items-center gap-1.5"
                >
                    <span x-show="!$store.pwa.updating">Update now</span>
                    <span x-show="$store.pwa.updating" x-cloak class="inline-flex items-center gap-1.5">
                        <span class="bms-spinner" aria-hidden="true"></span>
                        <span>Updating...</span>
                    </span>
                </button>
            </div>
            <div
                x-show="$store.pwa.showIosHelp"
                x-cloak
                class="bg-surface border-b border-border px-4 sm:px-6 py-2 text-xs text-ink-secondary flex items-center justify-between gap-3"
            >
                <span>On iPhone/iPad: tap Share in Safari, then choose <strong>Add to Home Screen</strong>.</span>
                <button type="button" @click="$store.pwa.showIosHelp = false" class="text-ink-muted hover:text-ink cursor-pointer">Dismiss</button>
            </div>

            {{-- Page content --}}
            <main class="flex-1 px-4 sm:px-6 lg:px-8 py-6 max-w-[1440px] w-full mx-auto">
                @hasSection('header')
                    <div class="mb-6">
                        @yield('header')
                    </div>
                @elseif (!empty($header ?? null))
                    <div class="mb-6">
                        {{ $header }}
                    </div>
                @endif

                @isset($slot)
                    {{ $slot }}
                @else
                    @yield('content')
                @endisset
            </main>
        </div>
    </div>

    {{-- Flash Toast Alerts --}}
    @php
        $toasts = [];
        if (session('success')) {
            $toasts[] = ['type' => 'success', 'message' => session('success')];
        }
        if (session('error')) {
            $toasts[] = ['type' => 'error', 'message' => session('error')];
        }
        if (session('warning')) {
            $toasts[] = ['type' => 'warning', 'message' => session('warning')];
        }
        if (session('info')) {
            $toasts[] = ['type' => 'info', 'message' => session('info')];
        }
        if ($errors->any()) {
            $toasts[] = ['type' => 'error', 'message' => $errors->first()];
        }
    @endphp

    @if (count($toasts) > 0)
        <div class="fixed bottom-4 right-4 z-50 flex flex-col gap-2 max-w-sm w-full pointer-events-none px-4 sm:px-0" aria-live="polite">
            @foreach ($toasts as $toast)
                @php
                    $toastBorder = match ($toast['type']) {
                        'success' => 'border-l-emerald-600',
                        'error' => 'border-l-red-600',
                        'warning' => 'border-l-amber-600',
                        default => 'border-l-sky-600',
                    };
                    $toastIconColor = match ($toast['type']) {
                        'success' => 'text-emerald-700',
                        'error' => 'text-red-700',
                        'warning' => 'text-amber-700',
                        default => 'text-sky-700',
                    };
                    $toastIcon = match ($toast['type']) {
                        'success' => 'check',
                        'error' => 'alert-circle',
                        'warning' => 'alert-triangle',
                        default => 'info',
                    };
                @endphp
                <div
                    x-data="{ show: true }"
                    x-init="setTimeout(() => show = false, 5000)"
                    x-show="show"
                    x-transition:enter="transition-[transform,opacity] ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-2"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition-[transform,opacity] ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0"
                    x-transition:leave-end="opacity-0 translate-y-2"
                    class="pointer-events-auto flex items-start gap-2.5 p-3.5 rounded-lg bg-surface border border-border border-l-4 {{ $toastBorder }} shadow-sm"
                    role="status"
                >
                    <x-dynamic-component :component="'lucide-' . $toastIcon" class="w-4 h-4 mt-0.5 shrink-0 {{ $toastIconColor }}" stroke-width="1.75" />
                    <p class="text-xs text-ink leading-relaxed flex-1">{{ $toast['message'] }}</p>
                    <button
                        type="button"
                        @click="show = false"
                        class="text-ink-muted hover:text-ink p-0.5 rounded cursor-pointer transition-colors"
                        aria-label="Dismiss notification"
                    >
                        <x-lucide-x class="w-3.5 h-3.5" stroke-width="1.5" />
                    </button>
                </div>
            @endforeach
        </div>
    @endif
</body>
</html>
