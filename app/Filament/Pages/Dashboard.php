<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\OccupancyWidget;
use App\Filament\Widgets\RecentBookingsWidget;
use App\Filament\Widgets\RevenueWidget;
use App\Filament\Widgets\TodayCheckInsWidget;
use App\Filament\Widgets\TodayCheckOutsWidget;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    /**
     * Get the heading to be displayed on the dashboard page.
     */
    public function getHeading(): string
    {
        return 'Панель управления';
    }

    /**
     * Get the subheading to be displayed on the dashboard page.
     */
    public function getSubheading(): ?string
    {
        return 'Добро пожаловать в Hotel CRM';
    }

    /**
     * Get the widgets for the dashboard.
     *
     * @return array<class-string<\Filament\Widgets\Widget>>
     */
    public function getWidgets(): array
    {
        return [
            OccupancyWidget::class,
            TodayCheckInsWidget::class,
            TodayCheckOutsWidget::class,
            RevenueWidget::class,
            RecentBookingsWidget::class,
        ];
    }

    /**
     * Get the columns for the dashboard.
     *
     * @return array<int, array<int, null | array<string, mixed> | int | string>>
     */
    public function getColumns(): int | array
    {
        return 12;
    }

    /**
     * Get the layout for the dashboard.
     */
    public function getLayout(): ?string
    {
        return \Filament\Pages\Dashboard::class;
    }
}