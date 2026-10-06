<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('barber_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['created', 'searching', 'accepted', 'on_the_way', 'in_progress', 'completed', 'canceled', 'expired'])->default('created');
            $table->decimal('address_lat', 10, 7);
            $table->decimal('address_lng', 10, 7);
            $table->text('address_detail');
            $table->decimal('service_price_subtotal', 12, 2);
            $table->decimal('travel_fee', 12, 2)->default(0);
            $table->decimal('total_price', 12, 2);
            $table->enum('payment_method', ['cash', 'transfer', 'wallet'])->nullable()->default(null);
            $table->enum('payment_status', ['pending', 'paid'])->default('pending');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('canceled_at')->nullable();
            $table->enum('canceled_by', ['customer', 'barber', 'admin', 'system'])->nullable();
            $table->string('cancel_reason')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->decimal('cancellation_fee', 12, 2)->default(0);
            $table->decimal('cancellation_fee_owed', 12, 2)->default(0);
            $table->timestamp('cancellation_fee_paid_at')->nullable();
            $table->decimal('added_cancellation_fee', 12, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
