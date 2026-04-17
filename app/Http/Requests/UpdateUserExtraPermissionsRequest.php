<?php
// =======================================
// اسم الملف: UpdateUserExtraPermissionsRequest.php
// الوصف: طلب تحقق من المدخلات — UpdateUserExtraPermissionsRequest
// =======================================



namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserExtraPermissionsRequest extends FormRequest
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
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ];
    }
}
