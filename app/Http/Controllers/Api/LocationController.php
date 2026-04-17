<?php
// =======================================
// اسم الملف: LocationController.php
// الوصف: آخر موقع من vehicle_tracking حسب vehicle_id
// =======================================

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\VehicleTracking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'driver_id' => ['required', 'integer', 'exists:drivers,id'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'recorded_at' => ['nullable', 'date'],
        ]);

        $row = VehicleTracking::query()->create([
            'vehicle_id' => $validated['vehicle_id'],
            'driver_id' => $validated['driver_id'],
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'recorded_at' => $validated['recorded_at'] ?? now(),
        ]);

        return response()->json([
            'id' => $row->id,
            'saved' => true,
        ]);
    }

    public function latest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            /** عند التمرير: آخر نقطة لهذه المركبة مع هذا السائق فقط (مراقبة السائق) */
            'driver_id' => ['nullable', 'integer', 'exists:drivers,id'],
        ]);

        $q = VehicleTracking::query()->where('vehicle_id', $validated['vehicle_id']);
        if (isset($validated['driver_id'])) {
            $q->where('driver_id', $validated['driver_id']);
        }

        $row = $q
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->first();

        if ($row === null) {
            $msg = isset($validated['driver_id'])
                ? 'لا يوجد موقع مسجّل لهذه المركبة مع هذا السائق في جدول التتبع بعد. تأكد أن تطبيق الإرسال يستخدم نفس المركبة والسائق.'
                : 'لا يوجد موقع مسجّل لهذه المركبة في جدول التتبع بعد.';

            return response()->json([
                'missing' => true,
                'message' => $msg,
                'latitude' => null,
                'longitude' => null,
            ]);
        }

        return response()->json([
            'missing' => false,
            'latitude' => (float) $row->latitude,
            'longitude' => (float) $row->longitude,
        ]);
    }
}
