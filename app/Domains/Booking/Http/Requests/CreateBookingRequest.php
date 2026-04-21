<?php

namespace App\Domains\Booking\Http\Requests;

use App\Domains\Booking\Models\Booking;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateBookingRequest extends FormRequest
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
            'guest_id' => ['required', 'uuid', 'exists:guests,id'],
            'room_id' => ['required', 'uuid', 'exists:rooms,id'],
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'adults' => ['sometimes', 'integer', 'min:1', 'max:10'],
            'children' => ['sometimes', 'integer', 'min:0', 'max:10'],
            'infants' => ['sometimes', 'integer', 'min:0', 'max:10'],
            'booking_type' => ['sometimes', Rule::in([
                Booking::TYPE_DIRECT,
                Booking::TYPE_AGENCY,
                Booking::TYPE_CORPORATE,
                Booking::TYPE_PHONE,
            ])],
            'source' => ['sometimes', 'string', 'max:50'],
            'agency_name' => ['nullable', 'string', 'max:255'],
            'corporate_id' => ['nullable', 'uuid'],
            'special_requests' => ['nullable', 'string', 'max:1000'],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
            'services' => ['nullable', 'array'],
            'services.*' => ['uuid', 'exists:services,id'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'guest_id.required' => 'Необходимо указать гостя',
            'guest_id.exists' => 'Указанный гость не найден',
            'room_id.required' => 'Необходимо указать номер',
            'room_id.exists' => 'Указанный номер не найден',
            'check_in.required' => 'Необходимо указать дату заезда',
            'check_in.after_or_equal' => 'Дата заезда не может быть в прошлом',
            'check_out.required' => 'Необходимо указать дату выезда',
            'check_out.after' => 'Дата выезда должна быть позже даты заезда',
            'adults.min' => 'Количество взрослых должно быть минимум 1',
            'children.min' => 'Количество детей не может быть отрицательным',
            'infants.min' => 'Количество младенцев не может быть отрицательным',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'guest_id' => 'гость',
            'room_id' => 'номер',
            'check_in' => 'дата заезда',
            'check_out' => 'дата выезда',
            'adults' => 'количество взрослых',
            'children' => 'количество детей',
            'infants' => 'количество младенцев',
            'booking_type' => 'тип бронирования',
            'source' => 'источник',
            'agency_name' => 'название агентства',
            'corporate_id' => 'корпоративный ID',
            'special_requests' => 'особые пожелания',
            'internal_notes' => 'внутренние заметки',
            'services' => 'услуги',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Set defaults
        $this->merge([
            'adults' => $this->adults ?? 1,
            'children' => $this->children ?? 0,
            'infants' => $this->infants ?? 0,
        ]);
    }
}