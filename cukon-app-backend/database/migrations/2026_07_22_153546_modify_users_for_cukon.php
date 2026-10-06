<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->unique()->after('email');
            $table->enum('role', ['admin', 'barber', 'customer'])->default('customer')->after('phone');
            $table->enum('status', ['active', 'suspended'])->default('active')->after('role');
            $table->string('photo_url')->nullable()->after('status');
            $table->timestamp('otp_verified_at')->nullable()->after('photo_url');
            $table->text('fcm_token')->nullable()->after('otp_verified_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['fcm_token', 'otp_verified_at', 'photo_url', 'status', 'role', 'phone']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable(false)->change();
        });
    }
};
