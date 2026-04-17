<?php
// =======================================
// اسم الملف: 2026_04_28_100000_restructure_expenses_for_module.php
// الوصف: هجرة قاعدة البيانات — 2026_04_28_100000_restructure_expenses_for_module
// =======================================



use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('expenses')) {
            return;
        }

        Schema::table('expenses', function (Blueprint $table) {
            if (! Schema::hasColumn('expenses', 'notes')) {
                $table->text('notes')->nullable()->after('fuel_cost');
            }
            if (! Schema::hasColumn('expenses', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        try {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropUnique(['trip_id']);
            });
        } catch (\Throwable) {
            // Index may not exist or already dropped
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('expenses')) {
            return;
        }

        Schema::table('expenses', function (Blueprint $table) {
            if (Schema::hasColumn('expenses', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
            if (Schema::hasColumn('expenses', 'notes')) {
                $table->dropColumn('notes');
            }
        });

        try {
            Schema::table('expenses', function (Blueprint $table) {
                $table->unique('trip_id');
            });
        } catch (\Throwable) {
            //
        }
    }
};
