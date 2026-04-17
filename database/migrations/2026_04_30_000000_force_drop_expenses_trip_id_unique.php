<?php
// =======================================
// اسم الملف: 2026_04_30_000000_force_drop_expenses_trip_id_unique.php
// الوصف: هجرة قاعدة البيانات — 2026_04_30_000000_force_drop_expenses_trip_id_unique
// =======================================



use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ensures no UNIQUE constraint on expenses.trip_id (fixes 1062 when multiple rows share the same trip).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('expenses')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            $this->dropMysqlUniqueOnTripId();
        } elseif (in_array($driver, ['sqlite', 'pgsql'], true)) {
            $this->dropViaSchemaBuilder();
        }
    }

    private function dropMysqlUniqueOnTripId(): void
    {
        // Exact name from Laravel / MySQL default
        foreach (['expenses_trip_id_unique', 'expenses_trip_id_unique_index'] as $indexName) {
            try {
                DB::statement('ALTER TABLE `expenses` DROP INDEX `'.$indexName.'`');
            } catch (\Throwable) {
                //
            }
        }

        $builder = Schema::getConnection()->getSchemaBuilder();
        foreach ($builder->getIndexes('expenses') as $idx) {
            if (! empty($idx['primary'])) {
                continue;
            }
            if (empty($idx['unique'])) {
                continue;
            }
            $cols = $idx['columns'] ?? [];
            if (count($cols) !== 1 || ($cols[0] ?? null) !== 'trip_id') {
                continue;
            }
            $name = $idx['name'] ?? '';
            if ($name === '') {
                continue;
            }
            try {
                DB::statement('ALTER TABLE `expenses` DROP INDEX `'.$name.'`');
            } catch (\Throwable) {
                //
            }
        }

        $this->dropViaSchemaBuilder();
    }

    private function dropViaSchemaBuilder(): void
    {
        try {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropUnique(['trip_id']);
            });
        } catch (\Throwable) {
            //
        }
    }

    public function down(): void
    {
        //
    }
};
