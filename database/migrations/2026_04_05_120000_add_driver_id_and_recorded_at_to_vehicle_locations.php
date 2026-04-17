<?php
// =======================================
// اسم الملف: add_driver_id_and_recorded_at_to_vehicle_locations
// الوصف: driver_id + إعادة تسمية tracked_at إلى recorded_at
// =======================================

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicle_locations', function (Blueprint $table) {
            $table->foreignId('driver_id')->nullable()->after('vehicle_id')->constrained('drivers')->nullOnDelete();
        });

        Schema::table('vehicle_locations', function (Blueprint $table) {
            $table->renameColumn('tracked_at', 'recorded_at');
        });

        $locations = DB::table('vehicle_locations')->select('id', 'vehicle_id')->get();
        foreach ($locations as $loc) {
            $driverId = DB::table('trips')
                ->where('vehicle_id', $loc->vehicle_id)
                ->whereNull('deleted_at')
                ->whereNotNull('driver_id')
                ->orderByDesc('id')
                ->value('driver_id');
            if ($driverId !== null) {
                DB::table('vehicle_locations')->where('id', $loc->id)->update(['driver_id' => $driverId]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('vehicle_locations', function (Blueprint $table) {
            $table->renameColumn('recorded_at', 'tracked_at');
        });

        Schema::table('vehicle_locations', function (Blueprint $table) {
            $table->dropForeign(['driver_id']);
            $table->dropColumn('driver_id');
        });
    }
};
