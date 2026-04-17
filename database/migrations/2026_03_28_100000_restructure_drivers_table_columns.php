<?php
// =======================================
// اسم الملف: 2026_03_28_100000_restructure_drivers_table_columns.php
// الوصف: هجرة قاعدة البيانات — 2026_03_28_100000_restructure_drivers_table_columns
// =======================================



use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Upgrade existing databases that used the old drivers schema (name, phone, salary, …).
     * Skips when the table already matches the new schema (no `name` column).
     */
    public function up(): void
    {
        if (! Schema::hasTable('drivers') || ! Schema::hasColumn('drivers', 'name')) {
            return;
        }

        Schema::table('drivers', function (Blueprint $table) {
            if (! Schema::hasColumn('drivers', 'full_name')) {
                $table->string('full_name')->nullable();
            }
            if (! Schema::hasColumn('drivers', 'national_id')) {
                $table->string('national_id', 50)->nullable();
            }
            if (! Schema::hasColumn('drivers', 'license_number')) {
                $table->string('license_number', 100)->nullable();
            }
            if (! Schema::hasColumn('drivers', 'license_country')) {
                $table->string('license_country', 100)->nullable();
            }
            if (! Schema::hasColumn('drivers', 'phone')) {
                $table->string('phone', 30)->nullable();
            }
            if (! Schema::hasColumn('drivers', 'license_expiry_date')) {
                $table->date('license_expiry_date')->nullable();
            }
            if (! Schema::hasColumn('drivers', 'status')) {
                $table->string('status', 32)->default('available');
            }
        });

        if (Schema::hasColumn('drivers', 'full_name')) {
            DB::statement('UPDATE drivers SET full_name = name WHERE (full_name IS NULL OR full_name = \'\')');
        }

        Schema::table('drivers', function (Blueprint $table) {
            $old = ['name', 'id_number', 'salary', 'trip_percent', 'notes'];
            $toDrop = array_values(array_filter($old, fn ($c) => Schema::hasColumn('drivers', $c)));
            if ($toDrop !== []) {
                $table->dropColumn($toDrop);
            }
        });

        DB::table('drivers')->whereNull('full_name')->update(['full_name' => '—']);
    }

    public function down(): void
    {
        //
    }
};
