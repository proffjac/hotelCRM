<?php

namespace App\Domains\Finance\Services;

use App\Domains\Booking\Models\Booking;
use App\Domains\Finance\Events\InvoiceGenerated;
use App\Domains\Finance\Events\InvoicePaid;
use App\Domains\Finance\Events\PaymentReceived;
use App\Domains\Finance\Events\PaymentRefunded;
use App\Domains\Finance\Models\Finance;
use App\Domains\Finance\Models\Invoice;
use App\Domains\Finance\Models\InvoiceItem;
use App\Domains\Finance\Repositories\FinanceRepository;
use App\Domains\Finance\Repositories\InvoiceRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class FinanceService
{
    public function __construct(
        protected FinanceRepository $financeRepository,
        protected InvoiceRepository $invoiceRepository
    ) {}

    /**
     * Create a finance entry.
     */
    public function createFinanceEntry(array $data): Finance
    {
        return DB::transaction(function () use ($data) {
            // Generate transaction ID if not provided
            if (!isset($data['transaction_id'])) {
                $data['transaction_id'] = $this->generateTransactionId();
            }

            // Set processed at if not provided and status is completed
            if (!isset($data['processed_at']) && ($data['payment_status'] ?? null) === Finance::PAYMENT_COMPLETED) {
                $data['processed_at'] = now();
            }

            $finance = $this->financeRepository->create($data);

            Log::info('Finance entry created', [
                'finance_id' => $finance->id,
                'type' => $finance->type,
                'amount' => $finance->amount,
            ]);

            return $finance;
        });
    }

    /**
     * Process a payment for a booking.
     */
    public function processPayment(
        string $bookingId,
        string $method,
        float $amount,
        ?string $invoiceId = null,
        ?string $userId = null,
        array $metadata = []
    ): Finance {
        return DB::transaction(function () use ($bookingId, $method, $amount, $invoiceId, $userId, $metadata) {
            // Verify booking exists
            $booking = Booking::findOrFail($bookingId);

            // Create finance entry
            $finance = $this->financeRepository->create([
                'booking_id' => $bookingId,
                'invoice_id' => $invoiceId,
                'user_id' => $userId,
                'type' => Finance::TYPE_INCOME,
                'category' => 'booking_payment',
                'description' => "Payment for booking {$booking->booking_number}",
                'amount' => $amount,
                'currency' => $booking->currency ?? 'USD',
                'payment_method' => $method,
                'payment_status' => Finance::PAYMENT_COMPLETED,
                'transaction_id' => $this->generateTransactionId(),
                'processed_at' => now(),
                'metadata' => $metadata,
            ]);

            // Update booking paid amount
            $booking->paid_amount = ($booking->paid_amount ?? 0) + $amount;
            $booking->save();

            // Dispatch event
            PaymentReceived::dispatch($finance, $amount, $method, $metadata);

            Log::info('Payment processed', [
                'finance_id' => $finance->id,
                'booking_id' => $bookingId,
                'amount' => $amount,
                'method' => $method,
            ]);

            return $finance;
        });
    }

    /**
     * Refund a payment.
     */
    public function refundPayment(string $financeId, float $amount, string $reason, ?string $userId = null): Finance
    {
        return DB::transaction(function () use ($financeId, $amount, $reason, $userId) {
            $originalFinance = $this->financeRepository->findOrFail($financeId);

            // Create refund entry
            $refundFinance = $this->financeRepository->create([
                'booking_id' => $originalFinance->booking_id,
                'invoice_id' => $originalFinance->invoice_id,
                'user_id' => $userId,
                'type' => Finance::TYPE_EXPENSE,
                'category' => 'refund',
                'description' => "Refund for transaction {$originalFinance->transaction_id}",
                'amount' => $amount,
                'currency' => $originalFinance->currency,
                'payment_method' => $originalFinance->payment_method,
                'payment_status' => Finance::PAYMENT_COMPLETED,
                'transaction_id' => $this->generateTransactionId(),
                'reference_number' => $originalFinance->reference_number,
                'processed_at' => now(),
                'refunded_at' => now(),
                'refund_reason' => $reason,
                'metadata' => [
                    'original_finance_id' => $originalFinance->id,
                    'refund_reason' => $reason,
                ],
            ]);

            // Mark original as refunded
            $originalFinance->refund($reason);

            // Update booking paid amount
            if ($originalFinance->booking_id) {
                $booking = Booking::find($originalFinance->booking_id);
                if ($booking) {
                    $booking->paid_amount = max(0, ($booking->paid_amount ?? 0) - $amount);
                    $booking->save();
                }
            }

            // Dispatch event
            PaymentRefunded::dispatch($refundFinance, $amount, $reason, [
                'original_finance_id' => $originalFinance->id,
            ]);

            Log::info('Payment refunded', [
                'refund_finance_id' => $refundFinance->id,
                'original_finance_id' => $financeId,
                'amount' => $amount,
                'reason' => $reason,
            ]);

            return $refundFinance;
        });
    }

    /**
     * Generate an invoice for a booking.
     */
    public function generateInvoice(string $bookingId, ?array $items = null, ?array $options = []): Invoice
    {
        return DB::transaction(function () use ($bookingId, $items, $options) {
            $booking = Booking::with(['guest', 'room'])->findOrFail($bookingId);

            // Generate invoice number
            $invoiceNumber = $this->invoiceRepository->generateInvoiceNumber();

            // Calculate totals from items or booking
            if ($items) {
                $subtotal = 0;
                $taxAmount = 0;
                $discountAmount = 0;

                foreach ($items as $item) {
                    $itemSubtotal = ($item['quantity'] ?? 1) * ($item['unit_price'] ?? 0);
                    $itemTax = $itemSubtotal * (($item['tax_rate'] ?? 0) / 100);
                    $itemDiscount = $item['discount_amount'] ?? 0;

                    $subtotal += $itemSubtotal;
                    $taxAmount += $itemTax;
                    $discountAmount += $itemDiscount;
                }

                $total = $subtotal + $taxAmount - $discountAmount;
            } else {
                // Calculate from booking
                $subtotal = $booking->total_amount - $booking->tax_amount;
                $taxAmount = $booking->tax_amount ?? 0;
                $discountAmount = $booking->discount_amount ?? 0;
                $total = $booking->total_amount;
            }

            // Create invoice
            $invoice = Invoice::create([
                'booking_id' => $bookingId,
                'invoice_number' => $invoiceNumber,
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'discount_amount' => $discountAmount,
                'total' => $total,
                'currency' => $booking->currency ?? 'USD',
                'status' => Invoice::STATUS_DRAFT,
                'issue_date' => now(),
                'due_date' => $options['due_date'] ?? now()->addDays(14),
                'notes' => $options['notes'] ?? null,
                'terms' => $options['terms'] ?? null,
                'settings' => $options['settings'] ?? [],
            ]);

            // Create invoice items
            $invoiceItems = $items ?? [
                [
                    'description' => "Accommodation - Room {$booking->room->room_number}",
                    'quantity' => $booking->nights ?? 1,
                    'unit_price' => $subtotal / ($booking->nights ?? 1),
                    'total' => $subtotal,
                    'tax_rate' => 18,
                    'tax_amount' => $taxAmount,
                ],
            ];

            foreach ($invoiceItems as $index => $itemData) {
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'description' => $itemData['description'],
                    'quantity' => $itemData['quantity'] ?? 1,
                    'unit_price' => $itemData['unit_price'] ?? 0,
                    'total' => $itemData['total'] ?? 0,
                    'tax_rate' => $itemData['tax_rate'] ?? 0,
                    'tax_amount' => $itemData['tax_amount'] ?? 0,
                    'discount_amount' => $itemData['discount_amount'] ?? 0,
                    'sort_order' => $itemData['sort_order'] ?? $index,
                    'metadata' => $itemData['metadata'] ?? null,
                ]);
            }

            // Dispatch event
            InvoiceGenerated::dispatch($invoice, $invoiceItems, [
                'booking_number' => $booking->booking_number,
                'guest_name' => $booking->guest?->full_name,
            ]);

            Log::info('Invoice generated', [
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoiceNumber,
                'booking_id' => $bookingId,
                'total' => $total,
            ]);

            return $invoice->fresh(['booking', 'items']);
        });
    }

    /**
     * Mark an invoice as paid.
     */
    public function markInvoiceAsPaid(string $invoiceId, array $paymentData = []): Invoice
    {
        return DB::transaction(function () use ($invoiceId, $paymentData) {
            $invoice = $this->invoiceRepository->findOrFail($invoiceId);

            $paidAmount = $paymentData['amount'] ?? $invoice->remaining_amount;
            $paymentMethod = $paymentData['payment_method'] ?? 'cash';

            // Create finance entry for the payment
            $finance = $this->financeRepository->create([
                'booking_id' => $invoice->booking_id,
                'invoice_id' => $invoiceId,
                'user_id' => $paymentData['user_id'] ?? null,
                'type' => Finance::TYPE_INCOME,
                'category' => 'invoice_payment',
                'description' => "Payment for invoice {$invoice->invoice_number}",
                'amount' => $paidAmount,
                'currency' => $invoice->currency,
                'payment_method' => $paymentMethod,
                'payment_status' => Finance::PAYMENT_COMPLETED,
                'transaction_id' => $this->generateTransactionId(),
                'reference_number' => $invoice->invoice_number,
                'processed_at' => now(),
                'metadata' => $paymentData['metadata'] ?? [],
            ]);

            // Check if invoice is now fully paid
            $isFullyPaid = ($invoice->paid_amount + $paidAmount) >= $invoice->total;

            if ($isFullyPaid) {
                $this->invoiceRepository->markAsPaid($invoice, $paymentData);
            } else {
                // Update invoice notes if partial payment
                if (isset($paymentData['notes'])) {
                    $invoice->notes = ($invoice->notes ?? '') . "\n" . $paymentData['notes'];
                    $invoice->save();
                }
            }

            // Update booking paid amount
            if ($invoice->booking_id) {
                $booking = Booking::find($invoice->booking_id);
                if ($booking) {
                    $booking->paid_amount = ($booking->paid_amount ?? 0) + $paidAmount;
                    $booking->save();
                }
            }

            // Dispatch event
            InvoicePaid::dispatch($invoice, $paidAmount, $paymentMethod, $paymentData);

            Log::info('Invoice marked as paid', [
                'invoice_id' => $invoiceId,
                'paid_amount' => $paidAmount,
                'is_fully_paid' => $isFullyPaid,
            ]);

            return $invoice->fresh(['booking', 'items', 'finances']);
        });
    }

    /**
     * Get revenue report for a date range.
     */
    public function getRevenueReport(
        \DateTimeInterface $startDate,
        \DateTimeInterface $endDate,
        ?string $groupBy = 'day'
    ): array {
        $finances = $this->financeRepository
            ->completed()
            ->byDateRange($startDate, $endDate)
            ->get();

        $income = $finances->where('type', Finance::TYPE_INCOME);
        $expenses = $finances->where('type', Finance::TYPE_EXPENSE);

        $totalIncome = $income->sum('amount');
        $totalExpenses = $expenses->sum('amount');
        $netProfit = $totalIncome - $totalExpenses;

        // Group by period
        $groupedIncome = $income->groupBy(function ($item) use ($groupBy) {
            return $this->groupDate($item->processed_at, $groupBy);
        })->map(fn($items) => $items->sum('amount'));

        $groupedExpenses = $expenses->groupBy(function ($item) use ($groupBy) {
            return $this->groupDate($item->processed_at, $groupBy);
        })->map(fn($items) => $items->sum('amount'));

        // Payment method breakdown
        $byPaymentMethod = $income->groupBy('payment_method')->map(fn($items) => [
            'count' => $items->count(),
            'total' => $items->sum('amount'),
        ]);

        // Category breakdown
        $byCategory = $income->groupBy('category')->map(fn($items) => [
            'count' => $items->count(),
            'total' => $items->sum('amount'),
        ]);

        return [
            'period' => [
                'start' => $startDate->format('Y-m-d'),
                'end' => $endDate->format('Y-m-d'),
            ],
            'summary' => [
                'total_income' => $totalIncome,
                'total_expenses' => $totalExpenses,
                'net_profit' => $netProfit,
                'transaction_count' => $finances->count(),
            ],
            'by_period' => [
                'income' => $groupedIncome->toArray(),
                'expenses' => $groupedExpenses->toArray(),
            ],
            'by_payment_method' => $byPaymentMethod->toArray(),
            'by_category' => $byCategory->toArray(),
        ];
    }

    /**
     * Get daily statistics for a specific date.
     */
    public function getDailyStats(\DateTimeInterface $date): array
    {
        $startOfDay = Carbon::parse($date)->startOfDay();
        $endOfDay = Carbon::parse($date)->endOfDay();

        $finances = $this->financeRepository
            ->completed()
            ->where('processed_at', '>=', $startOfDay)
            ->where('processed_at', '<=', $endOfDay)
            ->get();

        $income = $finances->where('type', Finance::TYPE_INCOME);
        $expenses = $finances->where('type', Finance::TYPE_EXPENSE);

        // Transactions by hour
        $byHour = $finances->groupBy(function ($item) {
            return Carbon::parse($item->processed_at)->format('H');
        })->map(fn($items) => [
            'count' => $items->count(),
            'total' => $items->sum('amount'),
        ]);

        // Invoices
        $invoices = $this->invoiceRepository
            ->where('issue_date', '>=', $startOfDay)
            ->where('issue_date', '<=', $endOfDay)
            ->get();

        return [
            'date' => $date->format('Y-m-d'),
            'summary' => [
                'total_income' => $income->sum('amount'),
                'total_expenses' => $expenses->sum('amount'),
                'net_profit' => $income->sum('amount') - $expenses->sum('amount'),
                'transaction_count' => $finances->count(),
            ],
            'by_hour' => $byHour->toArray(),
            'by_payment_method' => $income->groupBy('payment_method')->map(fn($items) => [
                'count' => $items->count(),
                'total' => $items->sum('amount'),
            ])->toArray(),
            'invoices' => [
                'issued' => $invoices->where('status', Invoice::STATUS_ISSUED)->count(),
                'paid' => $invoices->where('status', Invoice::STATUS_PAID)->count(),
                'total_amount' => $invoices->sum('total'),
            ],
            'pending_payments' => $this->financeRepository->pending()->count(),
        ];
    }

    /**
     * Calculate occupancy cost for a booking.
     */
    public function calculateOccupancyCost(string $bookingId): array
    {
        $booking = Booking::with(['room', 'room.category'])->findOrFail($bookingId);

        $checkIn = Carbon::parse($booking->check_in);
        $checkOut = Carbon::parse($booking->check_out);
        $nights = $checkIn->diffInDays($checkOut);

        $roomRate = $booking->room?->category?->base_price ?? 0;
        $roomCost = $roomRate * $nights;

        // Additional costs
        $additionalCosts = [];
        $additionalTotal = 0;

        // Services
        foreach ($booking->services as $service) {
            $serviceCost = $service->pivot->price * $service->pivot->quantity;
            $additionalCosts[] = [
                'description' => $service->name,
                'type' => 'service',
                'cost' => $serviceCost,
            ];
            $additionalTotal += $serviceCost;
        }

        // Calculate taxes
        $taxableAmount = $roomCost + $additionalTotal - ($booking->discount_amount ?? 0);
        $taxAmount = $taxableAmount * 0.18; // 18% tax

        // Total cost
        $totalCost = $taxableAmount + $taxAmount;

        return [
            'booking_id' => $bookingId,
            'booking_number' => $booking->booking_number,
            'room_cost' => [
                'nights' => $nights,
                'rate_per_night' => $roomRate,
                'subtotal' => $roomCost,
            ],
            'additional_costs' => $additionalCosts,
            'discount' => $booking->discount_amount ?? 0,
            'subtotal' => $roomCost + $additionalTotal,
            'tax_rate' => 18,
            'tax_amount' => $taxAmount,
            'total_cost' => $totalCost,
            'paid_amount' => $booking->paid_amount ?? 0,
            'remaining_balance' => max(0, $totalCost - ($booking->paid_amount ?? 0)),
        ];
    }

    /**
     * Generate a unique transaction ID.
     */
    protected function generateTransactionId(): string
    {
        return 'TXN-' . strtoupper(Str::random(12)) . '-' . now()->format('Ymd');
    }

    /**
     * Group date by period.
     */
    protected function groupDate(Carbon $date, string $groupBy): string
    {
        return match ($groupBy) {
            'hour' => $date->format('Y-m-d H:00'),
            'day' => $date->format('Y-m-d'),
            'week' => $date->format('Y-W'),
            'month' => $date->format('Y-m'),
            default => $date->format('Y-m-d'),
        };
    }
}