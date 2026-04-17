<?php
// =======================================
// اسم الملف: 2026_04_01_100000_add_trip_plate_driver_and_expenses_table.php
// الوصف: هجرة قاعدة البيانات — 2026_04_01_100000_add_trip_plate_driver_and_expenses_table
// =======================================



use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('trips')) {
            Schema::table('trips', function (Blueprint $table) {
                if (! Schema::hasColumn('trips', 'plate_number')) {
                    $table->string('plate_number')->nullable()->after('id');
                }
                if (! Schema::hasColumn('trips', 'driver_id')) {
                    $table->foreignId('driver_id')->nullable()->after('plate_number')->constrained()->nullOnDelete();
                }
            });

            $firstVehicle = DB::table('vehicles')->orderBy('id')->first();
            $firstDriver = DB::table('drivers')->orderBy('id')->first();
            if ($firstVehicle) {
                DB::table('trips')->whereNull('plate_number')->update(['plate_number' => $firstVehicle->plate_number]);
            }
            if ($firstDriver) {
                DB::table('trips')->whereNull('driver_id')->update(['driver_id' => $firstDriver->id]);
            }

            DB::table('trips')->whereNull('plate_number')->update(['plate_number' => '—']);
        }

        if (! Schema::hasTable('expenses')) {
            Schema::create('expenses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
                $table->decimal('office_cost', 14, 2)->default(0);
                $table->decimal('road_cost', 14, 2)->default(0);
                $table->decimal('border_cost', 14, 2)->default(0);
                $table->decimal('maintenance_cost', 14, 2)->default(0);
                $table->decimal('fuel_cost', 14, 2)->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('expenses')) {
            Schema::dropIfExists('expenses');
        }
    }
};
