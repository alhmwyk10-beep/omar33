<?php

// =======================================
// اسم الملف: drop_vehicle_locations_table
// الوصف: حذف جدول مواقع المركبات
// =======================================

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('vehicle_locations');
    }

    public function down(): void
    {
        // لا نعيد إنشاء الجدول تلقائياً — استعد من نسخة احتياطية إن لزم
    }
};
