<?php

namespace App\Domains\Finance\Http\Requests;

use App\Domains\Finance\Models\Invoice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateInvoiceRequest extends FormRequest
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
            'booking_id' => ['required', 'string', 'exists:bookings,id'],
            'invoice_number' => ['nullable', 'string', 'max:50'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:500'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.total' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.tax_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'items.*.metadata' => ['nullable', 'array'],
            'subtotal' => ['nullable', 'numeric', 'min:0'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'total' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'status' => ['nullable', Rule::in([
                Invoice::STATUS_DRAFT,
                Invoice::STATUS_ISSUED,
            ])],
            'issue_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'terms' => ['nullable', 'string', 'max:2000'],
            'settings' => ['nullable', 'array'],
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
            'booking_id.required' => 'A booking ID is required for invoice creation.',
            'items.required' => 'At least one item is required for the invoice.',
            'items.min' => 'At least one item is required for the invoice.',
            'items.*.description.required' => 'Each item must have a description.',
            'items.*.quantity.required' => 'Each item must have a quantity.',
            'items.*.unit_price.required' => 'Each item must have a unit price.',
            'currency.size' => 'The currency must be a 3-letter ISO code.',
            'due_date.after_or_equal' => 'The due date must be after or equal to the issue date.',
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

        // Set default status
        if (!$this->has('status')) {
            $this->merge(['status' => Invoice::STATUS_DRAFT]);
        }

        // Set issue date
        if (!$this->has('issue_date')) {
            $this->merge(['issue_date' => now()->toDateString()]);
        }

        // Calculate item totals if not provided
        if ($this->has('items')) {
            $items = $this->input('items');
            foreach ($items as $index => $item) {
                if (!isset($item['total']) && isset($item['quantity']) && isset($item['unit_price'])) {
                    $items[$index]['total'] = $item['quantity'] * $item['unit_price'];
                }
            }
            $this->merge(['items' => $items]);
        }
    }

    /**
     * Get validated items with calculated totals.
     */
    public function getValidatedItems(): array
    {
        $items = $this->validated()['items'];

        foreach ($items as $index => $item) {
            // Calculate total if not set
            if (!isset($item['total']) && isset($item['quantity']) && isset($item['unit_price'])) {
                $items[$index]['total'] = (float) $item['quantity'] * (float) $item['unit_price'];
            }

            // Calculate tax amount if not set
            if (!isset($item['tax_amount']) && isset($item['total']) && isset($item['tax_rate'])) {
                $items[$index]['tax_amount'] = (float) $item['total'] * ((float) $item['tax_rate'] / 100);
            }
        }

        return $items;
    }
}