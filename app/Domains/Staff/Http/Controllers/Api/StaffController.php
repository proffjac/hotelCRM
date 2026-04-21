<?php

namespace App\Domains\Staff\Http\Controllers\Api;

use App\Domains\Staff\Http\Requests\AssignScheduleRequest;
use App\Domains\Staff\Http\Requests\CreateStaffRequest;
use App\Domains\Staff\Http\Requests\UpdateStaffRequest;
use App\Domains\Staff\Models\StaffSchedule;
use App\Domains\Staff\Repositories\StaffRepository;
use App\Domains\Staff\Resources\StaffCollection;
use App\Domains\Staff\Resources\StaffResource;
use App\Domains\Staff\Services\StaffService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class StaffController
{
    public function __construct(
        protected StaffService $staffService,
        protected StaffRepository $staffRepository
    ) {}

    /**
     * Display a listing of staff members.
     */
    public function index(Request $request): StaffCollection
    {
        $perPage = $request->input('per_page', 15);
        $filters = $request->only([
            'is_active', 'is_full_time', 'department', 'position', 'search',
            'hire_date_from', 'hire_date_to'
        ]);

        $staff = $this->staffRepository->paginate($perPage, $filters);

        return new StaffCollection($staff);
    }

    /**
     * Store a newly created staff member.
     */
    public function store(CreateStaffRequest $request): JsonResponse
    {
        try {
            $staff = $this->staffService->createStaff($request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Staff member created successfully',
                'data' => new StaffResource($staff),
            ], 201);

        } catch (\Exception $e) {
            Log::error('Failed to create staff via API', [
                'error' => $e->getMessage(),
                'request' => $request->validated(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create staff member',
                'error' => 'creation_failed',
            ], 500);
        }
    }

    /**
     * Display the specified staff member.
     */
    public function show(string $id): JsonResponse
    {
        $staff = $this->staffRepository->find($id);

        if (!$staff) {
            return response()->json([
                'success' => false,
                'message' => 'Staff member not found',
                'error' => 'not_found',
            ], 404);
        }

        $staff->load(['schedules', 'user']);

        return response()->json([
            'success' => true,
            'data' => new StaffResource($staff),
        ]);
    }

    /**
     * Update the specified staff member.
     */
    public function update(UpdateStaffRequest $request, string $id): JsonResponse
    {
        try {
            $staff = $this->staffService->updateStaff($id, $request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Staff member updated successfully',
                'data' => new StaffResource($staff),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to update staff via API', [
                'staff_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update staff member',
                'error' => 'update_failed',
            ], 500);
        }
    }

    /**
     * Remove the specified staff member.
     */
    public function destroy(string $id): JsonResponse
    {
        try {
            $staff = $this->staffRepository->find($id);

            if (!$staff) {
                return response()->json([
                    'success' => false,
                    'message' => 'Staff member not found',
                    'error' => 'not_found',
                ], 404);
            }

            $this->staffService->deleteStaff($id);

            return response()->json([
                'success' => true,
                'message' => 'Staff member deleted successfully',
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to delete staff via API', [
                'staff_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete staff member',
                'error' => 'deletion_failed',
            ], 500);
        }
    }

    /**
     * Assign a schedule to a staff member.
     */
    public function assignSchedule(AssignScheduleRequest $request, string $id): JsonResponse
    {
        try {
            $schedule = $this->staffService->assignSchedule($id, $request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Schedule assigned successfully',
                'data' => [
                    'id' => $schedule->id,
                    'staff_id' => $schedule->staff_id,
                    'shift_date' => $schedule->shift_date?->toDateString(),
                    'shift_type' => $schedule->shift_type,
                    'start_time' => $schedule->start_time?->format('H:i'),
                    'end_time' => $schedule->end_time?->format('H:i'),
                    'break_start' => $schedule->break_start?->format('H:i'),
                    'break_end' => $schedule->break_end?->format('H:i'),
                    'is_overtime' => $schedule->is_overtime,
                    'status' => $schedule->status,
                    'notes' => $schedule->notes,
                    'created_at' => $schedule->created_at?->toIso8601String(),
                ],
            ], 201);

        } catch (\Exception $e) {
            Log::error('Failed to assign schedule via API', [
                'staff_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to assign schedule',
                'error' => 'schedule_assignment_failed',
            ], 500);
        }
    }

    /**
     * Get today's schedule for a staff member.
     */
    public function todaySchedule(string $id): JsonResponse
    {
        try {
            $schedule = $this->staffService->getTodaySchedule($id);

            if (!$schedule) {
                return response()->json([
                    'success' => false,
                    'message' => 'No schedule found for today',
                    'error' => 'no_schedule',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $schedule->id,
                    'staff_id' => $schedule->staff_id,
                    'shift_date' => $schedule->shift_date?->toDateString(),
                    'shift_type' => $schedule->shift_type,
                    'start_time' => $schedule->start_time?->format('H:i'),
                    'end_time' => $schedule->end_time?->format('H:i'),
                    'is_overtime' => $schedule->is_overtime,
                    'checked_in_at' => $schedule->checked_in_at?->toIso8601String(),
                    'checked_out_at' => $schedule->checked_out_at?->toIso8601String(),
                    'is_completed' => $schedule->isCompleted(),
                    'is_in_progress' => $schedule->isInProgress(),
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => 'fetch_failed',
            ], 500);
        }
    }

    /**
     * Get weekly schedule for a staff member.
     */
    public function weeklySchedule(Request $request, string $id): JsonResponse
    {
        try {
            $weekStart = $request->input('week_start');
            $schedules = $this->staffService->getWeeklySchedule($id, $weekStart);

            return response()->json([
                'success' => true,
                'data' => $schedules->map(function ($schedule) {
                    return [
                        'id' => $schedule->id,
                        'shift_date' => $schedule->shift_date?->toDateString(),
                        'shift_type' => $schedule->shift_type,
                        'start_time' => $schedule->start_time?->format('H:i'),
                        'end_time' => $schedule->end_time?->format('H:i'),
                        'is_overtime' => $schedule->is_overtime,
                        'checked_in_at' => $schedule->checked_in_at?->toIso8601String(),
                        'checked_out_at' => $schedule->checked_out_at?->toIso8601String(),
                    ];
                }),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => 'fetch_failed',
            ], 500);
        }
    }

    /**
     * Check in a staff member.
     */
    public function checkIn(string $id): JsonResponse
    {
        try {
            $schedule = $this->staffService->checkIn($id);

            return response()->json([
                'success' => true,
                'message' => 'Checked in successfully',
                'data' => [
                    'schedule_id' => $schedule->id,
                    'checked_in_at' => $schedule->checked_in_at?->toIso8601String(),
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to check in staff via API', [
                'staff_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => 'checkin_failed',
            ], 500);
        }
    }

    /**
     * Check out a staff member.
     */
    public function checkOut(string $id): JsonResponse
    {
        try {
            $schedule = $this->staffService->checkOut($id);

            return response()->json([
                'success' => true,
                'message' => 'Checked out successfully',
                'data' => [
                    'schedule_id' => $schedule->id,
                    'checked_out_at' => $schedule->checked_out_at?->toIso8601String(),
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to check out staff via API', [
                'staff_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => 'checkout_failed',
            ], 500);
        }
    }

    /**
     * Get staff by department.
     */
    public function byDepartment(string $department): JsonResponse
    {
        try {
            $staff = $this->staffService->getStaffByDepartment($department);

            return response()->json([
                'success' => true,
                'data' => StaffResource::collection($staff),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => 'fetch_failed',
            ], 500);
        }
    }

    /**
     * Get staff by position.
     */
    public function byPosition(string $position): JsonResponse
    {
        try {
            $staff = $this->staffService->getStaffByPosition($position);

            return response()->json([
                'success' => true,
                'data' => StaffResource::collection($staff),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => 'fetch_failed',
            ], 500);
        }
    }

    /**
     * Get staff statistics.
     */
    public function stats(string $id): JsonResponse
    {
        try {
            $stats = $this->staffService->getStaffStats($id);

            return response()->json([
                'success' => true,
                'data' => $stats,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => 'stats_failed',
            ], 500);
        }
    }

    /**
     * Get active staff members.
     */
    public function active(): JsonResponse
    {
        try {
            $staff = $this->staffService->getActiveStaff();

            return response()->json([
                'success' => true,
                'data' => StaffResource::collection($staff),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => 'fetch_failed',
            ], 500);
        }
    }

    /**
     * Get staff statistics overview.
     */
    public function overview(): JsonResponse
    {
        try {
            $stats = $this->staffRepository->getStatistics();

            return response()->json([
                'success' => true,
                'data' => $stats,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => 'overview_failed',
            ], 500);
        }
    }

    /**
     * Get staff schedules between dates.
     */
    public function schedules(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        try {
            $schedules = $this->staffService->getSchedulesBetweenDates(
                $id,
                $request->input('start_date'),
                $request->input('end_date')
            );

            return response()->json([
                'success' => true,
                'data' => $schedules->map(function ($schedule) {
                    return [
                        'id' => $schedule->id,
                        'shift_date' => $schedule->shift_date?->toDateString(),
                        'shift_type' => $schedule->shift_type,
                        'start_time' => $schedule->start_time?->format('H:i'),
                        'end_time' => $schedule->end_time?->format('H:i'),
                        'is_overtime' => $schedule->is_overtime,
                        'checked_in_at' => $schedule->checked_in_at?->toIso8601String(),
                        'checked_out_at' => $schedule->checked_out_at?->toIso8601String(),
                    ];
                }),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => 'fetch_failed',
            ], 500);
        }
    }
}