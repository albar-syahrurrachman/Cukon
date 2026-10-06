<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barber_id')->constrained('users');
            $table->decimal('amount', 12, 2);
            $table->enum('method', ['cash', 'transfer']);
            $table->timestamp('settled_at');
            $table->foreignId('confirmed_by')->constrained('users');
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index('barber_id');
            $table->index('settled_at');
            $table->index('confirmed_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_settlements');
    }
};
