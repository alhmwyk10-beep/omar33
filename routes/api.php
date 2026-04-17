<?php
// =======================================
// اسم الملف: api.php
// الوصف: تعريف المسارات — api
// =======================================



use App\Http\Controllers\Api\LocationController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
| ERP API: every route below uses Sanctum + an explicit permission check.
| Add new endpoints inside this group and assign the correct slug
| (dot or underscore form, e.g. dashboard.view or dashboard_view).
*/

Route::middleware(['auth:sanctum', 'permission:dashboard.view'])->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::get('/me/effective-permissions', function (Request $request) {
        /** @var User $user */
        $user = $request->user();

        return [
            'permissions' => $user->effectivePermissionNames(),
        ];
    });
});

/*
| إرسال الموقع من تطبيق Flutter: رأس X-Location-Key = MOBILE_LOCATION_API_KEY
*/
Route::post('/location', [LocationController::class, 'store'])
    ->middleware('mobile.location');

Route::middleware(['auth:sanctum', 'admin'])->group(function () {
    Route::get('/location/latest', [LocationController::class, 'latest']);
});
