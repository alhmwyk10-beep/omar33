<?php
// =======================================
// اسم الملف: Trip.php
// الوصف: نموذج Eloquent — Trip
// =======================================



namespace App\Models;

use App\Contracts\OwnedByUser;
use App\Models\Concerns\ScopedByCreator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Trip extends Model implements OwnedByUser
{
    use ScopedByCreator;
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'plate_number',
        'driver_id',
        'vehicle_id',
        'start_date',
        'cargo_type',
        'loading_location',
        'unloading_location',
        'trip_price',
    ];

    // دالة: تحويل أنواع الحقول تلقائياً
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'trip_price' => 'decimal:2',
        ];
    }

    /**
     * Sum of all expense lines for this trip (accounting).
     */
    public function totalExpensesAmount(): float
    {
        return (float) $this->expenses()->sum('amount');
    }

    /**
     * trip_price − total expenses (does not modify stored trip_price).
     */
    public function netProfit(): float
    {
        return (float) $this->trip_price - $this->totalExpensesAmount();
    }

    // دالة: تنفيذ driver
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    // دالة: تنفيذ vehicle
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    // دالة: تنفيذ expenses
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }
}
