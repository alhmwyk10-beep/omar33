<?php
// =======================================
// اسم الملف: 2026_05_01_000000_rebuild_expenses_trip_fk_without_unique.php
// الوصف: هجرة قاعدة البيانات — 2026_05_01_000000_rebuild_expenses_trip_fk_without_unique
// =======================================



use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * MySQL: UNIQUE on trip_id is used by the FK — drop FK first, then unique, add plain index, re-add FK.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('expenses')) {
            return;
        }

        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            $this->rebuildNonMysql();

            return;
        }

        try {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropForeign(['trip_id']);
            });
        } catch (\Throwable) {
            //
        }

        foreach (['expenses_trip_id_unique', 'expenses_trip_id_unique_index'] as $indexName) {
            try {
                DB::statement('ALTER TABLE `expenses` DROP INDEX `'.$indexName.'`');
            } catch (\Throwable) {
                //
            }
        }

        $builder = Schema::getConnection()->getSchemaBuilder();
        foreach ($builder->getIndexes('expenses') as $idx) {
            if (! empty($idx['primary']) || empty($idx['unique'])) {
                continue;
            }
            $cols = $idx['columns'] ?? [];
            if (count($cols) !== 1 || ($cols[0] ?? null) !== 'trip_id') {
                continue;
            }
            $n = $idx['name'] ?? '';
            if ($n === '') {
                continue;
            }
            try {
                DB::statement('ALTER TABLE `expenses` DROP INDEX `'.$n.'`');
            } catch (\Throwable) {
                //
            }
        }

        try {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropUnique(['trip_id']);
            });
        } catch (\Throwable) {
            //
        }

        if (! Schema::hasIndex('expenses', ['trip_id'])) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->index('trip_id');
            });
        }

        Schema::table('expenses', function (Blueprint $table) {
            $table->foreign('trip_id')->references('id')->on('trips')->cascadeOnDelete();
        });
    }

    private function rebuildNonMysql(): void
    {
        try {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropForeign(['trip_id']);
            });
        } catch (\Throwable) {
            //
        }
        try {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropUnique(['trip_id']);
            });
        } catch (\Throwable) {
            //
        }
        if (! Schema::hasIndex('expenses', ['trip_id'])) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->index('trip_id');
            });
        }
        Schema::table('expenses', function (Blueprint $table) {
            $table->foreign('trip_id')->references('id')->on('trips')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        //
    }
};
