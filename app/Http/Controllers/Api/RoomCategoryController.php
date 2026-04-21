<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\ApiResponses\ErrorResponse;
use App\Http\ApiResponses\SuccessResponse;
use App\Models\RoomCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RoomCategoryController extends Controller
{
    /**
     * Display a listing of room categories.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->input('per_page', 15);

            $categories = RoomCategory::paginate($perPage);

            return SuccessResponse::paginate($categories, 'Список категорий номеров');
        } catch (\Exception $e) {
            return ErrorResponse::send('CATEGORY_LIST_ERROR', 'Ошибка получения списка категорий', $e->getMessage(), 500);
        }
    }

    /**
     * Store a newly created room category.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:100'],
                'code' => ['required', 'string', 'unique:room_categories,code'],
                'description' => ['nullable', 'string'],
                'base_price' => ['sometimes', 'numeric', 'min:0'],
                'capacity' => ['sometimes', 'integer', 'min:1'],
                'amenities' => ['nullable', 'array'],
                'amenities.*' => ['string'],
            ]);

            $category = RoomCategory::create($validated);

            return SuccessResponse::send($category, 'Категория создана', 201);
        } catch (ValidationException $e) {
            return ErrorResponse::send('VALIDATION_ERROR', 'Ошибка валидации', $e->errors(), 422);
        } catch (\Exception $e) {
            return ErrorResponse::send('CATEGORY_CREATE_ERROR', 'Ошибка создания категории', $e->getMessage(), 500);
        }
    }

    /**
     * Display the specified room category.
     */
    public function show(int $id): JsonResponse
    {
        try {
            $category = RoomCategory::with('rooms')->findOrFail($id);

            return SuccessResponse::send($category, 'Категория номеров');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Категория не найдена', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('CATEGORY_SHOW_ERROR', 'Ошибка получения категории', $e->getMessage(), 500);
        }
    }

    /**
     * Update the specified room category.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        try {
            $category = RoomCategory::findOrFail($id);

            $validated = $request->validate([
                'name' => ['sometimes', 'string', 'max:100'],
                'code' => ['sometimes', 'string', 'unique:room_categories,code,' . $id],
                'description' => ['nullable', 'string'],
                'base_price' => ['sometimes', 'numeric', 'min:0'],
                'capacity' => ['sometimes', 'integer', 'min:1'],
                'amenities' => ['nullable', 'array'],
                'amenities.*' => ['string'],
            ]);

            $category->update($validated);

            return SuccessResponse::send($category, 'Категория обновлена');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Категория не найдена', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('CATEGORY_UPDATE_ERROR', 'Ошибка обновления категории', $e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified room category.
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $category = RoomCategory::findOrFail($id);

            if ($category->rooms()->count() > 0) {
                return ErrorResponse::send('CATEGORY_HAS_ROOMS', 'Невозможно удалить категорию с номерами', null, 400);
            }

            $category->delete();

            return SuccessResponse::send(null, 'Категория удалена');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Категория не найдена', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('CATEGORY_DELETE_ERROR', 'Ошибка удаления категории', $e->getMessage(), 500);
        }
    }
}