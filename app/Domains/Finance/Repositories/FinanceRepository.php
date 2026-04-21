<?php

namespace App\Domains\Finance\Repositories;

use App\Domains\Finance\Models\Finance;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class FinanceRepository
{
    /**
     * Find finance by ID.
     */
    public function find(string $id): ?Finance
    {
        return Finance::with(['booking', 'invoice', 'user'])->find($id);
    }

    /**
     * Find finance by ID or fail.
     */
    public function findOrFail(string $id): Finance
    {
        return Finance::with(['booking', 'invoice', 'user'])->findOrFail($id);
    }

    /**
     * Find by transaction ID.
     */
    public function findByTransactionId(string $transactionId): ?Finance
    {
        return Finance::where('transaction_id', $transactionId)->first();
    }

    /**
     * Find by reference number.
     */
    public function findByReferenceNumber(string $referenceNumber): ?Finance
    {
        return Finance::where('reference_number', $referenceNumber)->first();
    }

    /**
     * Get all finances with pagination.
     */
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = Finance::with(['booking', 'invoice', 'user']);

        $this->applyFilters($query, $filters);

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    /**
     * Get all finances.
     */
    public function all(array $filters = []): Collection
    {
        $query = Finance::with(['booking', 'invoice', 'user']);

        $this->applyFilters($query, $filters);

        return $query->orderBy('created_at', 'desc')->get();
    }

    /**
     * Create a new finance record.
     */
    public function create(array $data): Finance
    {
        return DB::transaction(function () use ($data) {
            $finance = Finance::create($data);

            return $finance->fresh(['booking', 'invoice', 'user']);
        });
    }

    /**
     * Update a finance record.
     */
    public function update(Finance $finance, array $data): Finance
    {
        return DB::transaction(function () use ($finance, $data) {
            $finance->update($data);

            return $finance->fresh(['booking', 'invoice', 'user']);
        });
    }

    /**
     * Delete a finance record.
     */
    public function delete(Finance $finance): bool
    {
        return DB::transaction(function () use ($finance) {
            return $finance->delete();
        });
    }

    /**
     * Scope by type (income/expense).
     */
    public function byType(string $type): Builder
    {
        return Finance::byType($type)->with(['booking', 'invoice', 'user']);
    }

    /**
     * Scope by category.
     */
    public function byCategory(string $category): Builder
    {
        return Finance::byCategory($category)->with(['booking', 'invoice', 'user']);
    }

    /**
     * Scope by payment method.
     */
    public function byPaymentMethod(string $method): Builder
    {
        return Finance::byPaymentMethod($method)->with(['booking', 'invoice', 'user']);
    }

    /**
     * Scope by payment status.
     */
    public function byStatus(string $status): Builder
    {
        return Finance::where('payment_status', $status)->with(['booking', 'invoice', 'user']);
    }

    /**
     * Scope by date range.
     */
    public function byDateRange(\DateTimeInterface $start, \DateTimeInterface $end): Builder
    {
        return Finance::processedBetween($start, $end)->with(['booking', 'invoice', 'user']);
    }

    /**
     * Scope for pending payments.
     */
    public function pending(): Builder
    {
        return Finance::where('payment_status', Finance::PAYMENT_PENDING)
            ->with(['booking', 'invoice', 'user']);
    }

    /**
     * Get finances for a booking.
     */
    public function forBooking(string $bookingId): Builder
    {
        return Finance::forBooking($bookingId)->with(['booking', 'invoice', 'user']);
    }

    /**
     * Get finances for an invoice.
     */
    public function forInvoice(string $invoiceId): Builder
    {
        return Finance::where('invoice_id', $invoiceId)->with(['booking', 'invoice', 'user']);
    }

    /**
     * Get income finances.
     */
    public function income(): Builder
    {
        return Finance::income()->with(['booking', 'invoice', 'user']);
    }

    /**
     * Get expense finances.
     */
    public function expense(): Builder
    {
        return Finance::expense()->with(['booking', 'invoice', 'user']);
    }

    /**
     * Get completed finances.
     */
    public function completed(): Builder
    {
        return Finance::completed()->with(['booking', 'invoice', 'user']);
    }

    /**
     * Get total income for a period.
     */
    public function getTotalIncome(
        ?\DateTimeInterface $start = null,
        ?\DateTimeInterface $end = null
    ): float {
        $query = Finance::income()->completed();

        if ($start && $end) {
            $query->processedBetween($start, $end);
        }

        return (float) $query->sum('amount');
    }

    /**
     * Get total expenses for a period.
     */
    public function getTotalExpenses(
        ?\DateTimeInterface $start = null,
        ?\DateTimeInterface $end = null
    ): float {
        $query = Finance::expense()->completed();

        if ($start && $end) {
            $query->processedBetween($start, $end);
        }

        return (float) $query->sum('amount');
    }

    /**
     * Get net profit for a period.
     */
    public function getNetProfit(
        ?\DateTimeInterface $start = null,
        ?\DateTimeInterface $end = null
    ): float {
        return $this->getTotalIncome($start, $end) - $this->getTotalExpenses($start, $end);
    }

    /**
     * Get finances grouped by category.
     */
    public function getByCategory(
        ?\DateTimeInterface $start = null,
        ?\DateTimeInterface $end = null
    ): array {
        $query = Finance::with(['booking', 'invoice', 'user']);

        if ($start && $end) {
            $query->processedBetween($start, $end);
        }

        return $query->get()->groupBy('category')->map(function ($items) {
            return [
                'count' => $items->count(),
                'total' => $items->sum('amount'),
            ];
        })->toArray();
    }

    /**
     * Get finances grouped by payment method.
     */
    public function getByPaymentMethod(
        ?\DateTimeInterface $start = null,
        ?\DateTimeInterface $end = null
    ): array {
        $query = Finance::with(['booking', 'invoice', 'user']);

        if ($start && $end) {
            $query->processedBetween($start, $end);
        }

        return $query->get()->groupBy('payment_method')->map(function ($items) {
            return [
                'count' => $items->count(),
                'total' => $items->sum('amount'),
            ];
        })->toArray();
    }

    /**
     * Apply filters to query.
     */
    protected function applyFilters(Builder $query, array $filters): void
    {
        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (isset($filters['payment_method'])) {
            $query->where('payment_method', $filters['payment_method']);
        }

        if (isset($filters['payment_status'])) {
            $query->where('payment_status', $filters['payment_status']);
        }

        if (isset($filters['booking_id'])) {
            $query->where('booking_id', $filters['booking_id']);
        }

        if (isset($filters['invoice_id'])) {
            $query->where('invoice_id', $filters['invoice_id']);
        }

        if (isset($filters['currency'])) {
            $query->where('currency', $filters['currency']);
        }

        if (isset($filters['min_amount'])) {
            $query->where('amount', '>=', $filters['min_amount']);
        }

        if (isset($filters['max_amount'])) {
            $query->where('amount', '<=', $filters['max_amount']);
        }

        if (isset($filters['start_date'])) {
            $query->where('processed_at', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->where('processed_at', '<=', $filters['end_date']);
        }

        if (isset($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhere('reference_number', 'like', "%{$search}%")
                  ->orWhere('transaction_id', 'like', "%{$search}%");
            });
        }
    }
}