<?php

namespace Database\Seeders;

use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\VehicleTracking;
use Illuminate\Database\Seeder;

/**
 * يملأ جدول vehicle_tracking بعينات إذا كان فارغاً ووجدت مركبات وسائقون.
 */
class VehicleTrackingSeeder extends Seeder
{
    public function run(): void
    {
        if (VehicleTracking::query()->exists()) {
            return;
        }

        $vehicles = Vehicle::query()->limit(5)->pluck('id');
        $drivers = Driver::query()->limit(5)->pluck('id');

        if ($vehicles->isEmpty() || $drivers->isEmpty()) {
            return;
        }

        $faker = fake();

        foreach (range(1, 12) as $i) {
            VehicleTracking::query()->create([
                'vehicle_id' => $vehicles->random(),
                'driver_id' => $drivers->random(),
                'latitude' => $faker->latitude(16.0, 32.5),
                'longitude' => $faker->longitude(34.5, 55.5),
                'recorded_at' => $faker->dateTimeBetween('-7 days', 'now'),
            ]);
        }
    }
}
