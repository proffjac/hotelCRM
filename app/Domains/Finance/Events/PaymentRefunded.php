<?php

namespace App\Domains\Finance\Events;

use App\Domains\Finance\Models\Finance;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PaymentRefunded
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public Finance $finance,
        public float $refundedAmount,
        public string $reason,
        public array $metadata = []
    ) {}

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [];
    }

    /**
     * Get the original payment amount.
     */
    public function getOriginalAmount(): float
    {
        return (float) $this->finance->amount;
    }

    /**
     * Get the booking associated with this refund.
     */
    public function getBooking(): ?\App\Domains\Booking\Models\Booking
    {
        return $this->finance->booking;
    }
}