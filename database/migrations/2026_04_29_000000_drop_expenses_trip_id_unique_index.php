<?php
// =======================================
// اسم الملف: 2026_04_29_000000_drop_expenses_trip_id_unique_index.php
// الوصف: هجرة قاعدة البيانات — 2026_04_29_000000_drop_expenses_trip_id_unique_index
// =======================================



use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Removes UNIQUE on expenses.trip_id so multiple expense rows can reference the same trip.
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
            $indexes = DB::select(
                'SELECT DISTINCT INDEX_NAME AS name FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE()
                 AND TABLE_NAME = ?
                 AND COLUMN_NAME = ?
                 AND NON_UNIQUE = 0
                 AND INDEX_NAME <> ?',
                ['expenses', 'trip_id', 'PRIMARY']
            );

            foreach ($indexes as $row) {
                $name = is_array($row) ? ($row['name'] ?? null) : ($row->name ?? null);
                if (! $name) {
                    continue;
                }
                try {
                    DB::statement('ALTER TABLE `expenses` DROP INDEX `'.$name.'`');
                } catch (\Throwable) {
                    //
                }
            }
        }

        try {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropUnique(['trip_id']);
            });
        } catch (\Throwable) {
            //
        }

        if ($driver === 'sqlite') {
            // SQLite may need recreate; dropUnique above usually works for unique indexes.
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('expenses')) {
            return;
        }

        try {
            Schema::table('expenses', function (Blueprint $table) {
                $table->unique('trip_id');
            });
        } catch (\Throwable) {
            //
        }
    }
};
