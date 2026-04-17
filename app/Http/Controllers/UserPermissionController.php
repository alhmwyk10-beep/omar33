<?php
// =======================================
// اسم الملف: UserPermissionController.php
// الوصف: وحدة تحكم — UserPermissionController
// =======================================



namespace App\Http\Controllers;

use App\Http\Requests\ToggleUserExtraPermissionRequest;
use App\Http\Requests\UpdateUserExtraPermissionsRequest;
use App\Models\Permission;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Lang;
use Inertia\Inertia;
use Inertia\Response;

class UserPermissionController extends Controller
{
    // دالة: عرض نموذج التعديل
    public function edit(User $user): Response
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $user->load(['role', 'role.permissions', 'permissions']);

        $rolePermissionIds = $user->role?->permissions->pluck('id')->all() ?? [];

        $flat = Permission::query()
            ->orderBy('name')
            ->get(['id', 'name', 'display_name'])
            ->map(fn (Permission $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'display_name' => $p->display_name,
                'from_role' => in_array($p->id, $rolePermissionIds, true),
            ]);

        return Inertia::render('Users/Permissions', [
            'title' => __('users.permissions_title'),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role_display' => $user->role_display,
            ],
            'permission_groups' => $this->groupPermissions($flat),
            'extra_permission_ids' => $user->permissions->pluck('id')->all(),
        ]);
    }

    // دالة: التحقق من المدخلات وتحديث السجل
    public function update(UpdateUserExtraPermissionsRequest $request, User $user): RedirectResponse|JsonResponse
    {
        $user->loadMissing(['role.permissions', 'permissions']);

        $rolePermissionIds = $user->role?->permissions->pluck('id')->all() ?? [];
        $inputIds = array_values(array_unique(array_map('intval', $request->validated('permission_ids') ?? [])));

        $extraOnly = array_values(array_diff($inputIds, $rolePermissionIds));

        $oldExtra = $user->permissions->pluck('id')->all();
        $user->permissions()->sync($extraOnly);
        $actor = auth()->user();
        foreach (array_diff($extraOnly, $oldExtra) as $pid) {
            ActivityLogger::log($actor, 'permission_add', 'User', $user->id, ['permission_id' => (int) $pid]);
        }
        foreach (array_diff($oldExtra, $extraOnly) as $pid) {
            ActivityLogger::log($actor, 'permission_remove', 'User', $user->id, ['permission_id' => (int) $pid]);
        }

        if ($request->wantsJson()) {
            $user->load('permissions:id');

            return response()->json([
                'ok' => true,
                'extra_permission_ids' => $user->permissions->pluck('id')->all(),
            ]);
        }

        return redirect()
            ->route('users.permissions.edit', $user)
            ->with('success', __('messages.updated'));
    }

    // دالة: تنفيذ toggle
    public function toggle(ToggleUserExtraPermissionRequest $request, User $user): JsonResponse
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $permissionId = (int) $request->validated('permission_id');
        $granted = (bool) $request->validated('granted');

        $user->loadMissing('role.permissions');
        $rolePermissionIds = $user->role?->permissions->pluck('id')->all() ?? [];

        if (in_array($permissionId, $rolePermissionIds, true)) {
            return response()->json([
                'message' => __('users.covered_by_role'),
            ], 422);
        }

        if ($granted) {
            if (! $user->permissions()->where('permissions.id', $permissionId)->exists()) {
                $user->permissions()->attach($permissionId);
                ActivityLogger::log(auth()->user(), 'permission_add', 'User', $user->id, [
                    'permission_id' => $permissionId,
                ]);
            }
        } else {
            $removed = $user->permissions()->detach($permissionId);
            if ($removed) {
                ActivityLogger::log(auth()->user(), 'permission_remove', 'User', $user->id, [
                    'permission_id' => $permissionId,
                ]);
            }
        }

        $user->load('permissions:id');

        return response()->json([
            'ok' => true,
            'extra_permission_ids' => $user->permissions->pluck('id')->all(),
        ]);
    }

    /**
     * @param  Collection<int, array{id: int, name: string, display_name: string, from_role: bool}>  $flat
     * @return list<array{key: string, label: string, permissions: list<array<string, mixed>>}>
     */
    private function groupPermissions(Collection $flat): array
    {
        $byGroup = [];

        foreach ($flat as $row) {
            $name = $row['name'];
            $pos = strpos($name, '.');
            $key = $pos !== false ? substr($name, 0, $pos) : 'other';
            $byGroup[$key][] = $row;
        }

        ksort($byGroup);

        $out = [];
        foreach ($byGroup as $key => $permissions) {
            $labelKey = 'users.perm_group.'.$key;
            $out[] = [
                'key' => $key,
                'label' => Lang::has($labelKey) ? __($labelKey) : ucfirst(str_replace('_', ' ', $key)),
                'permissions' => $permissions,
            ];
        }

        return $out;
    }
}
