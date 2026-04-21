<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\ApiResponses\ErrorResponse;
use App\Http\ApiResponses\SuccessResponse;
use App\Models\Booking\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ServiceController extends Controller
{
    /**
     * Display a listing of services.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->input('per_page', 15);
            $categoryId = $request->input('category_id');

            $query = Service::with('category');

            if ($categoryId) {
                $query->where('category_id', $categoryId);
            }

            $services = $query->orderBy('name')->paginate($perPage);

            return SuccessResponse::paginate($services, 'Список услуг');
        } catch (\Exception $e) {
            return ErrorResponse::send('SERVICE_LIST_ERROR', 'Ошибка получения списка услуг', $e->getMessage(), 500);
        }
    }

    /**
     * Store a newly created service.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:100'],
                'description' => ['nullable', 'string'],
                'category_id' => ['required', 'integer', 'exists:service_categories,id'],
                'price' => ['required', 'numeric', 'min:0'],
                'is_active' => ['sometimes', 'boolean'],
            ]);

            $service = Service::create($validated);

            return SuccessResponse::send($service->load('category'), 'Услуга создана', 201);
        } catch (ValidationException $e) {
            return ErrorResponse::send('VALIDATION_ERROR', 'Ошибка валидации', $e->errors(), 422);
        } catch (\Exception $e) {
            return ErrorResponse::send('SERVICE_CREATE_ERROR', 'Ошибка создания услуги', $e->getMessage(), 500);
        }
    }

    /**
     * Display the specified service.
     */
    public function show(int $id): JsonResponse
    {
        try {
            $service = Service::with('category')->findOrFail($id);

            return SuccessResponse::send($service, 'Данные услуги');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Услуга не найдена', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('SERVICE_SHOW_ERROR', 'Ошибка получения услуги', $e->getMessage(), 500);
        }
    }

    /**
     * Update the specified service.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        try {
            $service = Service::findOrFail($id);

            $validated = $request->validate([
                'name' => ['sometimes', 'string', 'max:100'],
                'description' => ['nullable', 'string'],
                'category_id' => ['sometimes', 'integer', 'exists:service_categories,id'],
                'price' => ['sometimes', 'numeric', 'min:0'],
                'is_active' => ['sometimes', 'boolean'],
            ]);

            $service->update($validated);

            return SuccessResponse::send($service->load('category'), 'Услуга обновлена');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Услуга не найдена', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('SERVICE_UPDATE_ERROR', 'Ошибка обновления услуги', $e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified service.
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $service = Service::findOrFail($id);
            $service->delete();

            return SuccessResponse::send(null, 'Услуга удалена');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Услуга не найдена', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('SERVICE_DELETE_ERROR', 'Ошибка удаления услуги', $e->getMessage(), 500);
        }
    }
}