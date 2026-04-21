<?php

namespace App\Domains\Staff\Events;

use App\Domains\Staff\Models\Staff;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StaffCreated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public Staff $staff,
        public array $data = []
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
     * Get the staff member associated with this event.
     */
    public function getStaff(): Staff
    {
        return $this->staff;
    }

    /**
     * Get the employee number.
     */
    public function getEmployeeNumber(): string
    {
        return $this->staff->employee_number;
    }

    /**
     * Get the department.
     */
    public function getDepartment(): string
    {
        return $this->staff->department;
    }

    /**
     * Get the position.
     */
    public function getPosition(): string
    {
        return $this->staff->position;
    }

    /**
     * Get the hire date.
     */
    public function getHireDate(): ?string
    {
        return $this->staff->hire_date?->toDateString();
    }
}