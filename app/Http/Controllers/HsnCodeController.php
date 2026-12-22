<?php

namespace App\Http\Controllers;

use App\Http\Requests\Masters\StoreHsnCodeRequest;
use App\Http\Requests\Masters\UpdateHsnCodeRequest;
use App\Models\Business;
use App\Models\HsnCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class HsnCodeController extends Controller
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
        Gate::authorize('hsn_codes.view');

        $businessId = $this->resolveBusinessId($request);
        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status', '');

        $hsnCodes = HsnCode::query()
            ->where('business_id', $businessId)
            ->withCount('products')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('code', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($query) => $query->where('is_active', $status === 'active'))
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();

        return view('hsn-codes.index', compact('hsnCodes', 'search', 'status'));
    }

    public function create(): View
    {
        Gate::authorize('hsn_codes.create');

        return view('hsn-codes.create');
    }

    public function store(StoreHsnCodeRequest $request): RedirectResponse
    {
        Gate::authorize('hsn_codes.create');

        $data = $request->validated();
        $data['business_id'] = $this->resolveBusinessId($request);

        $hsnCode = HsnCode::create($data);

        return redirect()
            ->route('hsn-codes.index')
            ->with('success', "HSN Code \"{$hsnCode->code}\" created successfully.");
    }

    public function edit(HsnCode $hsnCode): View
    {
        Gate::authorize('hsn_codes.edit');

        return view('hsn-codes.edit', compact('hsnCode'));
    }

    public function update(UpdateHsnCodeRequest $request, HsnCode $hsnCode): RedirectResponse
    {
        Gate::authorize('hsn_codes.edit');

        $hsnCode->update($request->validated());

        return redirect()
            ->route('hsn-codes.index')
            ->with('success', "HSN Code \"{$hsnCode->code}\" updated successfully.");
    }

    public function destroy(HsnCode $hsnCode): RedirectResponse
    {
        Gate::authorize('hsn_codes.delete');

        if ($hsnCode->products()->exists()) {
            return back()->with('error', 'Cannot delete this HSN code because products are assigned to it.');
        }

        $code = $hsnCode->code;
        $hsnCode->delete();

        return redirect()
            ->route('hsn-codes.index')
            ->with('success', "HSN Code \"{$code}\" deleted.");
    }
}
