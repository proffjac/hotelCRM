<?php

namespace App\Domains\Guest\Events;

use App\Domains\Guest\Models\Guest;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class GuestUpdated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The guest instance.
     */
    public Guest $guest;

    /**
     * Previous guest data before update.
     */
    public array $previousData;

    /**
     * New data used for update.
     */
    public array $newData;

    /**
     * Create a new event instance.
     */
    public function __construct(Guest $guest, array $previousData, array $newData)
    {
        $this->guest = $guest;
        $this->previousData = $previousData;
        $this->newData = $newData;
    }

    /**
     * Get the guest ID.
     */
    public function getGuestId(): string
    {
        return $this->guest->id;
    }

    /**
     * Get the guest email.
     */
    public function getGuestEmail(): string
    {
        return $this->guest->email;
    }

    /**
     * Get the changed fields.
     */
    public function getChangedFields(): array
    {
        return array_keys($this->newData);
    }

    /**
     * Check if a specific field was changed.
     */
    public function wasFieldChanged(string $field): bool
    {
        return array_key_exists($field, $this->newData);
    }

    /**
     * Get the old value of a field.
     */
    public function getOldValue(string $field): mixed
    {
        return $this->previousData[$field] ?? null;
    }

    /**
     * Get the new value of a field.
     */
    public function getNewValue(string $field): mixed
    {
        return $this->newData[$field] ?? null;
    }

    /**
     * Get the event name for logging.
     */
    public function getEventName(): string
    {
        return 'guest.updated';
    }
}