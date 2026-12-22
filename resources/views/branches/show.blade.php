@extends('layouts.app')

@section('title', $branch->name)

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}" class="text-ink-muted hover:text-ink">Dashboard</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <a href="{{ route('branches.index') }}" class="text-ink-muted hover:text-ink">Branches</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">{{ $branch->name }}</span>
@endsection

@section('content')
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-xl font-semibold text-ink">{{ $branch->name }}</h1>
                    @if ($branch->is_head_office)
                        <x-badge variant="info">HQ</x-badge>
                    @endif
                    <x-badge :variant="$branch->is_active ? 'success' : 'neutral'" :dot="true">
                        {{ $branch->is_active ? 'Active' : 'Inactive' }}
                    </x-badge>
                </div>
                <p class="mt-0.5 text-xs font-mono text-ink-muted">{{ $branch->code }} · GSTIN: {{ $branch->gstin ?: 'N/A' }}</p>
            </div>
            @can('update', $branch)
                <x-button href="{{ route('branches.edit', $branch) }}" variant="secondary">Edit Branch</x-button>
            @endcan
        </div>

        <x-card title="Branch Details">
            <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                <div>
                    <dt class="text-ink-muted">Email</dt>
                    <dd class="mt-1 font-medium text-ink">{{ $branch->email ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-ink-muted">Phone</dt>
                    <dd class="mt-1 font-medium text-ink">{{ $branch->phone ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-ink-muted">State / Code</dt>
                    <dd class="mt-1 font-medium text-ink">{{ $branch->state ?: '—' }} @if ($branch->state_code) ({{ $branch->state_code }}) @endif</dd>
                </div>
                <div class="sm:col-span-3">
                    <dt class="text-ink-muted">Address</dt>
                    <dd class="mt-1 text-ink">
                        {{ collect([$branch->address_line_1, $branch->address_line_2, $branch->city, $branch->state, $branch->postal_code])->filter()->implode(', ') ?: '—' }}
                    </dd>
                </div>
            </dl>
        </x-card>

        <x-card title="Warehouses in this Branch" padding="none">
            @if ($branch->warehouses->isEmpty())
                <x-empty-state icon="warehouse" title="No warehouses yet" description="Assign a warehouse to this branch to track stock." />
            @else
                <x-table>
                    <x-slot:head>
                        <th class="px-4 py-2.5">Name</th>
                        <th class="px-4 py-2.5">Code</th>
                        <th class="px-4 py-2.5">Status</th>
                        <th class="px-4 py-2.5 text-right">Action</th>
                    </x-slot:head>
                    @foreach ($branch->warehouses as $wh)
                        <tr>
                            <td class="px-4 py-2.5 text-xs font-medium text-ink">
                                {{ $wh->name }}
                                @if ($wh->is_default)
                                    <x-badge variant="info" class="ml-1">Default</x-badge>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 font-mono text-xs text-ink-muted">{{ $wh->code }}</td>
                            <td class="px-4 py-2.5">
                                <x-badge :variant="$wh->is_active ? 'success' : 'neutral'" :dot="true">
                                    {{ $wh->is_active ? 'Active' : 'Inactive' }}
                                </x-badge>
                            </td>
                            <td class="px-4 py-2.5 text-right">
                                <x-button href="{{ route('warehouses.show', $wh) }}" variant="ghost" size="sm">View</x-button>
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </x-card>
    </div>
@endsection
