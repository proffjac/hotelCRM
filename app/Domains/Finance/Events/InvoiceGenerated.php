<?php

namespace App\Domains\Finance\Events;

use App\Domains\Finance\Models\Invoice;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class InvoiceGenerated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public Invoice $invoice,
        public array $items = [],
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
     * Get the total amount of the invoice.
     */
    public function getTotalAmount(): float
    {
        return (float) $this->invoice->total;
    }

    /**
     * Get the booking associated with this invoice.
     */
    public function getBooking(): ?\App\Domains\Booking\Models\Booking
    {
        return $this->invoice->booking;
    }

    /**
     * Get the guest associated with this invoice.
     */
    public function getGuest(): ?\App\Domains\Guest\Models\Guest
    {
        return $this->invoice->booking?->guest;
    }
}