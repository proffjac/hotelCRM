<?php

namespace App\Domains\Guest\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class GuestPreference extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    /**
     * Preference type constants.
     */
    public const TYPE_ROOM = 'room';
    public const TYPE_FOOD = 'food';
    public const TYPE_SERVICE = 'service';
    public const TYPE_AMENITY = 'amenity';
    public const TYPE_COMMUNICATION = 'communication';
    public const TYPE_GENERAL = 'general';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'guest_id',
        'preference_type',
        'preference_key',
        'preference_value',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the guest that owns the preference.
     */
    public function guest(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    /**
     * Scope a query to filter by type.
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('preference_type', $type);
    }

    /**
     * Scope a query to only include active preferences.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to filter by key.
     */
    public function scopeByKey($query, string $key)
    {
        return $query->where('preference_key', $key);
    }

    /**
     * Get room-related preferences.
     */
    public function scopeRoomPreferences($query)
    {
        return $query->where('preference_type', self::TYPE_ROOM);
    }

    /**
     * Get food-related preferences.
     */
    public function scopeFoodPreferences($query)
    {
        return $query->where('preference_type', self::TYPE_FOOD);
    }

    /**
     * Get service-related preferences.
     */
    public function scopeServicePreferences($query)
    {
        return $query->where('preference_type', self::TYPE_SERVICE);
    }
}