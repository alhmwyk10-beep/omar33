<?php
// =======================================
// اسم الملف: AccountingPeriod.php
// الوصف: نموذج Eloquent — AccountingPeriod
// =======================================



namespace App\Models;

use App\Contracts\OwnedByUser;
use App\Models\Concerns\ScopedByCreator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccountingPeriod extends Model implements OwnedByUser
{
    use ScopedByCreator;
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $guarded = ['id'];
}
