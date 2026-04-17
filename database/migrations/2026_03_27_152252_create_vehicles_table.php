<?php
// =======================================
// اسم الملف: 2026_03_27_152252_create_vehicles_table.php
// الوصف: هجرة قاعدة البيانات — 2026_03_27_152252_create_vehicles_table
// =======================================



use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('vehicle_type');
            $table->string('color', 50)->nullable();
            $table->string('plate_number')->unique();
            $table->date('license_expiry_date')->nullable();
            $table->string('insurance_company', 255)->nullable();
            $table->date('insurance_expiry_date')->nullable();
            $table->string('status', 32)->default('available');
            $table->string('power', 50)->nullable();
            $table->unsignedTinyInteger('axles')->nullable();
            $table->unsignedBigInteger('odometer')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
