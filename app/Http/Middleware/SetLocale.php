<?php
// =======================================
// اسم الملف: SetLocale.php
// الوصف: وسيط HTTP — SetLocale
// =======================================



namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    // دالة: معالجة الطلب كوسيط
    public function handle(Request $request, Closure $next): Response
    {
        $locale = config('app.locale', 'ar');

        if ($request->hasSession()) {
            $locale = $request->session()->get('locale', $locale);
        }

        if (! in_array($locale, ['en', 'ar'], true)) {
            $locale = 'ar';
        }

        App::setLocale($locale);

        return $next($request);
    }
}
