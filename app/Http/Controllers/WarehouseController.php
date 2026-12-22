<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WarehouseController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Warehouse::class);

        $user = $request->user();
        $branches = $this->accessibleBranches($user);
        $branchIds = $branches->pluck('id');

        $query = Warehouse::query()
            ->with('branch')
            ->whereIn('branch_id', $branchIds);

        if ($request->filled('branch_id')) {
            $branchId = $request->integer('branch_id');
            if (! $branchIds->contains($branchId)) {
                abort(403, 'You do not have access to this branch.');
            }
            $query->where('branch_id', $branchId);
        }

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $warehouses = $query->orderByDesc('is_default')->orderBy('name')->paginate(15)->withQueryString();

        return view('warehouses.index', compact('warehouses', 'branches'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Warehouse::class);

        $branches = $this->accessibleBranches($request->user());

        return view('warehouses.create', compact('branches'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Warehouse::class);

        $business = Business::where('is_active', true)->firstOrFail();
        $accessibleBranchIds = $this->accessibleBranches($request->user())->pluck('id')->all();

        $validated = $request->validate([
            'branch_id' => ['required', 'integer', Rule::in($accessibleBranchIds)],
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('warehouses', 'code')->where('business_id', $business->id),
            ],
            'address' => ['nullable', 'string', 'max:255'],
            'is_default' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        $validated['business_id'] = $business->id;
        $validated['is_default'] = $request->boolean('is_default');
        $validated['is_active'] = $request->boolean('is_active', true);

        if ($validated['is_default']) {
            Warehouse::where('branch_id', $validated['branch_id'])->update(['is_default' => false]);
        }

        $warehouse = Warehouse::create($validated);

        return redirect()->route('warehouses.index')
            ->with('success', "Warehouse {$warehouse->name} created.");
    }

    public function show(Warehouse $warehouse): View
    {
        $this->authorize('view', $warehouse);

        $warehouse->load(['branch', 'stocks.product.unit']);

        return view('warehouses.show', compact('warehouse'));
    }

    public function edit(Request $request, Warehouse $warehouse): View
    {
        $this->authorize('update', $warehouse);

        $branches = $this->accessibleBranches($request->user());

        return view('warehouses.edit', compact('warehouse', 'branches'));
    }

    public function update(Request $request, Warehouse $warehouse): RedirectResponse
    {
        $this->authorize('update', $warehouse);

        $accessibleBranchIds = $this->accessibleBranches($request->user())->pluck('id')->all();

        $validated = $request->validate([
            'branch_id' => ['required', 'integer', Rule::in($accessibleBranchIds)],
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('warehouses', 'code')->where('business_id', $warehouse->business_id)->ignore($warehouse->id),
            ],
            'address' => ['nullable', 'string', 'max:255'],
            'is_default' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        $validated['is_default'] = $request->boolean('is_default');
        $validated['is_active'] = $request->boolean('is_active');

        if ($validated['is_default']) {
            Warehouse::where('branch_id', $validated['branch_id'])
                ->where('id', '!=', $warehouse->id)
                ->update(['is_default' => false]);
        }

        $warehouse->update($validated);

        return redirect()->route('warehouses.index')
            ->with('success', "Warehouse {$warehouse->name} updated.");
    }

    public function destroy(Warehouse $warehouse): RedirectResponse
    {
        $this->authorize('delete', $warehouse);

        if ($warehouse->stocks()->where('quantity', '>', 0)->exists()) {
            return back()->with('error', 'Cannot delete a warehouse with stock on hand.');
        }

        $warehouse->delete();

        return redirect()->route('warehouses.index')
            ->with('success', "Warehouse {$warehouse->name} deleted.");
    }

    private function accessibleBranches($user)
    {
        if ($user->role?->slug === 'admin') {
            return Branch::where('is_active', true)->orderBy('name')->get();
        }

        return $user->branches()->where('branches.is_active', true)->orderBy('name')->get();
    }
}
