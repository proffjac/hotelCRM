<?php

namespace App\Providers;

use App\Filament\Resources\BookingResource;
use App\Filament\Resources\CommunicationResource;
use App\Filament\Resources\FinanceResource;
use App\Filament\Resources\GuestResource;
use App\Filament\Resources\InvoiceResource;
use App\Filament\Resources\ReportResource;
use App\Filament\Resources\RoomCategoryResource;
use App\Filament\Resources\RoomResource;
use App\Filament\Resources\ServiceResource;
use App\Filament\Resources\StaffResource;
use App\Filament\Resources\UserResource;
use App\Filament\Widgets\OccupancyWidget;
use App\Filament\Widgets\RecentBookingsWidget;
use App\Filament\Widgets\RevenueWidget;
use App\Filament\Widgets\TodayCheckInsWidget;
use App\Filament\Widgets\TodayCheckOutsWidget;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Illuminate\Support\ServiceProvider;

class FilamentServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->registerResources();
        $this->registerNavigation();
        $this->registerWidgets();
    }

    /**
     * Register all Filament resources.
     */
    protected function registerResources(): void
    {
        Filament::resources([
            UserResource::class,
            RoomResource::class,
            RoomCategoryResource::class,
            GuestResource::class,
            BookingResource::class,
            ServiceResource::class,
            InvoiceResource::class,
            FinanceResource::class,
            StaffResource::class,
            CommunicationResource::class,
            ReportResource::class,
        ]);
    }

    /**
     * Register navigation structure.
     */
    protected function registerNavigation(): void
    {
        Filament::navigation(function (NavigationBuilder $builder) {
            $builder->groups([
                // Dashboard Group
                NavigationGroup::make('Dashboard')
                    ->label('Панель управления')
                    ->icon('heroicon-o-chart-bar')
                    ->items([
                        NavigationItem::make('dashboard')
                            ->label('Главная')
                            ->icon('heroicon-o-home')
                            ->url('/')
                            ->isActiveWhen(fn () => request()->routeIs('filament.pages.dashboard')),
                    ]),

                // Booking Management Group
                NavigationGroup::make('Бронирования')
                    ->label('Бронирования')
                    ->icon('heroicon-o-calendar')
                    ->items([
                        NavigationItem::make('bookings')
                            ->label('Бронирования')
                            ->icon('heroicon-o-calendar')
                            ->url(BookingResource::getUrl())
                            ->isActiveWhen(fn () => request()->routeIs('filament.resources.booking-resource.*')),
                        NavigationItem::make('services')
                            ->label('Услуги')
                            ->icon('heroicon-o-sparkles')
                            ->url(ServiceResource::getUrl()),
                    ]),

                // Room Management Group
                NavigationGroup::make('Номера')
                    ->label('Номера')
                    ->icon('heroicon-o-building-office')
                    ->items([
                        NavigationItem::make('rooms')
                            ->label('Номера')
                            ->icon('heroicon-o-home')
                            ->url(RoomResource::getUrl())
                            ->isActiveWhen(fn () => request()->routeIs('filament.resources.room-resource.*')),
                        NavigationItem::make('room-categories')
                            ->label('Категории')
                            ->icon('heroicon-o-tag')
                            ->url(RoomCategoryResource::getUrl()),
                    ]),

                // Guest Management Group
                NavigationGroup::make('Гости')
                    ->label('Гости')
                    ->icon('heroicon-o-users')
                    ->items([
                        NavigationItem::make('guests')
                            ->label('Гости')
                            ->icon('heroicon-o-user')
                            ->url(GuestResource::getUrl())
                            ->isActiveWhen(fn () => request()->routeIs('filament.resources.guest-resource.*')),
                    ]),

                // Finance Group
                NavigationGroup::make('Финансы')
                    ->label('Финансы')
                    ->icon('heroicon-o-currency-dollar')
                    ->items([
                        NavigationItem::make('invoices')
                            ->label('Счета')
                            ->icon('heroicon-o-document-text')
                            ->url(InvoiceResource::getUrl())
                            ->isActiveWhen(fn () => request()->routeIs('filament.resources.invoice-resource.*')),
                        NavigationItem::make('finances')
                            ->label('Платежи')
                            ->icon('heroicon-o-banknotes')
                            ->url(FinanceResource::getUrl()),
                    ]),

                // Staff Group
                NavigationGroup::make('Персонал')
                    ->label('Персонал')
                    ->icon('heroicon-o-user-group')
                    ->items([
                        NavigationItem::make('staff')
                            ->label('Сотрудники')
                            ->icon('heroicon-o-briefcase')
                            ->url(StaffResource::getUrl()),
                    ]),

                // Communication Group
                NavigationGroup::make('Коммуникации')
                    ->label('Коммуникации')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->items([
                        NavigationItem::make('communications')
                            ->label('Сообщения')
                            ->icon('heroicon-o-envelope')
                            ->url(CommunicationResource::getUrl()),
                    ]),

                // Reports Group
                NavigationGroup::make('Отчёты')
                    ->label('Отчёты')
                    ->icon('heroicon-o-chart-pie')
                    ->items([
                        NavigationItem::make('reports')
                            ->label('Отчёты')
                            ->icon('heroicon-o-document-chart-bar')
                            ->url(ReportResource::getUrl()),
                    ]),

                // Administration Group
                NavigationGroup::make('Администрирование')
                    ->label('Администрирование')
                    ->icon('heroicon-o-cog')
                    ->items([
                        NavigationItem::make('users')
                            ->label('Пользователи')
                            ->icon('heroicon-o-user-circle')
                            ->url(UserResource::getUrl())
                            ->isActiveWhen(fn () => request()->routeIs('filament.resources.user-resource.*')),
                    ]),
            ]);
        });
    }

    /**
     * Register dashboard widgets.
     */
    protected function registerWidgets(): void
    {
        Filament::registerWidgets([
            OccupancyWidget::class,
            TodayCheckInsWidget::class,
            TodayCheckOutsWidget::class,
            RevenueWidget::class,
            RecentBookingsWidget::class,
        ]);
    }
}