<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value');
            $table->timestamps();
        });

        // Seed default settings
        $defaults = [
            ['key' => 'travel_fee_per_km', 'value' => '3000'],
            ['key' => 'max_service_radius_km', 'value' => '15'],
            ['key' => 'platform_fee_rate', 'value' => '0.20'],
            ['key' => 'order_accept_timeout_seconds', 'value' => '30'],
            ['key' => 'max_searching_wait_seconds', 'value' => '900'],
            ['key' => 'no_show_wait_seconds', 'value' => '300'],
            ['key' => 'max_outstanding_balance', 'value' => '1000000'],
            ['key' => 'loyalty_points_per_idr', 'value' => '0.001'],
            ['key' => 'loyalty_point_value_idr', 'value' => '100'],
            ['key' => 'stuck_order_alert_minutes', 'value' => '10'],
            ['key' => 'default_center_lat', 'value' => '-6.2088'],
            ['key' => 'default_center_lng', 'value' => '106.8456'],
        ];

        DB::table('settings')->insert($defaults);
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
