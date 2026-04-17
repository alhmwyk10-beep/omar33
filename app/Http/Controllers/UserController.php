<?php
// =======================================
// اسم الملف: UserController.php
// الوصف: وحدة تحكم — UserController
// =======================================



namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AppliesTableQueries;
use App\Models\Driver;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    use AppliesTableQueries;

    /** حد رفع الصور بالكيلوبايت (Laravel يعتبر max للملفات بالـ KB). 20480 = 20 ميجابايت. */
    private const IMAGE_MAX_KILOBYTES = 20480;

    // دالة: تهيئة الوسيط أو الصلاحيات
    public function __construct()
    {
        $this->authorizeResource(User::class, 'user');
    }

    // دالة: عرض القائمة مع البحث والترتيب والصفحات
    public function index(Request $request): Response
    {
        $items = $this->paginateTable(
            User::query()->with('role:id,name,display_name'),
            $request,
            ['name', 'email'],
            ['id', 'name', 'email', 'created_at'],
            'id',
            'desc',
            15
        );

        return Inertia::render('Crud/Index', [
            'title' => __('users.title_plural'),
            'resource' => 'users',
            'columns' => [
                'profile_image',
                'name',
                'email',
                'role_display',
            ],
            'items' => $items,
            'filters' => $this->tableFilters($request, 'id', 'desc'),
            'printRouteName' => null,
            'showTrash' => false,
        ]);
    }

    // دالة: عرض تفاصيل سجل واحد
    public function show(User $user): Response
    {
        $user->load('role');

        return Inertia::render('Crud/Show', [
            'title' => __('users.title'),
            'resource' => 'users',
            'fields' => $this->showFields(),
            'item' => $user,
        ]);
    }

    // دالة: عرض نموذج الإنشاء
    public function create(): Response
    {
        return Inertia::render('Crud/Create', [
            'title' => __('users.title'),
            'resource' => 'users',
            'fields' => $this->formFields(),
            'options' => $this->formOptions(),
        ]);
    }

    // دالة: التحقق من المدخلات وحفظ السجل الجديد
    public function store(Request $request)
    {
        $this->normalizeUserVehicleLinks($request);
        $validated = $request->validate($this->validationRules());

        $paths = $this->storeUploadedImages($request);
        $role = Role::query()->find($validated['role_id']);
        $driverId = $role?->name === 'driver' ? ($validated['driver_id'] ?? null) : null;

        User::create([
            'role_id' => $validated['role_id'],
            'driver_id' => $driverId,
            'vehicle_id' => $validated['vehicle_id'] ?? null,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'profile_image' => $paths['profile_image'] ?? null,
            'id_image' => $paths['id_image'] ?? null,
            'license_image' => $paths['license_image'] ?? null,
        ]);

        return redirect()->route('users.index');
    }

    // دالة: عرض نموذج التعديل
    public function edit(User $user): Response
    {
        return Inertia::render('Crud/Edit', [
            'title' => __('users.title'),
            'resource' => 'users',
            'fields' => $this->formFields(),
            'item' => $user,
            'options' => $this->formOptions(),
        ]);
    }

    // دالة: التحقق من المدخلات وتحديث السجل
    public function update(Request $request, User $user)
    {
        $this->normalizeUserVehicleLinks($request);
        $validated = $request->validate($this->validationRules($user->id));

        $paths = $this->storeUploadedImages($request, $user);
        $role = Role::query()->find($validated['role_id']);
        $driverId = $role?->name === 'driver' ? ($validated['driver_id'] ?? null) : null;

        $data = [
            'role_id' => $validated['role_id'],
            'driver_id' => $driverId,
            'vehicle_id' => $validated['vehicle_id'] ?? null,
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($validated['password']);
        }

        foreach (['profile_image', 'id_image', 'license_image'] as $key) {
            if (array_key_exists($key, $paths)) {
                $data[$key] = $paths[$key];
            }
        }

        $user->update($data);

        return redirect()->route('users.index');
    }

    // دالة: حذف السجل
    public function destroy(User $user)
    {
        $this->deleteStoredImages($user);
        $user->delete();

        return redirect()->route('users.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function validationRules(?int $userId = null): array
    {
        $emailRule = [
            'required',
            'string',
            'lowercase',
            'email',
            'max:255',
            Rule::unique('users', 'email')->ignore($userId),
        ];

        $passwordCreate = ['required', 'string', 'min:8', 'confirmed'];
        $passwordUpdate = ['nullable', 'string', 'min:8', 'confirmed'];

        return [
            'role_id' => [
                'required',
                'integer',
                Rule::exists('roles', 'id')->whereIn('name', Role::SYSTEM_ROLE_NAMES),
            ],
            'driver_id' => [
                'nullable',
                'integer',
                'exists:drivers,id',
                Rule::requiredIf(function () {
                    $roleId = (int) request()->input('role_id', 0);

                    return $roleId > 0 && Role::query()->whereKey($roleId)->value('name') === 'driver';
                }),
            ],
            'vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
            'name' => ['required', 'string', 'max:255'],
            'email' => $emailRule,
            'password' => $userId === null ? $passwordCreate : $passwordUpdate,
            'profile_image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,gif,webp,bmp', 'max:'.self::IMAGE_MAX_KILOBYTES],
            'id_image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,gif,webp,bmp', 'max:'.self::IMAGE_MAX_KILOBYTES],
            'license_image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,gif,webp,bmp', 'max:'.self::IMAGE_MAX_KILOBYTES],
        ];
    }

    /**
     * @return list<array{key: string, label: string, type: string}>
     */
    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        $roles = Role::query()
            ->whereIn('name', Role::SYSTEM_ROLE_NAMES)
            ->get(['id', 'name', 'display_name']);

        $order = array_flip(Role::SYSTEM_ROLE_NAMES);
        $sorted = $roles->sortBy(fn (Role $r) => $order[$r->name] ?? 99)->values();

        return [
            'role_id' => $sorted->map(fn (Role $r) => [
                'value' => (string) $r->id,
                'label' => $r->display_name,
                'name' => $r->name,
            ])->all(),
            'driver_id' => Driver::query()
                ->orderBy('full_name')
                ->get(['id', 'full_name'])
                ->map(fn (Driver $d) => [
                    'value' => (string) $d->id,
                    'label' => $d->full_name,
                ])->values()->all(),
            'vehicle_id' => Vehicle::query()
                ->orderBy('plate_number')
                ->get(['id', 'plate_number', 'vehicle_type'])
                ->map(fn (Vehicle $v) => [
                    'value' => (string) $v->id,
                    'label' => $v->plate_number.' — '.$v->vehicle_type,
                ])->values()->all(),
        ];
    }

    // دالة: تنفيذ formFields
    private function formFields(): array
    {
        return [
            ['key' => 'name', 'label' => __('users.fields.name'), 'type' => 'text'],
            ['key' => 'email', 'label' => __('users.fields.email'), 'type' => 'email'],
            ['key' => 'password', 'label' => __('users.fields.password'), 'type' => 'password'],
            ['key' => 'password_confirmation', 'label' => __('users.fields.password_confirmation'), 'type' => 'password'],
            ['key' => 'role_id', 'label' => __('users.fields.role'), 'type' => 'select'],
            [
                'key' => 'driver_id',
                'label' => __('users.fields.linked_driver'),
                'type' => 'select',
                'showWhen' => ['roleName' => 'driver'],
            ],
            ['key' => 'vehicle_id', 'label' => __('users.fields.linked_vehicle'), 'type' => 'select'],
            ['key' => 'profile_image', 'label' => __('users.fields.profile_image'), 'type' => 'file'],
            ['key' => 'id_image', 'label' => __('users.fields.id_image'), 'type' => 'file'],
            ['key' => 'license_image', 'label' => __('users.fields.license_image'), 'type' => 'file'],
        ];
    }

    /**
     * @return list<array{key: string, label: string, type: string}>
     */
    private function showFields(): array
    {
        return [
            ['key' => 'id', 'label' => __('users.fields.id'), 'type' => 'text'],
            ['key' => 'name', 'label' => __('users.fields.name'), 'type' => 'text'],
            ['key' => 'email', 'label' => __('users.fields.email'), 'type' => 'text'],
            ['key' => 'email_verified_at', 'label' => __('users.fields.email_verified_at'), 'type' => 'datetime'],
            ['key' => 'role_display', 'label' => __('users.fields.role'), 'type' => 'text'],
            ['key' => 'profile_image_url', 'label' => __('users.fields.profile_image'), 'type' => 'image'],
            ['key' => 'id_image_url', 'label' => __('users.fields.id_image'), 'type' => 'image'],
            ['key' => 'license_image_url', 'label' => __('users.fields.license_image'), 'type' => 'image'],
            ['key' => 'profile_image', 'label' => __('users.fields.profile_image_path'), 'type' => 'text'],
            ['key' => 'id_image', 'label' => __('users.fields.id_image_path'), 'type' => 'text'],
            ['key' => 'license_image', 'label' => __('users.fields.license_image_path'), 'type' => 'text'],
            ['key' => 'created_at', 'label' => __('users.fields.created_at'), 'type' => 'datetime'],
            ['key' => 'updated_at', 'label' => __('users.fields.updated_at'), 'type' => 'datetime'],
        ];
    }

    /**
     * @return array<string, string|null>
     */
    private function storeUploadedImages(Request $request, ?User $existing = null): array
    {
        $out = [];
        foreach (['profile_image', 'id_image', 'license_image'] as $key) {
            if (! $request->hasFile($key)) {
                continue;
            }
            if ($existing && $existing->{$key}) {
                Storage::disk('public')->delete($existing->{$key});
            }
            $out[$key] = $request->file($key)->store('users', 'public');
        }

        return $out;
    }

    // دالة: تنفيذ deleteStoredImages
    private function deleteStoredImages(User $user): void
    {
        foreach (['profile_image', 'id_image', 'license_image'] as $key) {
            if ($user->{$key}) {
                Storage::disk('public')->delete($user->{$key});
            }
        }
    }

    // دالة: تنفيذ normalizeUserVehicleLinks
    private function normalizeUserVehicleLinks(Request $request): void
    {
        foreach (['driver_id', 'vehicle_id'] as $key) {
            $v = $request->input($key);
            if ($v === '' || $v === null) {
                $request->merge([$key => null]);

                continue;
            }
            $request->merge([$key => (int) $v]);
        }
    }
}
