<?php

namespace App\Policies;

use App\Models\Business;
use App\Models\User;

class BusinessPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('settings.view');
    }

    public function view(User $user, Business $business): bool
    {
        return $user->hasPermission('settings.view');
    }

    public function update(User $user, Business $business): bool
    {
        return $user->hasPermission('settings.edit');
    }
}
