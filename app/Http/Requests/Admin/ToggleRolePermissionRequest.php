<?php
// =======================================
// اسم الملف: ToggleRolePermissionRequest.php
// الوصف: طلب تحقق من المدخلات — ToggleRolePermissionRequest
// =======================================



namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ToggleRolePermissionRequest extends FormRequest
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
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'permission_id' => ['required', 'integer', 'exists:permissions,id'],
            'granted' => ['required', 'boolean'],
        ];
    }
}
