<?php

namespace App\Providers;

use App\Models\CompanySetting;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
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
        if (app()->environment('production') && str_starts_with(config('app.url'), 'https://')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        \Illuminate\Pagination\Paginator::useTailwind();

        // Register dynamic RBAC authorization hook for @can, $user->can(), and $this->authorize()
        Gate::before(function ($user, string $ability) {
            if ($user && method_exists($user, 'isAdmin') && $user->isAdmin()) {
                return true;
            }
            if ($user && method_exists($user, 'hasPermission') && $user->hasPermission($ability)) {
                return true;
            }
        });
        Gate::define('expenses.categories.access', static fn ($user): bool =>
            $user->hasPermission('expenses.categories.manage') || $user->hasPermission('expenses.approve')
        );
        Gate::define('services.catalog.access', static fn ($user): bool =>
            $user->hasPermission('services.catalog.manage') || $user->hasPermission('services.view')
        );
        Gate::define('services.tickets.edit', static fn ($user): bool =>
            $user->hasPermission('services.tickets.complete') || $user->hasPermission('services.tickets.create')
        );

        View::composer('*', function ($view) {
            if (str_starts_with($view->name(), 'preview.') || $view->name() === 'auth.login') {
                return;
            }
            static $company = null;
            if ($company === null) {
                $company = (class_exists(CompanySetting::class) && Schema::hasTable('company_settings'))
                    ? CompanySetting::getSettings()
                    : null;
            }

            $currencySymbol = $company?->currency_symbol ?? '$';

            $view->with('company', $company);
            $view->with('currencySymbol', $currencySymbol);
        });

        Blade::directive('money', function ($expression) {
            return "<?php echo (\$currencySymbol ?? '$') . number_format((float)({$expression}), 2); ?>";
        });

        if (! file_exists(public_path('storage'))) {
            try {
                \Illuminate\Support\Facades\Artisan::call('storage:link');
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Automatic storage:link invocation failed: " . $e->getMessage());
            }
        }
    }
}

if (!function_exists('currency_symbol')) {
    function currency_symbol(): string
    {
        static $symbol = null;
        if ($symbol === null) {
            $company = (class_exists(\App\Models\CompanySetting::class) && \Illuminate\Support\Facades\Schema::hasTable('company_settings'))
                ? \App\Models\CompanySetting::getSettings()
                : null;
            $symbol = $company?->currency_symbol ?? '$';
        }
        return $symbol;
    }
}
