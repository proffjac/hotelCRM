<?php

namespace App\Domains\Guest\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GuestResource extends JsonResource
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
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'date_of_birth' => $this->date_of_birth?->toDateString(),
            'gender' => $this->gender,
            'nationality' => $this->nationality,
            'passport_number' => $this->when(!$this->isBlacklisted(), $this->passport_number),
            'passport_expiry_date' => $this->when(!$this->isBlacklisted(), $this->passport_expiry_date?->toDateString()),
            'address' => $this->address,
            'city' => $this->city,
            'country' => $this->country,
            'postal_code' => $this->postal_code,
            'loyalty_level' => $this->loyalty_level,
            'loyalty_points' => $this->loyalty_points,
            'total_stays' => $this->total_stays,
            'total_spent' => (float) $this->total_spent,
            'preferred_language' => $this->preferred_language,
            'vip_status' => $this->vip_status,
            'is_vip' => $this->isVip(),
            'is_blacklisted' => $this->is_blacklisted,
            'blacklist_reason' => $this->when($this->is_blacklisted, $this->blacklist_reason),
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),

            // Relationships
            'user' => $this->whenLoaded('user', function () {
                return [
                    'id' => $this->user->id,
                    'name' => $this->user->name,
                    'email' => $this->user->email,
                ];
            }),

            'preferences' => $this->whenLoaded('preferences', function () {
                return $this->preferences->map(function ($preference) {
                    return [
                        'id' => $preference->id,
                        'preference_type' => $preference->preference_type,
                        'preference_key' => $preference->preference_key,
                        'preference_value' => $preference->preference_value,
                        'is_active' => $preference->is_active,
                        'created_at' => $preference->created_at?->toIso8601String(),
                    ];
                });
            }),

            'allergies' => $this->whenLoaded('allergies', function () {
                return $this->allergies->map(function ($allergy) {
                    return [
                        'id' => $allergy->id,
                        'allergy_name' => $allergy->allergy_name,
                        'severity' => $allergy->severity,
                        'description' => $allergy->description,
                        'is_verified' => $allergy->isVerified(),
                        'verified_at' => $allergy->verified_at?->toIso8601String(),
                        'is_active' => $allergy->is_active,
                        'created_at' => $allergy->created_at?->toIso8601String(),
                    ];
                });
            }),

            'active_bookings' => $this->whenLoaded('bookings', function () {
                return $this->bookings
                    ->filter(fn($booking) => in_array($booking->status, ['pending', 'confirmed', 'checked_in']))
                    ->map(function ($booking) {
                        return [
                            'id' => $booking->id,
                            'booking_number' => $booking->booking_number,
                            'check_in' => $booking->check_in?->toIso8601String(),
                            'check_out' => $booking->check_out?->toIso8601String(),
                            'status' => $booking->status,
                            'room' => $booking->room ? [
                                'id' => $booking->room->id,
                                'room_number' => $booking->room->room_number,
                            ] : null,
                        ];
                    });
            }),

            // Computed fields
            'average_booking_value' => $this->total_stays > 0 
                ? round($this->total_spent / $this->total_stays, 2) 
                : 0,

            'loyalty_benefits' => $this->when($this->loyalty_level, function () {
                $benefits = [
                    'discount_rate' => match ($this->loyalty_level) {
                        'platinum' => 0.20,
                        'gold' => 0.15,
                        'silver' => 0.10,
                        'bronze' => 0.05,
                        default => 0,
                    },
                    'free_upgrade_eligible' => in_array($this->loyalty_level, ['gold', 'platinum']),
                    'late_checkout_eligible' => in_array($this->loyalty_level, ['silver', 'gold', 'platinum']),
                    'early_checkin_eligible' => in_array($this->loyalty_level, ['gold', 'platinum']),
                ];
                return $benefits;
            }),
        ];
    }
}