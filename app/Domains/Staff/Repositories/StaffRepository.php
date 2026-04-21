<?php

namespace App\Domains\Staff\Repositories;

use App\Domains\Staff\Models\Staff;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class StaffRepository
{
    /**
     * Find staff by ID.
     */
    public function find(string $id): ?Staff
    {
        return Staff::with(['schedules', 'user'])->find($id);
    }

    /**
     * Find staff by ID or fail.
     */
    public function findOrFail(string $id): Staff
    {
        return Staff::with(['schedules', 'user'])->findOrFail($id);
    }

    /**
     * Find staff by employee number.
     */
    public function findByEmployeeNumber(string $employeeNumber): ?Staff
    {
        return Staff::with(['schedules', 'user'])
            ->where('employee_number', $employeeNumber)
            ->first();
    }

    /**
     * Get all staff with pagination.
     */
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = Staff::with(['schedules', 'user']);

        $this->applyFilters($query, $filters);

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    /**
     * Get all staff.
     */
    public function all(array $filters = []): Collection
    {
        $query = Staff::with(['schedules', 'user']);

        $this->applyFilters($query, $filters);

        return $query->orderBy('last_name', 'asc')->get();
    }

    /**
     * Create a new staff record.
     */
    public function create(array $data): Staff
    {
        return DB::transaction(function () use ($data) {
            $staff = Staff::create($data);

            return $staff->fresh(['schedules', 'user']);
        });
    }

    /**
     * Update a staff record.
     */
    public function update(Staff $staff, array $data): Staff
    {
        return DB::transaction(function () use ($staff, $data) {
            $staff->update($data);

            return $staff->fresh(['schedules', 'user']);
        });
    }

    /**
     * Delete a staff record.
     */
    public function delete(Staff $staff): bool
    {
        return DB::transaction(function () use ($staff) {
            // Delete related schedules first
            $staff->schedules()->delete();

            return $staff->delete();
        });
    }

    /**
     * Get active staff.
     */
    public function active(): Builder
    {
        return Staff::active()->with(['schedules', 'user']);
    }

    /**
     * Get staff by department.
     */
    public function byDepartment(string $department): Builder
    {
        return Staff::inDepartment($department)->with(['schedules', 'user']);
    }

    /**
     * Get staff by position.
     */
    public function byPosition(string $position): Builder
    {
        return Staff::byPosition($position)->with(['schedules', 'user']);
    }

    /**
     * Get staff with schedules.
     */
    public function withSchedules(): Builder
    {
        return Staff::with(['schedules' => function ($query) {
            $query->orderBy('shift_date', 'desc');
        }, 'user']);
    }

    /**
     * Get staff with today's schedule.
     */
    public function withTodaySchedule(): Builder
    {
        return Staff::with(['schedules' => function ($query) {
            $query->whereDate('shift_date', today())->limit(1);
        }, 'user']);
    }

    /**
     * Search staff by name or employee number.
     */
    public function search(string $query): Builder
    {
        return Staff::search($query)->with(['schedules', 'user']);
    }

    /**
     * Get employed staff (active with no termination date).
     */
    public function employed(): Builder
    {
        return Staff::employed()->with(['schedules', 'user']);
    }

    /**
     * Get full-time staff.
     */
    public function fullTime(): Builder
    {
        return Staff::where('is_full_time', true)
            ->where('is_active', true)
            ->with(['schedules', 'user']);
    }

    /**
     * Get part-time staff.
     */
    public function partTime(): Builder
    {
        return Staff::where('is_full_time', false)
            ->where('is_active', true)
            ->with(['schedules', 'user']);
    }

    /**
     * Get staff hired between dates.
     */
    public function hiredBetween(string $start, string $end): Builder
    {
        return Staff::hiredBetween($start, $end)->with(['schedules', 'user']);
    }

    /**
     * Get distinct departments.
     */
    public function getDepartments(): Collection
    {
        return Staff::where('is_active', true)
            ->select('department')
            ->distinct()
            ->orderBy('department')
            ->get();
    }

    /**
     * Get distinct positions.
     */
    public function getPositions(?string $department = null): Collection
    {
        $query = Staff::where('is_active', true)
            ->select('position')
            ->distinct()
            ->orderBy('position');

        if ($department) {
            $query->where('department', $department);
        }

        return $query->get();
    }

    /**
     * Get staff count by department.
     */
    public function countByDepartment(): array
    {
        return Staff::where('is_active', true)
            ->select('department')
            ->selectRaw('COUNT(*) as count')
            ->groupBy('department')
            ->pluck('count', 'department')
            ->toArray();
    }

    /**
     * Get staff count by position.
     */
    public function countByPosition(): array
    {
        return Staff::where('is_active', true)
            ->select('position')
            ->selectRaw('COUNT(*) as count')
            ->groupBy('position')
            ->pluck('count', 'position')
            ->toArray();
    }

    /**
     * Get staff statistics.
     */
    public function getStatistics(): array
    {
        $totalStaff = Staff::count();
        $activeStaff = Staff::active()->count();
        $fullTimeStaff = Staff::where('is_full_time', true)->where('is_active', true)->count();
        $partTimeStaff = Staff::where('is_full_time', false)->where('is_active', true)->count();

        return [
            'total' => $totalStaff,
            'active' => $activeStaff,
            'inactive' => $totalStaff - $activeStaff,
            'full_time' => $fullTimeStaff,
            'part_time' => $partTimeStaff,
            'by_department' => $this->countByDepartment(),
            'by_position' => $this->countByPosition(),
        ];
    }

    /**
     * Get staff for export.
     */
    public function forExport(array $filters = []): Collection
    {
        $query = Staff::with(['schedules', 'user']);

        $this->applyFilters($query, $filters);

        return $query->orderBy('last_name', 'asc')->get();
    }

    /**
     * Apply filters to query.
     */
    protected function applyFilters(Builder $query, array $filters): void
    {
        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        if (isset($filters['is_full_time'])) {
            $query->where('is_full_time', $filters['is_full_time']);
        }

        if (isset($filters['department'])) {
            $query->inDepartment($filters['department']);
        }

        if (isset($filters['position'])) {
            $query->byPosition($filters['position']);
        }

        if (isset($filters['search'])) {
            $search = $filters['search'];
            $query->search($search);
        }

        if (isset($filters['hire_date_from'])) {
            $query->where('hire_date', '>=', $filters['hire_date_from']);
        }

        if (isset($filters['hire_date_to'])) {
            $query->where('hire_date', '<=', $filters['hire_date_to']);
        }

        if (isset($filters['employee_number'])) {
            $query->where('employee_number', 'like', '%' . $filters['employee_number'] . '%');
        }
    }
}