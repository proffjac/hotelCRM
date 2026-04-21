<?php

namespace App\Domains\Communication\Http\Controllers\Web;

use App\Domains\Communication\Http\Requests\CreateTemplateRequest;
use App\Domains\Communication\Http\Requests\SendCommunicationRequest;
use App\Domains\Communication\Repositories\CommunicationRepository;
use App\Domains\Communication\Resources\CommunicationResource;
use App\Domains\Communication\Resources\TemplateResource;
use App\Domains\Communication\Services\CommunicationService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommunicationController extends Controller
{
    public function __construct(
        protected CommunicationService $service,
        protected CommunicationRepository $repository
    ) {}

    /**
     * Display a listing of communications.
     */
    public function index(Request $request): View
    {
        $filters = $request->only([
            'guest_id', 'booking_id', 'channel', 'direction', 
            'status', 'template_id', 'from_date', 'to_date', 'search'
        ]);

        $perPage = $request->input('per_page', 15);
        $communications = $this->service->paginate($perPage, $filters);

        return view('communication.index', [
            'communications' => $communications,
            'filters' => $filters,
        ]);
    }

    /**
     * Show the form for creating a new communication.
     */
    public function create(Request $request): View
    {
        $templates = $this->service->getTemplates(['is_active' => true]);
        $guestId = $request->input('guest_id');
        $bookingId = $request->input('booking_id');

        return view('communication.create', [
            'templates' => $templates,
            'guestId' => $guestId,
            'bookingId' => $bookingId,
        ]);
    }

    /**
     * Store a newly sent communication.
     */
    public function store(SendCommunicationRequest $request): RedirectResponse
    {
        $validated = $request->validatedWithDefaults();
        $channel = $validated['channel'];
        $guestId = $validated['guest_id'] ?? null;
        $recipient = $validated['recipient'] ?? null;
        $bookingId = $validated['booking_id'] ?? null;
        $templateId = $validated['template_id'] ?? null;
        $metadata = $validated['metadata'] ?? null;

        $communication = match($channel) {
            'email' => $this->service->sendEmail(
                recipient: $recipient,
                subject: $validated['subject'] ?? '',
                body: $validated['body'],
                bookingId: $bookingId,
                guestId: $guestId,
                templateId: $templateId,
                metadata: $metadata
            ),
            'sms' => $this->service->sendSms(
                recipient: $recipient,
                message: $validated['body'],
                bookingId: $bookingId,
                guestId: $guestId,
                templateId: $templateId,
                metadata: $metadata
            ),
            'messenger' => $this->service->sendMessenger(
                recipient: $recipient,
                message: $validated['body'],
                bookingId: $bookingId,
                guestId: $guestId,
                templateId: $templateId,
                metadata: $metadata
            ),
        };

        return redirect()
            ->route('communications.show', $communication->id)
            ->with('success', 'Сообщение успешно отправлено');
    }

    /**
     * Display the specified communication.
     */
    public function show(string $id): View
    {
        $communication = $this->service->findOrFail($id);

        return view('communication.show', [
            'communication' => $communication,
        ]);
    }

    /**
     * Show the form for editing the specified communication.
     */
    public function edit(string $id): View
    {
        $communication = $this->service->findOrFail($id);

        return view('communication.edit', [
            'communication' => $communication,
        ]);
    }

    /**
     * Update the specified communication.
     */
    public function update(Request $request, string $id): RedirectResponse
    {
        $communication = $this->service->findOrFail($id);

        if ($request->has('mark_as_read')) {
            $this->service->markAsRead($id);
            return redirect()
                ->route('communications.show', $id)
                ->with('success', 'Сообщение помечено как прочитанное');
        }

        return redirect()
            ->route('communications.show', $id)
            ->with('success', 'Сообщение обновлено');
    }

    /**
     * Remove the specified communication.
     */
    public function destroy(string $id): RedirectResponse
    {
        $this->service->delete($id);

        return redirect()
            ->route('communications.index')
            ->with('success', 'Сообщение удалено');
    }

    /**
     * Get communication history for a guest.
     */
    public function history(Request $request, string $guestId): View
    {
        $perPage = $request->input('per_page', 15);
        $communications = $this->service->getCommunicationHistory($guestId, $perPage);

        return view('communication.history', [
            'communications' => $communications,
            'guestId' => $guestId,
        ]);
    }

    /**
     * Get unread communications.
     */
    public function unread(): View
    {
        $communications = $this->service->getUnreadCommunications();

        return view('communication.unread', [
            'communications' => $communications,
        ]);
    }

    // Template management

    /**
     * Display a listing of templates.
     */
    public function templatesIndex(): View
    {
        $templates = $this->service->getTemplates();

        return view('communication.templates.index', [
            'templates' => $templates,
        ]);
    }

    /**
     * Show the form for creating a new template.
     */
    public function templatesCreate(): View
    {
        return view('communication.templates.create');
    }

    /**
     * Store a newly created template.
     */
    public function templatesStore(CreateTemplateRequest $request): RedirectResponse
    {
        $validated = $request->validatedWithDefaults();
        $template = $this->service->createTemplate($validated);

        return redirect()
            ->route('communications.templates.show', $template->id)
            ->with('success', 'Шаблон успешно создан');
    }

    /**
     * Display the specified template.
     */
    public function templatesShow(string $id): View
    {
        $template = $this->service->findTemplate($id);

        if (!$template) {
            abort(404, 'Шаблон не найден');
        }

        return view('communication.templates.show', [
            'template' => $template,
        ]);
    }

    /**
     * Show the form for editing the specified template.
     */
    public function templatesEdit(string $id): View
    {
        $template = $this->service->findTemplate($id);

        if (!$template) {
            abort(404, 'Шаблон не найден');
        }

        return view('communication.templates.edit', [
            'template' => $template,
        ]);
    }

    /**
     * Update the specified template.
     */
    public function templatesUpdate(CreateTemplateRequest $request, string $id): RedirectResponse
    {
        $validated = $request->validatedWithDefaults();
        $template = $this->service->updateTemplate($id, $validated);

        return redirect()
            ->route('communications.templates.show', $id)
            ->with('success', 'Шаблон успешно обновлен');
    }

    /**
     * Remove the specified template.
     */
    public function templatesDestroy(string $id): RedirectResponse
    {
        $template = $this->service->findTemplate($id);

        if (!$template) {
            return redirect()
                ->route('communications.templates.index')
                ->with('error', 'Шаблон не найден');
        }

        $this->repository->deleteTemplate($template);

        return redirect()
            ->route('communications.templates.index')
            ->with('success', 'Шаблон удален');
    }

    /**
     * Get template variables preview.
     */
    public function templateVariables(string $id): View
    {
        $variables = $this->service->getTemplateVariables($id);
        $template = $this->service->findTemplate($id);

        return view('communication.templates.variables', [
            'template' => $template,
            'variables' => $variables,
        ]);
    }

    /**
     * Send communication from template (form submission).
     */
    public function sendFromTemplate(Request $request): RedirectResponse
    {
        $request->validate([
            'template_id' => ['required', 'string', 'exists:communication_templates,id'],
            'guest_id' => ['required', 'string', 'exists:guests,id'],
            'variables' => ['nullable', 'array'],
            'booking_id' => ['nullable', 'string', 'exists:bookings,id'],
        ]);

        $communication = $this->service->sendFromTemplate(
            templateId: $request->input('template_id'),
            guestId: $request->input('guest_id'),
            variables: $request->input('variables', []),
            bookingId: $request->input('booking_id')
        );

        return redirect()
            ->route('communications.show', $communication->id)
            ->with('success', 'Сообщение успешно отправлено из шаблона');
    }

    /**
     * Get communication statistics.
     */
    public function statistics(Request $request): View
    {
        $from = $request->input('from');
        $to = $request->input('to');

        $stats = $this->service->getStatistics($from, $to);

        return view('communication.statistics', [
            'statistics' => $stats,
            'from' => $from,
            'to' => $to,
        ]);
    }
}