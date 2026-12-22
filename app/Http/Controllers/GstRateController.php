<?php

namespace App\Http\Controllers;

use App\Http\Requests\Masters\StoreGstRateRequest;
use App\Http\Requests\Masters\UpdateGstRateRequest;
use App\Models\Business;
use App\Models\GstRate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class GstRateController extends Controller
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
        Gate::authorize('gst_rates.view');

        $businessId = $this->resolveBusinessId($request);
        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status', '');

        $gstRates = GstRate::query()
            ->where('business_id', $businessId)
            ->withCount('products')
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->when($status !== '', fn ($query) => $query->where('is_active', $status === 'active'))
            ->orderBy('igst_rate')
            ->paginate(15)
            ->withQueryString();

        return view('gst-rates.index', compact('gstRates', 'search', 'status'));
    }

    public function create(): View
    {
        Gate::authorize('gst_rates.create');

        return view('gst-rates.create');
    }

    public function store(StoreGstRateRequest $request): RedirectResponse
    {
        Gate::authorize('gst_rates.create');

        $data = $request->validated();
        $data['business_id'] = $this->resolveBusinessId($request);

        $gstRate = GstRate::create($data);

        return redirect()
            ->route('gst-rates.index')
            ->with('success', "GST Rate \"{$gstRate->name}\" created successfully.");
    }

    public function edit(GstRate $gstRate): View
    {
        Gate::authorize('gst_rates.edit');

        return view('gst-rates.edit', compact('gstRate'));
    }

    public function update(UpdateGstRateRequest $request, GstRate $gstRate): RedirectResponse
    {
        Gate::authorize('gst_rates.edit');

        $gstRate->update($request->validated());

        return redirect()
            ->route('gst-rates.index')
            ->with('success', "GST Rate \"{$gstRate->name}\" updated successfully.");
    }

    public function destroy(GstRate $gstRate): RedirectResponse
    {
        Gate::authorize('gst_rates.delete');

        if ($gstRate->products()->exists()) {
            return back()->with('error', 'Cannot delete this GST rate because products are assigned to it.');
        }

        $name = $gstRate->name;
        $gstRate->delete();

        return redirect()
            ->route('gst-rates.index')
            ->with('success', "GST Rate \"{$name}\" deleted.");
    }
}
