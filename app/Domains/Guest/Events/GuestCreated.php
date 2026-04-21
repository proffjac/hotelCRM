<?php

namespace App\Domains\Guest\Events;

use App\Domains\Guest\Models\Guest;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class GuestCreated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The guest instance.
     */
    public Guest $guest;

    /**
     * Additional data for the event.
     */
    public array $data;

    /**
     * Create a new event instance.
     */
    public function __construct(Guest $guest, array $data = [])
    {
        $this->guest = $guest;
        $this->data = $data;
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
     * Get the guest full name.
     */
    public function getGuestFullName(): string
    {
        return $this->guest->full_name;
    }

    /**
     * Get the loyalty level.
     */
    public function getLoyaltyLevel(): ?string
    {
        return $this->guest->loyalty_level;
    }

    /**
     * Get the event name for logging.
     */
    public function getEventName(): string
    {
        return 'guest.created';
    }
}