<?php

namespace App\Domains\Finance\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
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
            'booking_id' => $this->booking_id,
            'invoice_number' => $this->invoice_number,
            'subtotal' => (float) $this->subtotal,
            'tax_amount' => (float) $this->tax_amount,
            'discount_amount' => (float) $this->discount_amount,
            'total' => (float) $this->total,
            'currency' => $this->currency,
            'status' => $this->status,
            'status_label' => $this->getStatusLabel(),
            'issue_date' => $this->issue_date?->toDateString(),
            'due_date' => $this->due_date?->toDateString(),
            'paid_date' => $this->paid_date?->toDateString(),
            'notes' => $this->notes,
            'terms' => $this->terms,
            'settings' => $this->settings,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),

            // Computed fields
            'paid_amount' => (float) $this->paid_amount,
            'remaining_amount' => (float) $this->remaining_amount,
            'is_fully_paid' => $this->isFullyPaid(),
            'is_overdue' => $this->isOverdue(),
            'days_until_due' => $this->getDaysUntilDue(),

            // Relationships
            'booking' => $this->whenLoaded('booking', function () {
                return $this->booking ? [
                    'id' => $this->booking->id,
                    'booking_number' => $this->booking->booking_number,
                    'check_in' => $this->booking->check_in?->toDateString(),
                    'check_out' => $this->booking->check_out?->toDateString(),
                    'guest' => $this->booking->guest ? [
                        'id' => $this->booking->guest->id,
                        'name' => $this->booking->guest->full_name,
                        'email' => $this->booking->guest->email,
                    ] : null,
                ] : null;
            }),

            'items' => $this->whenLoaded('items', function () {
                return $this->items->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'description' => $item->description,
                        'quantity' => $item->quantity,
                        'unit_price' => (float) $item->unit_price,
                        'total' => (float) $item->total,
                        'tax_rate' => (float) $item->tax_rate,
                        'tax_amount' => (float) $item->tax_amount,
                        'discount_amount' => (float) $item->discount_amount,
                        'sort_order' => $item->sort_order,
                    ];
                });
            }),

            'finances' => $this->whenLoaded('finances', function () {
                return $this->finances->map(function ($finance) {
                    return [
                        'id' => $finance->id,
                        'amount' => (float) $finance->amount,
                        'payment_method' => $finance->payment_method,
                        'payment_status' => $finance->payment_status,
                        'processed_at' => $finance->processed_at?->toIso8601String(),
                    ];
                });
            }),
        ];
    }

    /**
     * Get status label.
     */
    protected function getStatusLabel(): string
    {
        return match ($this->status) {
            'draft' => 'Draft',
            'issued' => 'Issued',
            'paid' => 'Paid',
            'overdue' => 'Overdue',
            'cancelled' => 'Cancelled',
            default => ucfirst($this->status ?? 'unknown'),
        };
    }

    /**
     * Get days until due.
     */
    protected function getDaysUntilDue(): ?int
    {
        if (!$this->due_date) {
            return null;
        }

        if ($this->isFullyPaid()) {
            return null;
        }

        return now()->diffInDays($this->due_date, false);
    }
}