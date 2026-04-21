<?php

namespace App\Domains\Staff\Services;

use App\Domains\Staff\Events\StaffCreated;
use App\Domains\Staff\Events\StaffScheduleAssigned;
use App\Domains\Staff\Models\Staff;
use App\Domains\Staff\Models\StaffSchedule;
use App\Domains\Staff\Repositories\StaffRepository;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StaffService
{
    public function __construct(
        protected StaffRepository $repository
    ) {}

    /**
     * Create a new staff member.
     */
    public function createStaff(array $data): Staff
    {
        return DB::transaction(function () use ($data) {
            // Generate employee number if not provided
            if (!isset($data['employee_number'])) {
                $data['employee_number'] = $this->generateEmployeeNumber();
            }

            // Set default values
            if (!isset($data['is_active'])) {
                $data['is_active'] = true;
            }

            if (!isset($data['is_full_time'])) {
                $data['is_full_time'] = true;
            }

            if (!isset($data['hire_date'])) {
                $data['hire_date'] = now()->toDateString();
            }

            $staff = $this->repository->create($data);

            StaffCreated::dispatch($staff, $data);

            Log::info('Staff member created', [
                'staff_id' => $staff->id,
                'employee_number' => $staff->employee_number,
                'full_name' => $staff->full_name,
                'department' => $staff->department,
                'position' => $staff->position,
            ]);

            return $staff->load(['schedules', 'user']);
        });
    }

    /**
     * Update a staff member.
     */
    public function updateStaff(string $staffId, array $data): Staff
    {
        $staff = $this->repository->findOrFail($staffId);
        $previousData = $staff->toArray();

        $staff = $this->repository->update($staff, $data);

        Log::info('Staff member updated', [
            'staff_id' => $staff->id,
            'employee_number' => $staff->employee_number,
            'changes' => array_keys($data),
        ]);

        return $staff->load(['schedules', 'user']);
    }

    /**
     * Delete a staff member.
     */
    public function deleteStaff(string $staffId): bool
    {
        $staff = $this->repository->findOrFail($staffId);

        $result = $this->repository->delete($staff);

        Log::info('Staff member deleted', [
            'staff_id' => $staffId,
        ]);

        return $result;
    }

    /**
     * Assign a schedule to a staff member.
     */
    public function assignSchedule(string $staffId, array $data): StaffSchedule
    {
        $staff = $this->repository->findOrFail($staffId);

        // Check for existing schedule on the same date
        $existingSchedule = StaffSchedule::where('staff_id', $staffId)
            ->where('shift_date', $data['shift_date'])
            ->first();

        if ($existingSchedule) {
            // Update existing schedule
            $existingSchedule->update($data);
            $schedule = $existingSchedule->fresh();
        } else {
            // Create new schedule
            $schedule = StaffSchedule::create(array_merge($data, [
                'staff_id' => $staffId,
            ]));
        }

        StaffScheduleAssigned::dispatch($schedule, $staff);

        Log::info('Schedule assigned to staff member', [
            'staff_id' => $staffId,
            'schedule_id' => $schedule->id,
            'shift_date' => $data['shift_date'],
            'shift_type' => $data['shift_type'],
        ]);

        return $schedule;
    }

    /**
     * Assign multiple schedules (batch).
     */
    public function assignSchedules(string $staffId, array $schedules): Collection
    {
        $staff = $this->repository->findOrFail($staffId);

        $createdSchedules = collect();

        DB::transaction(function () use ($staffId, $schedules, $createdSchedules) {
            foreach ($schedules as $scheduleData) {
                $existingSchedule = StaffSchedule::where('staff_id', $staffId)
                    ->where('shift_date', $scheduleData['shift_date'])
                    ->first();

                if ($existingSchedule) {
                    $existingSchedule->update($scheduleData);
                    $createdSchedules->push($existingSchedule->fresh());
                } else {
                    $schedule = StaffSchedule::create(array_merge($scheduleData, [
                        'staff_id' => $staffId,
                    ]));
                    $createdSchedules->push($schedule);
                }
            }
        });

        Log::info('Multiple schedules assigned to staff member', [
            'staff_id' => $staffId,
            'schedules_count' => $createdSchedules->count(),
        ]);

        return $createdSchedules;
    }

    /**
     * Get today's schedule for a staff member.
     */
    public function getTodaySchedule(string $staffId): ?StaffSchedule
    {
        return StaffSchedule::where('staff_id', $staffId)
            ->whereDate('shift_date', today())
            ->first();
    }

    /**
     * Get weekly schedule for a staff member.
     */
    public function getWeeklySchedule(string $staffId, ?string $weekStart = null): Collection
    {
        $startDate = $weekStart ? Carbon::parse($weekStart) : today()->startOfWeek();
        $endDate = $startDate->copy()->endOfWeek();

        return StaffSchedule::where('staff_id', $staffId)
            ->whereBetween('shift_date', [$startDate, $endDate])
            ->orderBy('shift_date')
            ->get();
    }

    /**
     * Get schedules for a date range.
     */
    public function getSchedulesBetweenDates(
        string $staffId,
        string $startDate,
        string $endDate
    ): Collection {
        return StaffSchedule::where('staff_id', $staffId)
            ->whereBetween('shift_date', [$startDate, $endDate])
            ->orderBy('shift_date')
            ->get();
    }

    /**
     * Get staff members by department.
     */
    public function getStaffByDepartment(string $department): Collection
    {
        return $this->repository->byDepartment($department)->get();
    }

    /**
     * Get staff members by position.
     */
    public function getStaffByPosition(string $position): Collection
    {
        return $this->repository->byPosition($position)->get();
    }

    /**
     * Check in a staff member.
     */
    public function checkIn(string $staffId): StaffSchedule
    {
        $schedule = $this->getTodaySchedule($staffId);

        if (!$schedule) {
            throw new \Exception('No schedule found for today');
        }

        if ($schedule->checked_in_at) {
            throw new \Exception('Already checked in');
        }

        $schedule->checkIn();

        Log::info('Staff checked in', [
            'staff_id' => $staffId,
            'schedule_id' => $schedule->id,
            'checked_in_at' => $schedule->checked_in_at,
        ]);

        return $schedule->fresh();
    }

    /**
     * Check out a staff member.
     */
    public function checkOut(string $staffId): StaffSchedule
    {
        $schedule = $this->getTodaySchedule($staffId);

        if (!$schedule) {
            throw new \Exception('No schedule found for today');
        }

        if (!$schedule->checked_in_at) {
            throw new \Exception('Not checked in yet');
        }

        if ($schedule->checked_out_at) {
            throw new \Exception('Already checked out');
        }

        $schedule->checkOut();

        Log::info('Staff checked out', [
            'staff_id' => $staffId,
            'schedule_id' => $schedule->id,
            'checked_out_at' => $schedule->checked_out_at,
        ]);

        return $schedule->fresh();
    }

    /**
     * Get active staff members.
     */
    public function getActiveStaff(): Collection
    {
        return $this->repository->active()->get();
    }

    /**
     * Get all staff with schedules.
     */
    public function getStaffWithSchedules(): Collection
    {
        return $this->repository->withSchedules()->get();
    }

    /**
     * Get staff members on leave (no schedule).
     */
    public function getStaffOnLeave(?string $date = null): Collection
    {
        $checkDate = $date ? Carbon::parse($date) : today();

        $staffWithSchedule = StaffSchedule::whereDate('shift_date', $checkDate)
            ->pluck('staff_id')
            ->toArray();

        return Staff::where('is_active', true)
            ->whereNotIn('id', $staffWithSchedule)
            ->get();
    }

    /**
     * Get staff statistics.
     */
    public function getStaffStats(string $staffId): array
    {
        $staff = $this->repository->findOrFail($staffId);

        $totalShifts = $staff->schedules()->count();
        $completedShifts = $staff->schedules()->whereNotNull('checked_out_at')->count();
        $overtimeShifts = $staff->schedules()->where('is_overtime', true)->count();

        $thisMonth = now()->startOfMonth();
        $thisMonthShifts = $staff->schedules()
            ->where('shift_date', '>=', $thisMonth)
            ->count();

        return [
            'staff_id' => $staff->id,
            'employee_number' => $staff->employee_number,
            'full_name' => $staff->full_name,
            'department' => $staff->department,
            'position' => $staff->position,
            'hire_date' => $staff->hire_date?->toIso8601String(),
            'years_of_service' => $staff->years_of_service,
            'total_shifts' => $totalShifts,
            'completed_shifts' => $completedShifts,
            'overtime_shifts' => $overtimeShifts,
            'this_month_shifts' => $thisMonthShifts,
            'is_active' => $staff->is_active,
            'is_full_time' => $staff->is_full_time,
        ];
    }

    /**
     * Generate a unique employee number.
     */
    protected function generateEmployeeNumber(): string
    {
        $year = now()->format('y');
        $lastStaff = Staff::whereYear('created_at', now()->year)
            ->orderBy('id', 'desc')
            ->first();

        $sequence = 1;
        if ($lastStaff) {
            preg_match('/EMP-' . $year . '-(\d+)/', $lastStaff->employee_number, $matches);
            if (isset($matches[1])) {
                $sequence = (int) $matches[1] + 1;
            }
        }

        return sprintf('EMP-%s-%04d', $year, $sequence);
    }
}