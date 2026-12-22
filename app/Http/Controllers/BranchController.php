<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Business;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Branch::class);

        $user = $request->user();
        $query = Branch::query()->withCount('warehouses');

        if ($user->role?->slug !== 'admin') {
            $branchIds = $user->branches()->pluck('branches.id');
            $query->whereIn('id', $branchIds);
        }

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('state', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->boolean('status'));
        }

        $branches = $query->orderByDesc('is_head_office')->orderBy('name')->paginate(15)->withQueryString();

        return view('branches.index', compact('branches'));
    }

    public function create(): View
    {
        $this->authorize('create', Branch::class);

        return view('branches.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Branch::class);

        $business = Business::where('is_active', true)->firstOrFail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('branches', 'code')->where('business_id', $business->id),
            ],
            'gstin' => ['nullable', 'string', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address_line_1' => ['nullable', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'state_code' => ['nullable', 'string', 'max:10'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'is_head_office' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        $validated['business_id'] = $business->id;
        $validated['is_head_office'] = $request->boolean('is_head_office');
        $validated['is_active'] = $request->boolean('is_active', true);

        if ($validated['is_head_office']) {
            Branch::where('business_id', $business->id)->update(['is_head_office' => false]);
        }

        $branch = Branch::create($validated);

        if ($request->user()->role?->slug !== 'admin') {
            $request->user()->branches()->syncWithoutDetaching([$branch->id => ['is_default' => false]]);
        }

        return redirect()->route('branches.index')
            ->with('success', "Branch {$branch->name} created.");
    }

    public function show(Branch $branch): View
    {
        $this->authorize('view', $branch);

        $branch->load(['warehouses' => fn ($q) => $q->orderBy('name')]);

        return view('branches.show', compact('branch'));
    }

    public function edit(Branch $branch): View
    {
        $this->authorize('update', $branch);

        return view('branches.edit', compact('branch'));
    }

    public function update(Request $request, Branch $branch): RedirectResponse
    {
        $this->authorize('update', $branch);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('branches', 'code')->where('business_id', $branch->business_id)->ignore($branch->id),
            ],
            'gstin' => ['nullable', 'string', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address_line_1' => ['nullable', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'state_code' => ['nullable', 'string', 'max:10'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'is_head_office' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        $validated['is_head_office'] = $request->boolean('is_head_office');
        $validated['is_active'] = $request->boolean('is_active');

        if ($validated['is_head_office']) {
            Branch::where('business_id', $branch->business_id)
                ->where('id', '!=', $branch->id)
                ->update(['is_head_office' => false]);
        }

        $branch->update($validated);

        return redirect()->route('branches.index')
            ->with('success', "Branch {$branch->name} updated.");
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        $this->authorize('delete', $branch);

        if ($branch->warehouses()->exists()) {
            return back()->with('error', 'Cannot delete a branch that still has warehouses.');
        }

        $branch->delete();

        return redirect()->route('branches.index')
            ->with('success', "Branch {$branch->name} deleted.");
    }
}
