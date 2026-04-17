<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('expenses')) {
            return;
        }

        Schema::table('expenses', function (Blueprint $table) {
            if (! Schema::hasColumn('expenses', 'office_rent_amount')) {
                $table->decimal('office_rent_amount', 14, 2)->default(0)->after('notes');
            }
            if (! Schema::hasColumn('expenses', 'office_rent_receipt')) {
                $table->string('office_rent_receipt')->nullable()->after('office_rent_amount');
            }
            if (! Schema::hasColumn('expenses', 'scale_rent_amount')) {
                $table->decimal('scale_rent_amount', 14, 2)->default(0)->after('office_rent_receipt');
            }
            if (! Schema::hasColumn('expenses', 'scale_rent_receipt')) {
                $table->string('scale_rent_receipt')->nullable()->after('scale_rent_amount');
            }
            if (! Schema::hasColumn('expenses', 'fuel_invoice')) {
                $table->string('fuel_invoice')->nullable()->after('scale_rent_receipt');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('expenses')) {
            return;
        }

        Schema::table('expenses', function (Blueprint $table) {
            foreach (['fuel_invoice', 'scale_rent_receipt', 'scale_rent_amount', 'office_rent_receipt', 'office_rent_amount'] as $col) {
                if (Schema::hasColumn('expenses', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

