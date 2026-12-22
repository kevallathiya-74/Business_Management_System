<?php

namespace App\Services\Purchase;

use App\Models\Branch;
use App\Models\Business;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

trait ResolvesBranchAccess
{
    protected function resolveBusinessId(Request $request): int
    {
        return (int) (session('active_business_id')
            ?? $request->user()?->branches()->value('branches.business_id')
            ?? Business::query()->value('id')
            ?? 1);
    }

    protected function accessibleBranchIds(User $user, int $businessId): array
    {
        if ($user->role?->slug === 'admin') {
            return Branch::query()
                ->where('business_id', $businessId)
                ->where('is_active', true)
                ->pluck('id')
                ->all();
        }

        return $user->branches()
            ->where('branches.business_id', $businessId)
            ->where('branches.is_active', true)
            ->pluck('branches.id')
            ->all();
    }

    protected function accessibleBranches(User $user, int $businessId): Collection
    {
        $ids = $this->accessibleBranchIds($user, $businessId);

        return Branch::query()
            ->whereIn('id', $ids)
            ->orderByDesc('is_head_office')
            ->orderBy('name')
            ->get();
    }

    protected function accessibleWarehouses(User $user, int $businessId, ?int $branchId = null): Collection
    {
        $branchIds = $this->accessibleBranchIds($user, $businessId);

        return Warehouse::query()
            ->where('business_id', $businessId)
            ->where('is_active', true)
            ->whereIn('branch_id', $branchIds)
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();
    }

    protected function resolveActiveBranchId(User $user, int $businessId): ?int
    {
        $accessible = $this->accessibleBranchIds($user, $businessId);
        $sessionBranchId = session('active_branch_id');

        if ($sessionBranchId && in_array((int) $sessionBranchId, $accessible, true)) {
            return (int) $sessionBranchId;
        }

        return $accessible[0] ?? null;
    }

    protected function authorizeBranchAccess(User $user, int $businessId, int $branchId): Branch
    {
        $accessible = $this->accessibleBranchIds($user, $businessId);

        if (! in_array($branchId, $accessible, true)) {
            abort(403, 'You do not have access to this branch.');
        }

        return Branch::query()
            ->where('business_id', $businessId)
            ->findOrFail($branchId);
    }

    protected function authorizeWarehouseAccess(User $user, int $businessId, int $branchId, int $warehouseId): Warehouse
    {
        $this->authorizeBranchAccess($user, $businessId, $branchId);

        return Warehouse::query()
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->findOrFail($warehouseId);
    }
}
