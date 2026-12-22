<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $query = User::query()->with(['role', 'branches']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role_id')) {
            $query->where('role_id', $request->integer('role_id'));
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->boolean('status'));
        }

        $users = $query->orderBy('name')->paginate(15)->withQueryString();
        $roles = Role::orderBy('name')->get();

        return view('users.index', compact('users', 'roles'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', User::class);

        $roles = Role::query()
            ->when($request->user()->role?->slug !== 'admin', fn ($q) => $q->where('slug', '!=', 'admin'))
            ->orderBy('name')
            ->get();
        $branches = Branch::where('is_active', true)->orderBy('name')->get();

        return view('users.create', compact('roles', 'branches'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'is_active' => ['boolean'],
            'branch_ids' => ['required', 'array', 'min:1'],
            'branch_ids.*' => ['integer', 'exists:branches,id'],
            'default_branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ]);

        $role = Role::findOrFail($validated['role_id']);
        if ($role->slug === 'admin' && $request->user()->role?->slug !== 'admin') {
            abort(403, 'Only an Admin can assign the Admin role.');
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role_id' => $validated['role_id'],
            'password' => Hash::make($validated['password']),
            'is_active' => $request->boolean('is_active', true),
            'email_verified_at' => now(),
        ]);

        $this->syncBranches($user, $validated['branch_ids'], $validated['default_branch_id'] ?? null);

        return redirect()->route('users.index')
            ->with('success', "User {$user->name} created.");
    }

    public function edit(Request $request, User $user): View
    {
        $this->authorize('update', $user);

        $user->load('branches');
        $roles = Role::query()
            ->when($request->user()->role?->slug !== 'admin', fn ($q) => $q->where('slug', '!=', 'admin'))
            ->orderBy('name')
            ->get();
        $branches = Branch::where('is_active', true)->orderBy('name')->get();

        return view('users.edit', compact('user', 'roles', 'branches'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
            'is_active' => ['boolean'],
            'branch_ids' => ['required', 'array', 'min:1'],
            'branch_ids.*' => ['integer', 'exists:branches,id'],
            'default_branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ]);

        $role = Role::findOrFail($validated['role_id']);
        if ($role->slug === 'admin' && $request->user()->role?->slug !== 'admin') {
            abort(403, 'Only an Admin can assign the Admin role.');
        }

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role_id' => $validated['role_id'],
            'is_active' => $request->boolean('is_active'),
        ];

        if (! empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);
        $this->syncBranches($user, $validated['branch_ids'], $validated['default_branch_id'] ?? null);

        return redirect()->route('users.index')
            ->with('success', "User {$user->name} updated.");
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        $user->delete();

        return redirect()->route('users.index')
            ->with('success', "User {$user->name} deleted.");
    }

    private function syncBranches(User $user, array $branchIds, ?int $defaultBranchId): void
    {
        $branchIds = array_values(array_unique(array_map('intval', $branchIds)));
        $defaultId = ($defaultBranchId && in_array((int) $defaultBranchId, $branchIds, true))
            ? (int) $defaultBranchId
            : $branchIds[0];

        $syncPayload = [];
        foreach ($branchIds as $branchId) {
            $syncPayload[$branchId] = ['is_default' => $branchId === $defaultId];
        }

        $user->branches()->sync($syncPayload);
    }
}
