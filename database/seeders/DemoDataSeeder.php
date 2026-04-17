<?php

namespace Database\Seeders;

use App\Models\AccountingPeriod;
use App\Models\CargoType;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Setting;
use App\Models\Trip;
use App\Models\Vehicle;
use App\Models\VehicleTracking;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $faker = fake();

        DB::transaction(function () use ($faker): void {
            $this->call(DriverSeeder::class);
            $drivers = Driver::query()->orderBy('id')->get();

            $ownerId = User::query()
                ->whereHas('role', fn ($q) => $q->where('name', 'admin'))
                ->orderBy('id')
                ->value('id');

            $vehicles = collect();
            for ($i = 0; $i < 25; $i++) {
                $vehicles->push(Vehicle::create([
                    'vehicle_type' => $faker->randomElement(['شاحنة', 'قاطرة', 'فان', 'تريلا']),
                    'color' => $faker->randomElement(['أبيض', 'فضي', 'أزرق', 'رمادي']),
                    'plate_number' => strtoupper($faker->bothify('??-####')),
                    'license_expiry_date' => $faker->dateTimeBetween('+1 month', '+2 years')->format('Y-m-d'),
                    'insurance_company' => $faker->randomElement(['التعاونية', 'بوبا العربية', 'الدرع العربي', 'أليانز']),
                    'insurance_expiry_date' => $faker->dateTimeBetween('+1 month', '+2 years')->format('Y-m-d'),
                    'status' => $faker->randomElement(['available', 'on_trip', 'maintenance', 'stopped']),
                    'power' => $faker->randomElement(['300 حصان', '400 HP', '450 حصان']),
                    'axles' => $faker->randomElement([2, 3, 4, 6]),
                    'odometer' => $faker->numberBetween(10000, 900000),
                ]));
            }

            $customers = collect();
            for ($i = 0; $i < 20; $i++) {
                $customers->push(Customer::create([
                    'user_id' => $ownerId,
                    'name' => $faker->name(),
                    'phone' => $faker->phoneNumber(),
                    'address' => $faker->address(),
                    'company' => $faker->company(),
                    'balance' => $faker->randomFloat(2, -1000, 25000),
                    'status' => $faker->randomElement(['active', 'inactive']),
                    'notes' => $faker->optional()->sentence(),
                ]));
            }

            $cargoTypes = collect();
            for ($i = 0; $i < 8; $i++) {
                $cargoTypes->push(CargoType::create([
                    'user_id' => $ownerId,
                    'name' => $faker->randomElement(['Food', 'Cement', 'Steel', 'Wood', 'Machinery', 'Medical']) . ' ' . ($i + 1),
                    'description' => $faker->sentence(),
                    'default_price' => $faker->randomFloat(2, 100, 5000),
                    'notes' => $faker->optional()->sentence(),
                ]));
            }

            $currencies = Currency::query()->get();
            if ($currencies->isEmpty()) {
                $currencies = collect([
                    Currency::create(['name' => 'USD', 'symbol' => '$', 'rate' => 1]),
                    Currency::create(['name' => 'SAR', 'symbol' => 'SAR', 'rate' => 3.75]),
                ]);
            }

            $trips = collect();
            for ($i = 0; $i < 60; $i++) {
                $transport = $faker->randomFloat(2, 1200, 12000);
                $office = $faker->randomFloat(2, 50, 900);
                $road = $faker->randomFloat(2, 100, 1500);
                $border = $faker->randomFloat(2, 0, 700);
                $maintenance = $faker->randomFloat(2, 20, 900);
                $fuel = $faker->randomFloat(2, 150, 2200);
                $vehicle = $vehicles->random();

                $trip = Trip::create([
                    'user_id' => $ownerId,
                    'plate_number' => $vehicle->plate_number,
                    'vehicle_id' => $vehicle->id,
                    'driver_id' => $drivers->random()->id,
                    'start_date' => $faker->dateTimeBetween('-6 months', 'now')->format('Y-m-d'),
                    'cargo_type' => $cargoTypes->random()->name,
                    'loading_location' => $faker->city(),
                    'unloading_location' => $faker->city(),
                    'trip_price' => $transport,
                ]);

                Expense::create([
                    'user_id' => $ownerId,
                    'trip_id' => $trip->id,
                    'maintenance_id' => null,
                    'amount' => $fuel,
                    'type' => Expense::TYPE_FUEL,
                    'description' => $faker->optional(0.3)->sentence() ?? 'Fuel',
                ]);
                Expense::create([
                    'user_id' => $ownerId,
                    'trip_id' => $trip->id,
                    'maintenance_id' => null,
                    'amount' => $office + $road + $border + $maintenance,
                    'type' => Expense::TYPE_OTHER,
                    'description' => $faker->optional(0.4)->sentence() ?? 'Other trip costs',
                ]);

                $trips->push($trip);
            }

            foreach ($trips->take(40) as $trip) {
                $paid = $faker->randomFloat(2, 0, max(1, (float) $trip->trip_price));
                $remain = max(0, (float) $trip->trip_price - $paid);

                Invoice::create([
                    'user_id' => $ownerId,
                    'date' => $trip->start_date,
                    'customer_id' => $customers->random()->id,
                    'trip_id' => $trip->id,
                    'total' => $trip->trip_price,
                    'expenses' => 0,
                    'paid' => $paid,
                    'remain' => $remain,
                    'status' => $remain > 0 ? 'partial' : 'paid',
                    'currency_id' => $currencies->random()->id,
                ]);
            }

            for ($i = 0; $i < 12; $i++) {
                $from = $faker->dateTimeBetween('-8 months', '-1 month');
                $to = (clone $from)->modify('+20 days');
                $set = $trips->random(10);

                AccountingPeriod::create([
                    'user_id' => $ownerId,
                    'plate_number' => $vehicles->random()->plate_number,
                    'date_from' => $from->format('Y-m-d'),
                    'date_to' => $to->format('Y-m-d'),
                    'total_transport' => $set->sum('trip_price'),
                    'total_expenses' => 0,
                    'total_profit' => $set->sum('trip_price'),
                    'currency_id' => $currencies->random()->id,
                    'notes' => $faker->optional()->sentence(),
                ]);
            }

            for ($i = 0; $i < 20; $i++) {
                VehicleTracking::query()->create([
                    'vehicle_id' => $vehicles->random()->id,
                    'driver_id' => $drivers->random()->id,
                    'latitude' => $faker->latitude(16.0, 32.5),
                    'longitude' => $faker->longitude(34.5, 55.5),
                    'recorded_at' => $faker->dateTimeBetween('-14 days', 'now'),
                ]);
            }

            if (!Setting::query()->exists()) {
                Setting::create([
                    'company_name' => 'Cargo Transport Company',
                    'logo' => null,
                    'phone' => $faker->phoneNumber(),
                    'address' => $faker->address(),
                    'currency_id' => $currencies->first()->id,
                    'language' => 'en',
                ]);
            }
        });
    }
}
