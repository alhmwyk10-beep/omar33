<?php
// =======================================
// اسم الملف: ResourceOwnership.php
// الوصف: أدوات مساندة — ResourceOwnership
// =======================================



namespace App\Support;

use App\Contracts\OwnedByUser;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Reusable ownership checks for resources keyed by `user_id`.
 */
final class ResourceOwnership
{
    /** @var list<string> */
    private const INSTANCE_ABILITIES = ['view', 'update', 'delete', 'restore', 'forceDelete'];

    /**
     * True when a non-admin must be denied because the model belongs to another user.
     */
    public static function deniesNonAdmin(?User $user, string $ability, mixed $subject): bool
    {
        if (! $user instanceof User || $user->isAdmin()) {
            return false;
        }

        if (! $subject instanceof Model || ! $subject instanceof OwnedByUser) {
            return false;
        }

        if (! in_array($ability, self::INSTANCE_ABILITIES, true)) {
            return false;
        }

        return (int) $subject->getAttribute('user_id') !== (int) $user->id;
    }
}
