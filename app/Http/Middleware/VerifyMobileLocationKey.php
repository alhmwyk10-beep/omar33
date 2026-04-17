<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * يقبل طلبات POST /api/location من تطبيق Flutter عبر رأس X-Location-Key
 * يجب ضبط MOBILE_LOCATION_API_KEY في .env
 */
class VerifyMobileLocationKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = config('location.mobile_api_key');
        if (! is_string($expected) || $expected === '') {
            return response()->json(['message' => 'Mobile location API غير مُهيأ.'], 503);
        }

        $given = $request->header('X-Location-Key');
        if (! is_string($given) || ! hash_equals($expected, $given)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        return $next($request);
    }
}
