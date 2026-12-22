<?php

namespace App\Http\Controllers\Inventory;

use App\Models\Branch;
use App\Models\Business;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as SupportCollection;

trait ResolvesWarehouseAccess
{
    protected function resolveBusinessId(Request $request): int
    {
        return (int) (session('active_business_id')
            ?? $request->user()?->branches()->value('branches.business_id')
            ?? Business::query()->value('id')
            ?? 1);
    }

    protected function accessibleBranchIds(User $user, int $businessId): SupportCollection
    {
        if ($user->role?->slug === 'admin') {
            return Branch::query()
                ->where('business_id', $businessId)
                ->where('is_active', true)
                ->pluck('id');
        }

        return $user->branches()
            ->where('branches.business_id', $businessId)
            ->where('branches.is_active', true)
            ->pluck('branches.id');
    }

    protected function accessibleWarehouses(User $user, int $businessId): Collection
    {
        $branchIds = $this->accessibleBranchIds($user, $businessId);

        return Warehouse::query()
            ->with('branch')
            ->where('business_id', $businessId)
            ->whereIn('branch_id', $branchIds)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    protected function authorizeWarehouseAccess(User $user, int $businessId, int $warehouseId): Warehouse
    {
        $branchIds = $this->accessibleBranchIds($user, $businessId);

        $warehouse = Warehouse::query()
            ->where('business_id', $businessId)
            ->where('id', $warehouseId)
            ->firstOrFail();

        if (! $branchIds->contains($warehouse->branch_id)) {
            abort(403, 'You do not have access to this warehouse.');
        }

        return $warehouse;
    }
}
