<?php
// =======================================
// اسم الملف: 2026_03_27_152253_create_trips_table.php
// الوصف: هجرة قاعدة البيانات — 2026_03_27_152253_create_trips_table
// =======================================



use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->string('plate_number');
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->date('start_date');
            $table->string('cargo_type');
            $table->string('loading_location');
            $table->string('unloading_location');
            $table->decimal('transport_price', 14, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trips');
    }
};
