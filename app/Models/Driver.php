<?php
// =======================================
// اسم الملف: Driver.php
// الوصف: نموذج Eloquent — Driver
// =======================================



namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Driver extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'full_name',
        'national_id',
        'license_number',
        'license_country',
        'address',
        'phone',
        'license_expiry_date',
        'status',
        'id_card_image',
        'license_image',
        'passport_image',
    ];

    /**
     * @var array<int, string>
     */
    protected $appends = [
        'id_card_image_url',
        'license_image_url',
        'passport_image_url',
    ];

    // دالة: تحويل أنواع الحقول تلقائياً
    protected function casts(): array
    {
        return [
            'license_expiry_date' => 'date',
        ];
    }

    // دالة: تنفيذ idCardImageUrl
    protected function idCardImageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->publicUrlForPath($this->id_card_image));
    }

    // دالة: تنفيذ licenseImageUrl
    protected function licenseImageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->publicUrlForPath($this->license_image));
    }

    // دالة: تنفيذ passportImageUrl
    protected function passportImageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->publicUrlForPath($this->passport_image));
    }

    // دالة: تنفيذ publicUrlForPath
    private function publicUrlForPath(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        return Storage::disk('public')->url($path);
    }
}
