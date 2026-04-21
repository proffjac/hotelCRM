<?php

namespace App\Providers;

use App\Domains\Report\Repositories\ReportRepository;
use App\Domains\Report\Services\ReportService;
use Illuminate\Support\ServiceProvider;

class ReportServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ReportRepository::class, function ($app) {
            return new ReportRepository();
        });

        $this->app->singleton(ReportService::class, function ($app) {
            return new ReportService(
                $app->make(ReportRepository::class)
            );
        });

        $this->loadMigrationsFrom(__DIR__ . '/../../Domains/Report/Migrations');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}