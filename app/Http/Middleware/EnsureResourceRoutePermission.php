<?php
// =======================================
// اسم الملف: EnsureResourceRoutePermission.php
// الوصف: وسيط HTTP — EnsureResourceRoutePermission
// =======================================



namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Maps named resource routes to RBAC slugs ({table}.{action}) and enforces them
 * before the controller runs (role permissions ∪ user_permissions; admin bypass).
 */
class EnsureResourceRoutePermission
{
    /** @var array<string, string> route URL segment prefix → permission table prefix */
    private const ROUTE_PREFIX_TO_TABLE = [
        'vehicles' => 'vehicles',
        'drivers' => 'drivers',
        'customers' => 'customers',
        'cargo-types' => 'cargo_types',
        'trips' => 'trips',
        'expenses' => 'expenses',
        'maintenances' => 'maintenances',
        'invoices' => 'invoices',
        'users' => 'users',
        'roles' => 'roles',
    ];

    /** @var array<string, string> route action segment → permission suffix */
    private const ACTION_TO_SUFFIX = [
        'index' => 'view_any',
        'show' => 'view',
        'create' => 'create',
        'store' => 'create',
        'edit' => 'update',
        'update' => 'update',
        'destroy' => 'delete',
        'trash' => 'view_any',
        'restore' => 'restore',
        'force-delete' => 'force_delete',
    ];

    /** @var array<string, string> full route name → explicit permission slug */
    private const ROUTE_OVERRIDES = [
        'invoices.preview' => 'invoices.view',
        'invoice.preview' => 'invoices.view',
        'invoices.print' => 'invoices.view',
        'invoice.print' => 'invoices.view',
    ];

    // دالة: معالجة الطلب كوسيط
    public function handle(Request $request, Closure $next): Response
    {
        $name = $request->route()?->getName();
        if ($name === null) {
            return $next($request);
        }

        $slug = self::ROUTE_OVERRIDES[$name] ?? $this->slugFromResourceRouteName($name);
        if ($slug === null) {
            return $next($request);
        }

        $user = $request->user();
        if (! $user instanceof User) {
            return $this->deny($request);
        }

        if ($user->isAdmin() || $user->hasPermission($slug)) {
            return $next($request);
        }

        return $this->deny($request);
    }

    // دالة: تنفيذ slugFromResourceRouteName
    private function slugFromResourceRouteName(string $name): ?string
    {
        $dot = strrpos($name, '.');
        if ($dot === false) {
            return null;
        }

        $prefix = substr($name, 0, $dot);
        $action = substr($name, $dot + 1);

        $table = self::ROUTE_PREFIX_TO_TABLE[$prefix] ?? null;
        if ($table === null) {
            return null;
        }

        $suffix = self::ACTION_TO_SUFFIX[$action] ?? null;
        if ($suffix === null) {
            return null;
        }

        return "{$table}.{$suffix}";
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
