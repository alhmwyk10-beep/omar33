<?php
// =======================================
// اسم الملف: 2026_03_30_100000_restructure_vehicles_table_columns.php
// الوصف: هجرة قاعدة البيانات — 2026_03_30_100000_restructure_vehicles_table_columns
// =======================================



use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Upgrade databases that still use the legacy vehicles schema (driver_name, phone, …).
     */
    public function up(): void
    {
        if (! Schema::hasTable('vehicles') || ! Schema::hasColumn('vehicles', 'driver_name')) {
            return;
        }

        Schema::table('vehicles', function (Blueprint $table) {
            if (! Schema::hasColumn('vehicles', 'color')) {
                $table->string('color', 50)->nullable()->after('vehicle_type');
            }
            if (! Schema::hasColumn('vehicles', 'license_expiry_date')) {
                $table->date('license_expiry_date')->nullable();
            }
            if (! Schema::hasColumn('vehicles', 'insurance_company')) {
                $table->string('insurance_company', 255)->nullable();
            }
            if (! Schema::hasColumn('vehicles', 'insurance_expiry_date')) {
                $table->date('insurance_expiry_date')->nullable();
            }
            if (! Schema::hasColumn('vehicles', 'power')) {
                $table->string('power', 50)->nullable();
            }
            if (! Schema::hasColumn('vehicles', 'axles')) {
                $table->unsignedTinyInteger('axles')->nullable();
            }
            if (! Schema::hasColumn('vehicles', 'odometer')) {
                $table->unsignedBigInteger('odometer')->nullable();
            }
        });

        DB::table('vehicles')->where('status', 'active')->update(['status' => 'available']);
        DB::table('vehicles')->where('status', 'inactive')->update(['status' => 'stopped']);

        Schema::table('vehicles', function (Blueprint $table) {
            $old = ['driver_name', 'phone', 'current_location', 'notes'];
            $toDrop = array_values(array_filter($old, fn ($c) => Schema::hasColumn('vehicles', $c)));
            if ($toDrop !== []) {
                $table->dropColumn($toDrop);
            }
        });
    }

    public function down(): void
    {
        //
    }
};
