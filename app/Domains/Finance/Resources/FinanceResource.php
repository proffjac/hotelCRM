<?php

namespace App\Domains\Finance\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FinanceResource extends JsonResource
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
            'invoice_id' => $this->invoice_id,
            'user_id' => $this->user_id,
            'type' => $this->type,
            'type_label' => $this->type === 'income' ? 'Income' : 'Expense',
            'category' => $this->category,
            'description' => $this->description,
            'amount' => (float) $this->amount,
            'currency' => $this->currency,
            'payment_method' => $this->payment_method,
            'payment_method_label' => $this->getPaymentMethodLabel(),
            'payment_status' => $this->payment_status,
            'payment_status_label' => $this->getPaymentStatusLabel(),
            'transaction_id' => $this->transaction_id,
            'reference_number' => $this->reference_number,
            'processed_at' => $this->processed_at?->toIso8601String(),
            'refunded_at' => $this->refunded_at?->toIso8601String(),
            'refund_reason' => $this->refund_reason,
            'metadata' => $this->metadata,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),

            // Relationships
            'booking' => $this->whenLoaded('booking', function () {
                return $this->booking ? [
                    'id' => $this->booking->id,
                    'booking_number' => $this->booking->booking_number,
                    'guest' => $this->booking->guest ? [
                        'id' => $this->booking->guest->id,
                        'name' => $this->booking->guest->full_name,
                    ] : null,
                ] : null;
            }),

            'invoice' => $this->whenLoaded('invoice', function () {
                return $this->invoice ? [
                    'id' => $this->invoice->id,
                    'invoice_number' => $this->invoice->invoice_number,
                    'total' => (float) $this->invoice->total,
                    'status' => $this->invoice->status,
                ] : null;
            }),

            'user' => $this->whenLoaded('user', function () {
                return $this->user ? [
                    'id' => $this->user->id,
                    'name' => $this->user->name,
                    'email' => $this->user->email,
                ] : null;
            }),

            // Computed fields
            'is_income' => $this->isIncome(),
            'is_expense' => $this->isExpense(),
            'is_completed' => $this->isCompleted(),
            'is_refunded' => $this->isRefunded(),
            'is_pending' => $this->payment_status === 'pending',
        ];
    }

    /**
     * Get payment method label.
     */
    protected function getPaymentMethodLabel(): string
    {
        return match ($this->payment_method) {
            'cash' => 'Cash',
            'card' => 'Card',
            'bank_transfer' => 'Bank Transfer',
            'online' => 'Online Payment',
            default => ucfirst(str_replace('_', ' ', $this->payment_method ?? 'unknown')),
        };
    }

    /**
     * Get payment status label.
     */
    protected function getPaymentStatusLabel(): string
    {
        return match ($this->payment_status) {
            'pending' => 'Pending',
            'completed' => 'Completed',
            'refunded' => 'Refunded',
            default => ucfirst($this->payment_status ?? 'unknown'),
        };
    }
}