<?php
// =======================================
// اسم الملف: SyncSingleRolePermissionsRequest.php
// الوصف: طلب تحقق من المدخلات — SyncSingleRolePermissionsRequest
// =======================================



namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SyncSingleRolePermissionsRequest extends FormRequest
{
    // دالة: التحقق من صلاحية التنفيذ
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'permission_ids' => ['required', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ];
    }
}
