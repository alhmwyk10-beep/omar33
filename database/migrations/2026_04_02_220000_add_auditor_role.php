<?php
// =======================================
// اسم الملف: 2026_04_02_220000_add_auditor_role.php
// الوصف: هجرة قاعدة البيانات — 2026_04_02_220000_add_auditor_role
// =======================================



use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $auditor = Role::query()->firstOrCreate(
            ['name' => 'auditor'],
            [
                'display_name' => 'مدقق',
                'description' => 'عرض التقارير والمحاسبة دون تعديل',
            ],
        );

        $auditorNames = [
            'dashboard.view',
            'accounting.view',
            'accounting.print',
            'reports.view',
            'trips.view_any',
            'trips.view',
            'customers.view_any',
            'customers.view',
            'drivers.view_any',
            'drivers.view',
            'vehicles.view_any',
            'vehicles.view',
            'invoices.view_any',
            'invoices.view',
            'expenses.view_any',
            'expenses.view',
        ];

        $auditor->permissions()->sync(
            Permission::query()->whereIn('name', $auditorNames)->pluck('id')
        );
    }

    public function down(): void
    {
        Role::query()->where('name', 'auditor')->delete();
    }
};
