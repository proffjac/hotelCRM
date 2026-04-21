<?php

namespace App\Providers;

use App\Domains\Guest\Repositories\GuestRepository;
use App\Domains\Guest\Services\GuestService;
use Illuminate\Support\ServiceProvider;

class GuestServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(GuestRepository::class, function ($app) {
            return new GuestRepository();
        });

        $this->app->singleton(GuestService::class, function ($app) {
            return new GuestService(
                $app->make(GuestRepository::class),
                $app->make(\App\Services\Elasticsearch\ElasticsearchService::class)
            );
        });

        $this->loadMigrationsFrom(__DIR__ . '/../../Domains/Guest/Migrations');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}