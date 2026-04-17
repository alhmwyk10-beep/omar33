<?php
// =======================================
// اسم الملف: Vehicle.php
// الوصف: نموذج Eloquent — Vehicle
// =======================================



namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'vehicle_type',
        'color',
        'plate_number',
        'license_expiry_date',
        'insurance_company',
        'insurance_expiry_date',
        'status',
        'power',
        'axles',
        'odometer',
    ];

    // دالة: تحويل أنواع الحقول تلقائياً
    protected function casts(): array
    {
        return [
            'license_expiry_date' => 'date',
            'insurance_expiry_date' => 'date',
            'axles' => 'integer',
            'odometer' => 'integer',
        ];
    }

    /**
     * @return HasMany<Trip, $this>
     */
    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }

    /**
     * @return HasMany<Maintenance, $this>
     */
    public function maintenances(): HasMany
    {
        return $this->hasMany(Maintenance::class);
    }
}
