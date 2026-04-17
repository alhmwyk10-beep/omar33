<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AppliesTableQueries;
use App\Models\Expense;
use App\Models\Maintenance;
use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MaintenanceController extends Controller
{
    use AppliesTableQueries;

    public function __construct()
    {
        $this->authorizeResource(Maintenance::class, 'maintenance');
    }

    public function index(Request $request): Response
    {
        $query = Maintenance::query()->with(['vehicle:id,plate_number', 'driver:id,full_name']);

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('notes', 'like', '%'.$search.'%')
                    ->orWhere('trailer_repair_type', 'like', '%'.$search.'%')
                    ->orWhere('general_repair_type', 'like', '%'.$search.'%');
            });
        }

        if ($request->filled('vehicle_id')) {
            $query->where('vehicle_id', (int) $request->input('vehicle_id'));
        }

        if ($request->filled('driver_id')) {
            $query->where('driver_id', (int) $request->input('driver_id'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('date', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('date', '<=', $request->input('date_to'));
        }

        $sortable = ['id', 'date', 'total_cost', 'created_at'];
        $defaultSort = 'date';
        $sort = $request->input('sort', $defaultSort);
        $direction = strtolower((string) $request->input('direction', 'desc')) === 'asc' ? 'asc' : 'desc';
        if (! in_array($sort, $sortable, true)) {
            $sort = $defaultSort;
        }
        $query->orderBy($sort, $direction);

        $items = $query->paginate((int) $request->input('per_page', 15))->withQueryString();

        return Inertia::render('Maintenance/Index', [
            'title' => __('maintenance.title_plural'),
            'items' => $items,
            'filters' => [
                'search' => $request->input('search') ?: null,
                'vehicle_id' => $request->input('vehicle_id') ?: null,
                'driver_id' => $request->input('driver_id') ?: null,
                'date_from' => $request->input('date_from') ?: null,
                'date_to' => $request->input('date_to') ?: null,
                'sort' => $sort,
                'direction' => $direction,
            ],
            'filterOptions' => $this->filterOptions(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Maintenance/Create', [
            'title' => __('maintenance.title'),
            'maintenance' => null,
            'options' => $this->formOptions(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validatedPayload($request);

        $trip = Trip::query()->findOrFail($validated['trip_id']);
        $validated['driver_id'] = $trip->driver_id;
        $validated['vehicle_id'] = $trip->vehicle_id;

        $totalCost = $this->computeTotalCost($validated);

        $oilPath = Maintenance::storeInvoiceFile($request->file('oil_invoice'), 'oil');
        $trailerPath = Maintenance::storeInvoiceFile($request->file('trailer_invoice'), 'trailer');
        $generalPath = Maintenance::storeInvoiceFile($request->file('general_invoice'), 'general');

        DB::transaction(function () use ($validated, $totalCost, $trip, $oilPath, $trailerPath, $generalPath, $request): void {
            $maintenance = Maintenance::create([
                'driver_id' => $validated['driver_id'],
                'vehicle_id' => $validated['vehicle_id'],
                'oil_cost' => $validated['oil_cost'],
                'oil_invoice' => $oilPath,
                'trailer_repair_type' => $validated['trailer_repair_type'],
                'trailer_repair_cost' => $validated['trailer_repair_cost'],
                'trailer_invoice' => $trailerPath,
                'general_repair_type' => $validated['general_repair_type'],
                'general_repair_cost' => $validated['general_repair_cost'],
                'general_invoice' => $generalPath,
                'notes' => $validated['notes'],
                'total_cost' => $totalCost,
                'date' => $validated['date'],
            ]);

            Expense::create([
                'user_id' => $request->user()?->id,
                'trip_id' => $trip->id,
                'maintenance_id' => $maintenance->id,
                'amount' => $totalCost,
                'type' => Expense::TYPE_MAINTENANCE,
                'description' => __('maintenance.auto_expense_description'),
            ]);
        });

        return redirect()->route('maintenances.index')->with('success', __('messages.saved'));
    }

    public function edit(Maintenance $maintenance): Response
    {
        $maintenance->load(['vehicle:id,plate_number', 'driver:id,full_name']);
        $tripId = $maintenance->maintenanceExpense()?->trip_id;

        return Inertia::render('Maintenance/Edit', [
            'title' => __('maintenance.title'),
            'maintenance' => $this->serializeMaintenance($maintenance, $tripId),
            'options' => $this->formOptions(),
        ]);
    }

    public function update(Request $request, Maintenance $maintenance)
    {
        $validated = $this->validatedPayload($request);

        $trip = Trip::query()->findOrFail($validated['trip_id']);
        $validated['driver_id'] = $trip->driver_id;
        $validated['vehicle_id'] = $trip->vehicle_id;

        $totalCost = $this->computeTotalCost($validated);

        $oilPath = $maintenance->oil_invoice;
        if ($request->hasFile('oil_invoice')) {
            $maintenance->deleteStoredInvoice($oilPath);
            $oilPath = Maintenance::storeInvoiceFile($request->file('oil_invoice'), 'oil');
        }

        $trailerPath = $maintenance->trailer_invoice;
        if ($request->hasFile('trailer_invoice')) {
            $maintenance->deleteStoredInvoice($trailerPath);
            $trailerPath = Maintenance::storeInvoiceFile($request->file('trailer_invoice'), 'trailer');
        }

        $generalPath = $maintenance->general_invoice;
        if ($request->hasFile('general_invoice')) {
            $maintenance->deleteStoredInvoice($generalPath);
            $generalPath = Maintenance::storeInvoiceFile($request->file('general_invoice'), 'general');
        }

        DB::transaction(function () use ($maintenance, $validated, $totalCost, $trip, $oilPath, $trailerPath, $generalPath, $request): void {
            $maintenance->update([
                'driver_id' => $validated['driver_id'],
                'vehicle_id' => $validated['vehicle_id'],
                'oil_cost' => $validated['oil_cost'],
                'oil_invoice' => $oilPath,
                'trailer_repair_type' => $validated['trailer_repair_type'],
                'trailer_repair_cost' => $validated['trailer_repair_cost'],
                'trailer_invoice' => $trailerPath,
                'general_repair_type' => $validated['general_repair_type'],
                'general_repair_cost' => $validated['general_repair_cost'],
                'general_invoice' => $generalPath,
                'notes' => $validated['notes'],
                'total_cost' => $totalCost,
                'date' => $validated['date'],
            ]);

            $expense = $maintenance->maintenanceExpense();
            if ($expense) {
                $expense->update([
                    'trip_id' => $trip->id,
                    'amount' => $totalCost,
                    'description' => __('maintenance.auto_expense_description'),
                ]);
            } else {
                Expense::create([
                    'user_id' => $request->user()?->id,
                    'trip_id' => $trip->id,
                    'maintenance_id' => $maintenance->id,
                    'amount' => $totalCost,
                    'type' => Expense::TYPE_MAINTENANCE,
                    'description' => __('maintenance.auto_expense_description'),
                ]);
            }
        });

        return redirect()->route('maintenances.index')->with('success', __('messages.saved'));
    }

    public function destroy(Maintenance $maintenance)
    {
        $maintenance->delete();

        return redirect()->route('maintenances.index')->with('success', __('messages.deleted'));
    }

    public function trash(Request $request): Response
    {
        $this->authorize('viewAny', Maintenance::class);

        $searchable = ['notes', 'trailer_repair_type', 'general_repair_type'];
        $sortable = ['id', 'date', 'total_cost', 'deleted_at'];

        $items = $this->paginateTable(
            Maintenance::onlyTrashed()->with(['vehicle:id,plate_number', 'driver:id,full_name']),
            $request,
            $searchable,
            $sortable,
            'deleted_at',
            'desc',
            15
        );

        return Inertia::render('Maintenance/Trash', [
            'title' => __('maintenance.title_plural'),
            'items' => $items,
            'filters' => $this->tableFilters($request, 'deleted_at', 'desc'),
        ]);
    }

    public function restore(int $id)
    {
        $item = Maintenance::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $item);
        $item->restore();

        return redirect()->route('maintenances.trash')->with('success', __('messages.restored'));
    }

    public function forceDelete(int $id)
    {
        $item = Maintenance::onlyTrashed()->findOrFail($id);
        $this->authorize('forceDelete', $item);

        $item->deleteStoredInvoice($item->oil_invoice);
        $item->deleteStoredInvoice($item->trailer_invoice);
        $item->deleteStoredInvoice($item->general_invoice);

        $item->forceDelete();

        return redirect()->route('maintenances.trash')->with('success', __('messages.deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedPayload(Request $request): array
    {
        $rules = [
            'trip_id' => ['required', 'integer', Rule::exists((new Trip)->getTable(), 'id')],
            'oil_cost' => ['nullable', 'numeric', 'min:0'],
            'oil_invoice' => ['nullable', 'image', 'max:5120'],
            'trailer_repair_type' => ['nullable', 'string', 'max:255'],
            'trailer_repair_cost' => ['nullable', 'numeric', 'min:0'],
            'trailer_invoice' => ['nullable', 'image', 'max:5120'],
            'general_repair_type' => ['nullable', 'string', 'max:255'],
            'general_repair_cost' => ['nullable', 'numeric', 'min:0'],
            'general_invoice' => ['nullable', 'image', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'date' => ['required', 'date'],
        ];

        $validated = $request->validate($rules);

        foreach (['oil_cost', 'trailer_repair_cost', 'general_repair_cost'] as $k) {
            if (! isset($validated[$k]) || $validated[$k] === '' || $validated[$k] === null) {
                $validated[$k] = 0;
            }
        }

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function computeTotalCost(array $validated): float
    {
        return round(
            (float) $validated['oil_cost']
            + (float) $validated['trailer_repair_cost']
            + (float) $validated['general_repair_cost'],
            2
        );
    }

    /**
     * @return array{trips: list<array{value: int, label: string}>, vehicles: list<array{value: int, label: string}>, drivers: list<array{value: int, label: string}>}
     */
    private function formOptions(): array
    {
        $trips = Trip::query()
            ->with(['driver:id,full_name'])
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->limit(500)
            ->get(['id', 'plate_number', 'start_date', 'driver_id']);

        return [
            'trips' => $trips->map(fn (Trip $t) => [
                'value' => $t->id,
                'label' => '#'.$t->id.' — '.$t->plate_number.' — '.($t->start_date?->format('Y-m-d') ?? '').' — '.($t->driver?->full_name ?? ''),
            ])->values()->all(),
            'vehicles' => $this->vehiclesForFilter(),
            'drivers' => $this->driversForFilter(),
        ];
    }

    /**
     * @return array{vehicles: list<array{value: int, label: string}>, drivers: list<array{value: int, label: string}>}
     */
    private function filterOptions(): array
    {
        return [
            'vehicles' => $this->vehiclesForFilter(),
            'drivers' => $this->driversForFilter(),
        ];
    }

    /**
     * @return list<array{value: int, label: string}>
     */
    private function vehiclesForFilter(): array
    {
        return \App\Models\Vehicle::query()
            ->orderBy('plate_number')
            ->limit(1000)
            ->get(['id', 'plate_number'])
            ->map(fn (\App\Models\Vehicle $v) => ['value' => $v->id, 'label' => $v->plate_number])
            ->values()
            ->all();
    }

    /**
     * @return list<array{value: int, label: string}>
     */
    private function driversForFilter(): array
    {
        return \App\Models\Driver::query()
            ->orderBy('full_name')
            ->limit(1000)
            ->get(['id', 'full_name'])
            ->map(fn (\App\Models\Driver $d) => ['value' => $d->id, 'label' => $d->full_name])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeMaintenance(Maintenance $m, ?int $tripId): array
    {
        return [
            'id' => $m->id,
            'trip_id' => $tripId,
            'oil_cost' => (string) $m->oil_cost,
            'oil_invoice_url' => $m->oil_invoice ? Storage::disk('public')->url($m->oil_invoice) : null,
            'trailer_repair_type' => $m->trailer_repair_type ?? '',
            'trailer_repair_cost' => (string) $m->trailer_repair_cost,
            'trailer_invoice_url' => $m->trailer_invoice ? Storage::disk('public')->url($m->trailer_invoice) : null,
            'general_repair_type' => $m->general_repair_type ?? '',
            'general_repair_cost' => (string) $m->general_repair_cost,
            'general_invoice_url' => $m->general_invoice ? Storage::disk('public')->url($m->general_invoice) : null,
            'notes' => $m->notes ?? '',
            'total_cost' => (string) $m->total_cost,
            'date' => $m->date?->format('Y-m-d'),
        ];
    }
}
