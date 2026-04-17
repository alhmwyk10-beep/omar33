<?php
// =======================================
// اسم الملف: Customer.php
// الوصف: نموذج Eloquent — Customer
// =======================================



namespace App\Models;

use App\Contracts\OwnedByUser;
use App\Models\Concerns\ScopedByCreator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model implements OwnedByUser
{
    use ScopedByCreator;
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $guarded = ['id'];
}
