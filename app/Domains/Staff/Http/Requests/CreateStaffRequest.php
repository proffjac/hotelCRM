<?php

namespace App\Domains\Staff\Http\Requests;

use App\Domains\Staff\Models\Staff;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateStaffRequest extends FormRequest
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
            'user_id' => ['nullable', 'uuid', 'exists:users,id'],
            'employee_number' => ['nullable', 'string', 'max:20', 'unique:staff,employee_number'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'department' => ['required', 'string', 'max:100'],
            'position' => ['required', 'string', 'max:100'],
            'hire_date' => ['nullable', 'date', 'before_or_equal:today'],
            'termination_date' => ['nullable', 'date', 'after:hire_date'],
            'salary' => ['nullable', 'numeric', 'min:0'],
            'salary_currency' => ['nullable', 'string', 'max:3'],
            'emergency_contact_name' => ['nullable', 'string', 'max:200'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
            'emergency_contact_relation' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'is_full_time' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'settings' => ['nullable', 'array'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'first_name.required' => 'Необходимо указать имя',
            'first_name.max' => 'Имя не может быть длиннее 100 символов',
            'last_name.required' => 'Необходимо указать фамилию',
            'last_name.max' => 'Фамилия не может быть длиннее 100 символов',
            'department.required' => 'Необходимо указать отдел',
            'department.max' => 'Название отдела не может быть длиннее 100 символов',
            'position.required' => 'Необходимо указать должность',
            'position.max' => 'Название должности не может быть длиннее 100 символов',
            'hire_date.before_or_equal' => 'Дата приема не может быть в будущем',
            'termination_date.after' => 'Дата увольнения должна быть позже даты приема',
            'salary.numeric' => 'Зарплата должна быть числом',
            'salary.min' => 'Зарплата не может быть отрицательной',
            'employee_number.unique' => 'Сотрудник с таким табельным номером уже существует',
            'user_id.exists' => 'Указанный пользователь не найден',
            'notes.max' => 'Заметки не могут быть длиннее 2000 символов',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'user_id' => 'пользователь',
            'employee_number' => 'табельный номер',
            'first_name' => 'имя',
            'last_name' => 'фамилия',
            'department' => 'отдел',
            'position' => 'должность',
            'hire_date' => 'дата приема',
            'termination_date' => 'дата увольнения',
            'salary' => 'зарплата',
            'salary_currency' => 'валюта зарплаты',
            'emergency_contact_name' => 'контакт для экстренной связи (имя)',
            'emergency_contact_phone' => 'контакт для экстренной связи (телефон)',
            'emergency_contact_relation' => 'связь контакта для экстренной связи',
            'is_active' => 'статус активности',
            'is_full_time' => 'полная занятость',
            'notes' => 'заметки',
            'settings' => 'настройки',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Set defaults
        $this->merge([
            'is_active' => $this->is_active ?? true,
            'is_full_time' => $this->is_full_time ?? true,
            'hire_date' => $this->hire_date ?? now()->toDateString(),
        ]);
    }
}