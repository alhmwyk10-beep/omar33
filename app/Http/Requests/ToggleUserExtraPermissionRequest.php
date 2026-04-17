<?php
// =======================================
// اسم الملف: ToggleUserExtraPermissionRequest.php
// الوصف: طلب تحقق من المدخلات — ToggleUserExtraPermissionRequest
// =======================================



namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ToggleUserExtraPermissionRequest extends FormRequest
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
            'permission_id' => ['required', 'integer', 'exists:permissions,id'],
            'granted' => ['required', 'boolean'],
        ];
    }
}
