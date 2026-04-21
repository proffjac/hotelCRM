<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\ApiResponses\ErrorResponse;
use App\Http\ApiResponses\SuccessResponse;
use App\Models\Finance\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class InvoiceController extends Controller
{
    /**
     * Display a listing of invoices.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->input('per_page', 15);
            $status = $request->input('status');
            $bookingId = $request->input('booking_id');

            $query = Invoice::with(['booking', 'guest']);

            if ($status) {
                $query->where('status', $status);
            }

            if ($bookingId) {
                $query->where('booking_id', $bookingId);
            }

            $invoices = $query->orderBy('created_at', 'desc')->paginate($perPage);

            return SuccessResponse::paginate($invoices, 'Список счетов');
        } catch (\Exception $e) {
            return ErrorResponse::send('INVOICE_LIST_ERROR', 'Ошибка получения списка счетов', $e->getMessage(), 500);
        }
    }

    /**
     * Store a newly created invoice.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'booking_id' => ['required', 'integer', 'exists:bookings,id'],
                'due_date' => ['nullable', 'date'],
                'items' => ['nullable', 'array'],
                'items.*.description' => ['required', 'string'],
                'items.*.quantity' => ['required', 'numeric'],
                'items.*.unit_price' => ['required', 'numeric'],
                'items.*.tax_rate' => ['nullable', 'numeric'],
            ]);

            $invoice = Invoice::create([
                'booking_id' => $validated['booking_id'],
                'due_date' => $validated['due_date'] ?? null,
                'status' => 'pending',
            ]);

            if (!empty($validated['items'])) {
                foreach ($validated['items'] as $item) {
                    $invoice->items()->create($item);
                }
            }

            return SuccessResponse::send($invoice->load('items'), 'Счёт успешно создан', 201);
        } catch (ValidationException $e) {
            return ErrorResponse::send('VALIDATION_ERROR', 'Ошибка валидации', $e->errors(), 422);
        } catch (\Exception $e) {
            return ErrorResponse::send('INVOICE_CREATE_ERROR', 'Ошибка создания счёта', $e->getMessage(), 500);
        }
    }

    /**
     * Display the specified invoice.
     */
    public function show(int $id): JsonResponse
    {
        try {
            $invoice = Invoice::with(['booking', 'guest', 'items'])->findOrFail($id);

            return SuccessResponse::send($invoice, 'Детали счёта');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Счёт не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('INVOICE_SHOW_ERROR', 'Ошибка получения счёта', $e->getMessage(), 500);
        }
    }

    /**
     * Update the specified invoice.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        try {
            $invoice = Invoice::findOrFail($id);

            if ($invoice->status === 'paid') {
                return ErrorResponse::send('INVOICE_ALREADY_PAID', 'Невозможно изменить оплаченный счёт', null, 400);
            }

            $validated = $request->validate([
                'due_date' => ['sometimes', 'date'],
            ]);

            $invoice->update($validated);

            return SuccessResponse::send($invoice->load('items'), 'Счёт успешно обновлён');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Счёт не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('INVOICE_UPDATE_ERROR', 'Ошибка обновления счёта', $e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified invoice.
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $invoice = Invoice::findOrFail($id);

            if ($invoice->status === 'paid') {
                return ErrorResponse::send('INVOICE_ALREADY_PAID', 'Невозможно удалить оплаченный счёт', null, 400);
            }

            $invoice->delete();

            return SuccessResponse::send(null, 'Счёт успешно удалён');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Счёт не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('INVOICE_DELETE_ERROR', 'Ошибка удаления счёта', $e->getMessage(), 500);
        }
    }

    /**
     * Mark invoice as paid.
     */
    public function pay(Request $request, int $id): JsonResponse
    {
        try {
            $invoice = Invoice::findOrFail($id);

            if ($invoice->status === 'paid') {
                return ErrorResponse::send('INVOICE_ALREADY_PAID', 'Счёт уже оплачен', null, 400);
            }

            $validated = $request->validate([
                'payment_method' => ['nullable', 'string', 'in:cash,card,bank_transfer'],
                'transaction_id' => ['nullable', 'string'],
            ]);

            $invoice->update([
                'status' => 'paid',
                'paid_at' => now(),
                'payment_method' => $validated['payment_method'] ?? null,
                'transaction_id' => $validated['transaction_id'] ?? null,
            ]);

            return SuccessResponse::send($invoice->load('items'), 'Счёт оплачен');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Счёт не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('INVOICE_PAY_ERROR', 'Ошибка оплаты счёта', $e->getMessage(), 500);
        }
    }

    /**
     * Refund invoice.
     */
    public function refund(Request $request, int $id): JsonResponse
    {
        try {
            $invoice = Invoice::findOrFail($id);

            if ($invoice->status !== 'paid') {
                return ErrorResponse::send('INVOICE_NOT_PAID', 'Счёт не оплачен', null, 400);
            }

            $validated = $request->validate([
                'reason' => ['nullable', 'string', 'max:500'],
            ]);

            $invoice->update([
                'status' => 'refunded',
                'refund_reason' => $validated['reason'] ?? null,
                'refunded_at' => now(),
            ]);

            return SuccessResponse::send($invoice->load('items'), 'Счёт возвращён');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Счёт не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('INVOICE_REFUND_ERROR', 'Ошибка возврата счёта', $e->getMessage(), 500);
        }
    }
}