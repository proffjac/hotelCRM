<?php

namespace App\Domains\Booking\Exceptions;

use Exception;

class BookingAlreadyCheckedInException extends Exception
{
    /**
     * The booking ID.
     */
    protected string $bookingId;

    /**
     * The check-in timestamp.
     */
    protected string $checkedInAt;

    /**
     * Create a new exception instance.
     */
    public function __construct(
        string $bookingId,
        string $checkedInAt,
        string $message = 'Booking has already been checked in'
    ) {
        parent::__construct($message);
        
        $this->bookingId = $bookingId;
        $this->checkedInAt = $checkedInAt;
    }

    /**
     * Get the booking ID.
     */
    public function getBookingId(): string
    {
        return $this->bookingId;
    }

    /**
     * Get the check-in timestamp.
     */
    public function getCheckedInAt(): string
    {
        return $this->checkedInAt;
    }

    /**
     * Get the error data.
     */
    public function getErrorData(): array
    {
        return [
            'booking_id' => $this->bookingId,
            'checked_in_at' => $this->checkedInAt,
            'message' => $this->getMessage(),
        ];
    }
}