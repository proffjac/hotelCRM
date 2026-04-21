<?php

namespace App\Providers;

use App\Domains\Booking\Repositories\BookingRepository;
use App\Domains\Booking\Services\BookingService;
use Illuminate\Support\ServiceProvider;

class BookingServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../../Domains/Booking/Migrations');

        // Register BookingRepository as singleton
        $this->app->singleton(BookingRepository::class, function ($app) {
            return new BookingRepository();
        });

        // Register BookingService with dependencies
        $this->app->singleton(BookingService::class, function ($app) {
            return new BookingService(
                $app->make(BookingRepository::class)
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