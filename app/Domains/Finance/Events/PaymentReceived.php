<?php

namespace App\Domains\Finance\Events;

use App\Domains\Finance\Models\Finance;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PaymentReceived
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public Finance $finance,
        public float $amount,
        public string $paymentMethod,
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
     * Get the invoice associated with this payment.
     */
    public function getInvoice(): ?\App\Domains\Finance\Models\Invoice
    {
        return $this->finance->invoice;
    }

    /**
     * Get the booking associated with this payment.
     */
    public function getBooking(): ?\App\Domains\Booking\Models\Booking
    {
        return $this->finance->booking;
    }
}