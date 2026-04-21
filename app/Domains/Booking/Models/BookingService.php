<?php

namespace App\Domains\Booking\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BookingService extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'booking_id',
        'service_id',
        'quantity',
        'price',
        'notes',
        'scheduled_at',
        'performed_at',
        'performed_by',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'quantity' => 'integer',
        'price' => 'decimal:2',
        'scheduled_at' => 'datetime',
        'performed_at' => 'datetime',
    ];

    /**
     * Get the booking that owns the service.
     */
    public function booking(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * Get the service for this booking service.
     */
    public function service(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Get total price for this booking service.
     */
    public function getTotalPriceAttribute(): float
    {
        return $this->quantity * $this->price;
    }

    /**
     * Check if service is performed.
     */
    public function isPerformed(): bool
    {
        return $this->performed_at !== null;
    }

    /**
     * Check if service is scheduled.
     */
    public function isScheduled(): bool
    {
        return $this->scheduled_at !== null && !$this->isPerformed();
    }

    /**
     * Mark service as performed.
     */
    public function markAsPerformed(string $performedBy = null): bool
    {
        $this->performed_at = now();
        if ($performedBy) {
            $this->performed_by = $performedBy;
        }
        return $this->save();
    }

    /**
     * Scope a query to only include scheduled services.
     */
    public function scopeScheduled($query)
    {
        return $query->whereNotNull('scheduled_at')
            ->whereNull('performed_at');
    }

    /**
     * Scope a query to only include performed services.
     */
    public function scopePerformed($query)
    {
        return $query->whereNotNull('performed_at');
    }

    /**
     * Scope a query to filter by service.
     */
    public function scopeForService($query, string $serviceId)
    {
        return $query->where('service_id', $serviceId);
    }

    /**
     * Scope a query to filter by booking.
     */
    public function scopeForBooking($query, string $bookingId)
    {
        return $query->where('booking_id', $bookingId);
    }

    /**
     * Scope a query to filter by scheduled date.
     */
    public function scopeScheduledOn($query, $date)
    {
        return $query->whereDate('scheduled_at', $date);
    }
}