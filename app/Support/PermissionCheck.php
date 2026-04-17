<?php
// =======================================
// اسم الملف: PermissionCheck.php
// الوصف: أدوات مساندة — PermissionCheck
// =======================================



namespace App\Support;

use App\Models\User;

/**
 * Helpers for permission checks (role + user_permissions). Prefer User::hasPermission when you have a model instance.
 */
final class PermissionCheck
{
    /**
     * True if the user has the permission via role or user_permissions, or is admin.
     */
    public static function userHas(?User $user, string $slug): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->hasPermission($slug);
    }
}
