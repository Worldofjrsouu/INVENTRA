<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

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
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Paginator::defaultView('vendor.pagination.custom');
        Paginator::defaultSimpleView('vendor.pagination.custom');

        View::composer('*', function ($view) {
            $alerts = [
                'lowStock'   => 0,
                'outOfStock' => 0,
                'expired'    => 0,
                'total'      => 0,
                'items'      => [],
            ];

            try {
                if (Schema::hasTable('products')) {
                    $userRole = auth()->check() ? auth()->user()->role : null;
                    $alerts = app(\App\Services\InventoryService::class)->getGlobalAlerts($userRole);
                }
            } catch (\Throwable $e) {
                // Graceful fallback
            }

            $view->with('globalAlerts', $alerts);
        });
    }
}
