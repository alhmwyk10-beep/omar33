<?php
// =======================================
// اسم الملف: 2026_03_27_152252_create_drivers_table.php
// الوصف: هجرة قاعدة البيانات — 2026_03_27_152252_create_drivers_table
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
        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('national_id', 50)->nullable();
            $table->string('license_number', 100)->nullable();
            $table->string('license_country', 100)->nullable();
            $table->string('address')->nullable();
            $table->string('phone', 30)->nullable();
            $table->date('license_expiry_date')->nullable();
            $table->string('status', 32)->default('available');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('drivers');
    }
};
