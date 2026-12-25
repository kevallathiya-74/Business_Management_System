<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesInvoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ResourceController extends Controller
{
    private function resolveBusinessId(Request $request): int
    {
        return (int) ($request->user()?->branches()->value('branches.business_id')
            ?? Business::where('is_active', true)->value('id')
            ?? 1);
    }

    public function branches(Request $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->role?->slug === 'admin';

        $branches = $isAdmin
            ? Branch::where('is_active', true)->orderByDesc('is_head_office')->orderBy('name')->get(['id', 'name', 'code', 'city', 'state', 'is_head_office'])
            : $user->branches()->where('branches.is_active', true)->orderBy('name')->get(['branches.id', 'branches.name', 'branches.code', 'branches.city', 'branches.state', 'branches.is_head_office']);

        return response()->json(['data' => $branches]);
    }

    public function products(Request $request): JsonResponse
    {
        $businessId = $this->resolveBusinessId($request);
        $perPage = min(max($request->integer('per_page', 20), 1), 100);
        $search = trim($request->string('search', '')->toString());

        $query = Product::with(['unit:id,name,short_name', 'category:id,name', 'hsnCode:id,code', 'gstRate:id,name,cgst_rate,sgst_rate,igst_rate,cess_rate'])
            ->where('business_id', $businessId)
            ->where('is_active', true)
            ->orderBy('name');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        return response()->json($query->paginate($perPage));
    }

    public function customers(Request $request): JsonResponse
    {
        $businessId = $this->resolveBusinessId($request);
        $perPage = min(max($request->integer('per_page', 20), 1), 100);
        $search = trim($request->string('search', '')->toString());

        $query = Customer::where('business_id', $businessId)
            ->where('is_active', true)
            ->orderBy('name');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('gstin', 'like', "%{$search}%");
            });
        }

        return response()->json($query->paginate($perPage));
    }

    public function salesInvoices(Request $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->role?->slug === 'admin';
        $accessibleBranchIds = $isAdmin
            ? Branch::where('is_active', true)->pluck('id')->all()
            : $user->branches()->where('branches.is_active', true)->pluck('branches.id')->all();

        $branchId = $request->integer('branch_id') ?: null;
        if ($branchId !== null && ! in_array($branchId, $accessibleBranchIds, true)) {
            abort(403, 'You do not have access to this branch.');
        }

        $perPage = min(max($request->integer('per_page', 20), 1), 100);

        $query = SalesInvoice::with(['customer:id,name,gstin', 'branch:id,name,code'])
            ->whereIn('branch_id', $branchId ? [$branchId] : $accessibleBranchIds)
            ->latest('invoice_date')
            ->latest('id');

        return response()->json($query->paginate($perPage));
    }
}
