<?php

namespace App\Domains\Communication\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendCommunicationRequest extends FormRequest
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
     */
    public function rules(): array
    {
        $channel = $this->input('channel');

        $rules = [
            'guest_id' => ['required_without:recipient', 'nullable', 'string', 'exists:guests,id'],
            'recipient' => ['required_without:guest_id', 'nullable', 'string', 'max:255'],
            'channel' => ['required', 'string', 'in:email,sms,messenger'],
            'template_id' => ['nullable', 'string', 'exists:communication_templates,id'],
            'booking_id' => ['nullable', 'string', 'exists:bookings,id'],
            'variables' => ['nullable', 'array'],
            'variables.*' => ['string'],
            'metadata' => ['nullable', 'array'],
        ];

        // Email-specific rules
        if ($channel === 'email') {
            $rules['recipient'] = ['required_without:guest_id', 'nullable', 'email', 'max:255'];
            $rules['subject'] = ['required', 'string', 'max:500'];
            $rules['body'] = ['required', 'string', 'max:10000'];
        }

        // SMS and Messenger rules
        if (in_array($channel, ['sms', 'messenger'])) {
            $rules['body'] = ['required', 'string', 'max:1000'];
        }

        // When template is used, body and subject might not be required
        if ($this->input('template_id')) {
            if ($channel === 'email') {
                $rules['subject'] = ['sometimes', 'string', 'max:500'];
            }
            $rules['body'] = ['sometimes', 'string', 'max:10000'];
        }

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'guest_id.required_without' => 'Необходимо указать гостя или получателя',
            'recipient.required_without' => 'Необходимо указать получателя или гостя',
            'channel.required' => 'Канал коммуникации обязателен',
            'channel.in' => 'Канал должен быть одним из: email, sms, messenger',
            'subject.required' => 'Тема сообщения обязательна для email',
            'body.required' => 'Тело сообщения обязательно',
            'template_id.exists' => 'Указанный шаблон не найден',
            'booking_id.exists' => 'Указанное бронирование не найдено',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // If guest_id is provided but recipient is not, 
        // recipient will be determined from guest based on channel
        if ($this->input('guest_id') && !$this->input('recipient')) {
            $this->merge([
                'recipient' => null, // Will be determined in the service layer
            ]);
        }
    }

    /**
     * Get the validated data with defaults.
     */
    public function validatedWithDefaults(): array
    {
        $validated = $this->validated();
        
        return array_merge([
            'metadata' => [],
            'variables' => [],
        ], $validated);
    }
}