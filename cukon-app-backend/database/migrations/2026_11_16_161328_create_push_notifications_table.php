<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('push_notifications')) {
            Schema::create('push_notifications', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->text('message');
                $table->string('category')->default('announcement'); // update, maintenance, promo, announcement
                $table->string('target')->default('all'); // all, customer, barber
                $table->unsignedInteger('recipient_count')->default(0);
                $table->string('action_url')->nullable();
                $table->string('status')->default('sent'); // sent, failed, draft
                $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('push_notifications');
    }
};
