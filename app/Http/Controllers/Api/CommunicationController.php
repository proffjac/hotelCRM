<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\ApiResponses\ErrorResponse;
use App\Http\ApiResponses\SuccessResponse;
use App\Models\Communication\Communication;
use App\Models\Communication\CommunicationTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CommunicationController extends Controller
{
    /**
     * Display a listing of communications.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->input('per_page', 15);
            $type = $request->input('type');
            $status = $request->input('status');

            $query = Communication::with(['guest']);

            if ($type) {
                $query->where('type', $type);
            }

            if ($status) {
                $query->where('status', $status);
            }

            $communications = $query->orderBy('created_at', 'desc')->paginate($perPage);

            return SuccessResponse::paginate($communications, 'Список коммуникаций');
        } catch (\Exception $e) {
            return ErrorResponse::send('COMMUNICATION_LIST_ERROR', 'Ошибка получения списка', $e->getMessage(), 500);
        }
    }

    /**
     * Store a newly created communication.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'guest_id' => ['required', 'integer', 'exists:guests,id'],
                'type' => ['required', 'string', 'in:email,sms,push'],
                'subject' => ['required', 'string', 'max:255'],
                'content' => ['required', 'string'],
                'template_id' => ['nullable', 'integer', 'exists:communication_templates,id'],
                'scheduled_at' => ['nullable', 'date'],
            ]);

            $communication = Communication::create([
                'guest_id' => $validated['guest_id'],
                'type' => $validated['type'],
                'subject' => $validated['subject'],
                'content' => $validated['content'],
                'template_id' => $validated['template_id'] ?? null,
                'scheduled_at' => $validated['scheduled_at'] ?? null,
                'status' => 'draft',
            ]);

            return SuccessResponse::send($communication->load('guest'), 'Коммуникация создана', 201);
        } catch (ValidationException $e) {
            return ErrorResponse::send('VALIDATION_ERROR', 'Ошибка валидации', $e->errors(), 422);
        } catch (\Exception $e) {
            return ErrorResponse::send('COMMUNICATION_CREATE_ERROR', 'Ошибка создания коммуникации', $e->getMessage(), 500);
        }
    }

    /**
     * Display the specified communication.
     */
    public function show(int $id): JsonResponse
    {
        try {
            $communication = Communication::with(['guest', 'template'])->findOrFail($id);

            return SuccessResponse::send($communication, 'Детали коммуникации');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Коммуникация не найдена', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('COMMUNICATION_SHOW_ERROR', 'Ошибка получения коммуникации', $e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified communication.
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $communication = Communication::findOrFail($id);

            if ($communication->sent_at !== null) {
                return ErrorResponse::send('COMMUNICATION_ALREADY_SENT', 'Невозможно удалить отправленную коммуникацию', null, 400);
            }

            $communication->delete();

            return SuccessResponse::send(null, 'Коммуникация удалена');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Коммуникация не найдена', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('COMMUNICATION_DELETE_ERROR', 'Ошибка удаления коммуникации', $e->getMessage(), 500);
        }
    }

    /**
     * Send communication.
     */
    public function send(int $id): JsonResponse
    {
        try {
            $communication = Communication::findOrFail($id);

            if ($communication->sent_at !== null) {
                return ErrorResponse::send('COMMUNICATION_ALREADY_SENT', 'Коммуникация уже отправлена', null, 400);
            }

            $communication->update([
                'status' => 'queued',
                'queued_at' => now(),
            ]);

            // TODO: Dispatch job to send communication

            return SuccessResponse::send($communication, 'Коммуникация поставлена в очередь на отправку');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Коммуникация не найдена', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('COMMUNICATION_SEND_ERROR', 'Ошибка отправки коммуникации', $e->getMessage(), 500);
        }
    }

    /**
     * List templates.
     */
    public function templates(): JsonResponse
    {
        try {
            $templates = CommunicationTemplate::orderBy('name')->get();

            return SuccessResponse::send($templates, 'Список шаблонов');
        } catch (\Exception $e) {
            return ErrorResponse::send('TEMPLATE_LIST_ERROR', 'Ошибка получения шаблонов', $e->getMessage(), 500);
        }
    }

    /**
     * Store a new template.
     */
    public function storeTemplate(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'type' => ['required', 'string', 'in:email,sms,push'],
                'subject' => ['required', 'string', 'max:255'],
                'content' => ['required', 'string'],
            ]);

            $template = CommunicationTemplate::create($validated);

            return SuccessResponse::send($template, 'Шаблон создан', 201);
        } catch (ValidationException $e) {
            return ErrorResponse::send('VALIDATION_ERROR', 'Ошибка валидации', $e->errors(), 422);
        } catch (\Exception $e) {
            return ErrorResponse::send('TEMPLATE_CREATE_ERROR', 'Ошибка создания шаблона', $e->getMessage(), 500);
        }
    }
}