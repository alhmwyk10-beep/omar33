<?php
// =======================================
// اسم الملف: 2026_03_27_155327_add_soft_deletes_to_core_tables.php
// الوصف: هجرة قاعدة البيانات — 2026_03_27_155327_add_soft_deletes_to_core_tables
// =======================================



use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (['vehicles', 'drivers', 'customers', 'trips', 'accounting_periods', 'invoices', 'cargo_types'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['vehicles', 'drivers', 'customers', 'trips', 'accounting_periods', 'invoices', 'cargo_types'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};
