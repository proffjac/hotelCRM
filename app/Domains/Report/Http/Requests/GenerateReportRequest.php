<?php

namespace App\Domains\Report\Http\Requests;

use App\Domains\Report\Models\Report;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateReportRequest extends FormRequest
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
            'type' => [
                'required',
                'string',
                Rule::in([
                    Report::TYPE_OCCUPANCY,
                    Report::TYPE_REVENUE,
                    Report::TYPE_GUEST,
                    Report::TYPE_STAFF,
                    Report::TYPE_FINANCIAL,
                    Report::TYPE_BOOKING,
                    Report::TYPE_CUSTOM,
                ]),
            ],
            'start_date' => ['required', 'date', 'before_or_equal:end_date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'name' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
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
            'type.required' => 'Выберите тип отчёта',
            'type.in' => 'Выбран некорректный тип отчёта',
            'start_date.required' => 'Укажите дату начала периода',
            'start_date.date' => 'Некорректный формат даты начала',
            'start_date.before_or_equal' => 'Дата начала должна быть раньше или равна дате окончания',
            'end_date.required' => 'Укажите дату окончания периода',
            'end_date.date' => 'Некорректный формат даты окончания',
            'end_date.after_or_equal' => 'Дата окончания должна быть позже или равна дате начала',
            'name.max' => 'Название отчёта не должно превышать 255 символов',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => 'тип отчёта',
            'start_date' => 'дата начала',
            'end_date' => 'дата окончания',
            'name' => 'название отчёта',
            'description' => 'описание',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Ensure dates are in correct format
        if ($this->has('start_date')) {
            $this->merge([
                'start_date' => \Carbon\Carbon::parse($this->start_date)->format('Y-m-d'),
            ]);
        }

        if ($this->has('end_date')) {
            $this->merge([
                'end_date' => \Carbon\Carbon::parse($this->end_date)->format('Y-m-d'),
            ]);
        }
    }
}