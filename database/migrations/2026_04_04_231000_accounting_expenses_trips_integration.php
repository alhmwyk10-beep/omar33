<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('trips') && Schema::hasColumn('trips', 'transport_price') && ! Schema::hasColumn('trips', 'trip_price')) {
            Schema::table('trips', function (Blueprint $table) {
                $table->renameColumn('transport_price', 'trip_price');
            });
        }

        if (Schema::hasTable('expenses')) {
            Schema::table('expenses', function (Blueprint $table) {
                if (! Schema::hasColumn('expenses', 'maintenance_id')) {
                    $table->unsignedBigInteger('maintenance_id')->nullable()->after('trip_id');
                }
                if (! Schema::hasColumn('expenses', 'amount')) {
                    $table->decimal('amount', 14, 2)->nullable()->after('maintenance_id');
                }
                if (! Schema::hasColumn('expenses', 'type')) {
                    $table->string('type', 32)->nullable()->after('amount');
                }
                if (! Schema::hasColumn('expenses', 'description')) {
                    $table->text('description')->nullable()->after('type');
                }
            });

            if (Schema::hasColumn('expenses', 'office_cost')) {
                $rows = DB::table('expenses')->select('*')->get();
                foreach ($rows as $row) {
                    $amount = (float) ($row->office_cost ?? 0)
                        + (float) ($row->road_cost ?? 0)
                        + (float) ($row->border_cost ?? 0)
                        + (float) ($row->maintenance_cost ?? 0)
                        + (float) ($row->fuel_cost ?? 0);
                    $notes = $row->notes ?? null;
                    DB::table('expenses')->where('id', $row->id)->update([
                        'amount' => $amount,
                        'type' => 'other',
                        'description' => $notes !== null && $notes !== '' ? $notes : 'Migrated expense',
                    ]);
                }

                Schema::table('expenses', function (Blueprint $table) {
                    foreach (['office_cost', 'road_cost', 'border_cost', 'maintenance_cost', 'fuel_cost', 'notes'] as $col) {
                        if (Schema::hasColumn('expenses', $col)) {
                            $table->dropColumn($col);
                        }
                    }
                });
            }

            DB::table('expenses')->whereNull('amount')->update(['amount' => 0]);
            DB::table('expenses')->where(function ($q) {
                $q->whereNull('type')->orWhere('type', '');
            })->update(['type' => 'other']);
        }

        if (Schema::hasTable('maintenances') && Schema::hasColumn('maintenances', 'mileage')) {
            Schema::drop('maintenances');
        }

        if (! Schema::hasTable('maintenances')) {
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

        if (Schema::hasTable('expenses') && Schema::hasColumn('expenses', 'maintenance_id') && Schema::hasTable('maintenances')) {
            try {
                Schema::table('expenses', function (Blueprint $table) {
                    $table->foreign('maintenance_id')->references('id')->on('maintenances')->nullOnDelete();
                });
            } catch (\Throwable) {
                // FK may already exist
            }
        }
    }

    public function down(): void
    {
        //
    }
};
