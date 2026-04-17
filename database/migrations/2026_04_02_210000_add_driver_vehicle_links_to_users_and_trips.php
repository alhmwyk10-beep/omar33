<?php
// =======================================
// اسم الملف: 2026_04_02_210000_add_driver_vehicle_links_to_users_and_trips.php
// الوصف: هجرة قاعدة البيانات — 2026_04_02_210000_add_driver_vehicle_links_to_users_and_trips
// =======================================



use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (! Schema::hasColumn('users', 'driver_id')) {
                    $table->foreignId('driver_id')->nullable()->after('role_id')->constrained('drivers')->nullOnDelete();
                }
                if (! Schema::hasColumn('users', 'vehicle_id')) {
                    $table->foreignId('vehicle_id')->nullable()->after('driver_id')->constrained('vehicles')->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('trips')) {
            Schema::table('trips', function (Blueprint $table): void {
                if (! Schema::hasColumn('trips', 'vehicle_id')) {
                    $table->foreignId('vehicle_id')->nullable()->after('driver_id')->constrained('vehicles')->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('trips') && Schema::hasColumn('trips', 'vehicle_id')) {
            Schema::table('trips', function (Blueprint $table): void {
                $table->dropForeign(['vehicle_id']);
                $table->dropColumn('vehicle_id');
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (Schema::hasColumn('users', 'vehicle_id')) {
                    $table->dropForeign(['vehicle_id']);
                    $table->dropColumn('vehicle_id');
                }
                if (Schema::hasColumn('users', 'driver_id')) {
                    $table->dropForeign(['driver_id']);
                    $table->dropColumn('driver_id');
                }
            });
        }
    }
};
