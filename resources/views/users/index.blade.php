@extends('layouts.app')

@section('title', 'Users & Roles')

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}" class="text-ink-muted hover:text-ink">Dashboard</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">Users &amp; Roles</span>
@endsection

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-ink">Users &amp; Branch Access</h1>
                <p class="mt-0.5 text-xs text-ink-muted">Manage staff accounts, roles, and branch-level permissions.</p>
            </div>
            @can('users.create')
                <x-button href="{{ route('users.create') }}">
                    <x-lucide-plus class="w-4 h-4" stroke-width="1.5" />
                    New User
                </x-button>
            @endcan
        </div>

        <x-card padding="compact">
            <form method="GET" action="{{ route('users.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[200px]">
                    <x-input name="search" label="Search" :value="request('search')" placeholder="Name, email, phone..." />
                </div>
                <div class="w-44">
                    <x-select
                        name="role_id"
                        label="Role"
                        placeholder="All roles"
                        :selected="request('role_id')"
                        :options="$roles->pluck('name', 'id')->all()"
                    />
                </div>
                <div class="w-36">
                    <x-select
                        name="status"
                        label="Status"
                        placeholder="All"
                        :selected="request('status')"
                        :options="['1' => 'Active', '0' => 'Inactive']"
                    />
                </div>
                <x-button type="submit" variant="secondary">Filter</x-button>
                @if (request()->hasAny(['search', 'role_id', 'status']))
                    <x-button href="{{ route('users.index') }}" variant="ghost">Clear</x-button>
                @endif
            </form>
        </x-card>

        <x-card padding="none">
            @if ($users->isEmpty())
                <x-empty-state icon="users" title="No users found" />
            @else
                <x-table>
                    <x-slot:head>
                        <th class="px-4 py-3">User</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Branch Access</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </x-slot:head>
                    @foreach ($users as $u)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-medium text-ink">{{ $u->name }}</div>
                                <div class="text-xs text-ink-muted">{{ $u->email }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <x-badge variant="info">{{ $u->role?->name ?? 'Unassigned' }}</x-badge>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @forelse ($u->branches as $b)
                                        <x-badge :variant="$b->pivot->is_default ? 'success' : 'neutral'">
                                            {{ $b->name }}@if ($b->pivot->is_default) ★ @endif
                                        </x-badge>
                                    @empty
                                        <span class="text-xs text-ink-muted">None</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <x-badge :variant="$u->is_active ? 'success' : 'danger'" :dot="true">
                                    {{ $u->is_active ? 'Active' : 'Inactive' }}
                                </x-badge>
                            </td>
                            <td class="px-4 py-3 text-right">
                                @can('update', $u)
                                    <x-button href="{{ route('users.edit', $u) }}" variant="ghost" size="sm">Edit</x-button>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </x-table>
                <div class="px-4 pb-4">
                    <x-pagination :paginator="$users" />
                </div>
            @endif
        </x-card>
    </div>
@endsection
