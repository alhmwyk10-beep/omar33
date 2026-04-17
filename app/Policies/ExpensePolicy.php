<?php
// =======================================
// اسم الملف: ExpensePolicy.php
// الوصف: سياسة صلاحيات النموذج — ExpensePolicy
// =======================================



namespace App\Policies;

use App\Models\Expense;
use App\Models\User;

class ExpensePolicy
{
    // دالة: سياسة الوصول: عرض القائمة
    public function viewAny(User $user): bool
    {
        return false;
    }

    // دالة: سياسة الوصول: عرض سجل
    public function view(User $user, Expense $expense): bool
    {
        return false;
    }

    // دالة: عرض نموذج الإنشاء
    public function create(User $user): bool
    {
        return false;
    }

    // دالة: التحقق من المدخلات وتحديث السجل
    public function update(User $user, Expense $expense): bool
    {
        return false;
    }

    // دالة: سياسة الوصول: الحذف أو حذف المورد
    public function delete(User $user, Expense $expense): bool
    {
        return false;
    }

    // دالة: استعادة سجل من سلة المحذوفات
    public function restore(User $user, Expense $expense): bool
    {
        return false;
    }

    // دالة: حذف نهائي من قاعدة البيانات
    public function forceDelete(User $user, Expense $expense): bool
    {
        return false;
    }
}
