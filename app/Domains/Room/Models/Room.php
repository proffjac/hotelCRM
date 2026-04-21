<?php

namespace App\Domains\Room\Models;

use App\Domains\Booking\Models\Booking;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Room extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    /**
     * Room status constants.
     */
    public const STATUS_AVAILABLE = 'available';
    public const STATUS_OCCUPIED = 'occupied';
    public const STATUS_MAINTENANCE = 'maintenance';
    public const STATUS_CLEANING = 'cleaning';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'category_id',
        'room_number',
        'floor',
        'status',
        'capacity',
        'size',
        'amenities',
        'description',
        'features',
        'view_type',
        'is_smoking_allowed',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'floor' => 'integer',
        'capacity' => 'integer',
        'size' => 'integer',
        'amenities' => 'array',
        'features' => 'array',
        'is_smoking_allowed' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * Searchable fields for Elasticsearch.
     *
     * @var array
     */
    protected array $searchable = [
        'room_number',
        'floor',
        'status',
        'description',
        'view_type',
    ];

    /**
     * Elasticsearch index name.
     *
     * @var string
     */
    protected string $searchIndex = 'rooms';

    /**
     * Get the category that owns the room.
     */
    public function category(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(RoomCategory::class, 'category_id');
    }

    /**
     * Get the images for the room.
     */
    public function images(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(RoomImage::class)->orderBy('order');
    }

    /**
     * Get the primary image for the room.
     */
    public function primaryImage(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(RoomImage::class)->where('is_primary', true);
    }

    /**
     * Get the maintenance records for the room.
     */
    public function maintenanceRecords(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(RoomMaintenance::class);
    }

    /**
     * Get the current maintenance record if any.
     */
    public function currentMaintenance(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(RoomMaintenance::class)
            ->whereIn('status', [RoomMaintenance::STATUS_SCHEDULED, RoomMaintenance::STATUS_IN_PROGRESS]);
    }

    /**
     * Get the bookings for the room.
     */
    public function bookings(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Get current active booking for the room.
     */
    public function currentBooking(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Booking::class)
            ->whereIn('status', [Booking::STATUS_CHECKED_IN, Booking::STATUS_CONFIRMED]);
    }

    /**
     * Scope a query to only include available rooms.
     */
    public function scopeAvailable($query)
    {
        return $query->where('status', self::STATUS_AVAILABLE);
    }

    /**
     * Scope a query to only include occupied rooms.
     */
    public function scopeOccupied($query)
    {
        return $query->where('status', self::STATUS_OCCUPIED);
    }

    /**
     * Scope a query to only include rooms under maintenance.
     */
    public function scopeMaintenance($query)
    {
        return $query->where('status', self::STATUS_MAINTENANCE);
    }

    /**
     * Scope a query to only include rooms being cleaned.
     */
    public function scopeCleaning($query)
    {
        return $query->where('status', self::STATUS_CLEANING);
    }

    /**
     * Scope a query to only include active rooms.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to filter by floor.
     */
    public function scopeOnFloor($query, int $floor)
    {
        return $query->where('floor', $floor);
    }

    /**
     * Scope a query to filter by capacity.
     */
    public function scopeCapacityAtLeast($query, int $capacity)
    {
        return $query->where('capacity', '>=', $capacity);
    }

    /**
     * Check if room is available.
     */
    public function isAvailable(): bool
    {
        return $this->status === self::STATUS_AVAILABLE;
    }

    /**
     * Check if room needs maintenance.
     */
    public function needsMaintenance(): bool
    {
        return $this->status === self::STATUS_MAINTENANCE || $this->currentMaintenance()->exists();
    }

    /**
     * Get Elasticsearch document for indexing.
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'room_number' => $this->room_number,
            'floor' => $this->floor,
            'status' => $this->status,
            'capacity' => $this->capacity,
            'size' => $this->size,
            'amenities' => $this->amenities,
            'description' => $this->description,
            'features' => $this->features,
            'view_type' => $this->view_type,
            'is_smoking_allowed' => $this->is_smoking_allowed,
            'is_active' => $this->is_active,
            'category' => $this->category?->name,
            'category_id' => $this->category_id,
        ];
    }
}