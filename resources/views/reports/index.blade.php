@extends('layouts.app')

@section('title', 'Reports & Analytics')

@section('breadcrumbs')
    <span class="text-ink font-medium">Reports</span>
@endsection

@section('header')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ink tracking-tight">Reports &amp; Analytics</h1>
            <p class="mt-1 text-sm text-ink-muted">Real-time branch-scoped reports with Excel, CSV, and PDF exports. Accrual accounting only.</p>
        </div>
    </div>
@endsection

@section('content')
    @php
        $grouped = collect($catalog)->groupBy('group', preserveKeys: true);
    @endphp

    <div class="space-y-8">
        @foreach ($grouped as $groupName => $items)
            <section>
                <h2 class="text-sm font-semibold text-ink uppercase tracking-wider mb-3">{{ $groupName }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($items as $key => $meta)
                        @php
                            $url = $key === 'gst' ? route('reports.gst') : route('reports.show', $key);
                        @endphp
                        <a href="{{ $url }}" class="block group">
                            <x-card class="h-full transition-colors group-hover:border-accent">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <h3 class="text-sm font-semibold text-ink group-hover:text-accent-strong transition-colors">
                                            {{ $meta['title'] }}
                                        </h3>
                                        <p class="mt-1 text-xs text-ink-muted leading-relaxed">
                                            {{ $meta['description'] }}
                                        </p>
                                    </div>
                                    <span class="w-8 h-8 rounded-md bg-slate-100 text-ink-secondary group-hover:bg-accent-soft group-hover:text-accent-strong flex items-center justify-center shrink-0 transition-colors">
                                        <x-lucide-bar-chart-3 class="w-4 h-4" stroke-width="1.5" />
                                    </span>
                                </div>
                            </x-card>
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
@endsection
