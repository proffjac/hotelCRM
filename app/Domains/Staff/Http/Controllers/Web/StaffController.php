<?php

namespace App\Domains\Staff\Http\Controllers\Web;

use App\Domains\Staff\Http\Requests\AssignScheduleRequest;
use App\Domains\Staff\Http\Requests\CreateStaffRequest;
use App\Domains\Staff\Http\Requests\UpdateStaffRequest;
use App\Domains\Staff\Models\Staff;
use App\Domains\Staff\Models\StaffSchedule;
use App\Domains\Staff\Repositories\StaffRepository;
use App\Domains\Staff\Services\StaffService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class StaffController
{
    public function __construct(
        protected StaffService $staffService,
        protected StaffRepository $staffRepository
    ) {}

    /**
     * Display a listing of staff members.
     */
    public function index(Request $request): View
    {
        $filters = $request->only([
            'is_active', 'is_full_time', 'department', 'position', 'search'
        ]);

        $staff = $this->staffRepository->paginate(15, $filters);

        $departments = $this->staffRepository->getDepartments();
        $positions = $this->staffRepository->getPositions();

        return view('staff.index', [
            'staff' => $staff,
            'filters' => $filters,
            'departments' => $departments,
            'positions' => $positions,
        ]);
    }

    /**
     * Show the form for creating a new staff member.
     */
    public function create(Request $request): View
    {
        $departments = $this->staffRepository->getDepartments();
        $positions = $this->staffRepository->getPositions();

        return view('staff.create', [
            'departments' => $departments,
            'positions' => $positions,
        ]);
    }

    /**
     * Store a newly created staff member.
     */
    public function store(CreateStaffRequest $request): RedirectResponse
    {
        try {
            $staff = $this->staffService->createStaff($request->validated());

            return redirect()
                ->route('staff.show', $staff->id)
                ->with('success', 'Сотрудник успешно создан');

        } catch (\Exception $e) {
            Log::error('Failed to create staff', [
                'error' => $e->getMessage(),
                'request' => $request->validated(),
            ]);

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Ошибка при создании сотрудника: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified staff member.
     */
    public function show(string $id): View
    {
        $staff = $this->staffRepository->findOrFail($id);
        $staff->load(['schedules' => function ($query) {
            $query->orderBy('shift_date', 'desc')->limit(20);
        }, 'user']);

        $stats = $this->staffService->getStaffStats($id);
        $todaySchedule = $this->staffService->getTodaySchedule($id);
        $weeklySchedule = $this->staffService->getWeeklySchedule($id);

        return view('staff.show', [
            'staff' => $staff,
            'stats' => $stats,
            'todaySchedule' => $todaySchedule,
            'weeklySchedule' => $weeklySchedule,
        ]);
    }

    /**
     * Show the form for editing the specified staff member.
     */
    public function edit(string $id): View
    {
        $staff = $this->staffRepository->findOrFail($id);
        $departments = $this->staffRepository->getDepartments();
        $positions = $this->staffRepository->getPositions();

        return view('staff.edit', [
            'staff' => $staff,
            'departments' => $departments,
            'positions' => $positions,
        ]);
    }

    /**
     * Update the specified staff member.
     */
    public function update(UpdateStaffRequest $request, string $id): RedirectResponse
    {
        try {
            $staff = $this->staffService->updateStaff($id, $request->validated());

            return redirect()
                ->route('staff.show', $staff->id)
                ->with('success', 'Данные сотрудника успешно обновлены');

        } catch (\Exception $e) {
            Log::error('Failed to update staff', [
                'staff_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Ошибка при обновлении сотрудника: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified staff member.
     */
    public function destroy(string $id): RedirectResponse
    {
        try {
            $this->staffService->deleteStaff($id);

            return redirect()
                ->route('staff.index')
                ->with('success', 'Сотрудник успешно удален');

        } catch (\Exception $e) {
            Log::error('Failed to delete staff', [
                'staff_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Ошибка при удалении сотрудника: ' . $e->getMessage());
        }
    }

    /**
     * Show the form for assigning a schedule.
     */
    public function assignScheduleForm(string $id): View
    {
        $staff = $this->staffRepository->findOrFail($id);

        return view('staff.assign-schedule', [
            'staff' => $staff,
        ]);
    }

    /**
     * Assign a schedule to a staff member.
     */
    public function assignSchedule(AssignScheduleRequest $request, string $id): RedirectResponse
    {
        try {
            $schedule = $this->staffService->assignSchedule($id, $request->validated());

            return redirect()
                ->route('staff.show', $id)
                ->with('success', sprintf(
                    'График назначен на %s (%s)',
                    $schedule->shift_date->format('d.m.Y'),
                    $schedule->shift_type
                ));

        } catch (\Exception $e) {
            Log::error('Failed to assign schedule', [
                'staff_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Ошибка при назначении графика: ' . $e->getMessage());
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
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $schedule->id,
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
            ], 500);
        }
    }

    /**
     * Check in a staff member.
     */
    public function checkIn(string $id): RedirectResponse
    {
        try {
            $schedule = $this->staffService->checkIn($id);

            return redirect()
                ->back()
                ->with('success', sprintf(
                    'Отметка о приходе сделана в %s',
                    $schedule->checked_in_at->format('H:i')
                ));

        } catch (\Exception $e) {
            Log::error('Failed to check in staff', [
                'staff_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Ошибка при отметке прихода: ' . $e->getMessage());
        }
    }

    /**
     * Check out a staff member.
     */
    public function checkOut(string $id): RedirectResponse
    {
        try {
            $schedule = $this->staffService->checkOut($id);

            return redirect()
                ->back()
                ->with('success', sprintf(
                    'Отметка об уходе сделана в %s',
                    $schedule->checked_out_at->format('H:i')
                ));

        } catch (\Exception $e) {
            Log::error('Failed to check out staff', [
                'staff_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Ошибка при отметке ухода: ' . $e->getMessage());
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
                'data' => $staff->map(fn($s) => [
                    'id' => $s->id,
                    'employee_number' => $s->employee_number,
                    'full_name' => $s->full_name,
                    'position' => $s->position,
                ]),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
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
            ], 500);
        }
    }
}