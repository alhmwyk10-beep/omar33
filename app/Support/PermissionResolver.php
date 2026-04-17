<?php
// =======================================
// اسم الملف: PermissionResolver.php
// الوصف: أدوات مساندة — PermissionResolver
// =======================================



namespace App\Support;

use Illuminate\Database\Eloquent\Model;

final class PermissionResolver
{
    /** @var array<string, string> */
    private const ABILITY_MAP = [
        'viewAny' => 'view_any',
        'view' => 'view',
        'create' => 'create',
        'update' => 'update',
        'delete' => 'delete',
        'restore' => 'restore',
        'forceDelete' => 'force_delete',
    ];

    /**
     * Map a policy ability + model subject to a permission slug ({table}.{action}).
     */
    public static function policyToSlug(string $ability, mixed $subject): ?string
    {
        $suffix = self::ABILITY_MAP[$ability] ?? null;
        if ($suffix === null) {
            return null;
        }

        $table = self::subjectTable($subject);
        if ($table === null) {
            return null;
        }

        return "{$table}.{$suffix}";
    }

    private static function subjectTable(mixed $subject): ?string
    {
        if (is_string($subject) && class_exists($subject) && is_subclass_of($subject, Model::class)) {
            return (new $subject)->getTable();
        }

        if ($subject instanceof Model) {
            return $subject->getTable();
        }

        return null;
    }
}
