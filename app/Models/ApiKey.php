<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ApiKey extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'key',
        'abilities',
        'expires_at',
        'last_used_at',
        'is_active',
    ];

    protected $hidden = [
        'key',
    ];

    protected $casts = [
        'abilities' => 'array',
        'expires_at' => 'datetime',
        'last_used_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    /**
     * Boot the model.
     */
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (ApiKey $apiKey) {
            if (empty($apiKey->key)) {
                $apiKey->key = Str::random(64);
            }
        });
    }

    /**
     * Get the user that owns the API key.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if the API key is valid.
     */
    public function isValid(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        return true;
    }

    /**
     * Check if the API key has a specific ability.
     */
    public function can(string $ability): bool
    {
        if (!$this->isValid()) {
            return false;
        }

        $abilities = $this->abilities ?? [];

        if (in_array('*', $abilities)) {
            return true;
        }

        return in_array($ability, $abilities);
    }

    /**
     * Update the last used timestamp.
     */
    public function markAsUsed(): void
    {
        $this->update(['last_used_at' => now()]);
    }

    /**
     * Get a masked version of the key for display.
     */
    public function getMaskedKeyAttribute(): string
    {
        if (strlen($this->key) <= 8) {
            return str_repeat('*', strlen($this->key));
        }

        return substr($this->key, 0, 4) . str_repeat('*', strlen($this->key) - 8) . substr($this->key, -4);
    }
}