<?php

namespace App\Services;

use App\Models\BarberProfile;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BarberService
{
    public function invite(array $data): User
    {
        $tempPassword = Str::random(12);

        $user = User::create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'password' => $tempPassword,
            'role' => 'barber',
            'status' => 'active',
            'must_change_password' => true,
        ]);

        BarberProfile::create([
            'user_id' => $user->id,
            'availability_status' => 'offline',
            'platform_fee_rate' => $data['platform_fee_rate'] ?? null,
            'outstanding_balance' => 0,
        ]);

        Log::info("Barber {$user->name} created. Temporary password: {$tempPassword}");

        $user->temp_password = $tempPassword;

        return $user;
    }
}
