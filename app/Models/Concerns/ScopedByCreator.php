<?php
// =======================================
// اسم الملف: ScopedByCreator.php
// الوصف: نموذج Eloquent — ScopedByCreator
// =======================================



namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Non-admin users only see rows they created (user_id). Admins see all.
 * On create (when authenticated), sets user_id to the current user if still null.
 */
trait ScopedByCreator
{
    public const CREATOR_SCOPE = 'scoped_by_creator';

    public static function bootScopedByCreator(): void
    {
        static::addGlobalScope(self::CREATOR_SCOPE, function (Builder $builder): void {
            $user = Auth::user();
            if (! $user instanceof User || $user->isAdmin()) {
                return;
            }

            $table = $builder->getModel()->getTable();
            $builder->where($table.'.user_id', $user->id);
        });

        static::creating(function (Model $model): void {
            if (! Auth::check()) {
                return;
            }

            $current = $model->getAttribute('user_id');
            if ($current !== null && $current !== '') {
                return;
            }

            $model->setAttribute('user_id', Auth::id());
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
