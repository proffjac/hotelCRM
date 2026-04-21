<?php

namespace App\Domains\Booking\Exceptions;

use Exception;

class RoomNotAvailableException extends Exception
{
    /**
     * The room ID that is not available.
     */
    protected string $roomId;

    /**
     * The check-in date.
     */
    protected string $checkIn;

    /**
     * The check-out date.
     */
    protected string $checkOut;

    /**
     * Create a new exception instance.
     */
    public function __construct(
        string $roomId,
        string $checkIn,
        string $checkOut,
        string $message = 'Room is not available for the selected dates'
    ) {
        parent::__construct($message);
        
        $this->roomId = $roomId;
        $this->checkIn = $checkIn;
        $this->checkOut = $checkOut;
    }

    /**
     * Get the room ID.
     */
    public function getRoomId(): string
    {
        return $this->roomId;
    }

    /**
     * Get the check-in date.
     */
    public function getCheckIn(): string
    {
        return $this->checkIn;
    }

    /**
     * Get the check-out date.
     */
    public function getCheckOut(): string
    {
        return $this->checkOut;
    }

    /**
     * Get the error data.
     */
    public function getErrorData(): array
    {
        return [
            'room_id' => $this->roomId,
            'check_in' => $this->checkIn,
            'check_out' => $this->checkOut,
            'message' => $this->getMessage(),
        ];
    }
}