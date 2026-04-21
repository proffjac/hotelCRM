<?php

namespace App\Domains\Guest\Events;

use App\Domains\Guest\Models\Guest;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class GuestMerged
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The target guest (merged into).
     */
    public Guest $targetGuest;

    /**
     * Merge information.
     */
    public array $mergeData;

    /**
     * Create a new event instance.
     */
    public function __construct(Guest $targetGuest, array $mergeData)
    {
        $this->targetGuest = $targetGuest;
        $this->mergeData = $mergeData;
    }

    /**
     * Get the source guest ID.
     */
    public function getSourceGuestId(): string
    {
        return $this->mergeData['source_id'];
    }

    /**
     * Get the target guest ID.
     */
    public function getTargetGuestId(): string
    {
        return $this->mergeData['target_id'];
    }

    /**
     * Get the source guest name.
     */
    public function getSourceGuestName(): string
    {
        return $this->mergeData['source_name'];
    }

    /**
     * Get the target guest name.
     */
    public function getTargetGuestName(): string
    {
        return $this->mergeData['target_name'];
    }

    /**
     * Get the points transferred during merge.
     */
    public function getPointsTransferred(): int
    {
        return $this->mergeData['points_transferred'] ?? 0;
    }

    /**
     * Get the merge timestamp.
     */
    public function getMergedAt(): string
    {
        return $this->mergeData['merged_at'];
    }

    /**
     * Get the event name for logging.
     */
    public function getEventName(): string
    {
        return 'guest.merged';
    }
}