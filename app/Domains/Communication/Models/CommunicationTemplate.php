<?php

namespace App\Domains\Communication\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CommunicationTemplate extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    /**
     * Channel constants.
     */
    public const CHANNEL_EMAIL = 'email';
    public const CHANNEL_SMS = 'sms';
    public const CHANNEL_MESSENGER = 'messenger';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'channel',
        'subject',
        'body',
        'variables',
        'is_active',
        'is_system',
        'category',
        'priority',
        'settings',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'variables' => 'array',
        'is_active' => 'boolean',
        'is_system' => 'boolean',
        'priority' => 'integer',
        'settings' => 'array',
    ];

    /**
     * Get the communications using this template.
     */
    public function communications(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Communication::class, 'template_id');
    }

    /**
     * Scope a query to only include active templates.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include system templates.
     */
    public function scopeSystem($query)
    {
        return $query->where('is_system', true);
    }

    /**
     * Scope a query to filter by channel.
     */
    public function scopeByChannel($query, string $channel)
    {
        return $query->where('channel', $channel);
    }

    /**
     * Scope a query to filter by category.
     */
    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Get email templates.
     */
    public function scopeEmailTemplates($query)
    {
        return $query->where('channel', self::CHANNEL_EMAIL);
    }

    /**
     * Get SMS templates.
     */
    public function scopeSmsTemplates($query)
    {
        return $query->where('channel', self::CHANNEL_SMS);
    }

    /**
     * Get messenger templates.
     */
    public function scopeMessengerTemplates($query)
    {
        return $query->where('channel', self::CHANNEL_MESSENGER);
    }

    /**
     * Check if template has a specific variable.
     */
    public function hasVariable(string $variable): bool
    {
        return in_array($variable, $this->variables ?? []);
    }

    /**
     * Replace variables in content.
     */
    public function replaceVariables(array $replacements): array
    {
        $subject = $this->subject;
        $body = $this->body;

        foreach ($replacements as $key => $value) {
            $placeholder = '{{' . $key . '}}';
            $subject = str_replace($placeholder, $value, $subject);
            $body = str_replace($placeholder, $value, $body);
        }

        return [
            'subject' => $subject,
            'body' => $body,
        ];
    }
}