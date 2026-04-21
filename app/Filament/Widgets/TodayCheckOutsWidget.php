<?php

namespace App\Filament\Widgets;

use App\Domains\Booking\Models\Booking;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;

class TodayCheckOutsWidget extends Widget
{
    protected static ?string $heading = 'Выезды сегодня';

    protected static ?string $description = 'Бронирования на сегодняшний выезд';

    protected static string $view = 'filament.widgets.today-check-outs-widget';

    protected int|string|array $columnSpan = 4;

    /**
     * Get the bookings for today check-outs.
     */
    public function getCheckOuts(): Builder
    {
        return Booking::query()
            ->whereDate('check_out', today())
            ->whereIn('status', ['confirmed', 'checked_in'])
            ->with(['guest', 'room'])
            ->orderBy('check_out');
    }

    /**
     * Get the count of today's check-outs.
     */
    public function getCheckOutsCount(): int
    {
        return $this->getCheckOuts()->count();
    }

    /**
     * Get the checked-in count (ready to check out).
     */
    public function getCheckedInCount(): int
    {
        return $this->getCheckOuts()
            ->where('status', 'checked_in')
            ->count();
    }

    /**
     * Get the confirmed (not yet checked in) count.
     */
    public function getConfirmedCount(): int
    {
        return $this->getCheckOuts()
            ->where('status', 'confirmed')
            ->count();
    }
}