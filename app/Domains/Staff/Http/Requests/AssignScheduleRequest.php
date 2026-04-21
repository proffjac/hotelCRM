<?php

namespace App\Domains\Staff\Http\Requests;

use App\Domains\Staff\Models\StaffSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignScheduleRequest extends FormRequest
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
        return [
            'shift_date' => ['required', 'date', 'after_or_equal:today'],
            'shift_type' => ['required', Rule::in([
                StaffSchedule::SHIFT_MORNING,
                StaffSchedule::SHIFT_EVENING,
                StaffSchedule::SHIFT_NIGHT,
            ])],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'break_start' => ['nullable', 'date_format:H:i'],
            'break_end' => ['nullable', 'date_format:H:i', 'after:break_start'],
            'is_overtime' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'shift_date.required' => 'Необходимо указать дату смены',
            'shift_date.date' => 'Некорректный формат даты',
            'shift_date.after_or_equal' => 'Дата смены не может быть в прошлом',
            'shift_type.required' => 'Необходимо указать тип смены',
            'shift_type.in' => 'Некорректный тип смены',
            'start_time.date_format' => 'Время начала должно быть в формате ЧЧ:ММ',
            'end_time.date_format' => 'Время окончания должно быть в формате ЧЧ:ММ',
            'end_time.after' => 'Время окончания должно быть позже времени начала',
            'break_start.date_format' => 'Время начала перерыва должно быть в формате ЧЧ:ММ',
            'break_end.date_format' => 'Время окончания перерыва должно быть в формате ЧЧ:ММ',
            'break_end.after' => 'Время окончания перерыва должно быть позже времени начала перерыва',
            'notes.max' => 'Заметки не могут быть длиннее 1000 символов',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'shift_date' => 'дата смены',
            'shift_type' => 'тип смены',
            'start_time' => 'время начала',
            'end_time' => 'время окончания',
            'break_start' => 'время начала перерыва',
            'break_end' => 'время окончания перерыва',
            'is_overtime' => 'сверхурочная смена',
            'notes' => 'заметки',
            'status' => 'статус',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Set default shift times based on shift type
        if ($this->shift_type && !$this->start_time) {
            $times = $this->getDefaultShiftTimes($this->shift_type);
            $this->merge([
                'start_time' => $times['start'],
                'end_time' => $times['end'],
            ]);
        }

        $this->merge([
            'is_overtime' => $this->is_overtime ?? false,
        ]);
    }

    /**
     * Get default shift times based on shift type.
     */
    protected function getDefaultShiftTimes(string $shiftType): array
    {
        return match ($shiftType) {
            StaffSchedule::SHIFT_MORNING => ['start' => '08:00', 'end' => '16:00'],
            StaffSchedule::SHIFT_EVENING => ['start' => '16:00', 'end' => '00:00'],
            StaffSchedule::SHIFT_NIGHT => ['start' => '00:00', 'end' => '08:00'],
            default => ['start' => '09:00', 'end' => '17:00'],
        };
    }
}