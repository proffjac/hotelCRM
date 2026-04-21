<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\ApiResponses\ErrorResponse;
use App\Http\ApiResponses\SuccessResponse;
use App\Models\Report\Models\Report;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    /**
     * Display a listing of reports.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->input('per_page', 15);
            $type = $request->input('type');

            $query = Report::query();

            if ($type) {
                $query->where('type', $type);
            }

            $reports = $query->orderBy('created_at', 'desc')->paginate($perPage);

            return SuccessResponse::paginate($reports, 'Список отчётов');
        } catch (\Exception $e) {
            return ErrorResponse::send('REPORT_LIST_ERROR', 'Ошибка получения списка отчётов', $e->getMessage(), 500);
        }
    }

    /**
     * Generate a new report.
     */
    public function generate(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'type' => ['required', 'string', 'in:occupancy,revenue,guest,booking'],
                'date_from' => ['nullable', 'date'],
                'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
                'filters' => ['nullable', 'array'],
            ]);

            $report = Report::create([
                'type' => $validated['type'],
                'date_from' => $validated['date_from'] ?? null,
                'date_to' => $validated['date_to'] ?? null,
                'filters' => $validated['filters'] ?? null,
                'status' => 'processing',
                'generated_by' => $request->user()->id,
            ]);

            // TODO: Dispatch job to generate report

            return SuccessResponse::send($report, 'Отчёт генерируется', 201);
        } catch (ValidationException $e) {
            return ErrorResponse::send('VALIDATION_ERROR', 'Ошибка валидации', $e->errors(), 422);
        } catch (\Exception $e) {
            return ErrorResponse::send('REPORT_GENERATE_ERROR', 'Ошибка генерации отчёта', $e->getMessage(), 500);
        }
    }

    /**
     * Display the specified report.
     */
    public function show(int $id): JsonResponse
    {
        try {
            $report = Report::findOrFail($id);

            return SuccessResponse::send($report, 'Детали отчёта');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Отчёт не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('REPORT_SHOW_ERROR', 'Ошибка получения отчёта', $e->getMessage(), 500);
        }
    }

    /**
     * Download report.
     */
    public function download(int $id, Request $request): JsonResponse
    {
        try {
            $report = Report::findOrFail($id);

            $format = $request->input('format', 'pdf');

            if ($report->status !== 'completed') {
                return ErrorResponse::send('REPORT_NOT_READY', 'Отчёт ещё не готов', null, 400);
            }

            // TODO: Return file download response
            return SuccessResponse::send([
                'download_url' => "/reports/{$report->id}/download/{$format}",
            ], 'URL для скачивания');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Отчёт не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('REPORT_DOWNLOAD_ERROR', 'Ошибка скачивания отчёта', $e->getMessage(), 500);
        }
    }
}