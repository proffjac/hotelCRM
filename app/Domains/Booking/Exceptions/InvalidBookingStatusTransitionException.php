<?php

namespace App\Domains\Booking\Exceptions;

use Exception;

class InvalidBookingStatusTransitionException extends Exception
{
    /**
     * The booking ID.
     */
    protected string $bookingId;

    /**
     * The current status.
     */
    protected string $currentStatus;

    /**
     * The attempted target status.
     */
    protected string $targetStatus;

    /**
     * Create a new exception instance.
     */
    public function __construct(
        string $bookingId,
        string $currentStatus,
        string $targetStatus,
        string $message = 'Invalid booking status transition'
    ) {
        parent::__construct($message);
        
        $this->bookingId = $bookingId;
        $this->currentStatus = $currentStatus;
        $this->targetStatus = $targetStatus;
    }

    /**
     * Get the booking ID.
     */
    public function getBookingId(): string
    {
        return $this->bookingId;
    }

    /**
     * Get the current status.
     */
    public function getCurrentStatus(): string
    {
        return $this->currentStatus;
    }

    /**
     * Get the target status.
     */
    public function getTargetStatus(): string
    {
        return $this->targetStatus;
    }

    /**
     * Get the error data.
     */
    public function getErrorData(): array
    {
        return [
            'booking_id' => $this->bookingId,
            'current_status' => $this->currentStatus,
            'target_status' => $this->targetStatus,
            'message' => $this->getMessage(),
        ];
    }

    /**
     * Get allowed transitions for a status.
     */
    public static function getAllowedTransitions(string $status): array
    {
        $transitions = [
            'pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['checked_in', 'cancelled'],
            'checked_in' => ['checked_out'],
            'checked_out' => [],
            'cancelled' => [],
            'no_show' => ['cancelled'],
        ];

        return $transitions[$status] ?? [];
    }
}