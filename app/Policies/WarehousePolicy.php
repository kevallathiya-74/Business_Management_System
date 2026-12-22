<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Warehouse;

class WarehousePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('warehouses.view');
    }

    public function view(User $user, Warehouse $warehouse): bool
    {
        if (! $user->hasPermission('warehouses.view')) {
            return false;
        }

        return $this->hasBranchAccess($user, $warehouse->branch_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('warehouses.create');
    }

    public function update(User $user, Warehouse $warehouse): bool
    {
        return $user->hasPermission('warehouses.edit')
            && $this->hasBranchAccess($user, $warehouse->branch_id);
    }

    public function delete(User $user, Warehouse $warehouse): bool
    {
        return $user->hasPermission('warehouses.delete')
            && $this->hasBranchAccess($user, $warehouse->branch_id);
    }

    private function hasBranchAccess(User $user, int $branchId): bool
    {
        if ($user->role?->slug === 'admin') {
            return true;
        }

        return $user->branches()->where('branches.id', $branchId)->exists();
    }
}
