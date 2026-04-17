<?php
// =======================================
// اسم الملف: AppServiceProvider.php
// الوصف: موفّر خدمة Laravel — AppServiceProvider
// =======================================



namespace App\Providers;

use App\Models\AccountingPeriod;
use App\Models\CargoType;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Maintenance;
use App\Models\Role;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\ActivityLogger;
use App\Support\PermissionResolver;
use App\Support\ResourceOwnership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::before(function ($user, string $ability, array $arguments = []): ?bool {
            if (! $user instanceof User) {
                return null;
            }

            if ($user->isAdmin()) {
                return true;
            }

            $subject = $arguments[0] ?? null;

            if (ResourceOwnership::deniesNonAdmin($user, $ability, $subject)) {
                return false;
            }

            $slug = PermissionResolver::policyToSlug($ability, $subject);
            if ($slug === null) {
                return null;
            }

            return $user->hasPermission($slug) ? true : false;
        });

        $this->registerModelActivityLogging();

        Vite::prefetch(concurrency: 3);
    }

    // دالة: تنفيذ registerModelActivityLogging
    private function registerModelActivityLogging(): void
    {
        /** @var list<class-string<Model>> $audited */
        $audited = [
            User::class,
            Role::class,
            Driver::class,
            Vehicle::class,
            Customer::class,
            Trip::class,
            Invoice::class,
            Expense::class,
            Maintenance::class,
            CargoType::class,
            AccountingPeriod::class,
        ];

        foreach ($audited as $class) {
            $class::created(function (Model $model): void {
                if (! auth()->check()) {
                    return;
                }

                ActivityLogger::logForCurrentUser(
                    'create',
                    ActivityLogger::modelBasename($model),
                    (int) $model->getKey(),
                );
            });

            $class::updated(function (Model $model): void {
                if (! auth()->check()) {
                    return;
                }

                ActivityLogger::logForCurrentUser(
                    'update',
                    ActivityLogger::modelBasename($model),
                    (int) $model->getKey(),
                );
            });

            $class::deleted(function (Model $model): void {
                if (! auth()->check()) {
                    return;
                }

                ActivityLogger::logForCurrentUser(
                    'delete',
                    ActivityLogger::modelBasename($model),
                    (int) $model->getKey(),
                );
            });

            if (in_array(SoftDeletes::class, class_uses_recursive($class), true)) {
                $class::forceDeleted(function (Model $model): void {
                    if (! auth()->check()) {
                        return;
                    }

                    ActivityLogger::logForCurrentUser(
                        'delete',
                        ActivityLogger::modelBasename($model),
                        (int) $model->getKey(),
                    );
                });
            }
        }
    }
}
