<?php
// =======================================
// اسم الملف: ActivityLogger.php
// الوصف: أدوات مساندة — ActivityLogger
// =======================================



namespace App\Support;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    /**
     * @param  array<string, mixed>|null  $context
     */
    public static function log(
        ?User $actor,
        string $action,
        string $model,
        ?int $modelId = null,
        ?array $context = null,
    ): void {
        ActivityLog::query()->create([
            'user_id' => $actor?->id,
            'action' => $action,
            'model' => $model,
            'model_id' => $modelId,
            'context' => $context,
            'created_at' => now(),
        ]);
    }

    public static function logForCurrentUser(
        string $action,
        string $model,
        ?int $modelId = null,
        ?array $context = null,
    ): void {
        $user = Auth::user();
        self::log($user instanceof User ? $user : null, $action, $model, $modelId, $context);
    }

    public static function modelBasename(Model $model): string
    {
        return class_basename($model);
    }
}
