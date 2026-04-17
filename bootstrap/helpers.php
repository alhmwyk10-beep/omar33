<?php

use App\Models\User;
use App\Support\PermissionCheck;

/**
 * Check if a user has a permission (role ∪ user_permissions).
 * Slugs are stored on Permission as **name** (there is no `key` column).
 *
 * @param  User|null  $user
 */
function hasPermission($user, string $permission): bool
{
    return PermissionCheck::userHas($user instanceof User ? $user : null, $permission);
}
