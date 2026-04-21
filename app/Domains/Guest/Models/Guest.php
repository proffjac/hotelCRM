<?php

namespace App\Domains\Guest\Models;

use App\Domains\Booking\Models\Booking;
use App\Domains\Communication\Models\Communication;
use App\Domains\Core\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Guest extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    /**
     * Loyalty level constants.
     */
    public const LOYALTY_BRONZE = 'bronze';
    public const LOYALTY_SILVER = 'silver';
    public const LOYALTY_GOLD = 'gold';
    public const LOYALTY_PLATINUM = 'platinum';

    /**
     * Gender constants.
     */
    public const GENDER_MALE = 'male';
    public const GENDER_FEMALE = 'female';
    public const GENDER_OTHER = 'other';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'date_of_birth',
        'gender',
        'nationality',
        'passport_number',
        'passport_issue_date',
        'passport_expiry_date',
        'passport_issuing_country',
        'address',
        'city',
        'country',
        'postal_code',
        'loyalty_level',
        'loyalty_points',
        'total_stays',
        'total_spent',
        'preferred_language',
        'vip_status',
        'notes',
        'is_blacklisted',
        'blacklist_reason',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'passport_number',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'date_of_birth' => 'date',
        'passport_issue_date' => 'date',
        'passport_expiry_date' => 'date',
        'loyalty_points' => 'integer',
        'total_stays' => 'integer',
        'total_spent' => 'decimal:2',
        'vip_status' => 'boolean',
        'is_blacklisted' => 'boolean',
        'settings' => 'array',
    ];

    /**
     * Searchable fields for Elasticsearch.
     *
     * @var array
     */
    protected array $searchable = [
        'first_name',
        'last_name',
        'email',
        'phone',
        'passport_number',
    ];

    /**
     * Elasticsearch index name.
     *
     * @var string
     */
    protected string $searchIndex = 'guests';

    /**
     * Get the user that owns the guest.
     */
    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the preferences for the guest.
     */
    public function preferences(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(GuestPreference::class);
    }

    /**
     * Get the allergies for the guest.
     */
    public function allergies(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(GuestAllergy::class);
    }

    /**
     * Get the bookings for the guest.
     */
    public function bookings(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Get the communications for the guest.
     */
    public function communications(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Communication::class);
    }

    /**
     * Get the guest's full name.
     */
    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    /**
     * Check if guest is VIP.
     */
    public function isVip(): bool
    {
        return $this->vip_status || in_array($this->loyalty_level, [self::LOYALTY_GOLD, self::LOYALTY_PLATINUM]);
    }

    /**
     * Check if guest is blacklisted.
     */
    public function isBlacklisted(): bool
    {
        return $this->is_blacklisted;
    }

    /**
     * Scope a query to only include VIP guests.
     */
    public function scopeVip($query)
    {
        return $query->where('vip_status', true)
            ->orWhereIn('loyalty_level', [self::LOYALTY_GOLD, self::LOYALTY_PLATINUM]);
    }

    /**
     * Scope a query to only include active guests.
     */
    public function scopeActive($query)
    {
        return $query->where('is_blacklisted', false);
    }

    /**
     * Scope a query to only include guests by loyalty level.
     */
    public function scopeByLoyaltyLevel($query, string $level)
    {
        return $query->where('loyalty_level', $level);
    }

    /**
     * Scope a query to search guests.
     */
    public function scopeSearch($query, string $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('first_name', 'like', "%{$search}%")
              ->orWhere('last_name', 'like', "%{$search}%")
              ->orWhere('email', 'like', "%{$search}%")
              ->orWhere('phone', 'like', "%{$search}%")
              ->orWhere('passport_number', 'like', "%{$search}%");
        });
    }

    /**
     * Add loyalty points.
     */
    public function addLoyaltyPoints(int $points): void
    {
        $this->loyalty_points += $points;
        $this->updateLoyaltyLevel();
        $this->save();
    }

    /**
     * Update loyalty level based on points.
     */
    public function updateLoyaltyLevel(): void
    {
        if ($this->loyalty_points >= 10000) {
            $this->loyalty_level = self::LOYALTY_PLATINUM;
        } elseif ($this->loyalty_points >= 5000) {
            $this->loyalty_level = self::LOYALTY_GOLD;
        } elseif ($this->loyalty_points >= 2000) {
            $this->loyalty_level = self::LOYALTY_SILVER;
        } else {
            $this->loyalty_level = self::LOYALTY_BRONZE;
        }
    }

    /**
     * Get Elasticsearch document for indexing.
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'loyalty_level' => $this->loyalty_level,
            'loyalty_points' => $this->loyalty_points,
            'total_stays' => $this->total_stays,
            'is_vip' => $this->isVip(),
            'is_blacklisted' => $this->is_blacklisted,
        ];
    }
}