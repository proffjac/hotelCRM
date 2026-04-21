<?php

namespace App\Domains\Guest\Http\Requests;

use App\Domains\Guest\Models\Guest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGuestRequest extends FormRequest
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
        $guestId = $this->route('id');

        return [
            'user_id' => ['nullable', 'uuid', 'exists:users,id'],
            'first_name' => ['sometimes', 'string', 'max:100'],
            'last_name' => ['sometimes', 'string', 'max:100'],
            'email' => ['sometimes', 'email', 'max:255', 'unique:guests,email,' . $guestId],
            'phone' => ['nullable', 'string', 'max:30'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', Rule::in([
                Guest::GENDER_MALE,
                Guest::GENDER_FEMALE,
                Guest::GENDER_OTHER,
            ])],
            'nationality' => ['nullable', 'string', 'max:100'],
            'passport_number' => ['nullable', 'string', 'max:50'],
            'passport_issue_date' => ['nullable', 'date'],
            'passport_expiry_date' => ['nullable', 'date', 'after:passport_issue_date'],
            'passport_issuing_country' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'loyalty_level' => ['nullable', Rule::in([
                Guest::LOYALTY_BRONZE,
                Guest::LOYALTY_SILVER,
                Guest::LOYALTY_GOLD,
                Guest::LOYALTY_PLATINUM,
            ])],
            'loyalty_points' => ['nullable', 'integer', 'min:0'],
            'total_stays' => ['nullable', 'integer', 'min:0'],
            'total_spent' => ['nullable', 'numeric', 'min:0'],
            'preferred_language' => ['nullable', 'string', 'max:10'],
            'vip_status' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_blacklisted' => ['nullable', 'boolean'],
            'blacklist_reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'first_name.max' => 'Имя не может быть длиннее 100 символов',
            'last_name.max' => 'Фамилия не может быть длиннее 100 символов',
            'email.email' => 'Некорректный формат email',
            'email.unique' => 'Гость с таким email уже существует',
            'phone.max' => 'Номер телефона не может быть длиннее 30 символов',
            'date_of_birth.before' => 'Дата рождения должна быть в прошлом',
            'gender.in' => 'Некорректное значение пола',
            'passport_expiry_date.after' => 'Срок действия паспорта должен быть позже даты выдачи',
            'loyalty_level.in' => 'Некорректный уровень лояльности',
            'total_stays.min' => 'Количество stays не может быть отрицательным',
            'total_spent.min' => 'Потраченная сумма не может быть отрицательной',
            'notes.max' => 'Заметки не могут быть длиннее 2000 символов',
            'blacklist_reason.max' => 'Причина блокировки не может быть длиннее 1000 символов',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'first_name' => 'имя',
            'last_name' => 'фамилия',
            'email' => 'email',
            'phone' => 'телефон',
            'date_of_birth' => 'дата рождения',
            'gender' => 'пол',
            'nationality' => 'национальность',
            'passport_number' => 'номер паспорта',
            'passport_issue_date' => 'дата выдачи паспорта',
            'passport_expiry_date' => 'срок действия паспорта',
            'passport_issuing_country' => 'страна выдачи паспорта',
            'address' => 'адрес',
            'city' => 'город',
            'country' => 'страна',
            'postal_code' => 'почтовый индекс',
            'loyalty_level' => 'уровень лояльности',
            'loyalty_points' => 'бонусные баллы',
            'total_stays' => 'всего проживаний',
            'total_spent' => 'всего потрачено',
            'preferred_language' => 'предпочтительный язык',
            'vip_status' => 'VIP статус',
            'notes' => 'заметки',
            'is_blacklisted' => 'статус блокировки',
            'blacklist_reason' => 'причина блокировки',
        ];
    }
}