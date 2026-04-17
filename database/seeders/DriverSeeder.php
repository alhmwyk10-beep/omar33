<?php

namespace Database\Seeders;

use App\Models\Driver;
use Illuminate\Database\Seeder;

class DriverSeeder extends Seeder
{
    /** @var list<string> */
    private const FIRST = ['محمد', 'خالد', 'عبدالله', 'فهد', 'سعد', 'فيصل', 'راشد', 'عمر', 'عبدالرحمن', 'سلطان', 'مشعل', 'نايف', 'بندر', 'طلال'];

    /** @var list<string> */
    private const MIDDLE = ['أحمد', 'سعد', 'علي', 'مساعد', 'تركي', 'ماجد', 'ناصر', 'حمد', 'عبدالعزيز'];

    /** @var list<string> */
    private const FAMILY = ['العتيبي', 'الدوسري', 'القحطاني', 'الشمري', 'الغامدي', 'الحربي', 'الزهراني', 'العنزي', 'المطيري', 'السهلي', 'الرشيدي'];

    /** @var list<string> */
    private const CITIES = ['الرياض', 'جدة', 'الدمام', 'مكة المكرمة', 'المدينة المنورة', 'الخبر', 'بريدة', 'تبوك', 'أبها', 'حائل'];

    /** @var list<string> */
    private const AREAS = ['حي النزهة', 'حي العليا', 'طريق الملك فهد', 'طريق الملك عبدالعزيز', 'المنطقة الصناعية الثانية', 'حي الفيصلية', 'حي الروضة'];

    public function run(): void
    {
        if (Driver::query()->exists()) {
            $this->command?->warn('تم تخطي DriverSeeder: جدول السائقين يحتوي بيانات بالفعل. لإعادة التعبئة افرغ الجدول أو نفّذ migrate:fresh --seed');

            return;
        }

        $count = 20;

        for ($i = 0; $i < $count; $i++) {
            Driver::create([
                'full_name' => $this->randomFullName(),
                'national_id' => $this->randomNationalId(),
                'license_number' => 'SH-'.str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
                'license_country' => 'المملكة العربية السعودية',
                'address' => self::AREAS[array_rand(self::AREAS)].'، '.self::CITIES[array_rand(self::CITIES)],
                'phone' => $this->randomSaudiMobile(),
                'license_expiry_date' => now()->addMonths(random_int(2, 24))->addDays(random_int(0, 28))->format('Y-m-d'),
                'status' => random_int(0, 4) === 0 ? 'not_available' : 'available',
            ]);
        }
    }

    private function randomFullName(): string
    {
        return self::FIRST[array_rand(self::FIRST)]
            .' '.self::MIDDLE[array_rand(self::MIDDLE)]
            .' '.self::FAMILY[array_rand(self::FAMILY)];
    }

    private function randomNationalId(): string
    {
        return '1'.str_pad((string) random_int(0, 999999999), 9, '0', STR_PAD_LEFT);
    }

    private function randomSaudiMobile(): string
    {
        return '05'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
    }
}
