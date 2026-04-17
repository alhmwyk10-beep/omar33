<?php
// =======================================
// اسم الملف: EnsureAdmin.php
// الوصف: وسيط HTTP — EnsureAdmin
// =======================================



namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    // دالة: معالجة الطلب كوسيط
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->isAdmin()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => __('messages.forbidden'),
                ], 403);
            }

            abort(403);
        }

        return $next($request);
    }
}
