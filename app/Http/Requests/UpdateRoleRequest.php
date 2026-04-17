<?php
// =======================================
// اسم الملف: UpdateRoleRequest.php
// الوصف: طلب تحقق من المدخلات — UpdateRoleRequest
// =======================================



namespace App\Http\Requests;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoleRequest extends FormRequest
{
    // دالة: التحقق من صلاحية التنفيذ
    public function authorize(): bool
    {
        $role = $this->route('role');

        return $role instanceof Role && ($this->user()?->can('update', $role) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Role $role */
        $role = $this->route('role');

        $nameRules = [
            'required',
            'string',
            'max:255',
            'regex:/^[a-z0-9_]+$/',
            Rule::unique('roles', 'name')->ignore($role->id),
        ];

        if ($role->isSystemRole()) {
            $nameRules[] = Rule::in([$role->name]);
        }

        return [
            'name' => $nameRules,
            'display_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.regex' => __('roles.validation_name_format'),
        ];
    }
}
