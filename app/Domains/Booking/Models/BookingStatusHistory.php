<?php

namespace App\Domains\Booking\Models;

use App\Domains\Core\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BookingStatusHistory extends Model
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
        'from_status',
        'to_status',
        'changed_by',
        'changed_at',
        'notes',
        'metadata',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'changed_at' => 'datetime',
        'metadata' => 'array',
    ];

    /**
     * Get the booking that owns the status history.
     */
    public function booking(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * Get the user who changed the status.
     */
    public function changedByUser(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    /**
     * Scope a query to filter by from status.
     */
    public function scopeFromStatus($query, string $status)
    {
        return $query->where('from_status', $status);
    }

    /**
     * Scope a query to filter by to status.
     */
    public function scopeToStatus($query, string $status)
    {
        return $query->where('to_status', $status);
    }

    /**
     * Scope a query to filter by date range.
     */
    public function scopeChangedBetween($query, $start, $end)
    {
        return $query->whereBetween('changed_at', [$start, $end]);
    }

    /**
     * Get transition description.
     */
    public function getTransitionDescriptionAttribute(): string
    {
        return "{$this->from_status} → {$this->to_status}";
    }
}