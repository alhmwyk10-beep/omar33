<?php
// =======================================
// اسم الملف: 2026_03_31_100000_restructure_trips_to_simple_schema.php
// الوصف: هجرة قاعدة البيانات — 2026_03_31_100000_restructure_trips_to_simple_schema
// =======================================



use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('trips')) {
            return;
        }

        if (Schema::hasColumn('trips', 'start_date') && ! Schema::hasColumn('trips', 'vehicle_id')) {
            return;
        }

        Schema::disableForeignKeyConstraints();

        $fkColumns = ['vehicle_id', 'driver_id', 'customer_id', 'cargo_type_id', 'currency_id'];
        foreach ($fkColumns as $col) {
            if (Schema::hasColumn('trips', $col)) {
                Schema::table('trips', function (Blueprint $table) use ($col) {
                    $table->dropForeign([$col]);
                });
            }
        }

        Schema::table('trips', function (Blueprint $table) {
            if (! Schema::hasColumn('trips', 'start_date')) {
                $table->date('start_date')->nullable()->after('id');
            }
            if (! Schema::hasColumn('trips', 'cargo_type')) {
                $table->string('cargo_type')->nullable()->after('start_date');
            }
            if (! Schema::hasColumn('trips', 'loading_location')) {
                $table->string('loading_location')->nullable()->after('cargo_type');
            }
            if (! Schema::hasColumn('trips', 'unloading_location')) {
                $table->string('unloading_location')->nullable()->after('loading_location');
            }
        });

        if (Schema::hasColumn('trips', 'date')) {
            DB::statement('UPDATE trips SET start_date = COALESCE(start_date, date)');
        }

        if (Schema::hasColumn('trips', 'cargo_type_id')) {
            DB::statement('
                UPDATE trips t
                INNER JOIN cargo_types ct ON ct.id = t.cargo_type_id
                SET t.cargo_type = ct.name
                WHERE t.cargo_type IS NULL OR t.cargo_type = \'\'
            ');
        }

        if (Schema::hasColumn('trips', 'start_location')) {
            DB::statement('UPDATE trips SET loading_location = start_location WHERE (loading_location IS NULL OR loading_location = \'\') AND start_location IS NOT NULL');
        }

        if (Schema::hasColumn('trips', 'end_location')) {
            DB::statement('UPDATE trips SET unloading_location = end_location WHERE (unloading_location IS NULL OR unloading_location = \'\') AND end_location IS NOT NULL');
        }

        DB::table('trips')->whereNull('cargo_type')->update(['cargo_type' => '—']);
        DB::table('trips')->whereNull('loading_location')->update(['loading_location' => '—']);
        DB::table('trips')->whereNull('unloading_location')->update(['unloading_location' => '—']);
        DB::table('trips')->whereNull('start_date')->update(['start_date' => now()->format('Y-m-d')]);

        $drop = array_values(array_filter([
            'vehicle_id',
            'driver_id',
            'customer_id',
            'cargo_type_id',
            'currency_id',
            'plate_number',
            'start_location',
            'end_location',
            'weight',
            'office_cost',
            'road_cost',
            'border_cost',
            'maintenance_cost',
            'fuel_cost',
            'total_expenses',
            'profit',
            'date',
            'notes',
            'status',
        ], fn ($c) => Schema::hasColumn('trips', $c)));

        if ($drop !== []) {
            Schema::table('trips', function (Blueprint $table) use ($drop) {
                $table->dropColumn($drop);
            });
        }

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        //
    }
};
