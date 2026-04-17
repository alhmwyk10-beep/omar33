<?php
// =======================================
// اسم الملف: User.php
// الوصف: نموذج Eloquent — User
// =======================================



namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'role_id',
        'driver_id',
        'vehicle_id',
        'name',
        'email',
        'password',
        'profile_image',
        'id_image',
        'license_image',
    ];

    /**
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @var array<int, string>
     */
    protected $appends = [
        'profile_image_url',
        'id_image_url',
        'license_image_url',
        'role_display',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // دالة: تنفيذ role
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * @return BelongsTo<Driver, $this>
     */
    public function linkedDriver(): BelongsTo
    {
        return $this->belongsTo(Driver::class, 'driver_id');
    }

    /**
     * @return BelongsTo<Vehicle, $this>
     */
    public function linkedVehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    /**
     * Permissions stored in user_permissions (direct grants). Role permissions are separate.
     * Effective access = role permissions ∪ this relation; use hasPermission() / effectivePermissionNames().
     *
     * @return BelongsToMany<Permission, $this>
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'user_permissions');
    }

    /**
     * True if the slug is granted by the user's role or by user_permissions.
     * Same idea as: role->permissions contains name, OR user permissions contains name.
     */
    public function hasPermission(string $slug): bool
    {
        if (! str_contains($slug, '.')) {
            $slug = str_replace('_', '.', $slug);
        }

        $this->loadMissing('role.permissions');

        if ($this->role?->hasPermission($slug) ?? false) {
            return true;
        }

        $this->loadMissing('permissions');

        return $this->permissions->contains('name', $slug);
    }

    /**
     * All effective permission names (role ∪ user_permissions), unique.
     *
     * @return list<string>
     */
    public function effectivePermissionNames(): array
    {
        $this->loadMissing(['role.permissions', 'permissions']);

        $fromRole = $this->role?->permissions->pluck('name')->all() ?? [];
        $fromUser = $this->permissions->pluck('name')->all();

        return array_values(array_unique(array_merge($fromRole, $fromUser)));
    }

    // دالة: تنفيذ isAdmin
    public function isAdmin(): bool
    {
        $this->loadMissing('role');

        return $this->role?->name === 'admin';
    }

    // دالة: تنفيذ isDriver
    public function isDriver(): bool
    {
        $this->loadMissing('role');

        return $this->role?->name === 'driver';
    }

    // دالة: تنفيذ roleDisplay
    protected function roleDisplay(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->relationLoaded('role')) {
                return '—';
            }

            return $this->role?->display_name ?? $this->role?->name ?? '—';
        });
    }

    // دالة: تنفيذ profileImageUrl
    protected function profileImageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->publicUrlForPath($this->profile_image));
    }

    // دالة: تنفيذ idImageUrl
    protected function idImageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->publicUrlForPath($this->id_image));
    }

    // دالة: تنفيذ licenseImageUrl
    protected function licenseImageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->publicUrlForPath($this->license_image));
    }

    // دالة: تنفيذ publicUrlForPath
    private function publicUrlForPath(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        return Storage::disk('public')->url($path);
    }
}
