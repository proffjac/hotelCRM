<?php

namespace App\Providers;

use App\Domains\Staff\Repositories\StaffRepository;
use App\Domains\Staff\Services\StaffService;
use Illuminate\Support\ServiceProvider;

class StaffServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(StaffRepository::class, function ($app) {
            return new StaffRepository();
        });

        $this->app->singleton(StaffService::class, function ($app) {
            return new StaffService(
                $app->make(StaffRepository::class)
            );
        });

        $this->loadMigrationsFrom(__DIR__ . '/../../Domains/Staff/Migrations');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}