<?php

namespace App\Domains\Finance\Repositories;

use App\Domains\Finance\Models\Invoice;
use App\Domains\Finance\Models\InvoiceItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class InvoiceRepository
{
    /**
     * Find invoice by ID.
     */
    public function find(string $id): ?Invoice
    {
        return Invoice::with(['booking', 'items', 'finances'])->find($id);
    }

    /**
     * Find invoice by ID or fail.
     */
    public function findOrFail(string $id): Invoice
    {
        return Invoice::with(['booking', 'items', 'finances'])->findOrFail($id);
    }

    /**
     * Find invoice by number.
     */
    public function findByNumber(string $invoiceNumber): ?Invoice
    {
        return Invoice::where('invoice_number', $invoiceNumber)
            ->with(['booking', 'items', 'finances'])
            ->first();
    }

    /**
     * Get all invoices with pagination.
     */
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = Invoice::with(['booking', 'items', 'finances']);

        $this->applyFilters($query, $filters);

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    /**
     * Get all invoices.
     */
    public function all(array $filters = []): Collection
    {
        $query = Invoice::with(['booking', 'items', 'finances']);

        $this->applyFilters($query, $filters);

        return $query->orderBy('created_at', 'desc')->get();
    }

    /**
     * Create a new invoice.
     */
    public function create(array $data): Invoice
    {
        return DB::transaction(function () use ($data) {
            $items = $data['items'] ?? [];
            unset($data['items']);

            $invoice = Invoice::create($data);

            // Create invoice items
            foreach ($items as $itemData) {
                $itemData['invoice_id'] = $invoice->id;
                InvoiceItem::create($itemData);
            }

            return $invoice->fresh(['booking', 'items']);
        });
    }

    /**
     * Update an invoice.
     */
    public function update(Invoice $invoice, array $data): Invoice
    {
        return DB::transaction(function () use ($invoice, $data) {
            $items = $data['items'] ?? null;
            unset($data['items']);

            $invoice->update($data);

            // Update items if provided
            if ($items !== null) {
                // Delete existing items
                $invoice->items()->delete();

                // Create new items
                foreach ($items as $itemData) {
                    $itemData['invoice_id'] = $invoice->id;
                    InvoiceItem::create($itemData);
                }
            }

            return $invoice->fresh(['booking', 'items', 'finances']);
        });
    }

    /**
     * Delete an invoice.
     */
    public function delete(Invoice $invoice): bool
    {
        return DB::transaction(function () use ($invoice) {
            // Delete items first
            $invoice->items()->delete();

            return $invoice->delete();
        });
    }

    /**
     * Scope for draft invoices.
     */
    public function draft(): Builder
    {
        return Invoice::draft()->with(['booking', 'items', 'finances']);
    }

    /**
     * Scope for issued invoices.
     */
    public function issued(): Builder
    {
        return Invoice::issued()->with(['booking', 'items', 'finances']);
    }

    /**
     * Scope for paid invoices.
     */
    public function paid(): Builder
    {
        return Invoice::paid()->with(['booking', 'items', 'finances']);
    }

    /**
     * Scope for overdue invoices.
     */
    public function overdue(): Builder
    {
        return Invoice::overdue()->with(['booking', 'items', 'finances']);
    }

    /**
     * Scope by booking.
     */
    public function byBooking(string $bookingId): Builder
    {
        return Invoice::forBooking($bookingId)->with(['booking', 'items', 'finances']);
    }

    /**
     * Get invoices by status.
     */
    public function byStatus(string $status): Builder
    {
        return Invoice::where('status', $status)->with(['booking', 'items', 'finances']);
    }

    /**
     * Get invoices by currency.
     */
    public function inCurrency(string $currency): Builder
    {
        return Invoice::inCurrency($currency)->with(['booking', 'items', 'finances']);
    }

    /**
     * Get total amount for a period.
     */
    public function getTotalAmount(
        ?\DateTimeInterface $start = null,
        ?\DateTimeInterface $end = null,
        ?string $status = null
    ): float {
        $query = Invoice::query();

        if ($status) {
            $query->where('status', $status);
        }

        if ($start) {
            $query->where('issue_date', '>=', $start);
        }

        if ($end) {
            $query->where('issue_date', '<=', $end);
        }

        return (float) $query->sum('total');
    }

    /**
     * Get total paid amount for a period.
     */
    public function getTotalPaid(
        ?\DateTimeInterface $start = null,
        ?\DateTimeInterface $end = null
    ): float {
        $query = Invoice::paid();

        if ($start) {
            $query->where('paid_date', '>=', $start);
        }

        if ($end) {
            $query->where('paid_date', '<=', $end);
        }

        return (float) $query->sum('total');
    }

    /**
     * Get outstanding amount.
     */
    public function getOutstandingAmount(): float
    {
        return (float) Invoice::whereIn('status', [Invoice::STATUS_ISSUED, Invoice::STATUS_OVERDUE])
            ->sum('total');
    }

    /**
     * Get overdue invoices count.
     */
    public function getOverdueCount(): int
    {
        return Invoice::overdue()->count();
    }

    /**
     * Generate next invoice number.
     */
    public function generateInvoiceNumber(): string
    {
        $prefix = 'INV';
        $year = now()->format('Y');
        $month = now()->format('m');

        // Get last invoice number for this month
        $lastInvoice = Invoice::where('invoice_number', 'like', "{$prefix}{$year}{$month}%")
            ->orderBy('invoice_number', 'desc')
            ->first();

        if ($lastInvoice) {
            // Extract the sequence number and increment
            $lastSequence = (int) substr($lastInvoice->invoice_number, -4);
            $sequence = str_pad($lastSequence + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $sequence = '0001';
        }

        return "{$prefix}{$year}{$month}{$sequence}";
    }

    /**
     * Mark invoice as paid.
     */
    public function markAsPaid(Invoice $invoice, array $paymentData = []): Invoice
    {
        return DB::transaction(function () use ($invoice, $paymentData) {
            $invoice->status = Invoice::STATUS_PAID;
            $invoice->paid_date = now();
            
            if (isset($paymentData['notes'])) {
                $invoice->notes = $paymentData['notes'];
            }
            
            $invoice->save();

            return $invoice->fresh(['booking', 'items', 'finances']);
        });
    }

    /**
     * Issue an invoice (change status from draft to issued).
     */
    public function issue(Invoice $invoice, ?\DateTimeInterface $dueDate = null): Invoice
    {
        return DB::transaction(function () use ($invoice, $dueDate) {
            $invoice->status = Invoice::STATUS_ISSUED;
            $invoice->issue_date = now();
            
            if ($dueDate) {
                $invoice->due_date = $dueDate;
            } else {
                // Default due date is 14 days from now
                $invoice->due_date = now()->addDays(14);
            }
            
            $invoice->save();

            return $invoice->fresh(['booking', 'items', 'finances']);
        });
    }

    /**
     * Cancel an invoice.
     */
    public function cancel(Invoice $invoice, ?string $reason = null): Invoice
    {
        return DB::transaction(function () use ($invoice, $reason) {
            $invoice->status = Invoice::STATUS_CANCELLED;
            
            if ($reason) {
                $notes = $invoice->notes ?? '';
                $invoice->notes = $notes . "\nCancellation reason: {$reason}";
            }
            
            $invoice->save();

            return $invoice->fresh(['booking', 'items', 'finances']);
        });
    }

    /**
     * Add item to invoice.
     */
    public function addItem(Invoice $invoice, array $itemData): InvoiceItem
    {
        return DB::transaction(function () use ($invoice, $itemData) {
            $itemData['invoice_id'] = $invoice->id;
            $item = InvoiceItem::create($itemData);

            // Recalculate invoice totals
            $this->recalculateTotals($invoice);

            return $item;
        });
    }

    /**
     * Remove item from invoice.
     */
    public function removeItem(Invoice $invoice, string $itemId): bool
    {
        return DB::transaction(function () use ($invoice, $itemId) {
            $item = $invoice->items()->find($itemId);
            
            if (!$item) {
                return false;
            }

            $item->delete();

            // Recalculate invoice totals
            $this->recalculateTotals($invoice);

            return true;
        });
    }

    /**
     * Recalculate invoice totals.
     */
    public function recalculateTotals(Invoice $invoice): Invoice
    {
        $items = $invoice->items;

        $subtotal = $items->sum('total');
        $taxAmount = $items->sum('tax_amount');
        $discountAmount = $items->sum('discount_amount');
        $total = $subtotal + $taxAmount - $discountAmount;

        $invoice->subtotal = $subtotal;
        $invoice->tax_amount = $taxAmount;
        $invoice->discount_amount = $discountAmount;
        $invoice->total = $total;
        $invoice->save();

        return $invoice;
    }

    /**
     * Apply filters to query.
     */
    protected function applyFilters(Builder $query, array $filters): void
    {
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['booking_id'])) {
            $query->where('booking_id', $filters['booking_id']);
        }

        if (isset($filters['currency'])) {
            $query->where('currency', $filters['currency']);
        }

        if (isset($filters['min_total'])) {
            $query->where('total', '>=', $filters['min_total']);
        }

        if (isset($filters['max_total'])) {
            $query->where('total', '<=', $filters['max_total']);
        }

        if (isset($filters['issue_date_from'])) {
            $query->where('issue_date', '>=', $filters['issue_date_from']);
        }

        if (isset($filters['issue_date_to'])) {
            $query->where('issue_date', '<=', $filters['issue_date_to']);
        }

        if (isset($filters['due_date_from'])) {
            $query->where('due_date', '>=', $filters['due_date_from']);
        }

        if (isset($filters['due_date_to'])) {
            $query->where('due_date', '<=', $filters['due_date_to']);
        }

        if (isset($filters['paid_date_from'])) {
            $query->where('paid_date', '>=', $filters['paid_date_from']);
        }

        if (isset($filters['paid_date_to'])) {
            $query->where('paid_date', '<=', $filters['paid_date_to']);
        }

        if (isset($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%");
            });
        }
    }
}