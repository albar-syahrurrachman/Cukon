<?php

namespace App\Policies;

use App\Models\BarberProfile;
use App\Models\User;

class BarberProfilePolicy
{
    public function view(User $user, BarberProfile $barberProfile): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        return $user->id === $barberProfile->user_id;
    }

    public function update(User $user, BarberProfile $barberProfile): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        return $user->id === $barberProfile->user_id;
    }
}
