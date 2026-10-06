<?php

namespace Database\Seeders;

use App\Models\BarberProfile;
use App\Models\CustomerProfile;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusLog;
use App\Models\PlatformFee;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Call CatalogSeeder first for basic services/products
        $this->call(CatalogSeeder::class);
        $this->call(MembershipSeeder::class);
        $this->call(CmsSeeder::class);

        $now = now();

        // ==========================================
        // 1. ADMIN USER (firstOrCreate — idempotent)
        // ==========================================
        $admin = User::firstOrCreate(
            ['email' => 'admin@cukon.com'],
            [
                'name' => 'Admin CUKON',
                'phone' => '6281234567890',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'status' => 'active',
                'email_verified_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        if ($admin->wasRecentlyCreated) {
            echo "✓ Admin user created: admin@cukon.com / password\n";
        } else {
            echo "• Admin user already exists (skipped)\n";
        }

        // ==========================================
        // 2. BARBERS (firstOrCreate — idempotent)
        // ==========================================
        $barbers = [];
        $barberData = [
            ['name' => 'Ahmad Syarif', 'email' => 'ahmad@cukon.com', 'phone' => '6281111111111', 'fee_rate' => 0.20],
            ['name' => 'Budi Santoso', 'email' => 'budi@cukon.com', 'phone' => '6282222222222', 'fee_rate' => null],
            ['name' => 'Charlie Putra', 'email' => 'charlie@cukon.com', 'phone' => '6283333333333', 'fee_rate' => 0.18],
        ];

        foreach ($barberData as $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'phone' => $data['phone'],
                    'password' => Hash::make('barber123'),
                    'role' => 'barber',
                    'status' => 'active',
                    'must_change_password' => true,
                    'email_verified_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );

            BarberProfile::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'availability_status' => 'offline',
                    'last_lat' => -6.2088 + (rand(-200, 200) / 1000),
                    'last_lng' => 106.8456 + (rand(-200, 200) / 1000),
                    'platform_fee_rate' => $data['fee_rate'],
                    'outstanding_balance' => 0,
                ]
            );

            $barbers[] = $user;
        }
        echo '✓ '.count($barbers)." barbers ready (password: barber123)\n";

        // ==========================================
        // 3. CUSTOMERS (firstOrCreate — idempotent)
        // ==========================================
        $customers = [];
        $customerData = [
            ['name' => 'Dian Pratama', 'email' => 'dian@email.com', 'phone' => '6284444444444'],
            ['name' => 'Eko Wijaya', 'email' => 'eko@email.com', 'phone' => '6285555555555'],
            ['name' => 'Fajar Nugroho', 'email' => 'fajar@email.com', 'phone' => '6286666666666'],
            ['name' => 'Gilang Permana', 'email' => 'gilang@email.com', 'phone' => '6287777777777'],
            ['name' => 'Hadi Susanto', 'email' => 'hadi@email.com', 'phone' => '6288888888888'],
        ];

        foreach ($customerData as $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'phone' => $data['phone'],
                    'password' => Hash::make('customer123'),
                    'role' => 'customer',
                    'status' => 'active',
                    'otp_verified_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );

            CustomerProfile::firstOrCreate(
                ['user_id' => $user->id],
                ['loyalty_points' => rand(0, 500)]
            );

            $customers[] = $user;
        }
        echo '✓ '.count($customers)." customers ready\n";

        // ==========================================
        // 4. SERVICES (additional — idempotent)
        // ==========================================
        $services = Service::all()->keyBy('name');
        $serviceData = [
            ['category' => 'Haircut', 'name' => 'Potong Rambut Standar', 'price' => 35000, 'duration' => 30],
            ['category' => 'Haircut', 'name' => 'Potong & Cuci Rambut', 'price' => 50000, 'duration' => 45],
            ['category' => 'Haircut', 'name' => 'Potong Rambut Premium + Creambath', 'price' => 85000, 'duration' => 60],
            ['category' => 'Shaving', 'name' => 'Cukur Kumis & Jenggot', 'price' => 25000, 'duration' => 15],
            ['category' => 'Shaving', 'name' => 'Facial Pembersihan', 'price' => 55000, 'duration' => 30],
            ['category' => 'Styling', 'name' => 'Styling Rambut', 'price' => 45000, 'duration' => 30],
            ['category' => 'Styling', 'name' => 'Hair Coloring', 'price' => 150000, 'duration' => 90],
            ['category' => 'Lainnya', 'name' => 'Creambath', 'price' => 75000, 'duration' => 45],
        ];

        $newCount = 0;
        foreach ($serviceData as $data) {
            if (! $services->has($data['name'])) {
                Service::create([
                    'category' => $data['category'],
                    'name' => $data['name'],
                    'price' => $data['price'],
                    'estimated_duration_minutes' => $data['duration'],
                    'is_active' => true,
                ]);
                $newCount++;
            }
        }

        // Refresh service list
        $services = Service::all()->keyBy('name');
        echo '✓ '.count($services)." services ready (+$newCount new)\n";

        // ==========================================
        // 5. PRODUCTS (additional — idempotent)
        // ==========================================
        $existingProducts = Product::pluck('name')->toArray();
        $productData = [
            ['name' => 'Pomade Classic 100gr', 'price' => 45000, 'stock' => 20],
            ['name' => 'Hair Tonic Refreshing 50ml', 'price' => 35000, 'stock' => 15],
            ['name' => 'Sisir Premium Kayu', 'price' => 25000, 'stock' => 10],
            ['name' => 'Minyak Rambut Wangi 30ml', 'price' => 30000, 'stock' => 25],
            ['name' => 'Shampo Khusus Pria 200ml', 'price' => 55000, 'stock' => 12],
        ];

        $newProdCount = 0;
        foreach ($productData as $data) {
            if (! in_array($data['name'], $existingProducts)) {
                Product::create([
                    'name' => $data['name'],
                    'price' => $data['price'],
                    'stock' => $data['stock'],
                    'is_active' => true,
                ]);
                $newProdCount++;
                $existingProducts[] = $data['name'];
            }
        }
        echo '✓ '.count($existingProducts)." products ready (+$newProdCount new)\n";

        // ==========================================
        // 6. SAMPLE ORDERS (hanya buat jika belum ada)
        // ==========================================
        if (Order::count() > 0) {
            echo "• Orders already exist (skipped — run migrate:fresh to reset)\n";
            echo "\n========================================\n";
            echo "  SEEDING COMPLETE (idempotent — no duplicates)\n";
            echo "  Admin: admin@cukon.com / password\n";
            echo "  Barber: ahmad@cukon.com / barber123\n";
            echo "  Customer: dian@email.com / customer123\n";
            echo "========================================\n";

            return;
        }

        // Convert services to indexed array for random access
        $serviceList = $services->values();

        $orderStatuses = [
            ['status' => 'completed', 'barber_idx' => 0, 'customer_idx' => 0, 'service_idx' => 0],
            ['status' => 'completed', 'barber_idx' => 1, 'customer_idx' => 1, 'service_idx' => 1],
            ['status' => 'in_progress', 'barber_idx' => 0, 'customer_idx' => 2, 'service_idx' => 2],
            ['status' => 'on_the_way', 'barber_idx' => 2, 'customer_idx' => 3, 'service_idx' => 3],
            ['status' => 'searching', 'barber_idx' => null, 'customer_idx' => 4, 'service_idx' => 4],
            ['status' => 'canceled', 'barber_idx' => 0, 'customer_idx' => 0, 'service_idx' => 5],
        ];

        foreach ($orderStatuses as $i => $os) {
            $service = $serviceList[$os['service_idx'] ?? 0];
            $customer = $customers[$os['customer_idx'] ?? 0];
            $barber = $os['barber_idx'] !== null ? $barbers[$os['barber_idx']] : null;

            $travelFee = rand(5000, 15000);
            $totalPrice = (int) $service->price + $travelFee;

            $order = Order::create([
                'customer_id' => $customer->id,
                'barber_id' => $barber?->id,
                'status' => $os['status'],
                'address_lat' => -6.2088 + (rand(-100, 100) / 1000),
                'address_lng' => 106.8456 + (rand(-100, 100) / 1000),
                'address_detail' => 'Jl. Contoh No. '.($i + 1).', Jakarta Selatan',
                'service_price_subtotal' => $service->price,
                'travel_fee' => $travelFee,
                'total_price' => $totalPrice,
                'payment_method' => 'cash',
                'payment_status' => $os['status'] === 'completed' ? 'paid' : 'pending',
                'accepted_at' => $os['status'] !== 'searching' && $barber ? now()->subHours(rand(1, 48)) : null,
                'started_at' => in_array($os['status'], ['on_the_way', 'in_progress', 'completed']) ? now()->subHours(rand(1, 24)) : null,
                'completed_at' => $os['status'] === 'completed' ? now()->subHours(rand(1, 12)) : null,
                'canceled_at' => $os['status'] === 'canceled' ? now()->subHours(rand(1, 72)) : null,
                'canceled_by' => $os['status'] === 'canceled' ? 'customer' : null,
                'cancel_reason' => $os['status'] === 'canceled' ? 'Berubah pikiran' : null,
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'service_id' => $service->id,
                'price_at_order' => $service->price,
            ]);

            // Status logs
            OrderStatusLog::create(['order_id' => $order->id, 'from_status' => null, 'to_status' => 'created', 'changed_by' => $customer->id, 'note' => null]);

            if ($os['status'] !== 'searching') {
                OrderStatusLog::create(['order_id' => $order->id, 'from_status' => 'created', 'to_status' => 'searching', 'changed_by' => null, 'note' => 'transisi otomatis']);
            }

            if ($barber && $os['status'] !== 'searching') {
                OrderStatusLog::create(['order_id' => $order->id, 'from_status' => 'searching', 'to_status' => 'accepted', 'changed_by' => $barber->id, 'note' => null]);

                if ($os['status'] === 'completed') {
                    $feeAmount = (int) $service->price * 0.20;
                    PlatformFee::create([
                        'order_id' => $order->id,
                        'barber_id' => $barber->id,
                        'service_price_base' => $service->price,
                        'fee_rate' => 0.20,
                        'fee_amount' => $feeAmount,
                        'status' => 'unsettled',
                    ]);
                    $barber->barberProfile->increment('outstanding_balance', $feeAmount);
                }
            }

            if (in_array($os['status'], ['on_the_way', 'in_progress', 'completed'])) {
                OrderStatusLog::create(['order_id' => $order->id, 'from_status' => 'accepted', 'to_status' => 'on_the_way', 'changed_by' => $barber?->id, 'note' => null]);
            }
            if (in_array($os['status'], ['in_progress', 'completed'])) {
                OrderStatusLog::create(['order_id' => $order->id, 'from_status' => 'on_the_way', 'to_status' => 'in_progress', 'changed_by' => $barber?->id, 'note' => null]);
            }
            if ($os['status'] === 'completed') {
                OrderStatusLog::create(['order_id' => $order->id, 'from_status' => 'in_progress', 'to_status' => 'completed', 'changed_by' => $barber?->id, 'note' => null]);
            }
            if ($os['status'] === 'canceled') {
                OrderStatusLog::create(['order_id' => $order->id, 'from_status' => $os['barber_idx'] !== null ? 'accepted' : 'searching', 'to_status' => 'canceled', 'changed_by' => $customer->id, 'note' => 'Berubah pikiran']);
            }
        }

        echo '✓ '.count($orderStatuses)." sample orders created\n";
        echo "\n========================================\n";
        echo "  SEEDING COMPLETE!\n";
        echo "  Admin: admin@cukon.com / password\n";
        echo "  Barber: ahmad@cukon.com / barber123\n";
        echo "  Customer: dian@email.com / customer123\n";
        echo "========================================\n";
    }
}
