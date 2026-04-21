<?php

namespace App\Domains\Finance\Http\Requests;

use App\Domains\Finance\Models\Finance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateFinanceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'booking_id' => ['nullable', 'string', 'exists:bookings,id'],
            'invoice_id' => ['nullable', 'string', 'exists:invoices,id'],
            'user_id' => ['nullable', 'string', 'exists:users,id'],
            'type' => ['required', Rule::in([Finance::TYPE_INCOME, Finance::TYPE_EXPENSE])],
            'category' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:500'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999.99'],
            'currency' => ['nullable', 'string', 'size:3'],
            'payment_method' => [
                'nullable',
                Rule::in([
                    Finance::PAYMENT_CASH,
                    Finance::PAYMENT_CARD,
                    Finance::PAYMENT_BANK_TRANSFER,
                    Finance::PAYMENT_ONLINE,
                ]),
            ],
            'payment_status' => [
                'nullable',
                Rule::in([
                    Finance::PAYMENT_PENDING,
                    Finance::PAYMENT_COMPLETED,
                    Finance::PAYMENT_REFUNDED,
                ]),
            ],
            'transaction_id' => ['nullable', 'string', 'max:100'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'processed_at' => ['nullable', 'date'],
            'metadata' => ['nullable', 'array'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.in' => 'The type must be either income or expense.',
            'payment_method.in' => 'Invalid payment method. Valid options are: cash, card, bank_transfer, online.',
            'payment_status.in' => 'Invalid payment status. Valid options are: pending, completed, refunded.',
            'amount.min' => 'The amount must be at least 0.01.',
            'currency.size' => 'The currency must be a 3-letter ISO code.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Set default currency if not provided
        if (!$this->has('currency')) {
            $this->merge(['currency' => 'USD']);
        }

        // Set default payment status if not provided
        if (!$this->has('payment_status')) {
            $this->merge(['payment_status' => Finance::PAYMENT_PENDING]);
        }
    }
}