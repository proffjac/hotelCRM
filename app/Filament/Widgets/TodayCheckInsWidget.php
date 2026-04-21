<?php

namespace App\Filament\Widgets;

use App\Domains\Booking\Models\Booking;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;

class TodayCheckInsWidget extends Widget
{
    protected static ?string $heading = 'Заезды сегодня';

    protected static ?string $description = 'Бронирования на сегодняшний день';

    protected static string $view = 'filament.widgets.today-check-ins-widget';

    protected int|string|array $columnSpan = 4;

    /**
     * Get the bookings for today check-ins.
     */
    public function getCheckIns(): Builder
    {
        return Booking::query()
            ->whereDate('check_in', today())
            ->whereNotIn('status', ['cancelled', 'checked_out'])
            ->with(['guest', 'room'])
            ->orderBy('check_in');
    }

    /**
     * Get the count of today's check-ins.
     */
    public function getCheckInsCount(): int
    {
        return $this->getCheckIns()->count();
    }

    /**
     * Get the confirmed check-ins count.
     */
    public function getConfirmedCount(): int
    {
        return $this->getCheckIns()
            ->where('status', 'confirmed')
            ->count();
    }

    /**
     * Get the pending check-ins count.
     */
    public function getPendingCount(): int
    {
        return $this->getCheckIns()
            ->where('status', 'pending')
            ->count();
    }
}