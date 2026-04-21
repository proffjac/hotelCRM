<?php

namespace App\Domains\Communication\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommunicationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'guest_id' => $this->guest_id,
            'booking_id' => $this->booking_id,
            'template_id' => $this->template_id,
            'channel' => $this->channel,
            'direction' => $this->direction,
            'recipient' => $this->recipient,
            'subject' => $this->subject,
            'body' => $this->body,
            'status' => $this->status,
            'sent_at' => $this->sent_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'read_at' => $this->read_at?->toIso8601String(),
            'failed_at' => $this->failed_at?->toIso8601String(),
            'failure_reason' => $this->failure_reason,
            'external_id' => $this->external_id,
            'metadata' => $this->metadata,
            'scheduled_at' => $this->scheduled_at?->toIso8601String(),
            'processed_at' => $this->processed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            
            // Relationships
            'guest' => $this->whenLoaded('guest', function () {
                return [
                    'id' => $this->guest->id,
                    'first_name' => $this->guest->first_name,
                    'last_name' => $this->guest->last_name,
                    'email' => $this->guest->email,
                    'phone' => $this->guest->phone,
                ];
            }),
            'booking' => $this->whenLoaded('booking', function () {
                return $this->booking ? [
                    'id' => $this->booking->id,
                    'booking_number' => $this->booking->booking_number,
                    'status' => $this->booking->status,
                ] : null;
            }),
            'template' => $this->whenLoaded('template', function () {
                return $this->template ? [
                    'id' => $this->template->id,
                    'name' => $this->template->name,
                    'slug' => $this->template->slug,
                ] : null;
            }),
            
            // Computed attributes
            'time_to_deliver' => $this->time_to_deliver,
            'is_read' => $this->status === 'read',
            'is_failed' => $this->isFailed(),
            'is_delivered' => in_array($this->status, ['delivered', 'read']),
        ];
    }
}