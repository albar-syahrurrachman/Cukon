<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('barber_id')->constrained('users');
            $table->decimal('service_price_base', 12, 2);
            $table->decimal('fee_rate', 5, 4);
            $table->decimal('fee_amount', 12, 2);
            $table->enum('status', ['unsettled', 'settled'])->default('unsettled');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_fees');
    }
};
