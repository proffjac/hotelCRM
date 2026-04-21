<?php

namespace App\Domains\Report\Services;

use App\Domains\Booking\Models\Booking;
use App\Domains\Finance\Models\Invoice;
use App\Domains\Finance\Models\Finance;
use App\Domains\Guest\Models\Guest;
use App\Domains\Report\Events\ReportGenerated;
use App\Domains\Report\Models\Report;
use App\Domains\Report\Repositories\ReportRepository;
use App\Domains\Room\Models\Room;
use App\Domains\Staff\Models\Staff;
use App\Domains\Staff\Models\StaffSchedule;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReportService
{
    public function __construct(
        protected ReportRepository $repository
    ) {}

    /**
     * Generate occupancy report.
     */
    public function generateOccupancyReport(string $startDate, string $endDate): array
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);
        $nights = $start->diffInDays($end);
        
        if ($nights < 1) {
            $nights = 1;
        }

        // Get all active rooms count
        $totalRooms = Room::active()->count();

        // Get bookings that overlap with the date range
        $bookings = Booking::whereIn('status', [
            Booking::STATUS_CHECKED_IN,
            Booking::STATUS_CHECKED_OUT,
        ])
            ->where(function ($query) use ($start, $end) {
                $query->whereBetween('check_in', [$start, $end])
                    ->orWhereBetween('check_out', [$start, $end])
                    ->orWhere(function ($q) use ($start, $end) {
                        $q->where('check_in', '<=', $start)
                            ->where('check_out', '>=', $end);
                    });
            })
            ->get();

        // Calculate occupied room nights
        $occupiedRoomNights = 0;
        $categoryBreakdown = [];

        foreach ($bookings as $booking) {
            $checkIn = max($booking->check_in, $start);
            $checkOut = min($booking->check_out, $end);
            $bookingNights = max(1, $checkIn->diffInDays($checkOut));
            $occupiedRoomNights += $bookingNights;

            // Category breakdown
            if ($booking->room && $booking->room->category) {
                $categoryName = $booking->room->category->name;
                if (!isset($categoryBreakdown[$categoryName])) {
                    $categoryBreakdown[$categoryName] = [
                        'total_rooms' => 0,
                        'occupied_nights' => 0,
                        'revenue' => 0,
                    ];
                }
                $categoryBreakdown[$categoryName]['occupied_nights'] += $bookingNights;
                $categoryBreakdown[$categoryName]['revenue'] += $booking->total_amount;
            }
        }

        // Calculate daily breakdown
        $dailyOccupancy = [];
        $current = $start->copy();
        while ($current->lte($end)) {
            $dateStr = $current->format('Y-m-d');
            $dayBookings = $bookings->filter(function ($booking) use ($current) {
                return $booking->check_in->lte($current) && $booking->check_out->gt($current);
            });
            
            $occupiedRooms = $dayBookings->count();
            $dailyOccupancy[$dateStr] = [
                'date' => $dateStr,
                'total_rooms' => $totalRooms,
                'occupied_rooms' => $occupiedRooms,
                'available_rooms' => $totalRooms - $occupiedRooms,
                'occupancy_rate' => $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100, 2) : 0,
            ];
            
            $current->addDay();
        }

        // Calculate max possible room nights
        $maxRoomNights = $totalRooms * $nights;
        $occupancyRate = $maxRoomNights > 0 ? round(($occupiedRoomNights / $maxRoomNights) * 100, 2) : 0;

        return [
            'period' => [
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'nights' => $nights,
            ],
            'summary' => [
                'total_rooms' => $totalRooms,
                'occupied_room_nights' => $occupiedRoomNights,
                'available_room_nights' => $maxRoomNights - $occupiedRoomNights,
                'occupancy_rate' => $occupancyRate,
                'average_occupied_per_day' => $nights > 0 ? round($occupiedRoomNights / $nights, 2) : 0,
            ],
            'category_breakdown' => $categoryBreakdown,
            'daily_occupancy' => array_values($dailyOccupancy),
            'total_bookings' => $bookings->count(),
        ];
    }

    /**
     * Generate revenue report.
     */
    public function generateRevenueReport(string $startDate, string $endDate): array
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);
        $nights = $start->diffInDays($end);
        
        if ($nights < 1) {
            $nights = 1;
        }

        // Get completed bookings in the date range
        $bookings = Booking::whereIn('status', [
            Booking::STATUS_CHECKED_IN,
            Booking::STATUS_CHECKED_OUT,
        ])
            ->whereBetween('check_in', [$start, $end])
            ->get();

        $totalRevenue = $bookings->sum('total_amount');
        $totalDiscount = $bookings->sum('discount_amount');
        $totalTax = $bookings->sum('tax_amount');
        $totalPaid = $bookings->sum('paid_amount');

        // Get total rooms for ADR calculation
        $totalRooms = Room::active()->count();

        // Calculate ADR (Average Daily Rate)
        $adr = $bookings->count() > 0 
            ? round($totalRevenue / $bookings->count(), 2) 
            : 0;

        // Calculate RevPAR (Revenue Per Available Room)
        $revpar = $totalRooms > 0 
            ? round($totalRevenue / ($totalRooms * $nights), 2) 
            : 0;

        // Revenue by category
        $revenueByCategory = [];
        foreach ($bookings as $booking) {
            if ($booking->room && $booking->room->category) {
                $categoryName = $booking->room->category->name;
                if (!isset($revenueByCategory[$categoryName])) {
                    $revenueByCategory[$categoryName] = [
                        'bookings_count' => 0,
                        'revenue' => 0,
                    ];
                }
                $revenueByCategory[$categoryName]['bookings_count']++;
                $revenueByCategory[$categoryName]['revenue'] += $booking->total_amount;
            }
        }

        // Revenue by booking type
        $revenueByType = [];
        foreach ($bookings as $booking) {
            $type = $booking->booking_type ?? 'unknown';
            if (!isset($revenueByType[$type])) {
                $revenueByType[$type] = [
                    'bookings_count' => 0,
                    'revenue' => 0,
                ];
            }
            $revenueByType[$type]['bookings_count']++;
            $revenueByType[$type]['revenue'] += $booking->total_amount;
        }

        // Daily revenue breakdown
        $dailyRevenue = [];
        $current = $start->copy();
        while ($current->lte($end)) {
            $dateStr = $current->format('Y-m-d');
            $dayRevenue = $bookings
                ->filter(function ($booking) use ($current) {
                    return $booking->check_in->format('Y-m-d') === $dateStr;
                })
                ->sum('total_amount');
            
            $dailyRevenue[] = [
                'date' => $dateStr,
                'revenue' => $dayRevenue,
                'bookings_count' => $bookings->where('check_in', $current->format('Y-m-d'))->count(),
            ];
            
            $current->addDay();
        }

        // Additional revenue from services and invoices
        $invoicesTotal = Invoice::whereBetween('issue_date', [$start, $end])
            ->where('status', 'paid')
            ->sum('total_amount');

        $additionalRevenue = Finance::whereBetween('transaction_date', [$start, $end])
            ->where('type', 'income')
            ->sum('amount');

        return [
            'period' => [
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'nights' => $nights,
            ],
            'summary' => [
                'total_revenue' => $totalRevenue,
                'total_discount' => $totalDiscount,
                'total_tax' => $totalTax,
                'total_paid' => $totalPaid,
                'outstanding_amount' => $totalRevenue - $totalPaid,
                'adr' => $adr,
                'revpar' => $revpar,
                'total_bookings' => $bookings->count(),
                'invoices_paid' => $invoicesTotal,
                'additional_revenue' => $additionalRevenue,
            ],
            'revenue_by_category' => array_values($revenueByCategory),
            'revenue_by_booking_type' => array_values($revenueByType),
            'daily_revenue' => $dailyRevenue,
        ];
    }

    /**
     * Generate guest report.
     */
    public function generateGuestReport(string $startDate, string $endDate): array
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        // New guests in period
        $newGuests = Guest::whereBetween('created_at', [$start, $end])->get();

        // Bookings by guest
        $bookings = Booking::whereBetween('check_in', [$start, $end])->get();
        
        $uniqueGuestIds = $bookings->pluck('guest_id')->filter()->unique();
        $returningGuests = $uniqueGuestIds->filter(function ($guestId) use ($start) {
            return Guest::where('id', $guestId)
                ->where('created_at', '<', $start)
                ->exists();
        });

        // Loyalty level breakdown
        $loyaltyBreakdown = [];
        $allGuests = Guest::whereBetween('created_at', [$start, $end])->get();
        foreach ($allGuests as $guest) {
            $level = $guest->loyalty_level ?? 'none';
            if (!isset($loyaltyBreakdown[$level])) {
                $loyaltyBreakdown[$level] = 0;
            }
            $loyaltyBreakdown[$level]++;
        }

        // Guest sources
        $guestSources = [];
        foreach ($bookings as $booking) {
            $source = $booking->source ?? 'unknown';
            if (!isset($guestSources[$source])) {
                $guestSources[$source] = 0;
            }
            $guestSources[$source]++;
        }

        // VIP guests
        $vipGuests = Guest::where('is_vip', true)
            ->whereBetween('created_at', [$start, $end])
            ->count();

        // Average stay duration
        $totalStayDuration = $bookings->sum(function ($booking) {
            return max(1, $booking->check_in->diffInDays($booking->check_out));
        });
        $avgStayDuration = $bookings->count() > 0 
            ? round($totalStayDuration / $bookings->count(), 1) 
            : 0;

        // Guests with special needs/allergies
        $guestsWithAllergies = Guest::whereHas('allergies')
            ->whereBetween('created_at', [$start, $end])
            ->count();

        // Nationality breakdown
        $nationalityBreakdown = Guest::whereBetween('created_at', [$start, $end])
            ->select('nationality', DB::raw('count(*) as count'))
            ->groupBy('nationality')
            ->orderBy('count', 'desc')
            ->limit(10)
            ->get()
            ->mapWithKeys(fn ($item) => [$item->nationality ?? 'unknown' => $item->count])
            ->toArray();

        return [
            'period' => [
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
            ],
            'summary' => [
                'new_guests' => $newGuests->count(),
                'returning_guests' => $returningGuests->count(),
                'total_guests' => $uniqueGuestIds->count(),
                'vip_guests' => $vipGuests,
                'average_stay_duration' => $avgStayDuration,
                'guests_with_allergies' => $guestsWithAllergies,
            ],
            'loyalty_breakdown' => $loyaltyBreakdown,
            'guest_sources' => $guestSources,
            'nationality_breakdown' => $nationalityBreakdown,
            'new_guests_list' => $newGuests->take(50)->map(fn ($g) => [
                'id' => $g->id,
                'name' => $g->full_name,
                'email' => $g->email,
                'loyalty_level' => $g->loyalty_level,
                'created_at' => $g->created_at->toDateString(),
            ])->values()->toArray(),
        ];
    }

    /**
     * Generate staff report.
     */
    public function generateStaffReport(string $startDate, string $endDate): array
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        // Staff members
        $staffMembers = Staff::all();
        $totalStaff = $staffMembers->count();
        $activeStaff = $staffMembers->where('is_active', true)->count();

        // Schedules in period
        $schedules = StaffSchedule::whereBetween('date', [$start, $end])->get();

        // Hours worked per staff
        $hoursWorked = [];
        foreach ($staffMembers as $staff) {
            $staffSchedules = $schedules->where('staff_id', $staff->id);
            $totalHours = $staffSchedules->sum(function ($schedule) {
                if ($schedule->check_in && $schedule->check_out) {
                    return $schedule->check_in->diffInHours($schedule->check_out);
                }
                return 0;
            });
            
            $hoursWorked[$staff->id] = [
                'staff_id' => $staff->id,
                'staff_name' => $staff->full_name,
                'position' => $staff->position,
                'hours_worked' => $totalHours,
                'shifts_count' => $staffSchedules->count(),
            ];
        }

        // Positions breakdown
        $positionsBreakdown = $staffMembers
            ->groupBy('position')
            ->map(fn ($group) => $group->count())
            ->toArray();

        // Department breakdown
        $departmentBreakdown = $staffMembers
            ->filter(fn ($staff) => $staff->department)
            ->groupBy('department')
            ->map(fn ($group) => $group->count())
            ->toArray();

        // Overtime hours
        $overtimeThreshold = 40; // hours per week
        $overtimeByStaff = [];
        foreach ($hoursWorked as $staffId => $data) {
            $weeklyHours = $data['hours_worked'] / (($end->diffInDays($start) + 1) / 7);
            if ($weeklyHours > $overtimeThreshold) {
                $overtimeByStaff[] = [
                    'staff_id' => $staffId,
                    'staff_name' => $data['staff_name'],
                    'weekly_hours' => round($weeklyHours, 1),
                    'overtime_hours' => round($weeklyHours - $overtimeThreshold, 1),
                ];
            }
        }

        // Staff on leave/absence
        $absentStaff = StaffSchedule::whereBetween('date', [$start, $end])
            ->where('status', 'absent')
            ->count();

        return [
            'period' => [
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
            ],
            'summary' => [
                'total_staff' => $totalStaff,
                'active_staff' => $activeStaff,
                'inactive_staff' => $totalStaff - $activeStaff,
                'total_shifts' => $schedules->count(),
                'total_hours_worked' => array_sum(array_column($hoursWorked, 'hours_worked')),
                'staff_on_absent' => $absentStaff,
            ],
            'positions_breakdown' => $positionsBreakdown,
            'department_breakdown' => $departmentBreakdown,
            'staff_hours' => array_values($hoursWorked),
            'overtime_staff' => $overtimeByStaff,
        ];
    }

    /**
     * Generate financial report.
     */
    public function generateFinancialReport(string $startDate, string $endDate): array
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        // Income transactions
        $income = Finance::whereBetween('transaction_date', [$start, $end])
            ->where('type', 'income')
            ->get();

        // Expense transactions
        $expenses = Finance::whereBetween('transaction_date', [$start, $end])
            ->where('type', 'expense')
            ->get();

        // Invoices
        $invoices = Invoice::whereBetween('issue_date', [$start, $end])->get();

        // Calculate totals
        $totalIncome = $income->sum('amount');
        $totalExpenses = $expenses->sum('amount');
        $netProfit = $totalIncome - $totalExpenses;

        $totalInvoiceAmount = $invoices->sum('total_amount');
        $paidInvoices = $invoices->where('status', 'paid')->sum('total_amount');
        $pendingInvoices = $invoices->where('status', 'pending')->sum('total_amount');
        $overdueInvoices = $invoices->where('status', 'overdue')->sum('total_amount');

        // Income by category
        $incomeByCategory = $income
            ->groupBy('category')
            ->map(fn ($group) => $group->sum('amount'))
            ->toArray();

        // Expenses by category
        $expensesByCategory = $expenses
            ->groupBy('category')
            ->map(fn ($group) => $group->sum('amount'))
            ->toArray();

        // Payment methods
        $paymentMethods = Finance::whereBetween('transaction_date', [$start, $end])
            ->where('type', 'income')
            ->select('payment_method', DB::raw('count(*) as count, sum(amount) as total'))
            ->groupBy('payment_method')
            ->get()
            ->mapWithKeys(fn ($item) => [$item->payment_method ?? 'unknown' => [
                'count' => $item->count,
                'total' => $item->total,
            ]])
            ->toArray();

        // Daily breakdown
        $dailyFinancials = [];
        $current = $start->copy();
        while ($current->lte($end)) {
            $dateStr = $current->format('Y-m-d');
            $dayIncome = $income->filter(fn ($t) => $t->transaction_date->format('Y-m-d') === $dateStr)->sum('amount');
            $dayExpenses = $expenses->filter(fn ($t) => $t->transaction_date->format('Y-m-d') === $dateStr)->sum('amount');
            
            $dailyFinancials[] = [
                'date' => $dateStr,
                'income' => $dayIncome,
                'expenses' => $dayExpenses,
                'net' => $dayIncome - $dayExpenses,
            ];
            
            $current->addDay();
        }

        // Outstanding payments from bookings
        $outstandingFromBookings = Booking::whereIn('status', [
            Booking::STATUS_PENDING,
            Booking::STATUS_CONFIRMED,
            Booking::STATUS_CHECKED_IN,
        ])->sum(DB::raw('total_amount - paid_amount'));

        return [
            'period' => [
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
            ],
            'summary' => [
                'total_income' => $totalIncome,
                'total_expenses' => $totalExpenses,
                'net_profit' => $netProfit,
                'profit_margin' => $totalIncome > 0 ? round(($netProfit / $totalIncome) * 100, 2) : 0,
                'total_invoices' => $invoices->count(),
                'paid_invoices' => $paidInvoices,
                'pending_invoices' => $pendingInvoices,
                'overdue_invoices' => $overdueInvoices,
                'outstanding_from_bookings' => $outstandingFromBookings,
            ],
            'income_by_category' => $incomeByCategory,
            'expenses_by_category' => $expensesByCategory,
            'payment_methods' => $paymentMethods,
            'daily_financials' => $dailyFinancials,
        ];
    }

    /**
     * Generate booking report.
     */
    public function generateBookingReport(string $startDate, string $endDate): array
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        $bookings = Booking::whereBetween('check_in', [$start, $end])->get();

        // Status breakdown
        $statusBreakdown = $bookings
            ->groupBy('status')
            ->map(fn ($group) => $group->count())
            ->toArray();

        // Booking types breakdown
        $typeBreakdown = $bookings
            ->groupBy('booking_type')
            ->map(fn ($group) => $group->count())
            ->toArray();

        // Sources breakdown
        $sourceBreakdown = $bookings
            ->groupBy('source')
            ->map(fn ($group) => $group->count())
            ->toArray();

        // Total guests
        $totalGuests = $bookings->sum('adults') + $bookings->sum('children');
        
        // Cancellations
        $cancelledBookings = $bookings->where('status', Booking::STATUS_CANCELLED);
        $cancellationRate = $bookings->count() > 0 
            ? round(($cancelledBookings->count() / $bookings->count()) * 100, 2) 
            : 0;

        // No-shows
        $noShows = $bookings->where('status', Booking::STATUS_NO_SHOW)->count();

        // Average booking value
        $avgBookingValue = $bookings->count() > 0 
            ? round($bookings->avg('total_amount'), 2) 
            : 0;

        // Early check-ins and late check-outs
        $earlyCheckIns = $bookings->filter(fn ($b) => $b->checked_in_at && $b->checked_in_at->lt($b->check_in))->count();
        $lateCheckOuts = $bookings->filter(fn ($b) => $b->checked_out_at && $b->checked_out_at->gt($b->check_out))->count();

        // Daily breakdown
        $dailyBookings = [];
        $current = $start->copy();
        while ($current->lte($end)) {
            $dateStr = $current->format('Y-m-d');
            $dayBookings = $bookings->filter(fn ($b) => $b->check_in->format('Y-m-d') === $dateStr);
            
            $dailyBookings[] = [
                'date' => $dateStr,
                'new_bookings' => $dayBookings->count(),
                'revenue' => $dayBookings->sum('total_amount'),
                'guests' => $dayBookings->sum('adults') + $dayBookings->sum('children'),
            ];
            
            $current->addDay();
        }

        // Repeat guests
        $guestBookingCounts = $bookings->groupBy('guest_id')
            ->map(fn ($group) => $group->count())
            ->filter(fn ($count) => $count > 1)
            ->count();

        return [
            'period' => [
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
            ],
            'summary' => [
                'total_bookings' => $bookings->count(),
                'cancelled_bookings' => $cancelledBookings->count(),
                'cancellation_rate' => $cancellationRate,
                'no_shows' => $noShows,
                'total_guests' => $totalGuests,
                'average_booking_value' => $avgBookingValue,
                'total_revenue' => $bookings->sum('total_amount'),
                'early_check_ins' => $earlyCheckIns,
                'late_check_outs' => $lateCheckOuts,
                'repeat_guests_bookings' => $guestBookingCounts,
            ],
            'status_breakdown' => $statusBreakdown,
            'type_breakdown' => $typeBreakdown,
            'source_breakdown' => $sourceBreakdown,
            'daily_bookings' => $dailyBookings,
        ];
    }

    /**
     * Forecast occupancy.
     */
    public function forecastOccupancy(int $month, int $year): array
    {
        $targetDate = Carbon::createFromDate($year, $month, 1);
        $daysInMonth = $targetDate->daysInMonth;

        // Get historical data for same month in previous years
        $historicalMonths = [];
        for ($i = 1; $i <= 3; $i++) {
            $prevYear = $year - $i;
            $prevMonthStart = Carbon::createFromDate($prevYear, $month, 1);
            $prevMonthEnd = $prevMonthStart->copy()->endOfMonth();

            $bookings = Booking::whereIn('status', [
                Booking::STATUS_CHECKED_IN,
                Booking::STATUS_CHECKED_OUT,
            ])
                ->whereBetween('check_in', [$prevMonthStart, $prevMonthEnd])
                ->get();

            $totalRooms = Room::active()->count();
            $occupiedNights = 0;
            
            foreach ($bookings as $booking) {
                $checkIn = max($booking->check_in, $prevMonthStart);
                $checkOut = min($booking->check_out, $prevMonthEnd);
                $occupiedNights += max(1, $checkIn->diffInDays($checkOut));
            }

            $maxNights = $totalRooms * $daysInMonth;
            $occupancyRate = $maxNights > 0 ? ($occupiedNights / $maxNights) * 100 : 0;

            $historicalMonths[] = [
                'year' => $prevYear,
                'occupancy_rate' => round($occupancyRate, 2),
                'occupied_nights' => $occupiedNights,
            ];
        }

        // Calculate average historical occupancy
        $avgHistoricalOccupancy = count($historicalMonths) > 0
            ? array_sum(array_column($historicalMonths, 'occupancy_rate')) / count($historicalMonths)
            : 0;

        // Apply trend adjustment (simple moving average)
        $trendFactor = 1.0;
        if (count($historicalMonths) >= 2) {
            $recent = $historicalMonths[0]['occupancy_rate'];
            $older = $historicalMonths[count($historicalMonths) - 1]['occupancy_rate'];
            if ($older > 0) {
                $trendFactor = $recent / $older;
            }
        }

        // Calculate forecasted occupancy
        $forecastedOccupancy = $avgHistoricalOccupancy * $trendFactor;
        $forecastedOccupancy = min(100, max(0, $forecastedOccupancy)); // Clamp between 0 and 100

        // Daily forecast
        $totalRooms = Room::active()->count();
        $dailyForecast = [];
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $currentDate = Carbon::createFromDate($year, $month, $day);
            $dayOfWeek = $currentDate->dayOfWeek;
            
            // Weekend adjustment
            $weekendFactor = in_array($dayOfWeek, [0, 6]) ? 1.15 : 1.0;
            
            $dayForecast = $forecastedOccupancy * $weekendFactor;
            $dayForecast = min(100, max(0, $dayForecast));

            $dailyForecast[] = [
                'date' => $currentDate->format('Y-m-d'),
                'day_name' => $currentDate->dayName,
                'is_weekend' => in_array($dayOfWeek, [0, 6]),
                'forecasted_occupancy_rate' => round($dayForecast, 2),
                'estimated_occupied_rooms' => round(($dayForecast / 100) * $totalRooms),
                'estimated_available_rooms' => round($totalRooms * (1 - $dayForecast / 100)),
            ];
        }

        return [
            'forecast' => [
                'month' => $month,
                'year' => $year,
                'month_name' => $targetDate->monthName,
                'days_in_month' => $daysInMonth,
                'total_rooms' => $totalRooms,
                'average_forecasted_occupancy' => round($forecastedOccupancy, 2),
                'estimated_occupied_room_nights' => round(($forecastedOccupancy / 100) * $totalRooms * $daysInMonth),
            ],
            'historical_data' => $historicalMonths,
            'trend_factor' => round($trendFactor, 3),
            'daily_forecast' => $dailyForecast,
        ];
    }

    /**
     * Get dashboard statistics.
     */
    public function getDashboardStats(): array
    {
        $today = Carbon::today();
        $startOfMonth = $today->copy()->startOfMonth();
        $endOfMonth = $today->copy()->endOfMonth();
        $startOfWeek = $today->copy()->startOfWeek();
        $endOfWeek = $today->copy()->endOfWeek();

        // Today's stats
        $todayCheckIns = Booking::whereDate('check_in', $today)
            ->whereIn('status', [Booking::STATUS_PENDING, Booking::STATUS_CONFIRMED])
            ->count();

        $todayCheckOuts = Booking::whereDate('check_out', $today)
            ->where('status', Booking::STATUS_CHECKED_IN)
            ->count();

        // Current occupancy
        $totalRooms = Room::active()->count();
        $occupiedRooms = Booking::where('status', Booking::STATUS_CHECKED_IN)->count();
        $currentOccupancy = $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100, 2) : 0;

        // Monthly stats
        $monthlyBookings = Booking::whereBetween('check_in', [$startOfMonth, $endOfMonth])->count();
        $monthlyRevenue = Booking::whereBetween('check_in', [$startOfMonth, $endOfMonth])
            ->whereIn('status', [Booking::STATUS_CHECKED_IN, Booking::STATUS_CHECKED_OUT])
            ->sum('total_amount');

        // Weekly stats
        $weeklyBookings = Booking::whereBetween('check_in', [$startOfWeek, $endOfWeek])->count();
        $weeklyRevenue = Booking::whereBetween('check_in', [$startOfWeek, $endOfWeek])
            ->whereIn('status', [Booking::STATUS_CHECKED_IN, Booking::STATUS_CHECKED_OUT])
            ->sum('total_amount');

        // Pending actions
        $pendingBookings = Booking::where('status', Booking::STATUS_PENDING)->count();
        $pendingInvoices = Invoice::where('status', 'pending')->count();

        // Recent bookings
        $recentBookings = Booking::with(['guest', 'room'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get()
            ->map(fn ($b) => [
                'id' => $b->id,
                'booking_number' => $b->booking_number,
                'guest_name' => $b->guest?->full_name,
                'room_number' => $b->room?->room_number,
                'check_in' => $b->check_in?->format('d.m.Y'),
                'status' => $b->status,
                'total_amount' => $b->total_amount,
            ])
            ->toArray();

        // Room status breakdown
        $roomStatuses = Room::select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get()
            ->mapWithKeys(fn ($item) => [$item->status => $item->count])
            ->toArray();

        // Revenue comparison (this month vs last month)
        $lastMonthStart = $startOfMonth->copy()->subMonth()->startOfMonth();
        $lastMonthEnd = $startOfMonth->copy()->subMonth()->endOfMonth();
        $lastMonthRevenue = Booking::whereBetween('check_in', [$lastMonthStart, $lastMonthEnd])
            ->whereIn('status', [Booking::STATUS_CHECKED_IN, Booking::STATUS_CHECKED_OUT])
            ->sum('total_amount');

        $revenueChange = $lastMonthRevenue > 0 
            ? round((($monthlyRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100, 2) 
            : 0;

        // Guest stats
        $totalGuests = Guest::count();
        $activeGuests = Guest::where('is_active', true)->count();
        $vipGuests = Guest::where('is_vip', true)->count();

        // Staff stats
        $totalStaff = Staff::count();
        $activeStaff = Staff::where('is_active', true)->count();

        return [
            'today' => [
                'check_ins' => $todayCheckIns,
                'check_outs' => $todayCheckOuts,
                'current_occupancy' => $currentOccupancy,
                'occupied_rooms' => $occupiedRooms,
                'total_rooms' => $totalRooms,
            ],
            'monthly' => [
                'bookings' => $monthlyBookings,
                'revenue' => $monthlyRevenue,
                'revenue_change_percent' => $revenueChange,
            ],
            'weekly' => [
                'bookings' => $weeklyBookings,
                'revenue' => $weeklyRevenue,
            ],
            'pending' => [
                'bookings' => $pendingBookings,
                'invoices' => $pendingInvoices,
            ],
            'recent_bookings' => $recentBookings,
            'room_statuses' => $roomStatuses,
            'guests' => [
                'total' => $totalGuests,
                'active' => $activeGuests,
                'vip' => $vipGuests,
            ],
            'staff' => [
                'total' => $totalStaff,
                'active' => $activeStaff,
            ],
        ];
    }

    /**
     * Generate and store a report.
     */
    public function generateAndStoreReport(
        string $type,
        string $startDate,
        string $endDate,
        ?string $generatedBy = null,
        string $name = null
    ): Report {
        $reportName = $name ?? $this->generateReportName($type, $startDate, $endDate);

        // Create report record
        $report = $this->repository->create([
            'name' => $reportName,
            'type' => $type,
            'parameters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'generated_by' => $generatedBy,
            'status' => 'processing',
        ]);

        try {
            $result = match ($type) {
                Report::TYPE_OCCUPANCY => $this->generateOccupancyReport($startDate, $endDate),
                Report::TYPE_REVENUE => $this->generateRevenueReport($startDate, $endDate),
                Report::TYPE_GUEST => $this->generateGuestReport($startDate, $endDate),
                Report::TYPE_STAFF => $this->generateStaffReport($startDate, $endDate),
                Report::TYPE_FINANCIAL => $this->generateFinancialReport($startDate, $endDate),
                Report::TYPE_BOOKING => $this->generateBookingReport($startDate, $endDate),
                default => throw new \Exception("Unknown report type: {$type}"),
            };

            $report->markAsCompleted($result);

            // Dispatch event
            ReportGenerated::dispatch($report);

            Log::info('Report generated successfully', [
                'report_id' => $report->id,
                'type' => $type,
                'generated_by' => $generatedBy,
            ]);

        } catch (\Exception $e) {
            $report->markAsFailed($e->getMessage());

            Log::error('Failed to generate report', [
                'report_id' => $report->id,
                'type' => $type,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }

        return $report->fresh();
    }

    /**
     * Generate report name.
     */
    protected function generateReportName(string $type, string $startDate, string $endDate): string
    {
        $typeNames = [
            Report::TYPE_OCCUPANCY => 'Отчёт по загрузке',
            Report::TYPE_REVENUE => 'Отчёт по выручке',
            Report::TYPE_GUEST => 'Отчёт по гостям',
            Report::TYPE_STAFF => 'Отчёт по персоналу',
            Report::TYPE_FINANCIAL => 'Финансовый отчёт',
            Report::TYPE_BOOKING => 'Отчёт по бронированиям',
        ];

        $typeName = $typeNames[$type] ?? ucfirst($type);
        $start = Carbon::parse($startDate)->format('d.m.Y');
        $end = Carbon::parse($endDate)->format('d.m.Y');

        return "{$typeName} ({$start} - {$end})";
    }
}