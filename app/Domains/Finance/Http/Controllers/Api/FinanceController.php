<?php

namespace App\Domains\Finance\Http\Controllers\Api;

use App\Domains\Finance\Http\Requests\CreateFinanceRequest;
use App\Domains\Finance\Http\Requests\CreateInvoiceRequest;
use App\Domains\Finance\Models\Invoice;
use App\Domains\Finance\Repositories\FinanceRepository;
use App\Domains\Finance\Repositories\InvoiceRepository;
use App\Domains\Finance\Resources\FinanceResource;
use App\Domains\Finance\Resources\InvoiceCollection;
use App\Domains\Finance\Resources\InvoiceResource;
use App\Domains\Finance\Services\FinanceService;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FinanceController extends Controller
{
    public function __construct(
        protected FinanceService $financeService,
        protected FinanceRepository $financeRepository,
        protected InvoiceRepository $invoiceRepository
    ) {}

    /**
     * Display a listing of finances.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->only([
            'type', 'category', 'payment_method', 'payment_status',
            'booking_id', 'invoice_id', 'currency', 'search'
        ]);
        $perPage = $request->get('per_page', 15);

        $finances = $this->financeRepository->paginate($perPage, $filters);

        return FinanceResource::collection($finances);
    }

    /**
     * Store a newly created finance entry.
     */
    public function store(CreateFinanceRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $finance = $this->financeService->createFinanceEntry($validated);

        return (new FinanceResource($finance))
            ->response()
            ->setStatusCode(201)
            ->header('Location', route('api.finance.show', $finance->id));
    }

    /**
     * Display the specified finance entry.
     */
    public function show(string $id): FinanceResource
    {
        $finance = $this->financeRepository->findOrFail($id);

        return new FinanceResource($finance);
    }

    /**
     * Update the specified finance entry.
     */
    public function update(Request $request, string $id): FinanceResource|JsonResponse
    {
        $finance = $this->financeRepository->findOrFail($id);

        $validated = $request->validate([
            'type' => 'sometimes|in:income,expense',
            'category' => 'sometimes|string|max:100',
            'description' => 'sometimes|string|max:500',
            'amount' => 'sometimes|numeric|min:0.01',
            'payment_method' => 'sometimes|in:cash,card,bank_transfer,online',
            'payment_status' => 'sometimes|in:pending,completed,refunded',
            'reference_number' => 'nullable|string|max:100',
            'processed_at' => 'nullable|date',
        ]);

        $finance = $this->financeRepository->update($finance, $validated);

        return new FinanceResource($finance);
    }

    /**
     * Remove the specified finance entry.
     */
    public function destroy(string $id): JsonResponse
    {
        $finance = $this->financeRepository->find($id);

        if (!$finance) {
            return response()->json([
                'message' => 'Finance entry not found.',
            ], 404);
        }

        // Don't allow deletion of completed payments
        if ($finance->isCompleted()) {
            return response()->json([
                'message' => 'Cannot delete completed payment entries.',
            ], 422);
        }

        $this->financeRepository->delete($finance);

        return response()->json(null, 204);
    }

    /**
     * Process a payment.
     */
    public function processPayment(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'booking_id' => 'required_without:invoice_id|exists:bookings,id',
            'invoice_id' => 'required_without:booking_id|exists:invoices,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:cash,card,bank_transfer,online',
            'notes' => 'nullable|string|max:500',
            'metadata' => 'nullable|array',
        ]);

        $bookingId = $validated['booking_id'] ?? null;
        $invoiceId = $validated['invoice_id'] ?? null;

        // If invoice is provided, get booking from invoice
        if (!$bookingId && $invoiceId) {
            $invoice = $this->invoiceRepository->find($invoiceId);
            $bookingId = $invoice?->booking_id;
        }

        if (!$bookingId) {
            return response()->json([
                'message' => 'Booking ID is required.',
            ], 422);
        }

        $finance = $this->financeService->processPayment(
            $bookingId,
            $validated['payment_method'],
            $validated['amount'],
            $invoiceId,
            auth()->id(),
            [
                'notes' => $validated['notes'] ?? null,
                'metadata' => $validated['metadata'] ?? [],
            ]
        );

        return (new FinanceResource($finance))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Process a refund.
     */
    public function refund(Request $request, string $id): JsonResponse
    {
        $finance = $this->financeRepository->findOrFail($id);

        $validated = $request->validate([
            'amount' => "required|numeric|min:0.01|max:{$finance->amount}",
            'reason' => 'required|string|max:500',
        ]);

        $refund = $this->financeService->refundPayment(
            $id,
            $validated['amount'],
            $validated['reason'],
            auth()->id()
        );

        return (new FinanceResource($refund))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Generate an invoice.
     */
    public function generateInvoice(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'booking_id' => 'required|exists:bookings,id',
            'items' => 'nullable|array',
            'items.*.description' => 'required_with:items|string|max:500',
            'items.*.quantity' => 'required_with:items|numeric|min:0.01',
            'items.*.unit_price' => 'required_with:items|numeric|min:0',
            'items.*.tax_rate' => 'nullable|numeric|min:0|max:100',
            'items.*.discount_amount' => 'nullable|numeric|min:0',
            'due_date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
            'terms' => 'nullable|string|max:2000',
        ]);

        $items = isset($validated['items']) ? $validated['items'] : null;
        $options = [
            'due_date' => $validated['due_date'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'terms' => $validated['terms'] ?? null,
        ];

        $invoice = $this->financeService->generateInvoice(
            $validated['booking_id'],
            $items,
            $options
        );

        return (new InvoiceResource($invoice))
            ->response()
            ->setStatusCode(201)
            ->header('Location', route('api.invoices.show', $invoice->id));
    }

    /**
     * List all invoices.
     */
    public function invoices(Request $request): InvoiceCollection
    {
        $filters = $request->only([
            'status', 'booking_id', 'currency', 'search',
            'issue_date_from', 'issue_date_to', 'due_date_from', 'due_date_to'
        ]);
        $perPage = $request->get('per_page', 15);

        $invoices = $this->invoiceRepository->paginate($perPage, $filters);

        return new InvoiceCollection($invoices);
    }

    /**
     * Show invoice details.
     */
    public function showInvoice(string $id): InvoiceResource
    {
        $invoice = $this->invoiceRepository->findOrFail($id);

        return new InvoiceResource($invoice);
    }

    /**
     * Mark invoice as paid.
     */
    public function markInvoicePaid(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'amount' => 'nullable|numeric|min:0.01',
            'payment_method' => 'required|in:cash,card,bank_transfer,online',
            'notes' => 'nullable|string',
            'metadata' => 'nullable|array',
        ]);

        $invoice = $this->invoiceRepository->findOrFail($id);

        // If amount not provided, use remaining amount
        if (!isset($validated['amount'])) {
            $validated['amount'] = $invoice->remaining_amount;
        }

        $invoice = $this->financeService->markInvoiceAsPaid($id, $validated);

        return (new InvoiceResource($invoice))->response();
    }

    /**
     * Issue an invoice (change from draft to issued).
     */
    public function issueInvoice(Request $request, string $id): JsonResponse
    {
        $invoice = $this->invoiceRepository->findOrFail($id);

        $validated = $request->validate([
            'due_date' => 'nullable|date',
        ]);

        $dueDate = isset($validated['due_date'])
            ? Carbon::parse($validated['due_date'])
            : null;

        $invoice = $this->invoiceRepository->issue($invoice, $dueDate);

        return (new InvoiceResource($invoice))->response();
    }

    /**
     * Cancel an invoice.
     */
    public function cancelInvoice(Request $request, string $id): JsonResponse
    {
        $invoice = $this->invoiceRepository->findOrFail($id);

        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $invoice = $this->invoiceRepository->cancel($invoice, $validated['reason'] ?? null);

        return (new InvoiceResource($invoice))->response();
    }

    /**
     * Get revenue report.
     */
    public function revenueReport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'group_by' => 'nullable|in:hour,day,week,month',
        ]);

        $startDate = Carbon::parse($validated['start_date']);
        $endDate = Carbon::parse($validated['end_date']);
        $groupBy = $validated['group_by'] ?? 'day';

        $report = $this->financeService->getRevenueReport($startDate, $endDate, $groupBy);

        return response()->json($report);
    }

    /**
     * Get daily statistics.
     */
    public function dailyStats(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => 'nullable|date',
        ]);

        $date = isset($validated['date'])
            ? Carbon::parse($validated['date'])
            : Carbon::today();

        $stats = $this->financeService->getDailyStats($date);

        return response()->json($stats);
    }

    /**
     * Calculate occupancy cost for a booking.
     */
    public function occupancyCost(string $bookingId): JsonResponse
    {
        $cost = $this->financeService->calculateOccupancyCost($bookingId);

        return response()->json($cost);
    }

    /**
     * Get pending payments.
     */
    public function pending(): AnonymousResourceCollection
    {
        $pending = $this->financeRepository->pending()->get();

        return FinanceResource::collection($pending);
    }

    /**
     * Get overdue invoices.
     */
    public function overdueInvoices(): InvoiceCollection
    {
        $invoices = $this->invoiceRepository->overdue()->get();

        return new InvoiceCollection($invoices);
    }
}