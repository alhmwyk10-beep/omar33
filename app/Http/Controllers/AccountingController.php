<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Setting;
use App\Models\Trip;
use App\Support\ArabicPdf;
use App\Support\ArabicPdfText;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class AccountingController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'plate_number' => $request->string('plate_number')->toString(),
            'driver_id' => $request->input('driver_id'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
        ];

        $rows = collect();
        $totals = [
            'total_transport' => 0.0,
            'total_expenses' => 0.0,
            'net_total' => 0.0,
        ];
        $hasReport = false;

        if ($this->filtersComplete($request)) {
            $validated = $request->validate([
                'plate_number' => 'required|string|max:255',
                'driver_id' => 'required|exists:drivers,id',
                'date_from' => 'required|date',
                'date_to' => 'required|date|after_or_equal:date_from',
            ]);

            $rows = $this->loadReportRows(
                $validated['plate_number'],
                (int) $validated['driver_id'],
                $validated['date_from'],
                $validated['date_to']
            );

            $totals = $this->calculateTotals($rows);
            $hasReport = true;
        }

        return Inertia::render('Accounting/Report', [
            'filters' => $filters,
            'rows' => $rows,
            'totals' => $totals,
            'hasReport' => $hasReport,
            'drivers' => Driver::query()->orderBy('full_name')->get(['id', 'full_name']),
            'companyName' => Setting::query()->value('company_name') ?? '—',
        ]);
    }

    public function print(Request $request): HttpResponse
    {
        $validated = $request->validate([
            'plate_number' => 'required|string|max:255',
            'driver_id' => 'required|exists:drivers,id',
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
        ]);

        $rows = $this->loadReportRows(
            $validated['plate_number'],
            (int) $validated['driver_id'],
            $validated['date_from'],
            $validated['date_to']
        );

        $totals = $this->calculateTotals($rows);

        $driver = Driver::query()->findOrFail($validated['driver_id']);
        $setting = Setting::query()->first();
        $company = ArabicPdfText::shape($setting?->company_name ?? '—');

        $rows = $rows->map(function (object $row): object {
            $row->cargo_type = ArabicPdfText::shape((string) ($row->cargo_type ?? ''));
            $row->loading_location = ArabicPdfText::shape((string) ($row->loading_location ?? ''));
            $row->unloading_location = ArabicPdfText::shape((string) ($row->unloading_location ?? ''));

            return $row;
        });

        $pdf = Pdf::loadView('accounting.report-pdf', [
            'company' => $company,
            'title' => ArabicPdfText::shape('تقرير محاسبة'),
            'generatedAt' => now()->format('Y-m-d H:i'),
            'plate_number' => $validated['plate_number'],
            'driver_name' => ArabicPdfText::shape($driver->full_name),
            'date_from' => $validated['date_from'],
            'date_to' => $validated['date_to'],
            'rows' => $rows,
            'totals' => $totals,
        ])->setPaper('a4', 'landscape');

        ArabicPdf::configure($pdf);

        $filename = 'accounting-report-'.now()->format('Y-m-d-His').'.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0, private',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function tripInvoice(Trip $trip): Response
    {
        $trip->load(['driver:id,full_name', 'expenses']);

        $ex = $trip->expenses;
        $maintenance = (float) $ex->where('type', Expense::TYPE_MAINTENANCE)->sum('amount');
        $fuel = (float) $ex->where('type', Expense::TYPE_FUEL)->sum('amount');
        $other = (float) $ex->where('type', Expense::TYPE_OTHER)->sum('amount');
        $expensesSum = (float) $ex->sum('amount');

        $linkedInvoice = Invoice::query()->where('trip_id', $trip->id)->orderByDesc('id')->first();

        return Inertia::render('Accounting/TripInvoice', [
            'trip' => [
                'id' => $trip->id,
                'plate_number' => $trip->plate_number,
                'start_date' => $trip->start_date?->format('Y-m-d'),
                'cargo_type' => $trip->cargo_type,
                'loading_location' => $trip->loading_location,
                'unloading_location' => $trip->unloading_location,
                'trip_price' => (float) $trip->trip_price,
                'total_expenses' => round($expensesSum, 2),
                'net_profit' => round((float) $trip->trip_price - $expensesSum, 2),
            ],
            'driver' => $trip->driver ? ['id' => $trip->driver->id, 'full_name' => $trip->driver->full_name] : null,
            'expenseBreakdown' => [
                'maintenance' => round($maintenance, 2),
                'fuel' => round($fuel, 2),
                'other' => round($other, 2),
                'total' => round($expensesSum, 2),
            ],
            'linkedInvoiceId' => $linkedInvoice?->id,
            'printInvoiceUrl' => $linkedInvoice ? route('invoices.print', $linkedInvoice) : null,
        ]);
    }

    private function filtersComplete(Request $request): bool
    {
        return $request->filled('plate_number')
            && $request->filled('driver_id')
            && $request->filled('date_from')
            && $request->filled('date_to');
    }

    /**
     * @return Collection<int, object>
     */
    private function loadReportRows(string $plateNumber, int $driverId, string $dateFrom, string $dateTo): Collection
    {
        return Trip::query()
            ->with(['expenses', 'driver:id,full_name'])
            ->where('plate_number', $plateNumber)
            ->where('driver_id', $driverId)
            ->whereBetween('start_date', [$dateFrom, $dateTo])
            ->orderBy('start_date')
            ->get()
            ->map(function (Trip $trip) {
                $ex = $trip->expenses;
                $maintenance = (float) $ex->where('type', Expense::TYPE_MAINTENANCE)->sum('amount');
                $fuel = (float) $ex->where('type', Expense::TYPE_FUEL)->sum('amount');
                $other = (float) $ex->where('type', Expense::TYPE_OTHER)->sum('amount');
                $rowExpenses = (float) $ex->sum('amount');

                return (object) [
                    'id' => $trip->id,
                    'start_date' => $trip->start_date?->format('Y-m-d'),
                    'cargo_type' => $trip->cargo_type,
                    'loading_location' => $trip->loading_location,
                    'unloading_location' => $trip->unloading_location,
                    'trip_price' => (float) $trip->trip_price,
                    'expense_maintenance' => $maintenance,
                    'expense_fuel' => $fuel,
                    'expense_other' => $other,
                    'row_expenses_sum' => $rowExpenses,
                ];
            });
    }

    /**
     * @param  Collection<int, object>  $rows
     * @return array{total_transport: float, total_expenses: float, net_total: float}
     */
    private function calculateTotals(Collection $rows): array
    {
        $totalTransport = (float) $rows->sum('trip_price');
        $totalExpenses = (float) $rows->sum('row_expenses_sum');
        $netTotal = $totalTransport - $totalExpenses;

        return [
            'total_transport' => round($totalTransport, 2),
            'total_expenses' => round($totalExpenses, 2),
            'net_total' => round($netTotal, 2),
        ];
    }
}
