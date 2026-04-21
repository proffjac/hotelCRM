<?php

namespace App\Domains\Staff\Events;

use App\Domains\Staff\Models\Staff;
use App\Domains\Staff\Models\StaffSchedule;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StaffScheduleAssigned
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public StaffSchedule $schedule,
        public Staff $staff,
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
     * Get the schedule associated with this event.
     */
    public function getSchedule(): StaffSchedule
    {
        return $this->schedule;
    }

    /**
     * Get the staff member associated with this event.
     */
    public function getStaff(): Staff
    {
        return $this->staff;
    }

    /**
     * Get the shift date.
     */
    public function getShiftDate(): string
    {
        return $this->schedule->shift_date->toDateString();
    }

    /**
     * Get the shift type.
     */
    public function getShiftType(): string
    {
        return $this->schedule->shift_type;
    }

    /**
     * Get the start time.
     */
    public function getStartTime(): ?string
    {
        return $this->schedule->start_time?->format('H:i');
    }

    /**
     * Get the end time.
     */
    public function getEndTime(): ?string
    {
        return $this->schedule->end_time?->format('H:i');
    }

    /**
     * Check if the shift is overtime.
     */
    public function isOvertime(): bool
    {
        return $this->schedule->is_overtime;
    }
}