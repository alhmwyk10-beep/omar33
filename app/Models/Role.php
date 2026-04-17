<?php
// =======================================
// اسم الملف: Role.php
// الوصف: نموذج Eloquent — Role
// =======================================



namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    /** Built-in roles used by RBAC and user assignment; cannot be renamed or deleted. */
    public const SYSTEM_ROLE_NAMES = ['admin', 'manager', 'accountant', 'auditor', 'driver'];

    protected $fillable = [
        'name',
        'display_name',
        'description',
    ];

    // دالة: تنفيذ permissions
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions');
    }

    // دالة: تنفيذ users
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    // دالة: تنفيذ hasPermission
    public function hasPermission(string $slug): bool
    {
        if (! str_contains($slug, '.')) {
            $slug = str_replace('_', '.', $slug);
        }

        $this->loadMissing('permissions');

        return $this->permissions->contains('name', $slug);
    }

    // دالة: تنفيذ isSystemRole
    public function isSystemRole(): bool
    {
        return in_array($this->name, self::SYSTEM_ROLE_NAMES, true);
    }
}
