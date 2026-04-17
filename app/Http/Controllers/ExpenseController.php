<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AppliesTableQueries;
use App\Models\Expense;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ExpenseController extends Controller
{
    use AppliesTableQueries;

    public function __construct()
    {
        $this->authorizeResource(Expense::class, 'expense');
    }

    public function index(Request $request): Response
    {
        $searchable = [
            'trip_id',
            'amount',
            'type',
            'description',
            'notes',
        ];
        $sortable = [
            'id',
            'trip_id',
            'amount',
            'type',
            'created_at',
        ];

        $items = $this->paginateTable(
            Expense::query()->with('trip:id,plate_number,start_date'),
            $request,
            $searchable,
            $sortable,
            'id',
            'desc',
            15
        );

        return Inertia::render('Crud/Index', [
            'title' => __('expenses.title_plural'),
            'resource' => 'expenses',
            'columns' => [
                'trip_id',
                'amount',
                'type',
                'description',
                'notes',
            ],
            'items' => $items,
            'filters' => $this->tableFilters($request, 'id', 'desc'),
            'printRouteName' => null,
        ]);
    }

    public function show(Expense $expense): Response
    {
        $expense->load('trip:id,plate_number,start_date,driver_id', 'maintenance:id,total_cost,date');

        return Inertia::render('Crud/Show', [
            'title' => __('expenses.title'),
            'resource' => 'expenses',
            'fields' => $this->allExpenseFields(),
            'item' => $this->serializeExpense($expense),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Crud/Create', [
            'title' => __('expenses.title'),
            'resource' => 'expenses',
            'fields' => $this->fields($request),
            'options' => $this->formOptions($request),
            'assignmentSummary' => $this->expenseAssignmentSummary($request),
        ]);
    }

    public function store(Request $request)
    {
        $this->normalizeAmount($request);
        $validated = $request->validate($this->validationRules($request));

        if ($request->user()?->isDriver()) {
            $validated['trip_id'] = $this->resolveTripIdForDriver($request);
        }

        $validated['office_rent_receipt'] = $this->storeExpenseFile($request, 'office_rent_receipt', $validated['office_rent_receipt'] ?? null);
        $validated['scale_rent_receipt'] = $this->storeExpenseFile($request, 'scale_rent_receipt', $validated['scale_rent_receipt'] ?? null);
        $validated['fuel_invoice'] = $this->storeExpenseFile($request, 'fuel_invoice', $validated['fuel_invoice'] ?? null);

        Expense::create($validated);

        return redirect()->route('expenses.index');
    }

    public function edit(Request $request, Expense $expense): Response
    {
        if ($expense->maintenance_id !== null) {
            return redirect()
                ->route('expenses.index')
                ->with('error', __('expenses.edit_blocked_maintenance'));
        }

        $options = $this->formOptions($request);
        $tid = $expense->trip_id;
        if ($tid && ! collect($options['trip_id'] ?? [])->contains(fn ($o) => (int) $o['value'] === (int) $tid)) {
            $t = Trip::query()->find($tid);
            if ($t) {
                array_unshift($options['trip_id'], [
                    'value' => $t->id,
                    'label' => $this->tripOptionLabel($t),
                ]);
            }
        }

        return Inertia::render('Crud/Edit', [
            'title' => __('expenses.title'),
            'resource' => 'expenses',
            'fields' => $this->fields($request),
            'item' => $this->serializeExpense($expense),
            'options' => $options,
            'assignmentSummary' => $this->expenseAssignmentSummary($request),
        ]);
    }

    public function update(Request $request, Expense $expense)
    {
        if ($expense->maintenance_id !== null) {
            return redirect()
                ->route('expenses.index')
                ->with('error', __('expenses.edit_blocked_maintenance'));
        }

        $this->normalizeAmount($request);
        $rules = $this->validationRules($request);
        if ($request->user()?->isDriver()) {
            unset($rules['trip_id']);
        }
        $validated = $request->validate($rules);
        if ($request->user()?->isDriver()) {
            unset($validated['trip_id']);
        }

        $validated['office_rent_receipt'] = $this->storeExpenseFile($request, 'office_rent_receipt', $expense->office_rent_receipt);
        $validated['scale_rent_receipt'] = $this->storeExpenseFile($request, 'scale_rent_receipt', $expense->scale_rent_receipt);
        $validated['fuel_invoice'] = $this->storeExpenseFile($request, 'fuel_invoice', $expense->fuel_invoice);

        $expense->update($validated);

        return redirect()->route('expenses.index');
    }

    public function destroy(Expense $expense)
    {
        if ($expense->maintenance_id !== null) {
            return redirect()
                ->route('expenses.index')
                ->with('error', __('expenses.delete_blocked_maintenance'));
        }

        $expense->delete();

        return redirect()->route('expenses.index');
    }

    public function trash(Request $request): Response
    {
        $this->authorize('viewAny', Expense::class);

        $searchable = ['trip_id', 'amount', 'type', 'description'];
        $sortable = ['id', 'trip_id', 'amount', 'type', 'deleted_at'];

        $items = $this->paginateTable(
            Expense::onlyTrashed()->with('trip:id,plate_number,start_date'),
            $request,
            $searchable,
            $sortable,
            'id',
            'desc',
            15
        );

        return Inertia::render('Crud/Trash', [
            'title' => __('expenses.title_plural'),
            'resource' => 'expenses',
            'columns' => [
                'trip_id',
                'amount',
                'type',
                'description',
            ],
            'items' => $items,
            'filters' => $this->tableFilters($request, 'id', 'desc'),
        ]);
    }

    public function restore(int $id)
    {
        $item = Expense::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $item);
        $item->restore();

        return redirect()->route('expenses.trash');
    }

    public function forceDelete(int $id)
    {
        $item = Expense::onlyTrashed()->findOrFail($id);
        $this->authorize('forceDelete', $item);
        $item->forceDelete();

        return redirect()->route('expenses.trash');
    }

    /**
     * @return array<string, mixed>
     */
    private function validationRules(Request $request): array
    {
        $rules = [
            'amount' => 'required|numeric|min:0',
            'type' => ['required', 'string', Rule::in([Expense::TYPE_FUEL, Expense::TYPE_OTHER])],
            'description' => 'nullable|string|max:5000',
            'notes' => 'nullable|string|max:10000',
            'office_rent_amount' => 'required|numeric|min:0',
            'office_rent_receipt' => 'nullable|image|max:5120',
            'scale_rent_amount' => 'required|numeric|min:0',
            'scale_rent_receipt' => 'nullable|image|max:5120',
            'fuel_invoice' => 'nullable|image|max:5120',
        ];

        if (! $request->user()?->isDriver()) {
            $rules['trip_id'] = [
                'required',
                Rule::exists((new Trip)->getTable(), 'id')->where(function ($query): void {
                    $user = auth()->user();
                    if ($user instanceof User && ! $user->isAdmin()) {
                        $query->where((new Trip)->getTable().'.user_id', $user->id);
                    }
                }),
            ];
        }

        return $rules;
    }

    private function resolveTripIdForDriver(Request $request): int
    {
        $user = $request->user();
        if (! $user?->isDriver() || ! $user->driver_id) {
            throw ValidationException::withMessages([
                'trip_id' => [__('expenses.driver_account_missing_link')],
            ]);
        }

        $trip = Trip::query()
            ->where('driver_id', $user->driver_id)
            ->latest('id')
            ->first();

        if (! $trip) {
            throw ValidationException::withMessages([
                'trip_id' => [__('expenses.create_trip_first_driver')],
            ]);
        }

        return (int) $trip->getKey();
    }

    private function expenseAssignmentSummary(Request $request): ?string
    {
        if (! $request->user()?->isDriver()) {
            return null;
        }

        $user = $request->user();
        if (! $user->driver_id) {
            return __('expenses.driver_account_missing_link');
        }

        $trip = Trip::query()
            ->where('driver_id', $user->driver_id)
            ->latest('id')
            ->first();

        if (! $trip) {
            return __('expenses.create_trip_first_driver');
        }

        return __('expenses.assignment_summary_trip', [
            'id' => $trip->id,
            'label' => $this->tripOptionLabel($trip),
        ]);
    }

    private function normalizeAmount(Request $request): void
    {
        $v = $request->input('amount');
        if ($v === '' || $v === null) {
            $request->merge(['amount' => 0]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(Request $request): array
    {
        if ($request->user()?->isDriver()) {
            return [
                'trip_id' => [],
                'type' => $this->typeOptions(),
            ];
        }

        $trips = Trip::query()
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->limit(500)
            ->get(['id', 'plate_number', 'start_date']);

        return [
            'trip_id' => $trips->map(fn (Trip $t) => [
                'value' => $t->id,
                'label' => $this->tripOptionLabel($t),
            ])->values()->all(),
            'type' => $this->typeOptions(),
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function typeOptions(): array
    {
        return [
            ['value' => Expense::TYPE_FUEL, 'label' => __('expenses.types.fuel')],
            ['value' => Expense::TYPE_OTHER, 'label' => __('expenses.types.other')],
        ];
    }

    private function tripOptionLabel(Trip $t): string
    {
        $date = $t->start_date?->format('Y-m-d') ?? '—';

        return '#'.$t->id.' — '.$t->plate_number.' — '.$date;
    }

    /**
     * @return list<array{key: string, label: string, type: string}>
     */
    private function allExpenseFields(): array
    {
        return [
            ['key' => 'trip_id', 'label' => __('expenses.fields.trip_id'), 'type' => 'select'],
            ['key' => 'amount', 'label' => __('expenses.fields.amount'), 'type' => 'number'],
            ['key' => 'type', 'label' => __('expenses.fields.type'), 'type' => 'select'],
            ['key' => 'description', 'label' => __('expenses.fields.description'), 'type' => 'textarea'],
            ['key' => 'notes', 'label' => __('expenses.fields.notes'), 'type' => 'textarea'],
            ['key' => 'office_rent_amount', 'label' => __('expenses.fields.office_rent_amount'), 'type' => 'number'],
            ['key' => 'office_rent_receipt', 'label' => __('expenses.fields.office_rent_receipt'), 'type' => 'file'],
            ['key' => 'scale_rent_amount', 'label' => __('expenses.fields.scale_rent_amount'), 'type' => 'number'],
            ['key' => 'scale_rent_receipt', 'label' => __('expenses.fields.scale_rent_receipt'), 'type' => 'file'],
            ['key' => 'fuel_invoice', 'label' => __('expenses.fields.fuel_invoice'), 'type' => 'file'],
            ['key' => 'maintenance_id', 'label' => __('expenses.fields.maintenance_id'), 'type' => 'text'],
        ];
    }

    /**
     * @return list<array{key: string, label: string, type: string}>
     */
    private function fields(Request $request): array
    {
        $base = [
            ['key' => 'trip_id', 'label' => __('expenses.fields.trip_id'), 'type' => 'select'],
            ['key' => 'amount', 'label' => __('expenses.fields.amount'), 'type' => 'number'],
            ['key' => 'type', 'label' => __('expenses.fields.type'), 'type' => 'select'],
            ['key' => 'description', 'label' => __('expenses.fields.description'), 'type' => 'textarea'],
            ['key' => 'notes', 'label' => __('expenses.fields.notes'), 'type' => 'textarea'],
            ['key' => 'office_rent_amount', 'label' => __('expenses.fields.office_rent_amount'), 'type' => 'number'],
            ['key' => 'office_rent_receipt', 'label' => __('expenses.fields.office_rent_receipt'), 'type' => 'file'],
            ['key' => 'scale_rent_amount', 'label' => __('expenses.fields.scale_rent_amount'), 'type' => 'number'],
            ['key' => 'scale_rent_receipt', 'label' => __('expenses.fields.scale_rent_receipt'), 'type' => 'file'],
            ['key' => 'fuel_invoice', 'label' => __('expenses.fields.fuel_invoice'), 'type' => 'file'],
        ];

        if ($request->user()?->isDriver()) {
            return array_values(array_filter($base, fn (array $f) => $f['key'] !== 'trip_id'));
        }

        return $base;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeExpense(Expense $expense): array
    {
        return array_merge($expense->toArray(), [
            'trip_id' => $expense->trip_id !== null ? (string) $expense->trip_id : '',
            'amount' => (string) $expense->amount,
            'maintenance_id' => $expense->maintenance_id !== null ? (string) $expense->maintenance_id : '',
            'notes' => $expense->notes ?? '',
            'office_rent_amount' => (string) ($expense->office_rent_amount ?? 0),
            'scale_rent_amount' => (string) ($expense->scale_rent_amount ?? 0),
        ]);
    }

    private function storeExpenseFile(Request $request, string $key, ?string $currentPath): ?string
    {
        if (! $request->hasFile($key)) {
            return $currentPath;
        }

        if ($currentPath) {
            Storage::disk('public')->delete($currentPath);
        }

        return $request->file($key)->store('expenses', 'public');
    }
}
