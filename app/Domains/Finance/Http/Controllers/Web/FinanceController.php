<?php

namespace App\Domains\Finance\Http\Controllers\Web;

use App\Domains\Finance\Http\Requests\CreateFinanceRequest;
use App\Domains\Finance\Models\Finance;
use App\Domains\Finance\Models\Invoice;
use App\Domains\Finance\Repositories\FinanceRepository;
use App\Domains\Finance\Repositories\InvoiceRepository;
use App\Domains\Finance\Services\FinanceService;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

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
    public function index(Request $request): View
    {
        $filters = $request->only(['type', 'category', 'payment_method', 'payment_status', 'search']);
        $perPage = $request->get('per_page', 25);

        $finances = $this->financeRepository->paginate($perPage, $filters);

        return view('finance.index', [
            'finances' => $finances,
            'filters' => $filters,
        ]);
    }

    /**
     * Show the form for creating a new finance entry.
     */
    public function create(): View
    {
        return view('finance.create', [
            'finance' => null,
            'paymentMethods' => [
                'cash' => 'Cash',
                'card' => 'Card',
                'bank_transfer' => 'Bank Transfer',
                'online' => 'Online Payment',
            ],
            'types' => [
                'income' => 'Income',
                'expense' => 'Expense',
            ],
        ]);
    }

    /**
     * Store a newly created finance entry.
     */
    public function store(CreateFinanceRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $finance = $this->financeService->createFinanceEntry($validated);

        return redirect()
            ->route('finance.show', $finance->id)
            ->with('success', 'Finance entry created successfully.');
    }

    /**
     * Display the specified finance entry.
     */
    public function show(string $id): View|RedirectResponse
    {
        $finance = $this->financeRepository->find($id);

        if (!$finance) {
            return redirect()->route('finance.index')
                ->with('error', 'Finance entry not found.');
        }

        return view('finance.show', [
            'finance' => $finance,
        ]);
    }

    /**
     * Show the form for editing the specified finance entry.
     */
    public function edit(string $id): View|RedirectResponse
    {
        $finance = $this->financeRepository->find($id);

        if (!$finance) {
            return redirect()->route('finance.index')
                ->with('error', 'Finance entry not found.');
        }

        return view('finance.edit', [
            'finance' => $finance,
            'paymentMethods' => [
                'cash' => 'Cash',
                'card' => 'Card',
                'bank_transfer' => 'Bank Transfer',
                'online' => 'Online Payment',
            ],
            'types' => [
                'income' => 'Income',
                'expense' => 'Expense',
            ],
            'statuses' => [
                'pending' => 'Pending',
                'completed' => 'Completed',
                'refunded' => 'Refunded',
            ],
        ]);
    }

    /**
     * Update the specified finance entry.
     */
    public function update(Request $request, string $id): RedirectResponse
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
        ]);

        $this->financeRepository->update($finance, $validated);

        return redirect()
            ->route('finance.show', $finance->id)
            ->with('success', 'Finance entry updated successfully.');
    }

    /**
     * Remove the specified finance entry.
     */
    public function destroy(string $id): RedirectResponse
    {
        $finance = $this->financeRepository->find($id);

        if (!$finance) {
            return redirect()->route('finance.index')
                ->with('error', 'Finance entry not found.');
        }

        // Don't allow deletion of completed payments
        if ($finance->isCompleted()) {
            return redirect()->route('finance.show', $finance->id)
                ->with('error', 'Cannot delete completed payment entries.');
        }

        $this->financeRepository->delete($finance);

        return redirect()
            ->route('finance.index')
            ->with('success', 'Finance entry deleted successfully.');
    }

    /**
     * Process a payment for a booking.
     */
    public function processPayment(Request $request): RedirectResponse|View
    {
        $validated = $request->validate([
            'booking_id' => 'required|exists:bookings,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:cash,card,bank_transfer,online',
            'invoice_id' => 'nullable|exists:invoices,id',
        ]);

        $finance = $this->financeService->processPayment(
            $validated['booking_id'],
            $validated['payment_method'],
            $validated['amount'],
            $validated['invoice_id'] ?? null,
            auth()->id(),
            $request->only(['notes', 'reference'])
        );

        return redirect()
            ->route('finance.show', $finance->id)
            ->with('success', 'Payment processed successfully.');
    }

    /**
     * Process a refund.
     */
    public function refund(Request $request, string $id): RedirectResponse
    {
        $finance = $this->financeRepository->findOrFail($id);

        $validated = $request->validate([
            'amount' => "required|numeric|min:0.01|max:{$finance->amount}",
            'reason' => 'required|string|max:500',
        ]);

        $this->financeService->refundPayment(
            $id,
            $validated['amount'],
            $validated['reason'],
            auth()->id()
        );

        return redirect()
            ->route('finance.show', $id)
            ->with('success', 'Refund processed successfully.');
    }

    /**
     * Generate invoice view.
     */
    public function generateInvoice(string $bookingId): View
    {
        return view('finance.invoice.create', [
            'bookingId' => $bookingId,
        ]);
    }

    /**
     * Store generated invoice.
     */
    public function storeInvoice(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'booking_id' => 'required|exists:bookings,id',
            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'due_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $invoice = $this->financeService->generateInvoice(
            $validated['booking_id'],
            $validated['items'],
            [
                'due_date' => $validated['due_date'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]
        );

        return redirect()
            ->route('invoices.show', $invoice->id)
            ->with('success', 'Invoice generated successfully.');
    }

    /**
     * Mark invoice as paid.
     */
    public function markInvoicePaid(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => 'nullable|numeric|min:0.01',
            'payment_method' => 'required|in:cash,card,bank_transfer,online',
            'notes' => 'nullable|string',
        ]);

        $this->financeService->markInvoiceAsPaid($id, $validated);

        return redirect()
            ->route('invoices.show', $id)
            ->with('success', 'Invoice marked as paid.');
    }

    /**
     * Display revenue report.
     */
    public function revenueReport(Request $request): View
    {
        $startDate = $request->get('start_date')
            ? Carbon::parse($request->get('start_date'))
            : Carbon::now()->startOfMonth();
        $endDate = $request->get('end_date')
            ? Carbon::parse($request->get('end_date'))
            : Carbon::now()->endOfMonth();
        $groupBy = $request->get('group_by', 'day');

        $report = $this->financeService->getRevenueReport($startDate, $endDate, $groupBy);

        return view('finance.reports.revenue', [
            'report' => $report,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'groupBy' => $groupBy,
        ]);
    }

    /**
     * Display daily statistics.
     */
    public function dailyStats(Request $request): View
    {
        $date = $request->get('date')
            ? Carbon::parse($request->get('date'))
            : Carbon::today();

        $stats = $this->financeService->getDailyStats($date);

        return view('finance.reports.daily', [
            'stats' => $stats,
            'date' => $date,
        ]);
    }

    /**
     * Calculate occupancy cost for a booking.
     */
    public function occupancyCost(string $bookingId): View|RedirectResponse
    {
        $cost = $this->financeService->calculateOccupancyCost($bookingId);

        if (!$cost) {
            return redirect()->route('bookings.index')
                ->with('error', 'Booking not found.');
        }

        return view('finance.reports.occupancy-cost', [
            'cost' => $cost,
        ]);
    }

    /**
     * List all invoices.
     */
    public function invoices(Request $request): View
    {
        $filters = $request->only(['status', 'booking_id', 'search']);
        $perPage = $request->get('per_page', 25);

        $invoices = $this->invoiceRepository->paginate($perPage, $filters);

        return view('finance.invoices.index', [
            'invoices' => $invoices,
            'filters' => $filters,
        ]);
    }

    /**
     * Show invoice details.
     */
    public function showInvoice(string $id): View|RedirectResponse
    {
        $invoice = $this->invoiceRepository->find($id);

        if (!$invoice) {
            return redirect()->route('invoices.index')
                ->with('error', 'Invoice not found.');
        }

        return view('finance.invoices.show', [
            'invoice' => $invoice,
        ]);
    }
}