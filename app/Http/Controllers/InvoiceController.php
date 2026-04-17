<?php
// =======================================
// اسم الملف: InvoiceController.php
// الوصف: وحدة تحكم — InvoiceController
// =======================================



namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AppliesTableQueries;
use App\Support\ArabicPdf;
use App\Support\ArabicPdfText;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Setting;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class InvoiceController extends Controller
{
    use AppliesTableQueries;

    // دالة: تهيئة الوسيط أو الصلاحيات
    public function __construct()
    {
        $this->authorizeResource(Invoice::class, 'invoice');
    }

    // دالة: عرض القائمة مع البحث والترتيب والصفحات
    public function index(Request $request): Response
    {
        $items = $this->paginateTable(
            Invoice::query(),
            $request,
            ['status', 'total', 'paid', 'remain', 'expenses'],
            ['id', 'date', 'total', 'paid', 'remain', 'expenses', 'status', 'created_at'],
            'date',
            'desc',
            15
        );

        return Inertia::render('Crud/Index', [
            'title' => 'Invoices',
            'resource' => 'invoices',
            'columns' => ['date', 'total', 'paid', 'remain', 'status'],
            'items' => $items,
            'filters' => $this->tableFilters($request, 'date', 'desc'),
            'printRouteName' => 'invoices.print',
        ]);
    }

    // دالة: عرض تفاصيل سجل واحد
    public function show(Invoice $invoice): Response
    {
        return Inertia::render('Crud/Show', [
            'title' => 'Invoice',
            'resource' => 'invoices',
            'fields' => $this->fields(),
            'item' => $invoice,
        ]);
    }

    /**
     * Shared data for resources/views/invoice/print.blade.php (PDF print + HTML preview).
     *
     * @return array<string, mixed>
     */
    private function invoicePrintViewData(Invoice $invoice): array
    {
        $invoice->load(['customer', 'currency', 'trip.driver']);

        $trip = $invoice->trip;
        $invoiceTotal = (float) $invoice->total;
        $expensesAmount = (float) $invoice->expenses;
        $transportPrice = (float) ($trip?->trip_price ?? $invoiceTotal);
        $netProfit = $transportPrice - $expensesAmount;
        $paidAmount = (float) $invoice->paid;
        $remainAmount = (float) $invoice->remain;

        $companyName = Setting::query()->value('company_name') ?: 'شركة النقل';

        return [
            'invoice' => $invoice,
            'companyName' => ArabicPdfText::shape($companyName),
            'invoiceNumber' => 'INV-'.str_pad((string) $invoice->id, 5, '0', STR_PAD_LEFT),
            'invoiceDate' => \Illuminate\Support\Carbon::parse($invoice->date)->format('Y-m-d'),
            'generatedAt' => now()->format('Y-m-d H:i'),
            'vehicleLabel' => $trip?->plate_number ?: '—',
            'driverName' => ArabicPdfText::shape($trip?->driver?->full_name ?? '—'),
            'customerName' => ArabicPdfText::shape($invoice->customer?->name ?? '—'),
            'transportPrice' => $transportPrice,
            'expensesAmount' => $expensesAmount,
            'invoiceTotal' => $invoiceTotal,
            'paidAmount' => $paidAmount,
            'remainAmount' => $remainAmount,
            'status' => ArabicPdfText::shape((string) ($invoice->status ?? '')),
            'netProfit' => $netProfit,
            'currencySuffix' => trim((string) ($invoice->currency?->symbol ?? '')),
            'currencyName' => ArabicPdfText::shape($invoice->currency?->name ?? ''),
        ];
    }

    /**
     * HTML preview — same Blade as PDF (invoice.print).
     */
    public function preview(Invoice $invoice): HttpResponse
    {
        $this->authorize('view', $invoice);

        return response()
            ->view('invoice.print', $this->invoicePrintViewData($invoice))
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    // دالة: تنفيذ print
    public function print(Invoice $invoice): HttpResponse
    {
        $this->authorize('view', $invoice);

        $data = $this->invoicePrintViewData($invoice);

        $pdf = Pdf::loadView('invoice.print', $data)->setPaper('a4', 'portrait');

        ArabicPdf::configure($pdf);

        $filename = "invoice-{$invoice->id}.pdf";

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0, private',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    // دالة: عرض نموذج الإنشاء
    public function create(): Response
    {
        return Inertia::render('Crud/Create', array_merge($this->formData(), [
            'title' => 'Invoice',
            'resource' => 'invoices',
            'fields' => $this->fields(),
        ]));
    }

    // دالة: التحقق من المدخلات وحفظ السجل الجديد
    public function store(Request $request)
    {
        Invoice::create($this->validateInvoice($request));
        return redirect()->route('invoices.index');
    }

    // دالة: عرض نموذج التعديل
    public function edit(Invoice $invoice): Response
    {
        return Inertia::render('Crud/Edit', array_merge($this->formData(), [
            'title' => 'Invoice',
            'resource' => 'invoices',
            'fields' => $this->fields(),
            'item' => $invoice,
        ]));
    }

    // دالة: التحقق من المدخلات وتحديث السجل
    public function update(Request $request, Invoice $invoice)
    {
        $invoice->update($this->validateInvoice($request));
        return redirect()->route('invoices.index');
    }

    // دالة: حذف السجل
    public function destroy(Invoice $invoice)
    {
        $invoice->delete();
        return redirect()->route('invoices.index');
    }

    // دالة: عرض السجلات المحذوفة مؤقتاً
    public function trash(): Response
    {
        $this->authorize('viewAny', Invoice::class);
        return Inertia::render('Crud/Trash', [
            'title' => 'Invoices',
            'resource' => 'invoices',
            'columns' => ['date', 'total', 'paid', 'remain', 'status'],
            'items' => Invoice::onlyTrashed()->latest('deleted_at')->paginate(12)->withQueryString(),
        ]);
    }

    // دالة: استعادة سجل من سلة المحذوفات
    public function restore(int $id)
    {
        $item = Invoice::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $item);
        $item->restore();
        return redirect()->route('invoices.trash');
    }

    // دالة: حذف نهائي من قاعدة البيانات
    public function forceDelete(int $id)
    {
        $item = Invoice::onlyTrashed()->findOrFail($id);
        $this->authorize('forceDelete', $item);
        $item->forceDelete();
        return redirect()->route('invoices.trash');
    }

    // دالة: تنفيذ formData
    private function formData(): array
    {
        return [
            'options' => [
                'customer_id' => Customer::query()->get(['id', 'name'])->map(fn ($x) => ['value' => $x->id, 'label' => $x->name]),
                'trip_id' => Trip::query()->orderByDesc('start_date')->get(['id', 'cargo_type', 'start_date'])->map(fn ($x) => [
                    'value' => $x->id,
                    'label' => $x->cargo_type.' — '.($x->start_date?->format('Y-m-d') ?? ''),
                ]),
                'currency_id' => Currency::query()->get(['id', 'name'])->map(fn ($x) => ['value' => $x->id, 'label' => $x->name]),
            ],
        ];
    }

    // دالة: تنفيذ fields
    private function fields(): array
    {
        return [
            ['key' => 'date', 'label' => 'Date', 'type' => 'date'],
            ['key' => 'customer_id', 'label' => 'Customer', 'type' => 'select'],
            ['key' => 'trip_id', 'label' => 'Trip', 'type' => 'select'],
            ['key' => 'total', 'label' => 'Total', 'type' => 'number'],
            ['key' => 'expenses', 'label' => 'Expenses', 'type' => 'number'],
            ['key' => 'paid', 'label' => 'Paid', 'type' => 'number'],
            ['key' => 'remain', 'label' => 'Remain', 'type' => 'number'],
            ['key' => 'status', 'label' => 'Status', 'type' => 'text'],
            ['key' => 'currency_id', 'label' => 'Currency', 'type' => 'select'],
        ];
    }

    // دالة: تنفيذ validateInvoice
    private function validateInvoice(Request $request): array
    {
        return $request->validate([
            'date' => 'required|date',
            'customer_id' => [
                'required',
                Rule::exists((new Customer)->getTable(), 'id')->where(function ($query): void {
                    $user = auth()->user();
                    if ($user instanceof User && ! $user->isAdmin()) {
                        $query->where((new Customer)->getTable().'.user_id', $user->id);
                    }
                }),
            ],
            'trip_id' => [
                'required',
                Rule::exists((new Trip)->getTable(), 'id')->where(function ($query): void {
                    $user = auth()->user();
                    if ($user instanceof User && ! $user->isAdmin()) {
                        $query->where((new Trip)->getTable().'.user_id', $user->id);
                    }
                }),
            ],
            'total' => 'required|numeric',
            'expenses' => 'required|numeric',
            'paid' => 'required|numeric',
            'remain' => 'required|numeric',
            'status' => 'required|string|max:100',
            'currency_id' => 'required|exists:currencies,id',
        ]);
    }
}
