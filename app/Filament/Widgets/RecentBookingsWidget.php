<?php

namespace App\Filament\Widgets;

use App\Domains\Booking\Models\Booking;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;

class RecentBookingsWidget extends Widget
{
    protected static ?string $heading = 'Последние бронирования';

    protected static ?string $description = 'Недавно созданные бронирования';

    protected static string $view = 'filament.widgets.recent-bookings-widget';

    protected int|string|array $columnSpan = 12;

    /**
     * Get the recent bookings.
     */
    public function getRecentBookings(): Builder
    {
        return Booking::query()
            ->with(['guest', 'room'])
            ->latest()
            ->limit(10);
    }

    /**
     * Get the count of recent bookings.
     */
    public function getRecentBookingsCount(): int
    {
        return $this->getRecentBookings()->count();
    }

    /**
     * Get pending bookings count.
     */
    public function getPendingCount(): int
    {
        return Booking::query()
            ->where('status', 'pending')
            ->count();
    }

    /**
     * Get confirmed bookings count.
     */
    public function getConfirmedCount(): int
    {
        return Booking::query()
            ->where('status', 'confirmed')
            ->count();
    }
}