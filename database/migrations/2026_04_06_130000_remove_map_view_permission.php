<?php
// =======================================
// اسم الملف: remove_map_view_permission
// الوصف: حذف صلاحية map.view وروابطها
// =======================================

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $id = DB::table('permissions')->where('name', 'map.view')->value('id');
        if ($id === null) {
            return;
        }

        DB::table('role_permissions')->where('permission_id', $id)->delete();
        DB::table('user_permissions')->where('permission_id', $id)->delete();
        DB::table('permissions')->where('id', $id)->delete();
    }

    public function down(): void
    {
        //
    }
};
