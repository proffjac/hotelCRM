<?php

namespace App\Domains\Communication\Events;

use App\Domains\Communication\Models\Communication;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CommunicationFailed
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public Communication $communication,
        public ?string $errorMessage = null
    ) {}

    /**
     * Get the communication that failed.
     */
    public function getCommunication(): Communication
    {
        return $this->communication;
    }

    /**
     * Get the error message.
     */
    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }
}