<?php

namespace App\Domains\Guest\Events;

use App\Domains\Guest\Models\Guest;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class GuestLoyaltyPointsAdded
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The guest instance.
     */
    public Guest $guest;

    /**
     * Points that were added.
     */
    public int $pointsAdded;

    /**
     * Previous loyalty points balance.
     */
    public int $previousPoints;

    /**
     * Previous loyalty level.
     */
    public ?string $previousLevel;

    /**
     * New loyalty level after points were added.
     */
    public ?string $newLevel;

    /**
     * Create a new event instance.
     */
    public function __construct(
        Guest $guest,
        int $pointsAdded,
        int $previousPoints,
        ?string $previousLevel,
        ?string $newLevel
    ) {
        $this->guest = $guest;
        $this->pointsAdded = $pointsAdded;
        $this->previousPoints = $previousPoints;
        $this->previousLevel = $previousLevel;
        $this->newLevel = $newLevel;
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
     * Get the current total points.
     */
    public function getCurrentPoints(): int
    {
        return $this->guest->loyalty_points;
    }

    /**
     * Check if a level upgrade occurred.
     */
    public function didLevelUpgrade(): bool
    {
        return $this->previousLevel !== $this->newLevel;
    }

    /**
     * Get the points before this addition.
     */
    public function getPreviousPoints(): int
    {
        return $this->previousPoints;
    }

    /**
     * Get the previous loyalty level.
     */
    public function getPreviousLevel(): ?string
    {
        return $this->previousLevel;
    }

    /**
     * Get the new loyalty level.
     */
    public function getNewLevel(): ?string
    {
        return $this->newLevel;
    }

    /**
     * Get the event name for logging.
     */
    public function getEventName(): string
    {
        return 'guest.loyalty_points_added';
    }
}