<?php

namespace App\Providers;

use App\Broadcasting\BookingChannel;
use App\Broadcasting\NotificationChannel;
use App\Broadcasting\RoomChannel;
use App\Broadcasting\StaffChannel;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\ServiceProvider;

class BroadcastServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->registerChannels();
    }

    /**
     * Register broadcast channels.
     */
    protected function registerChannels(): void
    {
        // Private channels - require authentication
        Broadcast::channel('booking.{id}', BookingChannel::class);
        Broadcast::channel('notifications.{userId}', NotificationChannel::class);

        // Presence channels - track user presence
        Broadcast::channel('room.{id}', RoomChannel::class);
        Broadcast::channel('staff', StaffChannel::class);

        // Public channels
        Broadcast::channel('bookings', function () {
            return true;
        });

        Broadcast::channel('rooms', function () {
            return true;
        });

        Broadcast::channel('rooms.floor.{floor}', function ($user, $floor) {
            return true;
        });
    }
}