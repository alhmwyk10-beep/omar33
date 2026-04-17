<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RbacSeeder extends Seeder
{
    /** @var list<string> */
    private const RESOURCE_TABLES = [
        'vehicles',
        'drivers',
        'customers',
        'cargo_types',
        'trips',
        'expenses',
        'maintenances',
        'tracking',
        'invoices',
        'users',
        'roles',
        'accounting_periods',
    ];

    /** @var list<string> */
    private const ACTIONS = [
        'view_any',
        'view',
        'create',
        'update',
        'delete',
        'restore',
        'force_delete',
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (self::RESOURCE_TABLES as $table) {
                foreach (self::ACTIONS as $action) {
                    $name = "{$table}.{$action}";
                    Permission::query()->firstOrCreate(
                        ['name' => $name],
                        [
                            'display_name' => $name,
                            'description' => null,
                        ]
                    );
                }
            }

            $extras = [
                ['dashboard.view', 'لوحة التحكم / Dashboard'],
                ['accounting.view', 'المحاسبة'],
                ['accounting.print', 'طباعة تقرير المحاسبة'],
                ['reports.view', 'التقارير'],
            ];

            foreach ($extras as [$name, $label]) {
                Permission::query()->firstOrCreate(
                    ['name' => $name],
                    [
                        'display_name' => $label,
                        'description' => null,
                    ]
                );
            }

            $roles = [
                [
                    'name' => 'admin',
                    'display_name' => 'مدير النظام',
                    'description' => 'صلاحيات كاملة',
                ],
                [
                    'name' => 'manager',
                    'display_name' => 'مدير',
                    'description' => 'إدارة العمليات دون حذف نهائي للمستخدمين',
                ],
                [
                    'name' => 'accountant',
                    'display_name' => 'محاسب',
                    'description' => 'المحاسبة والفواتير والمصاريف والتقارير',
                ],
                [
                    'name' => 'auditor',
                    'display_name' => 'مدقق',
                    'description' => 'عرض التقارير والمحاسبة دون تعديل',
                ],
                [
                    'name' => 'driver',
                    'display_name' => 'سائق',
                    'description' => 'عرض محدود للرحلات',
                ],
            ];

            foreach ($roles as $row) {
                Role::query()->firstOrCreate(
                    ['name' => $row['name']],
                    [
                        'display_name' => $row['display_name'],
                        'description' => $row['description'],
                    ]
                );
            }

            $admin = Role::query()->where('name', 'admin')->firstOrFail();
            $admin->permissions()->sync(Permission::query()->pluck('id'));

            $manager = Role::query()->where('name', 'manager')->firstOrFail();
            $managerIds = Permission::query()
                ->where('name', '!=', 'users.force_delete')
                ->pluck('id');
            $manager->permissions()->sync($managerIds);

            $accountantNames = array_merge(
                [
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
                    'tracking.view_any',
                    'tracking.view',
                ],
                $this->namesPrefixed('invoices.'),
                $this->namesPrefixed('expenses.'),
                $this->namesPrefixed('maintenances.'),
            );

            $accountant = Role::query()->where('name', 'accountant')->firstOrFail();
            $accountant->permissions()->sync(
                Permission::query()->whereIn('name', $accountantNames)->pluck('id')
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
                'tracking.view_any',
                'tracking.view',
                'invoices.view_any',
                'invoices.view',
                'expenses.view_any',
                'expenses.view',
                'maintenances.view_any',
                'maintenances.view',
            ];

            $auditor = Role::query()->where('name', 'auditor')->firstOrFail();
            $auditor->permissions()->sync(
                Permission::query()->whereIn('name', $auditorNames)->pluck('id')
            );

            $driverNames = [
                'dashboard.view',
                'trips.view_any',
                'trips.view',
                'vehicles.view_any',
                'vehicles.view',
                'drivers.view_any',
                'drivers.view',
            ];

            $driverRole = Role::query()->where('name', 'driver')->firstOrFail();
            $driverRole->permissions()->sync(
                Permission::query()->whereIn('name', $driverNames)->pluck('id')
            );

            User::query()->updateOrCreate(
                ['email' => 'admin@cargo.local'],
                [
                    'name' => 'System Admin',
                    'password' => Hash::make('password'),
                    'role_id' => $admin->id,
                ]
            );

            User::query()->whereNull('role_id')->update(['role_id' => $admin->id]);
        });
    }

    /**
     * @return list<string>
     */
    private function namesPrefixed(string $prefix): array
    {
        $out = [];
        foreach (self::ACTIONS as $action) {
            $out[] = $prefix.$action;
        }

        return $out;
    }
}
