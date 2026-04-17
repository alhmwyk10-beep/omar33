<?php

namespace App\Models;

use App\Contracts\OwnedByUser;
use App\Models\Concerns\ScopedByCreator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model implements OwnedByUser
{
    use ScopedByCreator;
    use SoftDeletes;

    public const TYPE_MAINTENANCE = 'maintenance';

    public const TYPE_FUEL = 'fuel';

    public const TYPE_OTHER = 'other';

    /** @var list<string> */
    public const TYPES = [
        self::TYPE_MAINTENANCE,
        self::TYPE_FUEL,
        self::TYPE_OTHER,
    ];

    protected $fillable = [
        'user_id',
        'trip_id',
        'maintenance_id',
        'amount',
        'type',
        'description',
        'notes',
        'office_rent_amount',
        'office_rent_receipt',
        'scale_rent_amount',
        'scale_rent_receipt',
        'fuel_invoice',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function maintenance(): BelongsTo
    {
        return $this->belongsTo(Maintenance::class);
    }
}
