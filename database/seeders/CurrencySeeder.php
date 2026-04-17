<?php

namespace Database\Seeders;

use App\Models\Currency;
use Illuminate\Database\Seeder;

class CurrencySeeder extends Seeder
{
    public function run(): void
    {
        Currency::firstOrCreate(['name' => 'USD'], ['symbol' => '$', 'rate' => 1]);
        Currency::firstOrCreate(['name' => 'SAR'], ['symbol' => 'ر.س', 'rate' => 3.75]);
        Currency::firstOrCreate(['name' => 'AED'], ['symbol' => 'د.إ', 'rate' => 3.67]);
    }
}
