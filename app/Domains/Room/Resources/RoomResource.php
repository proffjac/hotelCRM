<?php

namespace App\Domains\Room\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoomResource extends JsonResource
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
            'room_number' => $this->room_number,
            'floor' => $this->floor,
            'status' => $this->status,
            'capacity' => $this->capacity,
            'size' => $this->size,
            'description' => $this->description,
            'amenities' => $this->amenities ?? [],
            'features' => $this->features ?? [],
            'view_type' => $this->view_type,
            'is_smoking_allowed' => $this->is_smoking_allowed,
            'is_active' => $this->is_active,
            'is_available' => $this->isAvailable(),
            'needs_maintenance' => $this->needsMaintenance(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            
            // Relationships
            'category' => $this->whenLoaded('category', function () {
                return new RoomCategoryResource($this->category);
            }),
            
            'images' => $this->whenLoaded('images', function () {
                return $this->images->map(function ($image) {
                    return [
                        'id' => $image->id,
                        'url' => $image->url,
                        'caption' => $image->caption,
                        'is_primary' => $image->is_primary,
                        'order' => $image->order,
                    ];
                });
            }),
            
            'primary_image' => $this->whenLoaded('primaryImage', function () {
                if (!$this->primaryImage) {
                    return null;
                }
                return [
                    'id' => $this->primaryImage->id,
                    'url' => $this->primaryImage->url,
                    'caption' => $this->primaryImage->caption,
                ];
            }),
            
            'maintenance_records' => $this->whenLoaded('maintenanceRecords', function () {
                return $this->maintenanceRecords->map(function ($maintenance) {
                    return [
                        'id' => $maintenance->id,
                        'type' => $maintenance->type,
                        'status' => $maintenance->status,
                        'description' => $maintenance->description,
                        'scheduled_date' => $maintenance->scheduled_date?->toDateString(),
                        'completed_date' => $maintenance->completed_date?->toDateString(),
                        'is_overdue' => $maintenance->isOverdue(),
                    ];
                });
            }),
            
            'current_maintenance' => $this->whenLoaded('currentMaintenance', function () {
                if (!$this->currentMaintenance) {
                    return null;
                }
                return [
                    'id' => $this->currentMaintenance->id,
                    'type' => $this->currentMaintenance->type,
                    'status' => $this->currentMaintenance->status,
                    'description' => $this->currentMaintenance->description,
                    'scheduled_date' => $this->currentMaintenance->scheduled_date?->toDateString(),
                    'is_overdue' => $this->currentMaintenance->isOverdue(),
                ];
            }),
            
            'current_booking' => $this->whenLoaded('currentBooking', function () {
                if (!$this->currentBooking) {
                    return null;
                }
                return [
                    'id' => $this->currentBooking->id,
                    'booking_number' => $this->currentBooking->booking_number,
                    'check_in' => $this->currentBooking->check_in?->toIso8601String(),
                    'check_out' => $this->currentBooking->check_out?->toIso8601String(),
                    'status' => $this->currentBooking->status,
                    'guest' => $this->currentBooking->guest ? [
                        'id' => $this->currentBooking->guest->id,
                        'first_name' => $this->currentBooking->guest->first_name,
                        'last_name' => $this->currentBooking->guest->last_name,
                        'full_name' => $this->currentBooking->guest->full_name,
                    ] : null,
                ];
            }),
        ];
    }
}