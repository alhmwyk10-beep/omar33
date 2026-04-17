<?php
// =======================================
// اسم الملف: HandleInertiaRequests.php
// الوصف: وسيط HTTP — HandleInertiaRequests
// =======================================



namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Lang;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $locale = App::getLocale();
        $messages = [];

        foreach (['en', 'ar'] as $lang) {
            $messages[$lang] = [
                'menu' => Lang::get('menu', [], $lang),
                'buttons' => Lang::get('buttons', [], $lang),
                'tables' => Lang::get('tables', [], $lang),
                'forms' => Lang::get('forms', [], $lang),
                'validation' => Lang::get('validation', [], $lang),
                'messages' => Lang::get('messages', [], $lang),
                'drivers' => Lang::get('drivers', [], $lang),
                'vehicles' => Lang::get('vehicles', [], $lang),
                'trips' => Lang::get('trips', [], $lang),
                'users' => Lang::get('users', [], $lang),
                'roles' => Lang::get('roles', [], $lang),
                'expenses' => Lang::get('expenses', [], $lang),
                'maintenance' => Lang::get('maintenance', [], $lang),
                'accounting' => Lang::get('accounting', [], $lang),
                'admin' => Lang::get('admin', [], $lang),
            ];
        }

        $user = $request->user();
        $permissions = [];
        if ($user !== null) {
            $permissions = $user->effectivePermissionNames();
        }

        return [
            ...parent::share($request),
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
            'auth' => [
                'user' => $user,
                'permissions' => $permissions,
                'is_admin' => $user?->isAdmin() ?? false,
            ],
            'i18n' => [
                'locale' => $locale,
                'dir' => $locale === 'ar' ? 'rtl' : 'ltr',
                'messages' => $messages,
            ],
        ];
    }
}
