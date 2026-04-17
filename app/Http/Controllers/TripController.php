<?php
// =======================================
// اسم الملف: TripController.php
// الوصف: إدارة رحلات الشحن (قائمة، عرض، إنشاء، تعديل، حذف، سلة محذوفات)
// =======================================



namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AppliesTableQueries;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TripController extends Controller
{
    use AppliesTableQueries;

    // دالة: تفعيل سياسات Laravel للمورد trip على كل الإجراءات
    public function __construct()
    {
        $this->authorizeResource(Trip::class, 'trip');
    }

    // دالة تقوم بـ: عرض جدول الرحلات مع بحث وفرز وترقيم صفحات
    public function index(Request $request): Response
    {
        // أسماء الأعمدة المشمولة في البحث النصي
        $searchable = [
            'plate_number',
            'cargo_type',
            'loading_location',
            'unloading_location',
        ];
        $sortable = [
            'id',
            'plate_number',
            'driver_id',
            'start_date',
            'cargo_type',
            'loading_location',
            'unloading_location',
            'trip_price',
            'created_at',
        ];

        // معقّد: استعلام + eager load للسائق + تطبيق فلاتر الجدول من الـ trait
        $items = $this->paginateTable(
            Trip::query()->with('driver:id,full_name'),
            $request,
            $searchable,
            $sortable,
            'start_date',
            'desc',
            15
        );

        return Inertia::render('Crud/Index', [
            'title' => __('trips.title_plural'),
            'resource' => 'trips',
            'columns' => [
                'plate_number',
                'driver_id',
                'start_date',
                'cargo_type',
                'loading_location',
                'unloading_location',
                'trip_price',
            ],
            'items' => $items,
            'filters' => $this->tableFilters($request, 'start_date', 'desc'),
            'printRouteName' => null,
        ]);
    }

    // دالة: صفحة تفاصيل رحلة واحدة
    public function show(Trip $trip): Response
    {
        $trip->load('driver:id,full_name');

        return Inertia::render('Crud/Show', [
            'title' => __('trips.title'),
            'resource' => 'trips',
            'fields' => $this->allTripFields(),
            'item' => $trip,
        ]);
    }

    // دالة: فورم إنشاء رحلة (حقول ديناميكية حسب دور المستخدم)
    public function create(Request $request): Response
    {
        return Inertia::render('Crud/Create', [
            'title' => __('trips.title'),
            'resource' => 'trips',
            'fields' => $this->fields($request),
            'options' => $this->formOptions(),
            'assignmentSummary' => $this->tripAssignmentSummary($request),
        ]);
    }

    // دالة: إنشاء رحلة بعد التحقق ثم تعبئة السائق/المركبة للسائق فقط
    public function store(Request $request)
    {
        $data = $request->validate($this->validationRules($request));
        $data = $this->applyDriverTripAssignment($request, $data);
        Trip::create($data);

        return redirect()->route('trips.index');
    }

    // دالة: فورم تعديل رحلة
    public function edit(Request $request, Trip $trip): Response
    {
        return Inertia::render('Crud/Edit', [
            'title' => __('trips.title'),
            'resource' => 'trips',
            'fields' => $this->fields($request),
            'item' => $trip,
            'options' => $this->formOptions(),
            'assignmentSummary' => $this->tripAssignmentSummary($request),
        ]);
    }

    // دالة: تحديث رحلة مع نفس منطق التحقق والتعيين التلقائي للسائق
    public function update(Request $request, Trip $trip)
    {
        $data = $request->validate($this->validationRules($request));
        $data = $this->applyDriverTripAssignment($request, $data);
        $trip->update($data);

        return redirect()->route('trips.index');
    }

    // دالة: حذف ناعم (soft delete) للرحلة
    public function destroy(Trip $trip)
    {
        $trip->delete();

        return redirect()->route('trips.index');
    }

    // دالة: جدول الرحلات المحذوفة مؤقتاً
    public function trash(Request $request): Response
    {
        $this->authorize('viewAny', Trip::class);

        $searchable = [
            'plate_number',
            'cargo_type',
            'loading_location',
            'unloading_location',
        ];
        $sortable = [
            'id',
            'start_date',
            'cargo_type',
            'trip_price',
            'deleted_at',
        ];

        // معقّد: نفس الـ trait لكن على onlyTrashed()
        $items = $this->paginateTable(
            Trip::onlyTrashed()->with('driver:id,full_name'),
            $request,
            $searchable,
            $sortable,
            'start_date',
            'desc',
            15
        );

        return Inertia::render('Crud/Trash', [
            'title' => __('trips.title_plural'),
            'resource' => 'trips',
            'columns' => [
                'plate_number',
                'driver_id',
                'start_date',
                'cargo_type',
                'loading_location',
                'unloading_location',
                'trip_price',
            ],
            'items' => $items,
            'filters' => $this->tableFilters($request, 'start_date', 'desc'),
        ]);
    }

    // دالة: إلغاء الحذف الناعم لرحلة
    public function restore(int $id)
    {
        $item = Trip::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $item);
        $item->restore();

        return redirect()->route('trips.trash');
    }

    // دالة: حذف نهائي لا رجعة فيه
    public function forceDelete(int $id)
    {
        $item = Trip::onlyTrashed()->findOrFail($id);
        $this->authorize('forceDelete', $item);
        $item->forceDelete();

        return redirect()->route('trips.trash');
    }

    /**
     * @return array<string, string>
     */
    // دالة: قواعد التحقق — تختلف إن كان الطالب سائقاً أم لا
    private function validationRules(Request $request): array
    {
        $base = [
            'start_date' => 'required|date',
            'cargo_type' => 'required|string|max:255',
            'loading_location' => 'required|string|max:255',
            'unloading_location' => 'required|string|max:255',
            'trip_price' => 'required|numeric|min:0',
        ];

        // شرط: المستخدم سائق — لا نطلب من الطلب لوحة/سائق/مركبة (تُفرض لاحقاً في applyDriverTripAssignment)
        if ($request->user()?->isDriver()) {
            return $base;
        }

        // غير السائق: إلزام اللوحة والسائق والمركبة مع الحقول الأساسية
        return [
            'plate_number' => 'required|string|max:255',
            'driver_id' => 'required|integer|exists:drivers,id',
            'vehicle_id' => 'required|integer|exists:vehicles,id',
        ] + $base;
    }

    // دالة: بناء مصفوفات value/label للقوائم المنسدلة في الواجهة
    private function formOptions(): array
    {
        return [
            'driver_id' => Driver::query()->orderBy('full_name')->get(['id', 'full_name'])->map(fn ($d) => [
                'value' => (string) $d->id,
                'label' => $d->full_name,
            ])->values()->all(),
            'vehicle_id' => Vehicle::query()
                ->orderBy('plate_number')
                ->get(['id', 'plate_number', 'vehicle_type'])
                ->map(fn (Vehicle $v) => [
                    'value' => (string) $v->id,
                    'label' => $v->plate_number.' — '.$v->vehicle_type,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return list<array{key: string, label: string, type: string}>
     */
    // دالة: مخطط الحقول الكامل (عرض + فورم المدير)
    private function allTripFields(): array
    {
        return [
            ['key' => 'plate_number', 'label' => __('trips.fields.plate_number'), 'type' => 'text'],
            ['key' => 'driver_id', 'label' => __('trips.fields.driver'), 'type' => 'select'],
            ['key' => 'vehicle_id', 'label' => __('trips.fields.vehicle'), 'type' => 'select'],
            ['key' => 'start_date', 'label' => __('trips.fields.start_date'), 'type' => 'date'],
            ['key' => 'cargo_type', 'label' => __('trips.fields.cargo_type'), 'type' => 'text'],
            ['key' => 'loading_location', 'label' => __('trips.fields.loading_location'), 'type' => 'text'],
            ['key' => 'unloading_location', 'label' => __('trips.fields.unloading_location'), 'type' => 'text'],
            ['key' => 'trip_price', 'label' => __('trips.fields.trip_price'), 'type' => 'number'],
        ];
    }

    /**
     * @return list<array{key: string, label: string, type: string}>
     */
    // دالة: حقول الفورم المرسلة للواجهة — تختلف للسائق (إخفاء تعيين المركبة)
    private function fields(Request $request): array
    {
        // دور سائق — إخفاء حقول تعيين اللوحة/السائق/المركبة (تُملأ تلقائياً)
        if ($request->user()?->isDriver()) {
            $hidden = ['plate_number', 'driver_id', 'vehicle_id'];

            return array_values(array_filter(
                array_map(
                    static fn (array $f) => in_array($f['key'], $hidden, true) ? null : $f,
                    $this->allTripFields(),
                ),
            ));
        }

        return $this->allTripFields();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    // دالة: للسائق فقط — دمج driver_id وvehicle_id وplate من حسابه فوق أي مدخلات
    private function applyDriverTripAssignment(Request $request, array $data): array
    {
        $user = $request->user();
        // شرط: ليس سائقاً — لا تغيير على البيانات
        if (! $user?->isDriver()) {
            return $data;
        }

        // شرط: الحساب غير مربوط بسائق ومركبة — رفض الطلب برسالة واضحة
        if (! $user->driver_id || ! $user->vehicle_id) {
            throw ValidationException::withMessages([
                'driver_id' => [__('trips.driver_vehicle_required_on_account')],
            ]);
        }

        $vehicle = Vehicle::query()->find($user->vehicle_id);
        // كتابة القيم النهائية قبل الحفظ (تجاهل ما أرسله النموذج لهذه المفاتيح)
        $data['driver_id'] = $user->driver_id;
        $data['vehicle_id'] = $user->vehicle_id;
        $data['plate_number'] = $vehicle?->plate_number ?? '';

        return $data;
    }

    // دالة: رسالة إرشادية تظهر للسائق فقط فوق الفورم
    private function tripAssignmentSummary(Request $request): ?string
    {
        $user = $request->user();
        // شرط: ليس سائقاً — لا ملخص
        if (! $user?->isDriver()) {
            return null;
        }

        $user->loadMissing(['linkedDriver', 'linkedVehicle']);
        $driver = $user->linkedDriver?->full_name ?? '—';
        $plate = $user->linkedVehicle?->plate_number ?? '—';

        return __('trips.assignment_summary_driver', ['driver' => $driver, 'plate' => $plate]);
    }
}
