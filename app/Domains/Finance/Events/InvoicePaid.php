<?php

namespace App\Domains\Finance\Events;

use App\Domains\Finance\Models\Invoice;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class InvoicePaid
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public Invoice $invoice,
        public float $paidAmount,
        public string $paymentMethod,
        public array $paymentData = [],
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
     * Get the remaining amount after this payment.
     */
    public function getRemainingAmount(): float
    {
        return $this->invoice->remaining_amount;
    }

    /**
     * Check if invoice is now fully paid.
     */
    public function isFullyPaid(): bool
    {
        return $this->invoice->isFullyPaid();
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