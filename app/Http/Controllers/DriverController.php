<?php
// =======================================
// اسم الملف: DriverController.php
// الوصف: وحدة تحكم — DriverController
// =======================================



namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AppliesTableQueries;
use App\Models\Driver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class DriverController extends Controller
{
    use AppliesTableQueries;

    /** حجم الصور بالكيلوبايت (Laravel يعتبر max للملفات بالـ KB). */
    private const DRIVER_IMAGE_MAX_KB = 20480;

    // دالة: تهيئة الوسيط أو الصلاحيات
    public function __construct()
    {
        $this->authorizeResource(Driver::class, 'driver');
    }

    // دالة: عرض القائمة مع البحث والترتيب والصفحات
    public function index(Request $request): Response
    {
        $items = $this->paginateTable(
            Driver::query(),
            $request,
            ['full_name', 'national_id', 'license_number', 'license_country', 'address', 'phone', 'status'],
            ['id', 'full_name', 'national_id', 'license_number', 'phone', 'license_expiry_date', 'status', 'created_at'],
            'id',
            'desc',
            15
        );

        return Inertia::render('Crud/Index', [
            'title' => __('drivers.title_plural'),
            'resource' => 'drivers',
            'columns' => [
                'full_name',
                'national_id',
                'license_number',
                'phone',
                'status',
                'id_card_image',
                'license_image',
                'passport_image',
            ],
            'items' => $items,
            'filters' => $this->tableFilters($request, 'id', 'desc'),
            'printRouteName' => null,
        ]);
    }

    // دالة: عرض تفاصيل سجل واحد
    public function show(Driver $driver): Response
    {
        return Inertia::render('Crud/Show', [
            'title' => __('drivers.title'),
            'resource' => 'drivers',
            'fields' => $this->showFields(),
            'item' => $driver,
        ]);
    }

    // دالة: عرض نموذج الإنشاء
    public function create(): Response
    {
        return Inertia::render('Crud/Create', [
            'title' => __('drivers.title'),
            'resource' => 'drivers',
            'fields' => $this->formFields(),
            'options' => $this->formOptions(),
        ]);
    }

    // دالة: التحقق من المدخلات وحفظ السجل الجديد
    public function store(Request $request)
    {
        $validated = $request->validate($this->validationRules());
        $data = collect($validated)
            ->except(['id_card_image', 'license_image', 'passport_image'])
            ->all();
        $paths = $this->storeDriverImages($request);
        Driver::create(array_merge($data, $paths));

        return redirect()->route('drivers.index');
    }

    // دالة: عرض نموذج التعديل
    public function edit(Driver $driver): Response
    {
        return Inertia::render('Crud/Edit', [
            'title' => __('drivers.title'),
            'resource' => 'drivers',
            'fields' => $this->formFields(),
            'item' => $driver,
            'options' => $this->formOptions(),
        ]);
    }

    // دالة: التحقق من المدخلات وتحديث السجل
    public function update(Request $request, Driver $driver)
    {
        $validated = $request->validate($this->validationRules());
        $data = collect($validated)
            ->except(['id_card_image', 'license_image', 'passport_image'])
            ->all();
        $data = array_merge($data, $this->storeDriverImages($request, $driver));
        $driver->update($data);

        return redirect()->route('drivers.index');
    }

    // دالة: حذف السجل
    public function destroy(Driver $driver)
    {
        $driver->delete();

        return redirect()->route('drivers.index');
    }

    // دالة: عرض السجلات المحذوفة مؤقتاً
    public function trash(Request $request): Response
    {
        $this->authorize('viewAny', Driver::class);

        $items = $this->paginateTable(
            Driver::onlyTrashed(),
            $request,
            ['full_name', 'national_id', 'license_number', 'license_country', 'address', 'phone', 'status'],
            ['id', 'full_name', 'national_id', 'license_number', 'phone', 'license_expiry_date', 'status', 'deleted_at'],
            'id',
            'desc',
            15
        );

        return Inertia::render('Crud/Trash', [
            'title' => __('drivers.title_plural'),
            'resource' => 'drivers',
            'columns' => [
                'full_name',
                'national_id',
                'license_number',
                'phone',
                'status',
                'id_card_image',
                'license_image',
                'passport_image',
            ],
            'items' => $items,
            'filters' => $this->tableFilters($request, 'id', 'desc'),
        ]);
    }

    // دالة: استعادة سجل من سلة المحذوفات
    public function restore(int $id)
    {
        $driver = Driver::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $driver);
        $driver->restore();

        return redirect()->route('drivers.trash');
    }

    // دالة: حذف نهائي من قاعدة البيانات
    public function forceDelete(int $id)
    {
        $driver = Driver::onlyTrashed()->findOrFail($id);
        $this->authorize('forceDelete', $driver);
        $this->deleteStoredDriverImages($driver);
        $driver->forceDelete();

        return redirect()->route('drivers.trash');
    }

    /**
     * @return array<string, mixed>
     */
    private function validationRules(): array
    {
        $image = ['nullable', 'image', 'mimes:jpeg,jpg,png,gif,webp,bmp', 'max:'.self::DRIVER_IMAGE_MAX_KB];

        return [
            'full_name' => 'required|string|max:255',
            'national_id' => 'nullable|string|max:50',
            'license_number' => 'nullable|string|max:100',
            'license_country' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:30',
            'license_expiry_date' => 'nullable|date',
            'status' => 'required|in:available,not_available',
            'id_card_image' => $image,
            'license_image' => $image,
            'passport_image' => $image,
        ];
    }

    // دالة: تنفيذ formOptions
    private function formOptions(): array
    {
        return [
            'status' => [
                ['value' => 'available', 'label' => __('drivers.status.available')],
                ['value' => 'not_available', 'label' => __('drivers.status.not_available')],
            ],
        ];
    }

    /**
     * حقول النماذج (إنشاء / تعديل).
     *
     * @return list<array{key: string, label: string, type: string}>
     */
    private function formFields(): array
    {
        return [
            ['key' => 'full_name', 'label' => __('drivers.fields.full_name'), 'type' => 'text'],
            ['key' => 'national_id', 'label' => __('drivers.fields.national_id'), 'type' => 'text'],
            ['key' => 'license_number', 'label' => __('drivers.fields.license_number'), 'type' => 'text'],
            ['key' => 'license_country', 'label' => __('drivers.fields.license_country'), 'type' => 'text'],
            ['key' => 'address', 'label' => __('drivers.fields.address'), 'type' => 'text'],
            ['key' => 'phone', 'label' => __('drivers.fields.phone'), 'type' => 'text'],
            ['key' => 'license_expiry_date', 'label' => __('drivers.fields.license_expiry_date'), 'type' => 'date'],
            ['key' => 'status', 'label' => __('drivers.fields.status'), 'type' => 'select'],
            ['key' => 'id_card_image', 'label' => __('drivers.fields.id_card_image'), 'type' => 'file'],
            ['key' => 'license_image', 'label' => __('drivers.fields.license_image'), 'type' => 'file'],
            ['key' => 'passport_image', 'label' => __('drivers.fields.passport_image'), 'type' => 'file'],
        ];
    }

    /**
     * @return list<array{key: string, label: string, type: string}>
     */
    private function showFields(): array
    {
        return [
            ['key' => 'full_name', 'label' => __('drivers.fields.full_name'), 'type' => 'text'],
            ['key' => 'national_id', 'label' => __('drivers.fields.national_id'), 'type' => 'text'],
            ['key' => 'license_number', 'label' => __('drivers.fields.license_number'), 'type' => 'text'],
            ['key' => 'license_country', 'label' => __('drivers.fields.license_country'), 'type' => 'text'],
            ['key' => 'address', 'label' => __('drivers.fields.address'), 'type' => 'text'],
            ['key' => 'phone', 'label' => __('drivers.fields.phone'), 'type' => 'text'],
            ['key' => 'license_expiry_date', 'label' => __('drivers.fields.license_expiry_date'), 'type' => 'date'],
            ['key' => 'status', 'label' => __('drivers.fields.status'), 'type' => 'text'],
            ['key' => 'id_card_image_url', 'label' => __('drivers.fields.id_card_image'), 'type' => 'image'],
            ['key' => 'license_image_url', 'label' => __('drivers.fields.license_image'), 'type' => 'image'],
            ['key' => 'passport_image_url', 'label' => __('drivers.fields.passport_image'), 'type' => 'image'],
            ['key' => 'id_card_image', 'label' => __('drivers.fields.id_card_image_path'), 'type' => 'text'],
            ['key' => 'license_image', 'label' => __('drivers.fields.license_image_path'), 'type' => 'text'],
            ['key' => 'passport_image', 'label' => __('drivers.fields.passport_image_path'), 'type' => 'text'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function storeDriverImages(Request $request, ?Driver $existing = null): array
    {
        $out = [];
        foreach (['id_card_image', 'license_image', 'passport_image'] as $key) {
            if (! $request->hasFile($key)) {
                continue;
            }
            if ($existing && $existing->{$key}) {
                Storage::disk('public')->delete($existing->{$key});
            }
            $out[$key] = $request->file($key)->store('drivers', 'public');
        }

        return $out;
    }

    // دالة: تنفيذ deleteStoredDriverImages
    private function deleteStoredDriverImages(Driver $driver): void
    {
        foreach (['id_card_image', 'license_image', 'passport_image'] as $key) {
            if ($driver->{$key}) {
                Storage::disk('public')->delete($driver->{$key});
            }
        }
    }
}
