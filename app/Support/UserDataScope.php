<?php
// =======================================
// اسم الملف: UserDataScope.php
// الوصف: أدوات مساندة — UserDataScope
// =======================================



namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Reusable query constraint: same rules as ScopedByCreator (admin = no filter).
 */
final class UserDataScope
{
    public static function apply(Builder $query, ?User $user = null): Builder
    {
        $user = $user ?? auth()->user();
        if (! $user instanceof User || $user->isAdmin()) {
            return $query;
        }

        $table = $query->getModel()->getTable();

        return $query->where($table.'.user_id', $user->id);
    }
}
