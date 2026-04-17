<?php
// =======================================
// اسم الملف: 2026_03_30_120000_add_image_columns_to_drivers_table.php
// الوصف: هجرة قاعدة البيانات — 2026_03_30_120000_add_image_columns_to_drivers_table
// =======================================



use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->string('id_card_image')->nullable();
            $table->string('license_image')->nullable();
            $table->string('passport_image')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->dropColumn(['id_card_image', 'license_image', 'passport_image']);
        });
    }
};
