<?php

namespace App\Domains\Communication\Http\Controllers\Api;

use App\Domains\Communication\Http\Requests\CreateTemplateRequest;
use App\Domains\Communication\Http\Requests\SendCommunicationRequest;
use App\Domains\Communication\Models\Communication;
use App\Domains\Communication\Repositories\CommunicationRepository;
use App\Domains\Communication\Resources\CommunicationCollection;
use App\Domains\Communication\Resources\CommunicationResource;
use App\Domains\Communication\Resources\TemplateResource;
use App\Domains\Communication\Services\CommunicationService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CommunicationController extends Controller
{
    public function __construct(
        protected CommunicationService $service,
        protected CommunicationRepository $repository
    ) {}

    /**
     * Display a listing of communications.
     */
    public function index(Request $request): CommunicationCollection
    {
        $filters = $request->only([
            'guest_id', 'booking_id', 'channel', 'direction', 
            'status', 'template_id', 'from_date', 'to_date', 'search'
        ]);

        $perPage = $request->input('per_page', 15);
        $communications = $this->service->paginate($perPage, $filters);

        return new CommunicationCollection($communications);
    }

    /**
     * Store a newly sent communication.
     */
    public function store(SendCommunicationRequest $request): JsonResponse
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

        return response()->json([
            'message' => 'Communication sent successfully',
            'data' => new CommunicationResource($communication),
        ], Response::HTTP_CREATED);
    }

    /**
     * Display the specified communication.
     */
    public function show(string $id): JsonResponse
    {
        $communication = $this->service->findOrFail($id);

        return response()->json([
            'data' => new CommunicationResource($communication),
        ]);
    }

    /**
     * Update the specified communication (mark as read, etc.).
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $communication = $this->service->findOrFail($id);

        if ($request->has('mark_as_read')) {
            $communication = $this->service->markAsRead($id);
        }

        return response()->json([
            'message' => 'Communication updated successfully',
            'data' => new CommunicationResource($communication),
        ]);
    }

    /**
     * Remove the specified communication.
     */
    public function destroy(string $id): JsonResponse
    {
        $this->service->delete($id);

        return response()->json([
            'message' => 'Communication deleted successfully',
        ]);
    }

    /**
     * Get communication history for a guest.
     */
    public function history(Request $request, string $guestId): CommunicationCollection
    {
        $perPage = $request->input('per_page', 15);
        $communications = $this->service->getCommunicationHistory($guestId, $perPage);

        return new CommunicationCollection($communications);
    }

    /**
     * Get unread communications.
     */
    public function unread(): JsonResponse
    {
        $communications = $this->service->getUnreadCommunications();

        return response()->json([
            'data' => CommunicationResource::collection($communications),
            'count' => $communications->count(),
        ]);
    }

    /**
     * Mark a communication as read.
     */
    public function markAsRead(string $id): JsonResponse
    {
        $communication = $this->service->markAsRead($id);

        return response()->json([
            'message' => 'Communication marked as read',
            'data' => new CommunicationResource($communication),
        ]);
    }

    /**
     * Resend a failed communication.
     */
    public function resend(string $id): JsonResponse
    {
        $communication = $this->service->resend($id);

        return response()->json([
            'message' => 'Communication resend initiated',
            'data' => new CommunicationResource($communication),
        ]);
    }

    /**
     * Get communication statistics.
     */
    public function statistics(Request $request): JsonResponse
    {
        $from = $request->input('from');
        $to = $request->input('to');

        $stats = $this->service->getStatistics($from, $to);

        return response()->json([
            'data' => $stats,
        ]);
    }

    // Template management

    /**
     * Display a listing of templates.
     */
    public function templatesIndex(Request $request): JsonResponse
    {
        $filters = $request->only(['channel', 'category', 'is_active']);
        $templates = $this->service->getTemplates($filters);

        return response()->json([
            'data' => TemplateResource::collection($templates),
        ]);
    }

    /**
     * Store a newly created template.
     */
    public function templatesStore(CreateTemplateRequest $request): JsonResponse
    {
        $validated = $request->validatedWithDefaults();
        $template = $this->service->createTemplate($validated);

        return response()->json([
            'message' => 'Template created successfully',
            'data' => new TemplateResource($template),
        ], Response::HTTP_CREATED);
    }

    /**
     * Display the specified template.
     */
    public function templatesShow(string $id): JsonResponse
    {
        $template = $this->service->findTemplate($id);

        if (!$template) {
            return response()->json([
                'message' => 'Template not found',
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            'data' => new TemplateResource($template),
        ]);
    }

    /**
     * Update the specified template.
     */
    public function templatesUpdate(CreateTemplateRequest $request, string $id): JsonResponse
    {
        $validated = $request->validatedWithDefaults();
        $template = $this->service->updateTemplate($id, $validated);

        return response()->json([
            'message' => 'Template updated successfully',
            'data' => new TemplateResource($template),
        ]);
    }

    /**
     * Remove the specified template.
     */
    public function templatesDestroy(string $id): JsonResponse
    {
        $template = $this->service->findTemplate($id);

        if (!$template) {
            return response()->json([
                'message' => 'Template not found',
            ], Response::HTTP_NOT_FOUND);
        }

        $this->repository->deleteTemplate($template);

        return response()->json([
            'message' => 'Template deleted successfully',
        ]);
    }

    /**
     * Get template variables.
     */
    public function templateVariables(string $id): JsonResponse
    {
        $variables = $this->service->getTemplateVariables($id);

        return response()->json([
            'data' => [
                'template_id' => $id,
                'variables' => $variables,
            ],
        ]);
    }

    /**
     * Send communication from template.
     */
    public function sendFromTemplate(Request $request): JsonResponse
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

        return response()->json([
            'message' => 'Communication sent from template successfully',
            'data' => new CommunicationResource($communication),
        ], Response::HTTP_CREATED);
    }
}