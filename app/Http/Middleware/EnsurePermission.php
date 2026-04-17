<?php
// =======================================
// اسم الملف: EnsurePermission.php
// الوصف: وسيط HTTP — EnsurePermission
// =======================================



namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    /**
     * Require an authenticated user with the given permission slug (role ∪ user_permissions).
     * Admins always pass.
     *
     * @param  string  $permission  e.g. accounting.view, dashboard.view
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $this->deny($request);
        }

        $permission = self::normalizePermissionSlug($permission);

        if ($user->isAdmin() || $user->hasPermission($permission)) {
            return $next($request);
        }

        return $this->deny($request);
    }

    /**
     * Accepts dot slugs (drivers.view) or underscore form (drivers_view).
     */
    public static function normalizePermissionSlug(string $slug): string
    {
        if (str_contains($slug, '.')) {
            return $slug;
        }

        return str_replace('_', '.', $slug);
    }

    // دالة: تنفيذ deny
    private function deny(Request $request): Response
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('messages.forbidden'),
            ], 403);
        }

        abort(403);
    }
}
