<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->decimal('oil_cost', 12, 2)->default(0);
            $table->string('oil_invoice')->nullable();

            $table->string('trailer_repair_type')->nullable();
            $table->decimal('trailer_repair_cost', 12, 2)->default(0);
            $table->string('trailer_invoice')->nullable();

            $table->string('general_repair_type')->nullable();
            $table->decimal('general_repair_cost', 12, 2)->default(0);
            $table->string('general_invoice')->nullable();

            $table->text('notes')->nullable();
            $table->decimal('total_cost', 14, 2)->default(0);
            $table->date('date');

            $table->timestamps();
            $table->softDeletes();

            $table->index(['vehicle_id', 'date']);
            $table->index(['driver_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenances');
    }
};
