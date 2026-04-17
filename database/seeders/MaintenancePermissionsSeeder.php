<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Idempotent: adds maintenances.* permissions and grants them to roles (for DBs seeded before maintenances existed).
 */
class MaintenancePermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $actions = ['view_any', 'view', 'create', 'update', 'delete', 'restore', 'force_delete'];
        $ids = [];
        foreach ($actions as $action) {
            $p = Permission::query()->firstOrCreate(
                ['name' => "maintenances.{$action}"],
                [
                    'display_name' => "maintenances.{$action}",
                    'description' => null,
                ]
            );
            $ids[] = $p->id;
        }

        foreach (['admin', 'manager'] as $roleName) {
            Role::query()->where('name', $roleName)->first()?->permissions()->syncWithoutDetaching($ids);
        }

        Role::query()->where('name', 'accountant')->first()?->permissions()->syncWithoutDetaching($ids);

        $viewIds = Permission::query()
            ->whereIn('name', ['maintenances.view_any', 'maintenances.view'])
            ->pluck('id')
            ->all();

        Role::query()->where('name', 'auditor')->first()?->permissions()->syncWithoutDetaching($viewIds);
    }
}
