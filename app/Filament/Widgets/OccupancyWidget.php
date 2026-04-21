<?php

namespace App\Filament\Widgets;

use App\Domains\Room\Models\Room;
use Filament\Widgets\Widget;

class OccupancyWidget extends Widget
{
    protected static ?string $heading = 'Загрузка номеров';

    protected static ?string $description = 'Текущая загрузка отеля';

    protected static string $view = 'filament.widgets.occupancy-widget';

    protected int|string|array $columnSpan = 4;

    /**
     * Get the total number of rooms.
     */
    public function getTotalRooms(): int
    {
        return Room::query()->where('is_active', true)->count();
    }

    /**
     * Get the number of occupied rooms.
     */
    public function getOccupiedRooms(): int
    {
        return Room::query()
            ->where('status', Room::STATUS_OCCUPIED)
            ->where('is_active', true)
            ->count();
    }

    /**
     * Get the occupancy rate percentage.
     */
    public function getOccupancyRate(): float
    {
        $total = $this->getTotalRooms();
        if ($total === 0) {
            return 0.0;
        }
        return round(($this->getOccupiedRooms() / $total) * 100, 1);
    }

    /**
     * Get the number of available rooms.
     */
    public function getAvailableRooms(): int
    {
        return Room::query()
            ->where('status', Room::STATUS_AVAILABLE)
            ->where('is_active', true)
            ->count();
    }

    /**
     * Get the number of rooms under maintenance.
     */
    public function getMaintenanceRooms(): int
    {
        return Room::query()
            ->where('status', Room::STATUS_MAINTENANCE)
            ->where('is_active', true)
            ->count();
    }

    /**
     * Get the number of rooms being cleaned.
     */
    public function getCleaningRooms(): int
    {
        return Room::query()
            ->where('status', Room::STATUS_CLEANING)
            ->where('is_active', true)
            ->count();
    }
}