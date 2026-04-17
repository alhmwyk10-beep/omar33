<?php
// =======================================
// اسم الملف: CargoTypeController.php
// الوصف: وحدة تحكم — CargoTypeController
// =======================================



namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AppliesTableQueries;
use App\Models\CargoType;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CargoTypeController extends Controller
{
    use AppliesTableQueries;

    // دالة: تهيئة الوسيط أو الصلاحيات
    public function __construct()
    {
        $this->authorizeResource(CargoType::class, 'cargo_type');
    }

    // دالة: عرض القائمة مع البحث والترتيب والصفحات
    public function index(Request $request): Response
    {
        $items = $this->paginateTable(
            CargoType::query(),
            $request,
            ['name', 'description', 'notes'],
            ['id', 'name', 'default_price', 'created_at'],
            'id',
            'desc',
            15
        );

        return Inertia::render('Crud/Index', [
            'title' => 'Cargo Types',
            'resource' => 'cargo-types',
            'columns' => ['name', 'default_price'],
            'items' => $items,
            'filters' => $this->tableFilters($request, 'id', 'desc'),
            'printRouteName' => null,
        ]);
    }

    // دالة: عرض تفاصيل سجل واحد
    public function show(CargoType $cargo_type): Response
    {
        return Inertia::render('Crud/Show', [
            'title' => 'Cargo Type',
            'resource' => 'cargo-types',
            'fields' => $this->fields(),
            'item' => $cargo_type,
        ]);
    }

    // دالة: عرض نموذج الإنشاء
    public function create(): Response
    {
        return Inertia::render('Crud/Create', ['title' => 'Cargo Type', 'resource' => 'cargo-types', 'fields' => $this->fields()]);
    }

    // دالة: التحقق من المدخلات وحفظ السجل الجديد
    public function store(Request $request)
    {
        CargoType::create($request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'default_price' => 'required|numeric',
            'notes' => 'nullable|string',
        ]));
        return redirect()->route('cargo-types.index');
    }

    // دالة: عرض نموذج التعديل
    public function edit(CargoType $cargo_type): Response
    {
        return Inertia::render('Crud/Edit', ['title' => 'Cargo Type', 'resource' => 'cargo-types', 'fields' => $this->fields(), 'item' => $cargo_type]);
    }

    // دالة: التحقق من المدخلات وتحديث السجل
    public function update(Request $request, CargoType $cargo_type)
    {
        $cargo_type->update($request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'default_price' => 'required|numeric',
            'notes' => 'nullable|string',
        ]));
        return redirect()->route('cargo-types.index');
    }

    // دالة: حذف السجل
    public function destroy(CargoType $cargo_type)
    {
        $cargo_type->delete();
        return redirect()->route('cargo-types.index');
    }

    // دالة: عرض السجلات المحذوفة مؤقتاً
    public function trash(): Response
    {
        $this->authorize('viewAny', CargoType::class);
        return Inertia::render('Crud/Trash', [
            'title' => 'Cargo Types',
            'resource' => 'cargo-types',
            'columns' => ['name', 'default_price'],
            'items' => CargoType::onlyTrashed()->latest('deleted_at')->paginate(12)->withQueryString(),
        ]);
    }

    // دالة: استعادة سجل من سلة المحذوفات
    public function restore(int $id)
    {
        $item = CargoType::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $item);
        $item->restore();
        return redirect()->route('cargo-types.trash');
    }

    // دالة: حذف نهائي من قاعدة البيانات
    public function forceDelete(int $id)
    {
        $item = CargoType::onlyTrashed()->findOrFail($id);
        $this->authorize('forceDelete', $item);
        $item->forceDelete();
        return redirect()->route('cargo-types.trash');
    }

    // دالة: تنفيذ fields
    private function fields(): array
    {
        return [
            ['key' => 'name', 'label' => 'Name', 'type' => 'text'],
            ['key' => 'description', 'label' => 'Description', 'type' => 'textarea'],
            ['key' => 'default_price', 'label' => 'Default Price', 'type' => 'number'],
            ['key' => 'notes', 'label' => 'Notes', 'type' => 'textarea'],
        ];
    }
}
