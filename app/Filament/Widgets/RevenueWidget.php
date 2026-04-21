<?php

namespace App\Filament\Widgets;

use App\Domains\Finance\Models\Finance;
use Filament\Widgets\Widget;

class RevenueWidget extends Widget
{
    protected static ?string $heading = 'Выручка за сегодня';

    protected static ?string $description = 'Финансовые показатели за день';

    protected static string $view = 'filament.widgets.revenue-widget';

    protected int|string|array $columnSpan = 4;

    /**
     * Get today's income.
     */
    public function getTodayIncome(): float
    {
        return Finance::query()
            ->whereDate('processed_at', today())
            ->where('type', Finance::TYPE_INCOME)
            ->where('payment_status', Finance::PAYMENT_COMPLETED)
            ->sum('amount');
    }

    /**
     * Get today's expenses.
     */
    public function getTodayExpenses(): float
    {
        return Finance::query()
            ->whereDate('processed_at', today())
            ->where('type', Finance::TYPE_EXPENSE)
            ->where('payment_status', Finance::PAYMENT_COMPLETED)
            ->sum('amount');
    }

    /**
     * Get today's net revenue.
     */
    public function getNetRevenue(): float
    {
        return $this->getTodayIncome() - $this->getTodayExpenses();
    }

    /**
     * Get today's pending payments.
     */
    public function getPendingPayments(): float
    {
        return Finance::query()
            ->whereDate('processed_at', today())
            ->where('payment_status', Finance::PAYMENT_PENDING)
            ->sum('amount');
    }

    /**
     * Get today's transaction count.
     */
    public function getTransactionCount(): int
    {
        return Finance::query()
            ->whereDate('processed_at', today())
            ->where('payment_status', Finance::PAYMENT_COMPLETED)
            ->count();
    }
}