<?php
// =======================================
// اسم الملف: RoleController.php
// الوصف: وحدة تحكم — RoleController
// =======================================



namespace App\Http\Controllers;

use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    // دالة: عرض القائمة مع البحث والترتيب والصفحات
    public function index(): Response
    {
        $this->authorize('viewAny', Role::class);

        $roles = Role::query()
            ->withCount(['permissions', 'users'])
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
                'display_name' => $role->display_name,
                'description' => $role->description,
                'permissions_count' => $role->permissions_count,
                'users_count' => $role->users_count,
                'is_system_role' => $role->isSystemRole(),
            ]);

        return Inertia::render('Roles/Index', [
            'title' => __('roles.title'),
            'roles' => $roles,
        ]);
    }

    // دالة: عرض نموذج الإنشاء
    public function create(): Response
    {
        $this->authorize('create', Role::class);

        return Inertia::render('Roles/Create', [
            'title' => __('roles.create_title'),
        ]);
    }

    // دالة: التحقق من المدخلات وحفظ السجل الجديد
    public function store(StoreRoleRequest $request): RedirectResponse
    {
        Role::create($request->validated());

        return redirect()
            ->route('roles.index')
            ->with('success', __('messages.saved'));
    }

    // دالة: عرض نموذج التعديل
    public function edit(Role $role): Response
    {
        $this->authorize('update', $role);

        return Inertia::render('Roles/Edit', [
            'title' => __('roles.edit_title'),
            'role' => [
                'id' => $role->id,
                'name' => $role->name,
                'display_name' => $role->display_name,
                'description' => $role->description ?? '',
                'is_system_role' => $role->isSystemRole(),
            ],
        ]);
    }

    // دالة: التحقق من المدخلات وتحديث السجل
    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        $role->update($request->validated());

        return redirect()
            ->route('roles.index')
            ->with('success', __('messages.updated'));
    }

    // دالة: حذف السجل
    public function destroy(Role $role): RedirectResponse
    {
        $this->authorize('delete', $role);

        if ($role->isSystemRole()) {
            return redirect()
                ->route('roles.index')
                ->with('error', __('roles.cannot_delete_system_role'));
        }

        if ($role->users()->exists()) {
            return redirect()
                ->route('roles.index')
                ->with('error', __('roles.cannot_delete_role_with_users'));
        }

        $role->delete();

        return redirect()
            ->route('roles.index')
            ->with('success', __('messages.deleted'));
    }
}
