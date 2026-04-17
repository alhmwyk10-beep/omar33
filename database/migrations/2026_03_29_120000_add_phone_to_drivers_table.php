<?php
// =======================================
// اسم الملف: 2026_03_29_120000_add_phone_to_drivers_table.php
// الوصف: هجرة قاعدة البيانات — 2026_03_29_120000_add_phone_to_drivers_table
// =======================================



use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('drivers') || Schema::hasColumn('drivers', 'phone')) {
            return;
        }

        Schema::table('drivers', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('address');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('drivers') || ! Schema::hasColumn('drivers', 'phone')) {
            return;
        }

        Schema::table('drivers', function (Blueprint $table) {
            $table->dropColumn('phone');
        });
    }
};
