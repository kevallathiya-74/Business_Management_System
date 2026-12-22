<?php

namespace App\Http\Controllers;

use App\Http\Requests\Masters\StoreUnitRequest;
use App\Http\Requests\Masters\UpdateUnitRequest;
use App\Models\Business;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UnitController extends Controller
{
    private function resolveBusinessId(Request $request): int
    {
        return (int) (session('active_business_id')
            ?? $request->user()?->branches()->value('branches.business_id')
            ?? Business::query()->value('id')
            ?? 1);
    }

    public function index(Request $request): View
    {
        Gate::authorize('units.view');

        $businessId = $this->resolveBusinessId($request);
        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status', '');

        $units = Unit::query()
            ->where('business_id', $businessId)
            ->withCount('products')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('short_name', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($query) => $query->where('is_active', $status === 'active'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('units.index', compact('units', 'search', 'status'));
    }

    public function create(): View
    {
        Gate::authorize('units.create');

        return view('units.create');
    }

    public function store(StoreUnitRequest $request): RedirectResponse
    {
        Gate::authorize('units.create');

        $data = $request->validated();
        $data['business_id'] = $this->resolveBusinessId($request);

        $unit = Unit::create($data);

        return redirect()
            ->route('units.index')
            ->with('success', "Unit \"{$unit->name}\" ({$unit->short_name}) created successfully.");
    }

    public function edit(Unit $unit): View
    {
        Gate::authorize('units.edit');

        return view('units.edit', compact('unit'));
    }

    public function update(UpdateUnitRequest $request, Unit $unit): RedirectResponse
    {
        Gate::authorize('units.edit');

        $unit->update($request->validated());

        return redirect()
            ->route('units.index')
            ->with('success', "Unit \"{$unit->name}\" updated successfully.");
    }

    public function destroy(Unit $unit): RedirectResponse
    {
        Gate::authorize('units.delete');

        if ($unit->products()->exists()) {
            return back()->with('error', 'Cannot delete this unit because products are assigned to it.');
        }

        $name = $unit->name;
        $unit->delete();

        return redirect()
            ->route('units.index')
            ->with('success', "Unit \"{$name}\" deleted.");
    }
}
