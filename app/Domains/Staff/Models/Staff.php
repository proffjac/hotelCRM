<?php

namespace App\Domains\Staff\Models;

use App\Domains\Core\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Staff extends Model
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
        'user_id',
        'employee_number',
        'first_name',
        'last_name',
        'department',
        'position',
        'hire_date',
        'termination_date',
        'salary',
        'salary_currency',
        'emergency_contact_name',
        'emergency_contact_phone',
        'emergency_contact_relation',
        'is_active',
        'is_full_time',
        'notes',
        'settings',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'hire_date' => 'date',
        'termination_date' => 'date',
        'salary' => 'decimal:2',
        'is_active' => 'boolean',
        'is_full_time' => 'boolean',
        'settings' => 'array',
    ];

    /**
     * Get the user that owns the staff member.
     */
    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the schedules for this staff member.
     */
    public function schedules(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StaffSchedule::class);
    }

    /**
     * Get the staff's full name.
     */
    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    /**
     * Check if staff is currently employed.
     */
    public function isEmployed(): bool
    {
        return $this->is_active && $this->termination_date === null;
    }

    /**
     * Check if staff is full-time employee.
     */
    public function isFullTime(): bool
    {
        return $this->is_full_time;
    }

    /**
     * Get years of service.
     */
    public function getYearsOfServiceAttribute(): int
    {
        return $this->hire_date->diffInYears(now());
    }

    /**
     * Scope a query to only include active staff.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include employed staff.
     */
    public function scopeEmployed($query)
    {
        return $query->where('is_active', true)
            ->whereNull('termination_date');
    }

    /**
     * Scope a query to filter by department.
     */
    public function scopeInDepartment($query, string $department)
    {
        return $query->where('department', $department);
    }

    /**
     * Scope a query to filter by position.
     */
    public function scopeByPosition($query, string $position)
    {
        return $query->where('position', $position);
    }

    /**
     * Scope a query to search by name or employee number.
     */
    public function scopeSearch($query, string $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('first_name', 'like', "%{$search}%")
              ->orWhere('last_name', 'like', "%{$search}%")
              ->orWhere('employee_number', 'like', "%{$search}%");
        });
    }

    /**
     * Scope a query to filter by hire date range.
     */
    public function scopeHiredBetween($query, $start, $end)
    {
        return $query->whereBetween('hire_date', [$start, $end]);
    }

    /**
     * Get today's schedule.
     */
    public function getTodayScheduleAttribute()
    {
        return $this->schedules()->where('shift_date', today())->first();
    }

    /**
     * Get upcoming schedules.
     */
    public function upcomingSchedules($days = 7)
    {
        return $this->schedules()
            ->where('shift_date', '>=', today())
            ->where('shift_date', '<=', today()->addDays($days))
            ->orderBy('shift_date')
            ->get();
    }
}