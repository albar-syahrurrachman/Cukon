<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cancellation_debts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users');
            $table->foreignId('original_order_id')->constrained('orders');
            $table->foreignId('aggrieved_barber_id')->constrained('users');
            $table->decimal('amount', 12, 2);
            $table->boolean('is_settled')->default(false);
            $table->foreignId('settled_by_order_id')->nullable()->constrained('orders');
            $table->foreignId('settled_by_admin_id')->nullable()->constrained('users');
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cancellation_debts');
    }
};
