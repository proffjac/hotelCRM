<?php

namespace App\Domains\Staff\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StaffResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_number' => $this->employee_number,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->full_name,
            'department' => $this->department,
            'position' => $this->position,
            'hire_date' => $this->hire_date?->toDateString(),
            'termination_date' => $this->termination_date?->toDateString(),
            'salary' => $this->salary ? (float) $this->salary : null,
            'salary_currency' => $this->salary_currency,
            'is_active' => $this->is_active,
            'is_full_time' => $this->is_full_time,
            'is_employed' => $this->isEmployed(),
            'years_of_service' => $this->years_of_service,
            'emergency_contact' => $this->when($this->emergency_contact_name, [
                'name' => $this->emergency_contact_name,
                'phone' => $this->emergency_contact_phone,
                'relation' => $this->emergency_contact_relation,
            ]),
            'notes' => $this->notes,
            'settings' => $this->settings ?? [],
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),

            // Relationships
            'user' => $this->whenLoaded('user', function () {
                return $this->user ? [
                    'id' => $this->user->id,
                    'name' => $this->user->name,
                    'email' => $this->user->email,
                ] : null;
            }),

            'schedules' => $this->whenLoaded('schedules', function () {
                return $this->schedules->map(function ($schedule) {
                    return [
                        'id' => $schedule->id,
                        'shift_date' => $schedule->shift_date?->toDateString(),
                        'shift_type' => $schedule->shift_type,
                        'start_time' => $schedule->start_time?->format('H:i'),
                        'end_time' => $schedule->end_time?->format('H:i'),
                        'break_start' => $schedule->break_start?->format('H:i'),
                        'break_end' => $schedule->break_end?->format('H:i'),
                        'is_overtime' => $schedule->is_overtime,
                        'status' => $schedule->status,
                        'checked_in_at' => $schedule->checked_in_at?->toIso8601String(),
                        'checked_out_at' => $schedule->checked_out_at?->toIso8601String(),
                        'duration_hours' => $schedule->duration_hours,
                    ];
                });
            }),

            'today_schedule' => $this->whenLoaded('schedules', function () {
                $todaySchedule = $this->schedules->first(function ($schedule) {
                    return $schedule->shift_date?->isToday();
                });
                
                if ($todaySchedule) {
                    return [
                        'id' => $todaySchedule->id,
                        'shift_date' => $todaySchedule->shift_date?->toDateString(),
                        'shift_type' => $todaySchedule->shift_type,
                        'start_time' => $todaySchedule->start_time?->format('H:i'),
                        'end_time' => $todaySchedule->end_time?->format('H:i'),
                        'is_overtime' => $todaySchedule->is_overtime,
                        'checked_in_at' => $todaySchedule->checked_in_at?->toIso8601String(),
                        'checked_out_at' => $todaySchedule->checked_out_at?->toIso8601String(),
                        'is_completed' => $todaySchedule->isCompleted(),
                        'is_in_progress' => $todaySchedule->isInProgress(),
                    ];
                }
                
                return null;
            }),
        ];
    }
}