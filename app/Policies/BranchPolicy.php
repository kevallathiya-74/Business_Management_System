<?php

namespace App\Policies;

use App\Models\Branch;
use App\Models\User;

class BranchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('branches.view');
    }

    public function view(User $user, Branch $branch): bool
    {
        if (! $user->hasPermission('branches.view')) {
            return false;
        }

        return $this->hasBranchAccess($user, $branch->id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('branches.create');
    }

    public function update(User $user, Branch $branch): bool
    {
        return $user->hasPermission('branches.edit')
            && $this->hasBranchAccess($user, $branch->id);
    }

    public function delete(User $user, Branch $branch): bool
    {
        return $user->hasPermission('branches.delete')
            && $this->hasBranchAccess($user, $branch->id);
    }

    private function hasBranchAccess(User $user, int $branchId): bool
    {
        if ($user->role?->slug === 'admin') {
            return true;
        }

        return $user->branches()->where('branches.id', $branchId)->exists();
    }
}
