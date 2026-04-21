<?php

namespace App\Domains\Booking\Resources;

use App\Domains\Room\Resources\RoomResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'booking_number' => $this->booking_number,
            'status' => $this->status,
            'booking_type' => $this->booking_type,
            'source' => $this->source,
            'check_in' => $this->check_in?->toIso8601String(),
            'check_out' => $this->check_out?->toIso8601String(),
            'nights' => $this->nights,
            'adults' => $this->adults,
            'children' => $this->children,
            'infants' => $this->infants,
            'total_guests' => $this->total_guests,
            'special_requests' => $this->special_requests,
            'internal_notes' => $this->internal_notes,
            'agency_name' => $this->agency_name,
            'corporate_id' => $this->corporate_id,
            'total_amount' => (float) $this->total_amount,
            'discount_amount' => (float) $this->discount_amount,
            'tax_amount' => (float) $this->tax_amount,
            'paid_amount' => (float) $this->paid_amount,
            'remaining_amount' => $this->remaining_amount,
            'is_fully_paid' => $this->isFullyPaid(),
            'is_active' => $this->isActive(),
            'is_checked_in' => $this->isCheckedIn(),
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'cancellation_reason' => $this->cancellation_reason,
            'checked_in_at' => $this->checked_in_at?->toIso8601String(),
            'checked_out_at' => $this->checked_out_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            
            // Relationships
            'guest' => $this->whenLoaded('guest', function () {
                return [
                    'id' => $this->guest->id,
                    'first_name' => $this->guest->first_name,
                    'last_name' => $this->guest->last_name,
                    'full_name' => $this->guest->full_name,
                    'email' => $this->guest->email,
                    'phone' => $this->guest->phone,
                    'loyalty_level' => $this->guest->loyalty_level,
                    'is_vip' => $this->guest->isVip(),
                ];
            }),
            
            'room' => $this->whenLoaded('room', function () {
                return $this->room ? [
                    'id' => $this->room->id,
                    'room_number' => $this->room->room_number,
                    'floor' => $this->room->floor,
                    'status' => $this->room->status,
                    'category' => $this->room->category ? [
                        'id' => $this->room->category->id,
                        'name' => $this->room->category->name,
                        'base_price' => (float) $this->room->category->base_price,
                    ] : null,
                ] : null;
            }),
            
            'services' => $this->whenLoaded('services', function () {
                return $this->services->map(function ($service) {
                    return [
                        'id' => $service->id,
                        'name' => $service->name,
                        'description' => $service->description,
                        'price' => (float) $service->pivot->price,
                        'quantity' => $service->pivot->quantity,
                        'notes' => $service->pivot->notes,
                    ];
                });
            }),
            
            'invoices' => $this->whenLoaded('invoices', function () {
                return $this->invoices->map(function ($invoice) {
                    return [
                        'id' => $invoice->id,
                        'invoice_number' => $invoice->invoice_number,
                        'status' => $invoice->status,
                        'total_amount' => (float) $invoice->total_amount,
                        'due_date' => $invoice->due_date?->toIso8601String(),
                    ];
                });
            }),
            
            'status_history' => $this->whenLoaded('statusHistory', function () {
                return $this->statusHistory->map(function ($history) {
                    return [
                        'status' => $history->status,
                        'notes' => $history->notes,
                        'changed_by' => $history->changed_by,
                        'created_at' => $history->created_at?->toIso8601String(),
                    ];
                });
            }),
        ];
    }
}