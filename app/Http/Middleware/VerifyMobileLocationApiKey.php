<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Allows POST /api/location from mobile apps using X-Location-Key header.
 */
class VerifyMobileLocationApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('location.mobile_api_key', '');
        if ($expected === '') {
            return response()->json([
                'message' => 'MOBILE_LOCATION_API_KEY is not configured on the server.',
            ], 503);
        }

        $provided = (string) $request->header('X-Location-Key', '');
        if (! hash_equals($expected, $provided)) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 401);
        }

        return $next($request);
    }
}
