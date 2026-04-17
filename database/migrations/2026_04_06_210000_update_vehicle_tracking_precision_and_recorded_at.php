<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * يطابق أبعاد latitude/longitude مع المواصفات (10,8) و (11,8)
     * ويجعل recorded_at إلزامياً (datetime).
     */
    public function up(): void
    {
        if (! Schema::hasTable('vehicle_tracking')) {
            return;
        }

        DB::table('vehicle_tracking')
            ->whereNull('recorded_at')
            ->update(['recorded_at' => now()]);

        Schema::table('vehicle_tracking', function (Blueprint $table) {
            $table->decimal('latitude', 10, 8)->change();
            $table->decimal('longitude', 11, 8)->change();
            $table->dateTime('recorded_at')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('vehicle_tracking')) {
            return;
        }

        Schema::table('vehicle_tracking', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->change();
            $table->decimal('longitude', 10, 7)->change();
            $table->timestamp('recorded_at')->nullable()->change();
        });
    }
};
