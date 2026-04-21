<?php

namespace App\Domains\Communication\Events;

use App\Domains\Communication\Models\Communication;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CommunicationDelivered
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public Communication $communication
    ) {}

    /**
     * Get the communication that was delivered.
     */
    public function getCommunication(): Communication
    {
        return $this->communication;
    }
}