<?php

namespace App\Providers;

use App\Domains\Room\Repositories\RoomRepository;
use App\Domains\Room\Services\RoomService;
use Illuminate\Support\ServiceProvider;

class RoomServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../../Domains/Room/Migrations');

        // Register RoomRepository as singleton
        $this->app->singleton(RoomRepository::class, function ($app) {
            return new RoomRepository();
        });

        // Register RoomService with dependencies
        $this->app->singleton(RoomService::class, function ($app) {
            return new RoomService(
                $app->make(RoomRepository::class)
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register events if needed
    }
}