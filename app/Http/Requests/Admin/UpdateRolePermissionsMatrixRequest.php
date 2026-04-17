<?php
// =======================================
// اسم الملف: UpdateRolePermissionsMatrixRequest.php
// الوصف: طلب تحقق من المدخلات — UpdateRolePermissionsMatrixRequest
// =======================================



namespace App\Http\Requests\Admin;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateRolePermissionsMatrixRequest extends FormRequest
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
            'matrix' => ['required', 'array'],
            'matrix.*' => ['array'],
            'matrix.*.*' => ['integer', 'exists:permissions,id'],
        ];
    }

    // دالة: تنفيذ withValidator
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $matrix = $this->input('matrix', []);
            $validRoleIds = Role::query()->pluck('id')->map(fn ($id) => (string) $id)->all();

            foreach (array_keys($matrix) as $roleId) {
                if (! in_array((string) $roleId, $validRoleIds, true)) {
                    $validator->errors()->add('matrix', __('admin.invalid_role_in_matrix'));
                }
            }
        });
    }
}
