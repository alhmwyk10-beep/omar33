<?php
// =======================================
// اسم الملف: RolePermissionMatrixController.php
// الوصف: وحدة تحكم — RolePermissionMatrixController
// =======================================



namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SyncSingleRolePermissionsRequest;
use App\Http\Requests\Admin\ToggleRolePermissionRequest;
use App\Http\Requests\Admin\UpdateRolePermissionsMatrixRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Inertia\Inertia;
use Inertia\Response;

class RolePermissionMatrixController extends Controller
{
    /** Modules shown first (remaining permissions go to "other"). */
    private const MODULE_KEYS = [
        'drivers',
        'vehicles',
        'customers',
        'trips',
        'accounting',
        'invoices',
    ];

    // دالة: عرض القائمة مع البحث والترتيب والصفحات
    public function index(): Response
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $allPermissions = Permission::query()->orderBy('name')->get(['id', 'name', 'display_name']);

        $modules = $this->buildModules($allPermissions);

        $roles = Role::query()
            ->with('permissions:id')
            ->orderBy('name')
            ->get(['id', 'name', 'display_name']);

        $matrix = [];
        foreach ($roles as $role) {
            $matrix[(string) $role->id] = $role->permissions->pluck('id')->all();
        }

        return Inertia::render('Admin/Permissions', [
            'title' => __('admin.permissions_matrix_title'),
            'roles' => $roles,
            'modules' => $modules,
            'all_permission_ids' => $allPermissions->pluck('id')->all(),
            'matrix' => $matrix,
        ]);
    }

    // دالة: تنفيذ toggle
    public function toggle(ToggleRolePermissionRequest $request): JsonResponse
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $roleId = (int) $request->validated('role_id');
        $permissionId = (int) $request->validated('permission_id');
        $granted = (bool) $request->validated('granted');

        $role = Role::query()->findOrFail($roleId);

        if ($granted) {
            if (! $role->permissions()->where('permissions.id', $permissionId)->exists()) {
                $role->permissions()->attach($permissionId);
                ActivityLogger::log(auth()->user(), 'permission_add', 'Role', $role->id, [
                    'permission_id' => $permissionId,
                ]);
            }
        } else {
            $removed = $role->permissions()->detach($permissionId);
            if ($removed) {
                ActivityLogger::log(auth()->user(), 'permission_remove', 'Role', $role->id, [
                    'permission_id' => $permissionId,
                ]);
            }
        }

        $role->load('permissions:id');

        return response()->json([
            'ok' => true,
            'role_id' => $role->id,
            'permission_ids' => $role->permissions->pluck('id')->all(),
        ]);
    }

    // دالة: تنفيذ syncRole
    public function syncRole(SyncSingleRolePermissionsRequest $request, Role $role): JsonResponse
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $ids = array_values(array_unique(array_map('intval', $request->validated('permission_ids'))));
        $changes = $role->permissions()->sync($ids);

        $actor = auth()->user();
        foreach ($changes['attached'] as $pid) {
            ActivityLogger::log($actor, 'permission_add', 'Role', $role->id, [
                'permission_id' => (int) $pid,
            ]);
        }
        foreach ($changes['detached'] as $pid) {
            ActivityLogger::log($actor, 'permission_remove', 'Role', $role->id, [
                'permission_id' => (int) $pid,
            ]);
        }

        $role->load('permissions:id');

        return response()->json([
            'ok' => true,
            'role_id' => $role->id,
            'permission_ids' => $role->permissions->pluck('id')->all(),
        ]);
    }

    // دالة: التحقق من المدخلات وتحديث السجل
    public function update(UpdateRolePermissionsMatrixRequest $request): RedirectResponse
    {
        $matrix = $request->validated('matrix');

        DB::transaction(function () use ($matrix): void {
            $actor = auth()->user();
            foreach ($matrix as $roleId => $permissionIds) {
                $role = Role::query()->findOrFail((int) $roleId);
                $ids = array_values(array_unique(array_map('intval', $permissionIds)));
                $changes = $role->permissions()->sync($ids);
                foreach ($changes['attached'] as $pid) {
                    ActivityLogger::log($actor, 'permission_add', 'Role', $role->id, [
                        'permission_id' => (int) $pid,
                    ]);
                }
                foreach ($changes['detached'] as $pid) {
                    ActivityLogger::log($actor, 'permission_remove', 'Role', $role->id, [
                        'permission_id' => (int) $pid,
                    ]);
                }
            }
        });

        return redirect()
            ->route('admin.permissions')
            ->with('success', __('messages.updated'));
    }

    /**
     * @param  Collection<int, Permission>  $allPermissions
     * @return list<array{key: string, label: string, permissions: list<array{id: int, name: string, display_name: string, short_label: string}>}>
     */
    private function buildModules(Collection $allPermissions): array
    {
        $byModule = [];

        foreach ($allPermissions as $permission) {
            $pos = strpos($permission->name, '.');
            $key = $pos !== false ? substr($permission->name, 0, $pos) : 'other';
            $byModule[$key] ??= [];
            $suffix = $pos !== false ? substr($permission->name, $pos + 1) : $permission->name;
            $byModule[$key][] = [
                'id' => $permission->id,
                'name' => $permission->name,
                'display_name' => $permission->display_name,
                'short_label' => $suffix,
            ];
        }

        $preferred = [];
        foreach (self::MODULE_KEYS as $k) {
            if (isset($byModule[$k])) {
                $preferred[] = $k;
            }
        }

        $rest = array_values(array_diff(array_keys($byModule), $preferred));
        sort($rest);

        $finalKeys = array_merge($preferred, $rest);

        $out = [];
        foreach ($finalKeys as $key) {
            $labelKey = 'admin.module.'.$key;
            $out[] = [
                'key' => $key,
                'label' => Lang::has($labelKey) ? __($labelKey) : ucfirst(str_replace('_', ' ', $key)),
                'permissions' => $byModule[$key],
            ];
        }

        return $out;
    }
}
