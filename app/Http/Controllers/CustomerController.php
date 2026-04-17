<?php
// =======================================
// اسم الملف: CustomerController.php
// الوصف: وحدة تحكم — CustomerController
// =======================================



namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AppliesTableQueries;
use App\Models\Customer;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    use AppliesTableQueries;

    // دالة: تهيئة الوسيط أو الصلاحيات
    public function __construct()
    {
        $this->authorizeResource(Customer::class, 'customer');
    }

    // دالة: عرض القائمة مع البحث والترتيب والصفحات
    public function index(Request $request): Response
    {
        $items = $this->paginateTable(
            Customer::query(),
            $request,
            ['name', 'phone', 'company', 'address', 'status'],
            ['id', 'name', 'company', 'balance', 'status', 'created_at'],
            'id',
            'desc',
            15
        );

        return Inertia::render('Crud/Index', [
            'title' => 'Customers',
            'resource' => 'customers',
            'columns' => ['name', 'company', 'balance'],
            'items' => $items,
            'filters' => $this->tableFilters($request, 'id', 'desc'),
            'printRouteName' => null,
        ]);
    }

    // دالة: عرض تفاصيل سجل واحد
    public function show(Customer $customer): Response
    {
        return Inertia::render('Crud/Show', [
            'title' => 'Customer',
            'resource' => 'customers',
            'fields' => $this->fields(),
            'item' => $customer,
        ]);
    }

    // دالة: عرض نموذج الإنشاء
    public function create(): Response
    {
        return Inertia::render('Crud/Create', ['title' => 'Customer', 'resource' => 'customers', 'fields' => $this->fields()]);
    }

    // دالة: التحقق من المدخلات وحفظ السجل الجديد
    public function store(Request $request)
    {
        Customer::create($request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'company' => 'nullable|string|max:255',
            'balance' => 'required|numeric',
            'status' => 'required|string|max:100',
            'notes' => 'nullable|string',
        ]));
        return redirect()->route('customers.index');
    }

    // دالة: عرض نموذج التعديل
    public function edit(Customer $customer): Response
    {
        return Inertia::render('Crud/Edit', ['title' => 'Customer', 'resource' => 'customers', 'fields' => $this->fields(), 'item' => $customer]);
    }

    // دالة: التحقق من المدخلات وتحديث السجل
    public function update(Request $request, Customer $customer)
    {
        $customer->update($request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'company' => 'nullable|string|max:255',
            'balance' => 'required|numeric',
            'status' => 'required|string|max:100',
            'notes' => 'nullable|string',
        ]));
        return redirect()->route('customers.index');
    }

    // دالة: حذف السجل
    public function destroy(Customer $customer)
    {
        $customer->delete();
        return redirect()->route('customers.index');
    }

    // دالة: عرض السجلات المحذوفة مؤقتاً
    public function trash(): Response
    {
        $this->authorize('viewAny', Customer::class);
        return Inertia::render('Crud/Trash', [
            'title' => 'Customers',
            'resource' => 'customers',
            'columns' => ['name', 'company', 'balance'],
            'items' => Customer::onlyTrashed()->latest('deleted_at')->paginate(12)->withQueryString(),
        ]);
    }

    // دالة: استعادة سجل من سلة المحذوفات
    public function restore(int $id)
    {
        $customer = Customer::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $customer);
        $customer->restore();
        return redirect()->route('customers.trash');
    }

    // دالة: حذف نهائي من قاعدة البيانات
    public function forceDelete(int $id)
    {
        $customer = Customer::onlyTrashed()->findOrFail($id);
        $this->authorize('forceDelete', $customer);
        $customer->forceDelete();
        return redirect()->route('customers.trash');
    }

    // دالة: تنفيذ fields
    private function fields(): array
    {
        return [
            ['key' => 'name', 'label' => 'Name', 'type' => 'text'],
            ['key' => 'phone', 'label' => 'Phone', 'type' => 'text'],
            ['key' => 'address', 'label' => 'Address', 'type' => 'text'],
            ['key' => 'company', 'label' => 'Company', 'type' => 'text'],
            ['key' => 'balance', 'label' => 'Balance', 'type' => 'number'],
            ['key' => 'status', 'label' => 'Status', 'type' => 'text'],
            ['key' => 'notes', 'label' => 'Notes', 'type' => 'textarea'],
        ];
    }
}
