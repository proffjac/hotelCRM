<?php

namespace App\Domains\Communication\Services;

use App\Domains\Communication\Events\CommunicationDelivered;
use App\Domains\Communication\Events\CommunicationFailed;
use App\Domains\Communication\Events\CommunicationSent;
use App\Domains\Communication\Models\Communication;
use App\Domains\Communication\Models\CommunicationTemplate;
use App\Domains\Communication\Repositories\CommunicationRepository;
use App\Domains\Guest\Models\Guest;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

class CommunicationService
{
    /**
     * Supported communication channels.
     */
    public const CHANNEL_EMAIL = 'email';
    public const CHANNEL_SMS = 'sms';
    public const CHANNEL_MESSENGER = 'messenger';

    /**
     * Communication directions.
     */
    public const DIRECTION_INBOUND = 'inbound';
    public const DIRECTION_OUTBOUND = 'outbound';

    public function __construct(
        protected CommunicationRepository $repository
    ) {}

    /**
     * Send an email.
     */
    public function sendEmail(
        string $recipient,
        string $subject,
        string $body,
        ?string $bookingId = null,
        ?string $guestId = null,
        ?string $templateId = null,
        ?array $metadata = null
    ): Communication {
        return $this->send(
            channel: self::CHANNEL_EMAIL,
            recipient: $recipient,
            subject: $subject,
            body: $body,
            bookingId: $bookingId,
            guestId: $guestId,
            templateId: $templateId,
            metadata: $metadata
        );
    }

    /**
     * Send an SMS.
     */
    public function sendSms(
        string $recipient,
        string $message,
        ?string $bookingId = null,
        ?string $guestId = null,
        ?string $templateId = null,
        ?array $metadata = null
    ): Communication {
        return $this->send(
            channel: self::CHANNEL_SMS,
            recipient: $recipient,
            subject: null,
            body: $message,
            bookingId: $bookingId,
            guestId: $guestId,
            templateId: $templateId,
            metadata: $metadata
        );
    }

    /**
     * Send a message via messenger.
     */
    public function sendMessenger(
        string $recipient,
        string $message,
        ?string $bookingId = null,
        ?string $guestId = null,
        ?string $templateId = null,
        ?array $metadata = null
    ): Communication {
        return $this->send(
            channel: self::CHANNEL_MESSENGER,
            recipient: $recipient,
            subject: null,
            body: $message,
            bookingId: $bookingId,
            guestId: $guestId,
            templateId: $templateId,
            metadata: $metadata
        );
    }

    /**
     * Send communication through specified channel.
     */
    protected function send(
        string $channel,
        string $recipient,
        ?string $subject,
        string $body,
        ?string $bookingId = null,
        ?string $guestId = null,
        ?string $templateId = null,
        ?array $metadata = null
    ): Communication {
        $communication = $this->repository->create([
            'guest_id' => $guestId,
            'booking_id' => $bookingId,
            'template_id' => $templateId,
            'channel' => $channel,
            'direction' => self::DIRECTION_OUTBOUND,
            'recipient' => $recipient,
            'subject' => $subject,
            'body' => $body,
            'status' => Communication::STATUS_PENDING,
            'metadata' => $metadata,
        ]);

        // Dispatch to external service (simulated)
        $this->dispatchToChannel($communication);

        return $communication;
    }

    /**
     * Dispatch communication to the appropriate channel.
     */
    protected function dispatchToChannel(Communication $communication): void
    {
        try {
            // In production, this would integrate with actual services:
            // - Email: Laravel Mail, SendGrid, Mailgun
            // - SMS: Twilio, Nexmo, SMSRU
            // - Messenger: WhatsApp API, Telegram Bot API

            $channelHandler = $this->getChannelHandler($communication->channel);
            
            // Simulate successful sending
            $communication->markAsSent();
            CommunicationSent::dispatch($communication);

            Log::info('Communication sent successfully', [
                'communication_id' => $communication->id,
                'channel' => $communication->channel,
                'recipient' => $communication->recipient,
            ]);

            // Simulate delivery confirmation (in production, this would be async via webhooks)
            $communication->markAsDelivered();
            CommunicationDelivered::dispatch($communication);

        } catch (\Exception $e) {
            $communication->markAsFailed($e->getMessage());
            CommunicationFailed::dispatch($communication, $e->getMessage());

            Log::error('Communication failed', [
                'communication_id' => $communication->id,
                'channel' => $communication->channel,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Get channel handler name.
     */
    protected function getChannelHandler(string $channel): string
    {
        return match($channel) {
            self::CHANNEL_EMAIL => 'EmailChannel',
            self::CHANNEL_SMS => 'SmsChannel',
            self::CHANNEL_MESSENGER => 'MessengerChannel',
            default => throw new \InvalidArgumentException("Unsupported channel: {$channel}"),
        };
    }

    /**
     * Create a new communication template.
     */
    public function createTemplate(array $data): CommunicationTemplate
    {
        $data['slug'] = $data['slug'] ?? \Illuminate\Support\Str::slug($data['name']);
        
        if (isset($data['variables']) && is_string($data['variables'])) {
            $data['variables'] = array_map('trim', explode(',', $data['variables']));
        }

        $template = $this->repository->createTemplate($data);

        Log::info('Communication template created', [
            'template_id' => $template->id,
            'name' => $template->name,
            'channel' => $template->channel,
        ]);

        return $template;
    }

    /**
     * Update an existing template.
     */
    public function updateTemplate(string $templateId, array $data): CommunicationTemplate
    {
        $template = $this->repository->findTemplateOrFail($templateId);

        if (isset($data['variables']) && is_string($data['variables'])) {
            $data['variables'] = array_map('trim', explode(',', $data['variables']));
        }

        $template = $this->repository->updateTemplate($template, $data);

        Log::info('Communication template updated', [
            'template_id' => $template->id,
            'name' => $template->name,
        ]);

        return $template;
    }

    /**
     * Send communication from template.
     */
    public function sendFromTemplate(
        string $templateId,
        string $guestId,
        array $variables = [],
        ?string $bookingId = null
    ): Communication {
        $template = $this->repository->findTemplateOrFail($templateId);
        $guest = Guest::findOrFail($guestId);

        // Replace variables in content
        $replaced = $template->replaceVariables($variables);

        // Determine recipient based on channel
        $recipient = $this->determineRecipient($guest, $template->channel);

        return match($template->channel) {
            self::CHANNEL_EMAIL => $this->sendEmail(
                recipient: $recipient,
                subject: $replaced['subject'],
                body: $replaced['body'],
                bookingId: $bookingId,
                guestId: $guestId,
                templateId: $templateId
            ),
            self::CHANNEL_SMS => $this->sendSms(
                recipient: $recipient,
                message: $replaced['body'],
                bookingId: $bookingId,
                guestId: $guestId,
                templateId: $templateId
            ),
            self::CHANNEL_MESSENGER => $this->sendMessenger(
                recipient: $recipient,
                message: $replaced['body'],
                bookingId: $bookingId,
                guestId: $guestId,
                templateId: $templateId
            ),
            default => throw new \InvalidArgumentException("Unsupported channel: {$template->channel}"),
        };
    }

    /**
     * Determine recipient based on guest and channel.
     */
    protected function determineRecipient(Guest $guest, string $channel): string
    {
        return match($channel) {
            self::CHANNEL_EMAIL => $guest->email ?? throw new \InvalidArgumentException('Guest has no email'),
            self::CHANNEL_SMS => $guest->phone ?? throw new \InvalidArgumentException('Guest has no phone'),
            self::CHANNEL_MESSENGER => $guest->phone ?? throw new \InvalidArgumentException('Guest has no phone for messenger'),
            default => throw new \InvalidArgumentException("Unsupported channel: {$channel}"),
        };
    }

    /**
     * Get communication history for a guest.
     */
    public function getCommunicationHistory(string $guestId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->getByGuest($guestId, $perPage);
    }

    /**
     * Get all unread communications.
     */
    public function getUnreadCommunications(): Collection
    {
        return $this->repository->getUnread();
    }

    /**
     * Mark a communication as read.
     */
    public function markAsRead(string $communicationId): Communication
    {
        $communication = $this->repository->findOrFail($communicationId);
        $communication->markAsRead();

        Log::info('Communication marked as read', [
            'communication_id' => $communicationId,
        ]);

        return $communication;
    }

    /**
     * Get template variables.
     */
    public function getTemplateVariables(string $templateId): array
    {
        $template = $this->repository->findTemplateOrFail($templateId);
        return $template->variables ?? [];
    }

    /**
     * Get communication by ID.
     */
    public function find(string $id): ?Communication
    {
        return $this->repository->find($id);
    }

    /**
     * Get communication by ID or fail.
     */
    public function findOrFail(string $id): Communication
    {
        return $this->repository->findOrFail($id);
    }

    /**
     * Get all communications with pagination.
     */
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        return $this->repository->paginate($perPage, $filters);
    }

    /**
     * Delete a communication.
     */
    public function delete(string $id): bool
    {
        $communication = $this->repository->findOrFail($id);
        return $this->repository->delete($communication);
    }

    /**
     * Get all templates.
     */
    public function getTemplates(array $filters = []): Collection
    {
        return $this->repository->getAllTemplates($filters);
    }

    /**
     * Get template by ID.
     */
    public function findTemplate(string $id): ?CommunicationTemplate
    {
        return $this->repository->findTemplate($id);
    }

    /**
     * Get active templates by channel.
     */
    public function getActiveTemplatesByChannel(string $channel): Collection
    {
        return $this->repository->getActiveTemplatesByChannel($channel);
    }

    /**
     * Resend a failed communication.
     */
    public function resend(string $communicationId): Communication
    {
        $communication = $this->repository->findOrFail($communicationId);

        if (!$communication->isFailed()) {
            throw new \InvalidArgumentException('Can only resend failed communications');
        }

        $communication->status = Communication::STATUS_PENDING;
        $communication->failed_at = null;
        $communication->failure_reason = null;
        $communication->save();

        $this->dispatchToChannel($communication);

        Log::info('Communication resend attempted', [
            'communication_id' => $communicationId,
        ]);

        return $communication;
    }

    /**
     * Get communication statistics.
     */
    public function getStatistics(?string $from = null, ?string $to = null): array
    {
        return $this->repository->getStatistics($from, $to);
    }
}