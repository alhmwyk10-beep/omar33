<?php
// =======================================
// اسم الملف: DropExpensesTripIdUniqueIndex.php
// الوصف: أمر Artisan — DropExpensesTripIdUniqueIndex
// =======================================



namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DropExpensesTripIdUniqueIndex extends Command
{
    protected $signature = 'expenses:drop-trip-unique-index';

    protected $description = 'Drop UNIQUE on expenses.trip_id (drops FK first on MySQL), then re-add FK with a plain index.';

    // دالة: معالجة الطلب كوسيط
    public function handle(): int
    {
        if (! Schema::hasTable('expenses')) {
            $this->warn('Table `expenses` does not exist.');

            return self::SUCCESS;
        }

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            return $this->fixMysql();
        }

        try {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropForeign(['trip_id']);
            });
            $this->info('Dropped foreign key on trip_id.');
        } catch (\Throwable $e) {
            $this->line($e->getMessage());
        }
        try {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropUnique(['trip_id']);
            });
            $this->info('Dropped unique on trip_id.');
        } catch (\Throwable $e) {
            $this->line($e->getMessage());
        }
        if (! Schema::hasIndex('expenses', ['trip_id'])) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->index('trip_id');
            });
            $this->info('Added non-unique index on trip_id.');
        }
        try {
            Schema::table('expenses', function (Blueprint $table) {
                $table->foreign('trip_id')->references('id')->on('trips')->cascadeOnDelete();
            });
            $this->info('Re-added foreign key.');
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    // دالة: تنفيذ fixMysql
    private function fixMysql(): int
    {
        try {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropForeign(['trip_id']);
            });
            $this->info('Dropped foreign key on trip_id.');
        } catch (\Throwable $e) {
            $this->line($e->getMessage());
        }

        foreach (['expenses_trip_id_unique', 'expenses_trip_id_unique_index'] as $indexName) {
            try {
                DB::statement('ALTER TABLE `expenses` DROP INDEX `'.$indexName.'`');
                $this->info("Dropped index `{$indexName}`.");
            } catch (\Throwable $e) {
                $this->line($e->getMessage());
            }
        }

        foreach (Schema::getConnection()->getSchemaBuilder()->getIndexes('expenses') as $idx) {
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
                $this->info("Dropped unique index `{$n}`.");
            } catch (\Throwable $e) {
                $this->line($e->getMessage());
            }
        }

        try {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropUnique(['trip_id']);
            });
        } catch (\Throwable $e) {
            $this->line($e->getMessage());
        }

        if (! Schema::hasIndex('expenses', ['trip_id'])) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->index('trip_id');
            });
            $this->info('Added non-unique index on trip_id.');
        }

        try {
            Schema::table('expenses', function (Blueprint $table) {
                $table->foreign('trip_id')->references('id')->on('trips')->cascadeOnDelete();
            });
            $this->info('Re-added foreign key.');
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Done.');

        return self::SUCCESS;
    }
}
