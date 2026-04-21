<?php

namespace App\Domains\Guest\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class GuestAllergy extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    /**
     * Severity constants.
     */
    public const SEVERITY_LOW = 'low';
    public const SEVERITY_MEDIUM = 'medium';
    public const SEVERITY_HIGH = 'high';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'guest_id',
        'allergy_name',
        'severity',
        'description',
        'verified_at',
        'verified_by',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'verified_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    /**
     * Get the guest that owns the allergy.
     */
    public function guest(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    /**
     * Scope a query to only include high severity allergies.
     */
    public function scopeHighSeverity($query)
    {
        return $query->where('severity', self::SEVERITY_HIGH);
    }

    /**
     * Scope a query to filter by severity.
     */
    public function scopeBySeverity($query, string $severity)
    {
        return $query->where('severity', $severity);
    }

    /**
     * Scope a query to only include verified allergies.
     */
    public function scopeVerified($query)
    {
        return $query->whereNotNull('verified_at');
    }

    /**
     * Scope a query to only include active allergies.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to search by allergy name.
     */
    public function scopeSearchByName($query, string $name)
    {
        return $query->where('allergy_name', 'like', "%{$name}%");
    }

    /**
     * Check if allergy is severe.
     */
    public function isSevere(): bool
    {
        return $this->severity === self::SEVERITY_HIGH;
    }

    /**
     * Check if allergy is verified.
     */
    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    /**
     * Mark allergy as verified.
     */
    public function verify(string $verifiedBy): bool
    {
        $this->verified_at = now();
        $this->verified_by = $verifiedBy;
        return $this->save();
    }
}