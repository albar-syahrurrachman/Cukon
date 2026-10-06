<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'customer_id' => User::factory(),
            'barber_id' => User::factory(),
            'status' => 'created',
            'address_lat' => 0.0,
            'address_lng' => 0.0,
            'address_detail' => 'test',
            'service_price_subtotal' => 150.00,
            'travel_fee' => 50.00,
            'total_price' => 200.00,
            'payment_method' => 'wallet',
            'payment_status' => 'pending',
        ];
    }
}
