<?php
// =======================================
// اسم الملف: RolePolicy.php
// الوصف: سياسة صلاحيات النموذج — RolePolicy
// =======================================



namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class RolePolicy
{
    // دالة: سياسة الوصول: عرض القائمة
    public function viewAny(User $user): bool
    {
        return false;
    }

    // دالة: سياسة الوصول: عرض سجل
    public function view(User $user, Role $role): bool
    {
        return false;
    }

    // دالة: عرض نموذج الإنشاء
    public function create(User $user): bool
    {
        return false;
    }

    // دالة: التحقق من المدخلات وتحديث السجل
    public function update(User $user, Role $role): bool
    {
        return false;
    }

    // دالة: سياسة الوصول: الحذف أو حذف المورد
    public function delete(User $user, Role $role): bool
    {
        return false;
    }

    // دالة: استعادة سجل من سلة المحذوفات
    public function restore(User $user, Role $role): bool
    {
        return false;
    }

    // دالة: حذف نهائي من قاعدة البيانات
    public function forceDelete(User $user, Role $role): bool
    {
        return false;
    }
}
