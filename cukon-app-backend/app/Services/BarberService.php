<?php

namespace App\Services;

use App\Models\BarberProfile;
use App\Models\User;
use Illuminate\Support\Str;

class BarberService
{
    public function invite(array $data): User
    {
        $password = filled($data['password'] ?? null) ? $data['password'] : Str::random(8);

        $user = User::create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'password' => $password,
            'role' => 'barber',
            'status' => 'active',
            'must_change_password' => (bool) ($data['must_change_password'] ?? false),
        ]);

        BarberProfile::create([
            'user_id' => $user->id,
            'availability_status' => 'offline',
            'platform_fee_rate' => $data['platform_fee_rate'] ?? null,
            'outstanding_balance' => 0,
        ]);

        $user->temp_password = $password;

        return $user;
    }
}
