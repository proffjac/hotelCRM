<?php

namespace App\Providers;

use App\Domains\Finance\Repositories\FinanceRepository;
use App\Domains\Finance\Repositories\InvoiceRepository;
use App\Domains\Finance\Services\FinanceService;
use Illuminate\Support\ServiceProvider;

class FinanceServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register repositories
        $this->app->singleton(FinanceRepository::class, function ($app) {
            return new FinanceRepository();
        });

        $this->app->singleton(InvoiceRepository::class, function ($app) {
            return new InvoiceRepository();
        });

        // Register services
        $this->app->singleton(FinanceService::class, function ($app) {
            return new FinanceService(
                $app->make(FinanceRepository::class),
                $app->make(InvoiceRepository::class)
            );
        });

        // Load migrations
        $this->loadMigrationsFrom(__DIR__ . '/../../Domains/Finance/Migrations');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register routes
        $this->loadRoutesFrom(__DIR__ . '/../../Domains/Finance/Routes/web.php', 'web');
        $this->loadRoutesFrom(__DIR__ . '/../../Domains/Finance/Routes/api.php', 'api');
    }
}