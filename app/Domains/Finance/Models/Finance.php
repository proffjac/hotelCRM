<?php

namespace App\Domains\Finance\Models;

use App\Domains\Booking\Models\Booking;
use App\Domains\Core\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Finance extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    /**
     * Finance type constants.
     */
    public const TYPE_INCOME = 'income';
    public const TYPE_EXPENSE = 'expense';

    /**
     * Payment method constants.
     */
    public const PAYMENT_CASH = 'cash';
    public const PAYMENT_CARD = 'card';
    public const PAYMENT_BANK_TRANSFER = 'bank_transfer';
    public const PAYMENT_ONLINE = 'online';

    /**
     * Payment status constants.
     */
    public const PAYMENT_PENDING = 'pending';
    public const PAYMENT_COMPLETED = 'completed';
    public const PAYMENT_REFUNDED = 'refunded';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'booking_id',
        'invoice_id',
        'user_id',
        'type',
        'category',
        'description',
        'amount',
        'currency',
        'payment_method',
        'payment_status',
        'transaction_id',
        'reference_number',
        'processed_at',
        'refunded_at',
        'refund_reason',
        'metadata',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'amount' => 'decimal:2',
        'processed_at' => 'datetime',
        'refunded_at' => 'datetime',
        'metadata' => 'array',
    ];

    /**
     * Get the booking that owns the finance record.
     */
    public function booking(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * Get the invoice that owns the finance record.
     */
    public function invoice(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * Get the user associated with this finance record.
     */
    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if finance is income.
     */
    public function isIncome(): bool
    {
        return $this->type === self::TYPE_INCOME;
    }

    /**
     * Check if finance is expense.
     */
    public function isExpense(): bool
    {
        return $this->type === self::TYPE_EXPENSE;
    }

    /**
     * Check if payment is completed.
     */
    public function isCompleted(): bool
    {
        return $this->payment_status === self::PAYMENT_COMPLETED;
    }

    /**
     * Check if payment is refunded.
     */
    public function isRefunded(): bool
    {
        return $this->payment_status === self::PAYMENT_REFUNDED;
    }

    /**
     * Scope a query to only include income.
     */
    public function scopeIncome($query)
    {
        return $query->where('type', self::TYPE_INCOME);
    }

    /**
     * Scope a query to only include expenses.
     */
    public function scopeExpense($query)
    {
        return $query->where('type', self::TYPE_EXPENSE);
    }

    /**
     * Scope a query to only include completed payments.
     */
    public function scopeCompleted($query)
    {
        return $query->where('payment_status', self::PAYMENT_COMPLETED);
    }

    /**
     * Scope a query to filter by payment method.
     */
    public function scopeByPaymentMethod($query, string $method)
    {
        return $query->where('payment_method', $method);
    }

    /**
     * Scope a query to filter by category.
     */
    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Scope a query to filter by booking.
     */
    public function scopeForBooking($query, string $bookingId)
    {
        return $query->where('booking_id', $bookingId);
    }

    /**
     * Scope a query to filter by date range.
     */
    public function scopeProcessedBetween($query, $start, $end)
    {
        return $query->whereBetween('processed_at', [$start, $end]);
    }

    /**
     * Scope a query to filter by currency.
     */
    public function scopeInCurrency($query, string $currency)
    {
        return $query->where('currency', $currency);
    }

    /**
     * Mark payment as completed.
     */
    public function complete(): bool
    {
        $this->payment_status = self::PAYMENT_COMPLETED;
        $this->processed_at = now();
        return $this->save();
    }

    /**
     * Refund the payment.
     */
    public function refund(string $reason = null): bool
    {
        $this->payment_status = self::PAYMENT_REFUNDED;
        $this->refunded_at = now();
        $this->refund_reason = $reason;
        return $this->save();
    }
}