@extends('layouts.app')

@section('title', 'Branches')

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}" class="text-ink-muted hover:text-ink">Dashboard</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">Branches</span>
@endsection

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-ink">Branches</h1>
                <p class="mt-0.5 text-xs text-ink-muted">Manage regional offices, GST registrations, and branch status.</p>
            </div>
            @can('branches.create')
                <x-button href="{{ route('branches.create') }}">
                    <x-lucide-plus class="w-4 h-4" stroke-width="1.5" />
                    New Branch
                </x-button>
            @endcan
        </div>

        <x-card padding="compact">
            <form method="GET" action="{{ route('branches.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[200px]">
                    <x-input name="search" label="Search" :value="request('search')" placeholder="Name, code, city, state..." />
                </div>
                <div class="w-40">
                    <x-select
                        name="status"
                        label="Status"
                        placeholder="All"
                        :selected="request('status')"
                        :options="['1' => 'Active', '0' => 'Inactive']"
                    />
                </div>
                <x-button type="submit" variant="secondary">Filter</x-button>
                @if (request()->hasAny(['search', 'status']))
                    <x-button href="{{ route('branches.index') }}" variant="ghost">Clear</x-button>
                @endif
            </form>
        </x-card>

        <x-card padding="none">
            @if ($branches->isEmpty())
                <x-empty-state icon="building-2" title="No branches found" description="Create a branch to assign warehouses and users." />
            @else
                <x-table>
                    <x-slot:head>
                        <th class="px-4 py-3">Branch</th>
                        <th class="px-4 py-3">GSTIN &amp; State</th>
                        <th class="px-4 py-3">Contact</th>
                        <th class="px-4 py-3 text-right">Warehouses</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </x-slot:head>
                    @foreach ($branches as $branch)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('branches.show', $branch) }}" class="font-medium text-ink hover:text-accent-strong">
                                        {{ $branch->name }}
                                    </a>
                                    @if ($branch->is_head_office)
                                        <x-badge variant="info">HQ</x-badge>
                                    @endif
                                </div>
                                <div class="text-xs font-mono text-ink-muted">{{ $branch->code }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-mono text-xs text-ink">{{ $branch->gstin ?: '—' }}</div>
                                <div class="text-xs text-ink-muted">
                                    {{ $branch->state ?? '—' }} @if ($branch->state_code) ({{ $branch->state_code }}) @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <div class="text-ink">{{ $branch->email ?: '—' }}</div>
                                <div class="text-ink-muted">{{ $branch->phone ?: '—' }}</div>
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs tabular-nums">{{ $branch->warehouses_count }}</td>
                            <td class="px-4 py-3">
                                <x-badge :variant="$branch->is_active ? 'success' : 'neutral'" :dot="true">
                                    {{ $branch->is_active ? 'Active' : 'Inactive' }}
                                </x-badge>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <x-button href="{{ route('branches.show', $branch) }}" variant="ghost" size="sm">View</x-button>
                                    @can('update', $branch)
                                        <x-button href="{{ route('branches.edit', $branch) }}" variant="ghost" size="sm">Edit</x-button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-table>
                <div class="px-4 pb-4">
                    <x-pagination :paginator="$branches" />
                </div>
            @endif
        </x-card>
    </div>
@endsection
