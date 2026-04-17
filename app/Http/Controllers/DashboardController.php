<?php
// =======================================
// اسم الملف: DashboardController.php
// الوصف: وحدة تحكم — DashboardController
// =======================================



namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\Trip;
use App\Models\Vehicle;
use App\Models\VehicleTracking;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    // دالة: تنفيذ الإجراء لمسار واحد
    public function __invoke(): Response
    {
        $expenseTotal = (float) Expense::query()->sum('amount');

        /** على مستوى الجذر حتى تصل دائماً إلى Vue دون ضياع داخل كائن latest */
        $vehicleTrackingRows = VehicleTracking::query()
            ->with([
                'vehicle:id,plate_number',
                'driver:id,full_name',
            ])
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->take(12)
            ->get()
            ->map(static function (VehicleTracking $row) {
                return [
                    'id' => $row->id,
                    'plate_number' => $row->vehicle?->plate_number,
                    'driver_name' => $row->driver?->full_name,
                    'latitude' => $row->latitude !== null ? (float) $row->latitude : null,
                    'longitude' => $row->longitude !== null ? (float) $row->longitude : null,
                    'recorded_at' => $row->recorded_at?->format('Y-m-d H:i'),
                ];
            })
            ->values()
            ->all();

        return Inertia::render('Dashboard', [
            'stats' => [
                'trips' => Trip::count(),
                'revenue' => (float) Trip::sum('trip_price'),
                'expenses' => $expenseTotal,
                'vehicles' => Vehicle::count(),
                'tracking_total' => VehicleTracking::query()->count(),
                'tracking_rows' => $vehicleTrackingRows,
            ],
            /** نسخة على مستوى الصفحة لضمان وصول الصفوف إلى Vue */
            'tracking_table_rows' => $vehicleTrackingRows,
            'latest' => [
                'vehicles' => Vehicle::query()->latest()->take(8)->get(['id', 'plate_number', 'vehicle_type', 'color', 'status']),
                'drivers' => Driver::query()->latest()->take(8)->get(['id', 'full_name', 'phone']),
                'customers' => Customer::query()->latest()->take(8)->get(['id', 'name', 'company', 'balance']),
                'trips' => Trip::query()
                    ->latest('start_date')
                    ->take(8)
                    ->get(['id', 'cargo_type', 'start_date', 'trip_price', 'loading_location', 'unloading_location']),
            ],
        ]);
    }
}
