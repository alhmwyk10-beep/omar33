<?php

namespace App\Models;

use App\Contracts\OwnedByUser;
use App\Models\Concerns\ScopedByCreator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Maintenance extends Model implements OwnedByUser
{
    use ScopedByCreator;
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'driver_id',
        'vehicle_id',
        'oil_cost',
        'oil_invoice',
        'trailer_repair_type',
        'trailer_repair_cost',
        'trailer_invoice',
        'general_repair_type',
        'general_repair_cost',
        'general_invoice',
        'notes',
        'total_cost',
        'date',
    ];

    protected function casts(): array
    {
        return [
            'oil_cost' => 'decimal:2',
            'trailer_repair_cost' => 'decimal:2',
            'general_repair_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(function (Maintenance $m): void {
            if ($m->isForceDeleting()) {
                Expense::withTrashed()
                    ->where('maintenance_id', $m->getKey())
                    ->get()
                    ->each->forceDelete();

                return;
            }

            Expense::query()
                ->where('maintenance_id', $m->getKey())
                ->get()
                ->each->delete();
        });

        static::restored(function (Maintenance $m): void {
            Expense::onlyTrashed()
                ->where('maintenance_id', $m->getKey())
                ->get()
                ->each->restore();
        });
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * @return HasMany<Expense, $this>
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function maintenanceExpense(): ?Expense
    {
        return $this->expenses()
            ->where('type', Expense::TYPE_MAINTENANCE)
            ->orderByDesc('id')
            ->first();
    }

    public static function invoiceDisk(): string
    {
        return 'public';
    }

    public static function storeInvoiceFile(?\Illuminate\Http\UploadedFile $file, string $folder): ?string
    {
        if ($file === null) {
            return null;
        }

        return $file->store('maintenances/'.$folder, self::invoiceDisk());
    }

    public function deleteStoredInvoice(?string $path): void
    {
        if ($path !== null && $path !== '') {
            Storage::disk(self::invoiceDisk())->delete($path);
        }
    }
}
