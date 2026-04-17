<?php
// =======================================
// اسم الملف: TrackingController.php
// الوصف: صفحة تتبع المركبات (عرض فقط — للمسؤول)
// =======================================

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\Trip;
use App\Models\Vehicle;
use Inertia\Inertia;
use Inertia\Response;

class TrackingController extends Controller
{
    public function index(): Response
    {
        $drivers = Driver::query()
            ->orderBy('full_name')
            ->get(['id', 'full_name']);

        $vehicles = Vehicle::query()
            ->orderBy('plate_number')
            ->get(['id', 'plate_number']);

        $tripDriverVehicle = Trip::query()
            ->whereNotNull('driver_id')
            ->whereNotNull('vehicle_id')
            ->select(['driver_id', 'vehicle_id'])
            ->distinct()
            ->get();

        return Inertia::render('TrackingPage', [
            'drivers' => $drivers,
            'vehicles' => $vehicles,
            'tripDriverVehicle' => $tripDriverVehicle,
            'googleMapsApiKey' => (string) config('app.google_maps_api_key', ''),
        ]);
    }
}
