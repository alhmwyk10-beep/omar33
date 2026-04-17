<?php
// =======================================
// اسم الملف: VehicleController.php
// الوصف: وحدة تحكم — VehicleController
// =======================================



namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AppliesTableQueries;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VehicleController extends Controller
{
    use AppliesTableQueries;

    // دالة: تهيئة الوسيط أو الصلاحيات
    public function __construct()
    {
        $this->authorizeResource(Vehicle::class, 'vehicle');
    }

    // دالة: عرض القائمة مع البحث والترتيب والصفحات
    public function index(Request $request): Response
    {
        $searchable = [
            'plate_number',
            'vehicle_type',
            'color',
            'insurance_company',
            'power',
            'status',
        ];
        $sortable = [
            'id',
            'plate_number',
            'vehicle_type',
            'color',
            'license_expiry_date',
            'insurance_expiry_date',
            'status',
            'power',
            'axles',
            'odometer',
            'created_at',
        ];

        $items = $this->paginateTable(
            Vehicle::query(),
            $request,
            $searchable,
            $sortable,
            'id',
            'desc',
            15
        );

        return Inertia::render('Crud/Index', [
            'title' => __('vehicles.title_plural'),
            'resource' => 'vehicles',
            'columns' => [
                'plate_number',
                'vehicle_type',
                'color',
                'status',
                'license_expiry_date',
                'insurance_expiry_date',
                'insurance_company',
                'power',
                'axles',
                'odometer',
            ],
            'items' => $items,
            'filters' => $this->tableFilters($request, 'id', 'desc'),
            'printRouteName' => null,
        ]);
    }

    // دالة: عرض تفاصيل سجل واحد
    public function show(Vehicle $vehicle): Response
    {
        return Inertia::render('Crud/Show', [
            'title' => __('vehicles.title'),
            'resource' => 'vehicles',
            'fields' => $this->fields(),
            'item' => $vehicle,
        ]);
    }

    // دالة: عرض نموذج الإنشاء
    public function create(): Response
    {
        return Inertia::render('Crud/Create', [
            'title' => __('vehicles.title'),
            'resource' => 'vehicles',
            'fields' => $this->fields(),
            'options' => $this->formOptions(),
        ]);
    }

    // دالة: التحقق من المدخلات وحفظ السجل الجديد
    public function store(Request $request)
    {
        Vehicle::create($request->validate($this->validationRules()));

        return redirect()->route('vehicles.index');
    }

    // دالة: عرض نموذج التعديل
    public function edit(Vehicle $vehicle): Response
    {
        return Inertia::render('Crud/Edit', [
            'title' => __('vehicles.title'),
            'resource' => 'vehicles',
            'fields' => $this->fields(),
            'item' => $vehicle,
            'options' => $this->formOptions(),
        ]);
    }

    // دالة: التحقق من المدخلات وتحديث السجل
    public function update(Request $request, Vehicle $vehicle)
    {
        $vehicle->update($request->validate($this->validationRules($vehicle->id)));

        return redirect()->route('vehicles.index');
    }

    // دالة: حذف السجل
    public function destroy(Vehicle $vehicle)
    {
        $vehicle->delete();

        return redirect()->route('vehicles.index');
    }

    // دالة: عرض السجلات المحذوفة مؤقتاً
    public function trash(Request $request): Response
    {
        $this->authorize('viewAny', Vehicle::class);

        $searchable = [
            'plate_number',
            'vehicle_type',
            'color',
            'insurance_company',
            'power',
            'status',
        ];
        $sortable = [
            'id',
            'plate_number',
            'vehicle_type',
            'color',
            'license_expiry_date',
            'insurance_expiry_date',
            'status',
            'odometer',
            'deleted_at',
        ];

        $items = $this->paginateTable(
            Vehicle::onlyTrashed(),
            $request,
            $searchable,
            $sortable,
            'id',
            'desc',
            15
        );

        return Inertia::render('Crud/Trash', [
            'title' => __('vehicles.title_plural'),
            'resource' => 'vehicles',
            'columns' => [
                'plate_number',
                'vehicle_type',
                'color',
                'status',
                'license_expiry_date',
                'insurance_expiry_date',
                'odometer',
            ],
            'items' => $items,
            'filters' => $this->tableFilters($request, 'id', 'desc'),
        ]);
    }

    // دالة: استعادة سجل من سلة المحذوفات
    public function restore(int $id)
    {
        $vehicle = Vehicle::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $vehicle);
        $vehicle->restore();

        return redirect()->route('vehicles.trash');
    }

    // دالة: حذف نهائي من قاعدة البيانات
    public function forceDelete(int $id)
    {
        $vehicle = Vehicle::onlyTrashed()->findOrFail($id);
        $this->authorize('forceDelete', $vehicle);
        $vehicle->forceDelete();

        return redirect()->route('vehicles.trash');
    }

    /**
     * @return array<string, string>
     */
    private function validationRules(?int $vehicleId = null): array
    {
        $uniquePlate = 'required|string|max:255|unique:vehicles,plate_number';
        if ($vehicleId !== null) {
            $uniquePlate .= ','.$vehicleId;
        }

        return [
            'vehicle_type' => 'required|string|max:255',
            'color' => 'nullable|string|max:50',
            'plate_number' => $uniquePlate,
            'license_expiry_date' => 'nullable|date',
            'insurance_company' => 'nullable|string|max:255',
            'insurance_expiry_date' => 'nullable|date',
            'status' => 'required|in:available,on_trip,maintenance,stopped',
            'power' => 'nullable|string|max:50',
            'axles' => 'nullable|integer|min:0|max:255',
            'odometer' => 'nullable|integer|min:0',
        ];
    }

    // دالة: تنفيذ formOptions
    private function formOptions(): array
    {
        return [
            'status' => [
                ['value' => 'available', 'label' => __('vehicles.status.available')],
                ['value' => 'on_trip', 'label' => __('vehicles.status.on_trip')],
                ['value' => 'maintenance', 'label' => __('vehicles.status.maintenance')],
                ['value' => 'stopped', 'label' => __('vehicles.status.stopped')],
            ],
        ];
    }

    // دالة: تنفيذ fields
    private function fields(): array
    {
        return [
            ['key' => 'vehicle_type', 'label' => __('vehicles.fields.vehicle_type'), 'type' => 'text'],
            ['key' => 'color', 'label' => __('vehicles.fields.color'), 'type' => 'text'],
            ['key' => 'plate_number', 'label' => __('vehicles.fields.plate_number'), 'type' => 'text'],
            ['key' => 'license_expiry_date', 'label' => __('vehicles.fields.license_expiry_date'), 'type' => 'date'],
            ['key' => 'insurance_company', 'label' => __('vehicles.fields.insurance_company'), 'type' => 'text'],
            ['key' => 'insurance_expiry_date', 'label' => __('vehicles.fields.insurance_expiry_date'), 'type' => 'date'],
            ['key' => 'status', 'label' => __('vehicles.fields.status'), 'type' => 'select'],
            ['key' => 'power', 'label' => __('vehicles.fields.power'), 'type' => 'text'],
            ['key' => 'axles', 'label' => __('vehicles.fields.axles'), 'type' => 'number'],
            ['key' => 'odometer', 'label' => __('vehicles.fields.odometer'), 'type' => 'number'],
        ];
    }
}
