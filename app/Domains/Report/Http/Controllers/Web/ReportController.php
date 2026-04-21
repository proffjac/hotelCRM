<?php

namespace App\Domains\Report\Http\Controllers\Web;

use App\Domains\Report\Http\Requests\GenerateReportRequest;
use App\Domains\Report\Models\Report;
use App\Domains\Report\Repositories\ReportRepository;
use App\Domains\Report\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController
{
    public function __construct(
        protected ReportService $reportService,
        protected ReportRepository $reportRepository
    ) {}

    /**
     * Display a listing of reports.
     */
    public function index(Request $request): View
    {
        $filters = $request->only(['type', 'status', 'search', 'from_date', 'to_date']);

        $reports = $this->reportRepository->paginate(15, $filters);

        $reportTypes = [
            Report::TYPE_OCCUPANCY => 'Загрузка',
            Report::TYPE_REVENUE => 'Выручка',
            Report::TYPE_GUEST => 'Гости',
            Report::TYPE_STAFF => 'Персонал',
            Report::TYPE_FINANCIAL => 'Финансы',
            Report::TYPE_BOOKING => 'Бронирования',
        ];

        $reportStatuses = [
            'pending' => 'Ожидает',
            'processing' => 'В процессе',
            'completed' => 'Завершён',
            'failed' => 'Ошибка',
        ];

        return view('reports.index', [
            'reports' => $reports,
            'filters' => $filters,
            'reportTypes' => $reportTypes,
            'reportStatuses' => $reportStatuses,
        ]);
    }

    /**
     * Show the form for creating a new report.
     */
    public function create(Request $request): View
    {
        $reportTypes = [
            Report::TYPE_OCCUPANCY => 'Отчёт по загрузке',
            Report::TYPE_REVENUE => 'Отчёт по выручке',
            Report::TYPE_GUEST => 'Отчёт по гостям',
            Report::TYPE_STAFF => 'Отчёт по персоналу',
            Report::TYPE_FINANCIAL => 'Финансовый отчёт',
            Report::TYPE_BOOKING => 'Отчёт по бронированиям',
        ];

        $defaultStartDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $defaultEndDate = $request->input('end_date', now()->endOfMonth()->format('Y-m-d'));
        $defaultType = $request->input('type', Report::TYPE_OCCUPANCY);

        return view('reports.create', [
            'reportTypes' => $reportTypes,
            'defaultStartDate' => $defaultStartDate,
            'defaultEndDate' => $defaultEndDate,
            'defaultType' => $defaultType,
        ]);
    }

    /**
     * Store a newly created report.
     */
    public function store(GenerateReportRequest $request): RedirectResponse
    {
        try {
            $report = $this->reportService->generateAndStoreReport(
                $request->input('type'),
                $request->input('start_date'),
                $request->input('end_date'),
                $request->user()?->id,
                $request->input('name')
            );

            return redirect()
                ->route('reports.show', $report->id)
                ->with('success', 'Отчёт успешно создан');

        } catch (\Exception $e) {
            Log::error('Failed to create report via web', [
                'error' => $e->getMessage(),
                'request' => $request->validated(),
            ]);

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Ошибка при создании отчёта: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified report.
     */
    public function show(string $id): View
    {
        $report = $this->reportRepository->findOrFail($id);

        return view('reports.show', [
            'report' => $report,
        ]);
    }

    /**
     * Show the form for editing the specified report.
     */
    public function edit(string $id): View
    {
        $report = $this->reportRepository->findOrFail($id);

        return view('reports.edit', [
            'report' => $report,
        ]);
    }

    /**
     * Update the specified report.
     */
    public function update(Request $request, string $id): RedirectResponse
    {
        try {
            $report = $this->reportRepository->findOrFail($id);

            $this->reportRepository->update($report, [
                'name' => $request->input('name', $report->name),
                'description' => $request->input('description', $report->description),
            ]);

            return redirect()
                ->route('reports.show', $id)
                ->with('success', 'Отчёт успешно обновлён');

        } catch (\Exception $e) {
            Log::error('Failed to update report via web', [
                'report_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Ошибка при обновлении отчёта: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified report.
     */
    public function destroy(string $id): RedirectResponse
    {
        try {
            $report = $this->reportRepository->findOrFail($id);
            $this->reportRepository->delete($report);

            return redirect()
                ->route('reports.index')
                ->with('success', 'Отчёт успешно удалён');

        } catch (\Exception $e) {
            Log::error('Failed to delete report via web', [
                'report_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Ошибка при удалении отчёта: ' . $e->getMessage());
        }
    }

    /**
     * Generate a report without saving.
     */
    public function generate(GenerateReportRequest $request): View
    {
        $type = $request->input('type');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $result = match ($type) {
            Report::TYPE_OCCUPANCY => $this->reportService->generateOccupancyReport($startDate, $endDate),
            Report::TYPE_REVENUE => $this->reportService->generateRevenueReport($startDate, $endDate),
            Report::TYPE_GUEST => $this->reportService->generateGuestReport($startDate, $endDate),
            Report::TYPE_STAFF => $this->reportService->generateStaffReport($startDate, $endDate),
            Report::TYPE_FINANCIAL => $this->reportService->generateFinancialReport($startDate, $endDate),
            Report::TYPE_BOOKING => $this->reportService->generateBookingReport($startDate, $endDate),
            default => throw new \Exception("Неизвестный тип отчёта: {$type}"),
        };

        $typeLabels = [
            Report::TYPE_OCCUPANCY => 'Загрузка',
            Report::TYPE_REVENUE => 'Выручка',
            Report::TYPE_GUEST => 'Гости',
            Report::TYPE_STAFF => 'Персонал',
            Report::TYPE_FINANCIAL => 'Финансы',
            Report::TYPE_BOOKING => 'Бронирования',
        ];

        return view('reports.preview', [
            'result' => $result,
            'type' => $type,
            'typeLabel' => $typeLabels[$type] ?? $type,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);
    }

    /**
     * Export report to file.
     */
    public function export(Request $request, string $id, string $format = 'pdf'): StreamedResponse|RedirectResponse
    {
        try {
            $report = $this->reportRepository->findOrFail($id);

            if (!$report->isCompleted()) {
                return redirect()
                    ->back()
                    ->with('error', 'Можно экспортировать только завершённые отчёты');
            }

            $filename = str_replace(' ', '_', $report->name) . '_' . now()->format('Ymd_His');

            // For now, return the result as JSON for further processing
            // In production, you would integrate with PDF/Excel libraries
            return response()->json([
                'success' => true,
                'message' => 'Export functionality would be implemented here',
                'report_id' => $report->id,
                'format' => $format,
                'filename' => $filename,
                'data' => $report->result,
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to export report', [
                'report_id' => $id,
                'format' => $format,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Ошибка при экспорте отчёта: ' . $e->getMessage());
        }
    }

    /**
     * Get dashboard statistics.
     */
    public function dashboard(): View
    {
        $stats = $this->reportService->getDashboardStats();

        return view('reports.dashboard', [
            'stats' => $stats,
        ]);
    }

    /**
     * Duplicate a report.
     */
    public function duplicate(string $id): RedirectResponse
    {
        try {
            $report = $this->reportRepository->findOrFail($id);
            $newReport = $this->reportRepository->duplicate($report);

            return redirect()
                ->route('reports.edit', $newReport->id)
                ->with('success', 'Отчёт продублирован. Вы можете изменить его параметры.');

        } catch (\Exception $e) {
            Log::error('Failed to duplicate report', [
                'report_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Ошибка при дублировании отчёта: ' . $e->getMessage());
        }
    }

    /**
     * Bulk delete reports.
     */
    public function bulkDelete(Request $request): RedirectResponse
    {
        $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['uuid'],
        ]);

        try {
            $count = $this->reportRepository->bulkDelete($request->input('ids'));

            return redirect()
                ->route('reports.index')
                ->with('success', "Удалено отчётов: {$count}");

        } catch (\Exception $e) {
            Log::error('Failed to bulk delete reports', [
                'ids' => $request->input('ids'),
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Ошибка при массовом удалении отчётов: ' . $e->getMessage());
        }
    }
}