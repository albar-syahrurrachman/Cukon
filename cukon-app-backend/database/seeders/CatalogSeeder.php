<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        // Only seed if no services exist yet (idempotent with DatabaseSeeder's firstOrCreate approach)
        if (DB::table('services')->count() > 0) {
            echo "  CatalogSeeder: services already exist (skipped)\n";

            return;
        }

        DB::table('services')->insert([
            [
                'category' => 'Haircut',
                'name' => 'Cukur Reguler',
                'price' => 45000,
                'estimated_duration_minutes' => 30,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category' => 'Haircut',
                'name' => 'Cukur + Cuci',
                'price' => 65000,
                'estimated_duration_minutes' => 45,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category' => 'Shaving',
                'name' => 'Shaving',
                'price' => 35000,
                'estimated_duration_minutes' => 20,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('products')->insert([
            [
                'name' => 'Pomade Matte 100gr',
                'price' => 65000,
                'stock' => 24,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Minyak Rambut 50ml',
                'price' => 35000,
                'stock' => 15,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        echo "✓ CatalogSeeder: initial services & products created\n";
    }
}
