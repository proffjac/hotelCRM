<?php

namespace App\Domains\Booking\Models;

use App\Domains\Finance\Models\Finance;
use App\Domains\Finance\Models\Invoice;
use App\Domains\Guest\Models\Guest;
use App\Domains\Room\Models\Room;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    /**
     * Booking status constants.
     */
    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CHECKED_IN = 'checked_in';
    public const STATUS_CHECKED_OUT = 'checked_out';
    public const STATUS_CANCELLED = 'cancelled';

    /**
     * Booking type constants.
     */
    public const TYPE_DIRECT = 'direct';
    public const TYPE_AGENCY = 'agency';
    public const TYPE_CORPORATE = 'corporate';
    public const TYPE_PHONE = 'phone';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'booking_number',
        'guest_id',
        'room_id',
        'check_in',
        'check_out',
        'adults',
        'children',
        'infants',
        'booking_type',
        'source',
        'agency_name',
        'corporate_id',
        'status',
        'special_requests',
        'internal_notes',
        'confirmed_at',
        'cancelled_at',
        'cancellation_reason',
        'checked_in_at',
        'checked_out_at',
        'total_amount',
        'discount_amount',
        'tax_amount',
        'paid_amount',
        'settings',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'check_in' => 'datetime',
        'check_out' => 'datetime',
        'adults' => 'integer',
        'children' => 'integer',
        'infants' => 'integer',
        'confirmed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'checked_in_at' => 'datetime',
        'checked_out_at' => 'datetime',
        'total_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'settings' => 'array',
    ];

    /**
     * Searchable fields for Elasticsearch.
     *
     * @var array
     */
    protected array $searchable = [
        'booking_number',
        'status',
        'booking_type',
        'source',
    ];

    /**
     * Elasticsearch index name.
     *
     * @var string
     */
    protected string $searchIndex = 'bookings';

    /**
     * Get the guest that owns the booking.
     */
    public function guest(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    /**
     * Get the room assigned to the booking.
     */
    public function room(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * Get the services for this booking.
     */
    public function services(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'booking_services')
            ->withPivot(['quantity', 'price', 'notes'])
            ->withTimestamps();
    }

    /**
     * Get the booking services for this booking.
     */
    public function bookingServices(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BookingService::class);
    }

    /**
     * Get the status history for this booking.
     */
    public function statusHistory(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BookingStatusHistory::class)->orderBy('created_at', 'desc');
    }

    /**
     * Get the invoices for this booking.
     */
    public function invoices(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Get the finances for this booking.
     */
    public function finances(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Finance::class);
    }

    /**
     * Get total guest count.
     */
    public function getTotalGuestsAttribute(): int
    {
        return $this->adults + $this->children + $this->infants;
    }

    /**
     * Get duration in nights.
     */
    public function getNightsAttribute(): int
    {
        return $this->check_in && $this->check_out
            ? $this->check_in->diffInDays($this->check_out)
            : 0;
    }

    /**
     * Get remaining payment amount.
     */
    public function getRemainingAmountAttribute(): float
    {
        return max(0, $this->total_amount - $this->paid_amount);
    }

    /**
     * Check if booking is paid in full.
     */
    public function isFullyPaid(): bool
    {
        return $this->paid_amount >= $this->total_amount;
    }

    /**
     * Check if booking is active (confirmed or checked in).
     */
    public function isActive(): bool
    {
        return in_array($this->status, [self::STATUS_CONFIRMED, self::STATUS_CHECKED_IN]);
    }

    /**
     * Check if booking is currently checked in.
     */
    public function isCheckedIn(): bool
    {
        return $this->status === self::STATUS_CHECKED_IN;
    }

    /**
     * Scope a query to only include pending bookings.
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Scope a query to only include confirmed bookings.
     */
    public function scopeConfirmed($query)
    {
        return $query->where('status', self::STATUS_CONFIRMED);
    }

    /**
     * Scope a query to only include checked in bookings.
     */
    public function scopeCheckedIn($query)
    {
        return $query->where('status', self::STATUS_CHECKED_IN);
    }

    /**
     * Scope a query to only include checked out bookings.
     */
    public function scopeCheckedOut($query)
    {
        return $query->where('status', self::STATUS_CHECKED_OUT);
    }

    /**
     * Scope a query to only include cancelled bookings.
     */
    public function scopeCancelled($query)
    {
        return $query->where('status', self::STATUS_CANCELLED);
    }

    /**
     * Scope a query to filter by booking type.
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('booking_type', $type);
    }

    /**
     * Scope a query to filter by date range.
     */
    public function scopeCheckInBetween($query, $start, $end)
    {
        return $query->whereBetween('check_in', [$start, $end]);
    }

    /**
     * Scope a query to filter by guest.
     */
    public function scopeForGuest($query, string $guestId)
    {
        return $query->where('guest_id', $guestId);
    }

    /**
     * Scope a query to filter by room.
     */
    public function scopeForRoom($query, string $roomId)
    {
        return $query->where('room_id', $roomId);
    }

    /**
     * Scope a query to search by booking number.
     */
    public function scopeSearch($query, string $search)
    {
        return $query->where('booking_number', 'like', "%{$search}%");
    }

    /**
     * Get Elasticsearch document for indexing.
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'booking_number' => $this->booking_number,
            'check_in' => $this->check_in?->toIso8601String(),
            'check_out' => $this->check_out?->toIso8601String(),
            'adults' => $this->adults,
            'children' => $this->children,
            'total_guests' => $this->total_guests,
            'booking_type' => $this->booking_type,
            'source' => $this->source,
            'status' => $this->status,
            'total_amount' => $this->total_amount,
            'is_paid' => $this->isFullyPaid(),
            'guest' => $this->guest?->full_name,
            'guest_id' => $this->guest_id,
            'room' => $this->room?->room_number,
            'room_id' => $this->room_id,
        ];
    }
}