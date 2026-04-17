<?php
// =======================================
// اسم الملف: Invoice.php
// الوصف: نموذج Eloquent — Invoice
// =======================================



namespace App\Models;

use App\Contracts\OwnedByUser;
use App\Models\Concerns\ScopedByCreator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model implements OwnedByUser
{
    use ScopedByCreator;
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $guarded = ['id'];

    // دالة: تنفيذ customer
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    // دالة: تنفيذ currency
    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    // دالة: تنفيذ trip
    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }
}
