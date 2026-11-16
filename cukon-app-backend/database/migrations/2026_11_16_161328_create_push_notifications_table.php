<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('push_notifications')) {
            Schema::create('push_notifications', function (Blueprint ) {
                ->id();
                ->string('title');
                ->text('message');
                ->string('category')->default('announcement'); // update, maintenance, promo, announcement
                ->string('target')->default('all'); // all, customer, barber
                ->unsignedInteger('recipient_count')->default(0);
                ->string('action_url')->nullable();
                ->string('status')->default('sent'); // sent, failed, draft
                ->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
                ->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('push_notifications');
    }
};
