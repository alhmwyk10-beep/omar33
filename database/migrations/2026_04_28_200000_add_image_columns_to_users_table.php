<?php
// =======================================
// اسم الملف: 2026_04_28_200000_add_image_columns_to_users_table.php
// الوصف: هجرة قاعدة البيانات — 2026_04_28_200000_add_image_columns_to_users_table
// =======================================



use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'profile_image')) {
                $table->string('profile_image')->nullable();
            }
            if (! Schema::hasColumn('users', 'id_image')) {
                $table->string('id_image')->nullable();
            }
            if (! Schema::hasColumn('users', 'license_image')) {
                $table->string('license_image')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'license_image')) {
                $table->dropColumn('license_image');
            }
            if (Schema::hasColumn('users', 'id_image')) {
                $table->dropColumn('id_image');
            }
            if (Schema::hasColumn('users', 'profile_image')) {
                $table->dropColumn('profile_image');
            }
        });
    }
};
