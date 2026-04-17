<?php
// =======================================
// اسم الملف: 2026_04_27_120000_create_expenses_table_if_missing.php
// الوصف: هجرة قاعدة البيانات — 2026_04_27_120000_create_expenses_table_if_missing
// =======================================



use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ensures `expenses` exists (e.g. if an older DB never ran 2026_04_01_100000).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('expenses')) {
            return;
        }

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

    public function down(): void
    {
        // Intentionally empty: `expenses` may also be created by 2026_04_01_100000.
    }
};
