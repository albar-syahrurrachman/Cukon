<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('addresses') && ! Schema::hasColumn('addresses', 'hub_address_id')) {
            Schema::table('addresses', function (Blueprint $table) {
                $table->unsignedBigInteger('hub_address_id')->nullable()->after('customer_id')->index();
                $table->string('benchmark')->nullable()->after('detail');
                $table->boolean('is_primary')->default(false)->after('detail');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('addresses') && Schema::hasColumn('addresses', 'hub_address_id')) {
            Schema::table('addresses', function (Blueprint $table) {
                $table->dropColumn(['hub_address_id', 'benchmark', 'is_primary']);
            });
        }
    }
};
