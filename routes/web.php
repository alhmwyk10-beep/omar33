<?php
// =======================================
// اسم الملف: web.php
// الوصف: تعريف المسارات — web
// =======================================



use App\Http\Controllers\AccountingController;
use App\Http\Controllers\CargoTypeController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\TripController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserPermissionController;
use App\Http\Controllers\Admin\RolePermissionMatrixController;
use App\Http\Controllers\VehicleController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified', 'permission:dashboard.view'])
    ->name('dashboard');
Route::post('/locale/{locale}', LocaleController::class)->name('locale.switch');

Route::middleware('auth')->group(function () {
    Route::middleware('resource.permission')->group(function () {
        Route::resource('vehicles', VehicleController::class);
        Route::get('vehicles-trash', [VehicleController::class, 'trash'])->name('vehicles.trash');
        Route::patch('vehicles/{id}/restore', [VehicleController::class, 'restore'])->name('vehicles.restore');
        Route::delete('vehicles/{id}/force-delete', [VehicleController::class, 'forceDelete'])->name('vehicles.force-delete');

        Route::resource('drivers', DriverController::class);
        Route::get('drivers-trash', [DriverController::class, 'trash'])->name('drivers.trash');
        Route::patch('drivers/{id}/restore', [DriverController::class, 'restore'])->name('drivers.restore');
        Route::delete('drivers/{id}/force-delete', [DriverController::class, 'forceDelete'])->name('drivers.force-delete');

        Route::resource('customers', CustomerController::class);
        Route::get('customers-trash', [CustomerController::class, 'trash'])->name('customers.trash');
        Route::patch('customers/{id}/restore', [CustomerController::class, 'restore'])->name('customers.restore');
        Route::delete('customers/{id}/force-delete', [CustomerController::class, 'forceDelete'])->name('customers.force-delete');

        Route::resource('cargo-types', CargoTypeController::class);
        Route::get('cargo-types-trash', [CargoTypeController::class, 'trash'])->name('cargo-types.trash');
        Route::patch('cargo-types/{id}/restore', [CargoTypeController::class, 'restore'])->name('cargo-types.restore');
        Route::delete('cargo-types/{id}/force-delete', [CargoTypeController::class, 'forceDelete'])->name('cargo-types.force-delete');

        Route::resource('trips', TripController::class);
        Route::get('trips-trash', [TripController::class, 'trash'])->name('trips.trash');
        Route::patch('trips/{id}/restore', [TripController::class, 'restore'])->name('trips.restore');
        Route::delete('trips/{id}/force-delete', [TripController::class, 'forceDelete'])->name('trips.force-delete');

        Route::resource('expenses', ExpenseController::class);
        Route::get('expenses-trash', [ExpenseController::class, 'trash'])->name('expenses.trash');
        Route::patch('expenses/{id}/restore', [ExpenseController::class, 'restore'])->name('expenses.restore');
        Route::delete('expenses/{id}/force-delete', [ExpenseController::class, 'forceDelete'])->name('expenses.force-delete');

        Route::resource('maintenances', MaintenanceController::class)->except(['show']);
        Route::get('maintenances-trash', [MaintenanceController::class, 'trash'])->name('maintenances.trash');
        Route::patch('maintenances/{id}/restore', [MaintenanceController::class, 'restore'])->name('maintenances.restore');
        Route::delete('maintenances/{id}/force-delete', [MaintenanceController::class, 'forceDelete'])->name('maintenances.force-delete');
    });

    Route::get('invoices/{invoice}/preview', [InvoiceController::class, 'preview'])
        ->middleware('permission:invoices.view')
        ->name('invoices.preview');
    Route::get('invoice/{invoice}/preview', [InvoiceController::class, 'preview'])
        ->middleware('permission:invoices.view')
        ->name('invoice.preview');
    Route::get('invoices/{invoice}/print', [InvoiceController::class, 'print'])
        ->middleware('permission:invoices.view')
        ->name('invoices.print');
    Route::get('invoice/{invoice}/print', [InvoiceController::class, 'print'])
        ->middleware('permission:invoices.view')
        ->name('invoice.print');

    Route::middleware('resource.permission')->group(function () {
        Route::resource('invoices', InvoiceController::class);
        Route::get('invoices-trash', [InvoiceController::class, 'trash'])->name('invoices.trash');
        Route::patch('invoices/{id}/restore', [InvoiceController::class, 'restore'])->name('invoices.restore');
        Route::delete('invoices/{id}/force-delete', [InvoiceController::class, 'forceDelete'])->name('invoices.force-delete');
    });

    Route::get('accounting', [AccountingController::class, 'index'])
        ->middleware('permission:accounting.view')
        ->name('accounting.index');
    Route::get('accounting/print', [AccountingController::class, 'print'])
        ->middleware('permission:accounting.print')
        ->name('accounting.print');
    Route::get('accounting/{trip}/invoice', [AccountingController::class, 'tripInvoice'])
        ->middleware('permission:accounting.view')
        ->name('accounting.trip.invoice');

    Route::middleware('admin')->group(function () {
        /** تعقب المركبات — GET /tracking — name: tracking.index */
        Route::get('tracking', [TrackingController::class, 'index'])
            ->middleware('permission:tracking.view_any')
            ->name('tracking.index');

        Route::get('users/{user}/permissions', [UserPermissionController::class, 'edit'])->name('users.permissions.edit');
        Route::put('users/{user}/permissions', [UserPermissionController::class, 'update'])->name('users.permissions.update');
        Route::post('users/{user}/permissions/toggle', [UserPermissionController::class, 'toggle'])->name('users.permissions.toggle');

        Route::get('admin/permissions', [RolePermissionMatrixController::class, 'index'])->name('admin.permissions');
        Route::put('admin/permissions', [RolePermissionMatrixController::class, 'update'])->name('admin.permissions.update');
        Route::post('admin/permissions/toggle', [RolePermissionMatrixController::class, 'toggle'])->name('admin.permissions.toggle');
        Route::put('admin/permissions/roles/{role}', [RolePermissionMatrixController::class, 'syncRole'])->name('admin.permissions.sync-role');
    });

    Route::middleware('resource.permission')->group(function () {
        Route::resource('users', UserController::class);

        Route::resource('roles', RoleController::class)->only([
            'index',
            'create',
            'store',
            'edit',
            'update',
            'destroy',
        ]);
    });

    Route::get('/reports', [ReportController::class, 'index'])
        ->middleware('permission:reports.view')
        ->name('reports.index');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
