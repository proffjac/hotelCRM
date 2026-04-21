<?php

namespace App\Domains\Communication\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateTemplateRequest extends FormRequest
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
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');
        
        $rules = [
            'name' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:communication_templates,slug' . ($isUpdate ? ',' . $this->route('id') : '')],
            'description' => ['nullable', 'string', 'max:1000'],
            'channel' => [$isUpdate ? 'sometimes' : 'required', 'string', 'in:email,sms,messenger'],
            'subject' => ['nullable', 'string', 'max:500'],
            'body' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:10000'],
            'variables' => ['nullable', 'string', 'max:1000'], // Comma-separated list
            'is_active' => ['nullable', 'boolean'],
            'is_system' => ['nullable', 'boolean'],
            'category' => ['nullable', 'string', 'max:100'],
            'priority' => ['nullable', 'integer', 'min:0', 'max:100'],
            'settings' => ['nullable', 'array'],
        ];

        // Subject is required for email templates
        if ($this->input('channel') === 'email') {
            $rules['subject'] = [$isUpdate ? 'sometimes' : 'required', 'string', 'max:500'];
        }

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Название шаблона обязательно',
            'name.max' => 'Название не должно превышать 255 символов',
            'channel.required' => 'Канал коммуникации обязателен',
            'channel.in' => 'Канал должен быть одним из: email, sms, messenger',
            'subject.required' => 'Тема сообщения обязательна для email',
            'body.required' => 'Тело сообщения обязательно',
            'slug.unique' => 'Шаблон с таким slug уже существует',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Convert comma-separated variables to array if needed
        if ($this->has('variables') && is_string($this->variables)) {
            $this->merge([
                'variables' => array_map('trim', explode(',', $this->variables)),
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
            'is_active' => true,
            'is_system' => false,
            'priority' => 0,
            'settings' => [],
            'variables' => [],
        ], $validated);
    }
}