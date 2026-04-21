<?php

namespace App\Domains\Staff\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StaffSchedule extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    /**
     * Shift type constants.
     */
    public const SHIFT_MORNING = 'morning';
    public const SHIFT_EVENING = 'evening';
    public const SHIFT_NIGHT = 'night';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'staff_id',
        'shift_date',
        'shift_type',
        'start_time',
        'end_time',
        'break_start',
        'break_end',
        'is_overtime',
        'notes',
        'status',
        'checked_in_at',
        'checked_out_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'shift_date' => 'date',
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
        'break_start' => 'datetime:H:i',
        'break_end' => 'datetime:H:i',
        'is_overtime' => 'boolean',
        'checked_in_at' => 'datetime',
        'checked_out_at' => 'datetime',
    ];

    /**
     * Get the staff member that owns the schedule.
     */
    public function staff(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    /**
     * Get shift duration in hours.
     */
    public function getDurationHoursAttribute(): float
    {
        if (!$this->start_time || !$this->end_time) {
            return 0;
        }
        return $this->start_time->diffInMinutes($this->end_time) / 60;
    }

    /**
     * Check if schedule is completed.
     */
    public function isCompleted(): bool
    {
        return $this->checked_out_at !== null;
    }

    /**
     * Check if schedule is in progress.
     */
    public function isInProgress(): bool
    {
        $now = now();
        return $this->checked_in_at && 
               !$this->checked_out_at &&
               $this->shift_date->isToday();
    }

    /**
     * Check if schedule is overtime.
     */
    public function isOvertime(): bool
    {
        return $this->is_overtime;
    }

    /**
     * Check in to the shift.
     */
    public function checkIn(): bool
    {
        $this->checked_in_at = now();
        return $this->save();
    }

    /**
     * Check out from the shift.
     */
    public function checkOut(): bool
    {
        $this->checked_out_at = now();
        return $this->save();
    }

    /**
     * Scope a query to only include today's schedules.
     */
    public function scopeToday($query)
    {
        return $query->whereDate('shift_date', today());
    }

    /**
     * Scope a query to filter by shift type.
     */
    public function scopeOfShiftType($query, string $type)
    {
        return $query->where('shift_type', $type);
    }

    /**
     * Scope a query to filter by date range.
     */
    public function scopeBetweenDates($query, $start, $end)
    {
        return $query->whereBetween('shift_date', [$start, $end]);
    }

    /**
     * Scope a query to filter by staff.
     */
    public function scopeForStaff($query, string $staffId)
    {
        return $query->where('staff_id', $staffId);
    }

    /**
     * Scope a query to only include overtime schedules.
     */
    public function scopeOvertime($query)
    {
        return $query->where('is_overtime', true);
    }

    /**
     * Scope a query to filter by status.
     */
    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope a query to get upcoming schedules.
     */
    public function scopeUpcoming($query)
    {
        return $query->where('shift_date', '>=', today())
            ->orderBy('shift_date');
    }

    /**
     * Get morning shift schedules.
     */
    public function scopeMorningShift($query)
    {
        return $query->where('shift_type', self::SHIFT_MORNING);
    }

    /**
     * Get evening shift schedules.
     */
    public function scopeEveningShift($query)
    {
        return $query->where('shift_type', self::SHIFT_EVENING);
    }

    /**
     * Get night shift schedules.
     */
    public function scopeNightShift($query)
    {
        return $query->where('shift_type', self::SHIFT_NIGHT);
    }
}