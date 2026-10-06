<?php

namespace App\Policies;

use App\Models\CustomerProfile;
use App\Models\User;

class CustomerProfilePolicy
{
    public function view(User $user, CustomerProfile $customerProfile): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        return $user->id === $customerProfile->user_id;
    }

    public function update(User $user, CustomerProfile $customerProfile): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        return $user->id === $customerProfile->user_id;
    }
}
