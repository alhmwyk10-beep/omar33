<?php
// =======================================
// اسم الملف: 2026_04_02_140000_add_user_id_to_owned_module_tables.php
// الوصف: هجرة قاعدة البيانات — 2026_04_02_140000_add_user_id_to_owned_module_tables
// =======================================



use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var list<string> */
    private const TABLES = [
        'trips',
        'expenses',
        'accounting_periods',
        'vehicles',
        'drivers',
        'customers',
        'cargo_types',
        'invoices',
        'vehicle_locations',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table) || Schema::hasColumn($table, 'user_id')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($table): void {
                $after = Schema::hasColumn($table, 'id') ? 'id' : null;
                $col = $blueprint->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                if ($after !== null) {
                    $col->after($after);
                }
            });
        }

        $adminId = DB::table('users')
            ->join('roles', 'users.role_id', '=', 'roles.id')
            ->where('roles.name', 'admin')
            ->orderBy('users.id')
            ->value('users.id');

        if ($adminId !== null) {
            foreach (self::TABLES as $table) {
                if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'user_id')) {
                    continue;
                }
                DB::table($table)->whereNull('user_id')->update(['user_id' => $adminId]);
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'user_id')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->dropForeign(['user_id']);
                $blueprint->dropColumn('user_id');
            });
        }
    }
};
