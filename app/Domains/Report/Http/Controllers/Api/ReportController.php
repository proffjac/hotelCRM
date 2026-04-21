<?php

namespace App\Domains\Report\Http\Controllers\Api;

use App\Domains\Report\Http\Requests\GenerateReportRequest;
use App\Domains\Report\Models\Report;
use App\Domains\Report\Repositories\ReportRepository;
use App\Domains\Report\Resources\DashboardStatsResource;
use App\Domains\Report\Resources\ReportCollection;
use App\Domains\Report\Resources\ReportResource;
use App\Domains\Report\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ReportController
{
    public function __construct(
        protected ReportService $reportService,
        protected ReportRepository $reportRepository
    ) {}

    /**
     * Display a listing of reports.
     */
    public function index(Request $request): ReportCollection
    {
        $perPage = $request->input('per_page', 15);
        $filters = $request->only([
            'type', 'status', 'search',
            'from_date', 'to_date', 'generated_by'
        ]);

        $reports = $this->reportRepository->paginate($perPage, $filters);

        return new ReportCollection($reports);
    }

    /**
     * Store a newly created report.
     */
    public function store(GenerateReportRequest $request): JsonResponse
    {
        try {
            $report = $this->reportService->generateAndStoreReport(
                $request->input('type'),
                $request->input('start_date'),
                $request->input('end_date'),
                $request->user()?->id,
                $request->input('name')
            );

            return response()->json([
                'success' => true,
                'message' => 'Report generated successfully',
                'data' => new ReportResource($report),
            ], 201);

        } catch (\Exception $e) {
            Log::error('Failed to create report via API', [
                'error' => $e->getMessage(),
                'request' => $request->validated(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to generate report',
                'error' => 'generation_failed',
                'details' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified report.
     */
    public function show(string $id): JsonResponse
    {
        $report = $this->reportRepository->find($id);

        if (!$report) {
            return response()->json([
                'success' => false,
                'message' => 'Report not found',
                'error' => 'not_found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => new ReportResource($report),
        ]);
    }

    /**
     * Update the specified report.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        try {
            $report = $this->reportRepository->findOrFail($id);

            $validated = $request->validate([
                'name' => ['sometimes', 'string', 'max:255'],
                'description' => ['sometimes', 'nullable', 'string'],
            ]);

            $report = $this->reportRepository->update($report, $validated);

            return response()->json([
                'success' => true,
                'message' => 'Report updated successfully',
                'data' => new ReportResource($report),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to update report via API', [
                'report_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update report',
                'error' => 'update_failed',
            ], 500);
        }
    }

    /**
     * Remove the specified report.
     */
    public function destroy(string $id): JsonResponse
    {
        try {
            $report = $this->reportRepository->find($id);

            if (!$report) {
                return response()->json([
                    'success' => false,
                    'message' => 'Report not found',
                    'error' => 'not_found',
                ], 404);
            }

            $this->reportRepository->delete($report);

            return response()->json([
                'success' => true,
                'message' => 'Report deleted successfully',
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to delete report via API', [
                'report_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete report',
                'error' => 'deletion_failed',
            ], 500);
        }
    }

    /**
     * Generate a report without saving (preview).
     */
    public function generate(GenerateReportRequest $request): JsonResponse
    {
        try {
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
                default => throw new \Exception("Unknown report type: {$type}"),
            };

            return response()->json([
                'success' => true,
                'message' => 'Report generated successfully',
                'data' => [
                    'type' => $type,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'result' => $result,
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to generate report via API', [
                'error' => $e->getMessage(),
                'request' => $request->validated(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to generate report',
                'error' => 'generation_failed',
                'details' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get occupancy forecast.
     */
    public function forecast(Request $request): JsonResponse
    {
        $request->validate([
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
        ]);

        try {
            $result = $this->reportService->forecastOccupancy(
                $request->input('month'),
                $request->input('year')
            );

            return response()->json([
                'success' => true,
                'data' => $result,
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to generate forecast via API', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to generate forecast',
                'error' => 'forecast_failed',
            ], 500);
        }
    }

    /**
     * Get dashboard statistics.
     */
    public function dashboardStats(): JsonResponse
    {
        try {
            $stats = $this->reportService->getDashboardStats();

            return response()->json([
                'success' => true,
                'data' => new DashboardStatsResource($stats),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to get dashboard stats via API', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to get dashboard statistics',
                'error' => 'stats_failed',
            ], 500);
        }
    }

    /**
     * Export report to specified format.
     */
    public function export(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'format' => ['required', 'in:pdf,excel,csv,json'],
        ]);

        try {
            $report = $this->reportRepository->findOrFail($id);

            if (!$report->isCompleted()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Only completed reports can be exported',
                    'error' => 'report_not_completed',
                ], 422);
            }

            $format = $request->input('format');
            $filename = str_replace(' ', '_', $report->name) . '_' . now()->format('Ymd_His');

            // In production, you would integrate with PDF/Excel libraries
            // For now, return the data with format info
            return response()->json([
                'success' => true,
                'message' => "Export to {$format} would be generated here",
                'data' => [
                    'report_id' => $report->id,
                    'report_name' => $report->name,
                    'format' => $format,
                    'filename' => "{$filename}.{$format}",
                    'result' => $report->result,
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to export report via API', [
                'report_id' => $id,
                'format' => $request->input('format'),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to export report',
                'error' => 'export_failed',
            ], 500);
        }
    }

    /**
     * Duplicate a report.
     */
    public function duplicate(string $id): JsonResponse
    {
        try {
            $report = $this->reportRepository->findOrFail($id);
            $newReport = $this->reportRepository->duplicate($report);

            return response()->json([
                'success' => true,
                'message' => 'Report duplicated successfully',
                'data' => new ReportResource($newReport),
            ], 201);

        } catch (\Exception $e) {
            Log::error('Failed to duplicate report via API', [
                'report_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to duplicate report',
                'error' => 'duplicate_failed',
            ], 500);
        }
    }

    /**
     * Bulk delete reports.
     */
    public function bulkDelete(Request $request): JsonResponse
    {
        $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['uuid'],
        ]);

        try {
            $count = $this->reportRepository->bulkDelete($request->input('ids'));

            return response()->json([
                'success' => true,
                'message' => "Reports deleted successfully",
                'data' => [
                    'deleted_count' => $count,
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to bulk delete reports via API', [
                'ids' => $request->input('ids'),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete reports',
                'error' => 'bulk_delete_failed',
            ], 500);
        }
    }

    /**
     * Get report statistics.
     */
    public function statistics(Request $request): JsonResponse
    {
        try {
            $from = $request->input('from_date');
            $to = $request->input('to_date');

            $stats = $this->reportRepository->getStatistics($from, $to);

            return response()->json([
                'success' => true,
                'data' => $stats,
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to get report statistics via API', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to get statistics',
                'error' => 'statistics_failed',
            ], 500);
        }
    }

    /**
     * Get recent reports.
     */
    public function recent(Request $request): JsonResponse
    {
        $limit = $request->input('limit', 10);
        $reports = $this->reportRepository->recent($limit);

        return response()->json([
            'success' => true,
            'data' => ReportResource::collection($reports),
        ]);
    }
}