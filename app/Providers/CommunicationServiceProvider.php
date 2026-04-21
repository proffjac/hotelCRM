<?php

namespace App\Providers;

use App\Domains\Communication\Repositories\CommunicationRepository;
use App\Domains\Communication\Services\CommunicationService;
use Illuminate\Support\ServiceProvider;

class CommunicationServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../../Domains/Communication/Migrations');
        
        // Register Repository
        $this->app->singleton(CommunicationRepository::class, function ($app) {
            return new CommunicationRepository();
        });
        
        // Register Service
        $this->app->singleton(CommunicationService::class, function ($app) {
            return new CommunicationService(
                $app->make(CommunicationRepository::class)
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}