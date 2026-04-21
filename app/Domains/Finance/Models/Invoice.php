<?php

namespace App\Domains\Finance\Models;

use App\Domains\Booking\Models\Booking;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    /**
     * Invoice status constants.
     */
    public const STATUS_DRAFT = 'draft';
    public const STATUS_ISSUED = 'issued';
    public const STATUS_PAID = 'paid';
    public const STATUS_OVERDUE = 'overdue';
    public const STATUS_CANCELLED = 'cancelled';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'booking_id',
        'invoice_number',
        'subtotal',
        'tax_amount',
        'discount_amount',
        'total',
        'currency',
        'status',
        'issue_date',
        'due_date',
        'paid_date',
        'notes',
        'terms',
        'settings',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total' => 'decimal:2',
        'issue_date' => 'date',
        'due_date' => 'date',
        'paid_date' => 'date',
        'settings' => 'array',
    ];

    /**
     * Get the booking that owns the invoice.
     */
    public function booking(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * Get the items for this invoice.
     */
    public function items(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    /**
     * Get finances related to this invoice.
     */
    public function finances(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Finance::class);
    }

    /**
     * Get the total amount paid for this invoice.
     */
    public function getPaidAmountAttribute(): float
    {
        return $this->finances()
            ->where('type', Finance::TYPE_INCOME)
            ->where('payment_status', Finance::PAYMENT_COMPLETED)
            ->sum('amount');
    }

    /**
     * Get remaining amount to be paid.
     */
    public function getRemainingAmountAttribute(): float
    {
        return max(0, $this->total - $this->paid_amount);
    }

    /**
     * Check if invoice is fully paid.
     */
    public function isFullyPaid(): bool
    {
        return $this->paid_amount >= $this->total;
    }

    /**
     * Check if invoice is overdue.
     */
    public function isOverdue(): bool
    {
        return !$this->isFullyPaid() && 
               $this->due_date && 
               $this->due_date->isPast();
    }

    /**
     * Scope a query to only include draft invoices.
     */
    public function scopeDraft($query)
    {
        return $query->where('status', self::STATUS_DRAFT);
    }

    /**
     * Scope a query to only include issued invoices.
     */
    public function scopeIssued($query)
    {
        return $query->where('status', self::STATUS_ISSUED);
    }

    /**
     * Scope a query to only include paid invoices.
     */
    public function scopePaid($query)
    {
        return $query->where('status', self::STATUS_PAID);
    }

    /**
     * Scope a query to only include overdue invoices.
     */
    public function scopeOverdue($query)
    {
        return $query->where('status', self::STATUS_OVERDUE)
            ->orWhere(function ($q) {
                $q->whereIn('status', [self::STATUS_ISSUED])
                  ->where('due_date', '<', now());
            });
    }

    /**
     * Scope a query to filter by booking.
     */
    public function scopeForBooking($query, string $bookingId)
    {
        return $query->where('booking_id', $bookingId);
    }

    /**
     * Scope a query to filter by currency.
     */
    public function scopeInCurrency($query, string $currency)
    {
        return $query->where('currency', $currency);
    }

    /**
     * Mark invoice as paid.
     */
    public function markAsPaid(): bool
    {
        $this->status = self::STATUS_PAID;
        $this->paid_date = now();
        return $this->save();
    }

    /**
     * Mark invoice as cancelled.
     */
    public function cancel(): bool
    {
        $this->status = self::STATUS_CANCELLED;
        return $this->save();
    }
}