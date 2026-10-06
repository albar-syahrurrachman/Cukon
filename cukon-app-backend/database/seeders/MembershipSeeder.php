<?php

namespace Database\Seeders;

use App\Models\Membership;
use Illuminate\Database\Seeder;

class MembershipSeeder extends Seeder
{
    public function run(): void
    {
        $packages = [
            [
                'name' => 'CUKON Silver Club',
                'description' => 'Gratis Biaya Transport untuk semua pesanan selama 30 hari',
                'price' => 79000.00,
                'duration_days' => 30,
                'free_travel_fee' => true,
                'discount_percentage' => 0,
                'badge_icon' => 'crown',
                'is_active' => true,
            ],
            [
                'name' => 'CUKON Gold VIP Club',
                'description' => 'Gratis Biaya Transport & Diskon 10% Layanan selama 30 hari',
                'price' => 149000.00,
                'duration_days' => 30,
                'free_travel_fee' => true,
                'discount_percentage' => 10,
                'badge_icon' => 'crown',
                'is_active' => true,
            ],
        ];

        foreach ($packages as $pkg) {
            Membership::firstOrCreate(
                ['name' => $pkg['name']],
                $pkg
            );
        }

        echo "✓ MembershipSeeder: VIP membership packages seeded\n";
    }
}
