<?php

namespace App\Domains\Booking\Http\Requests;

use App\Domains\Booking\Models\Booking;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookingRequest extends FormRequest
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
            'guest_id' => ['sometimes', 'uuid', 'exists:guests,id'],
            'room_id' => ['sometimes', 'uuid', 'exists:rooms,id'],
            'check_in' => ['sometimes', 'date'],
            'check_out' => ['sometimes', 'date', 'after:check_in'],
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
            'status' => ['sometimes', Rule::in([
                Booking::STATUS_PENDING,
                Booking::STATUS_CONFIRMED,
                Booking::STATUS_CHECKED_IN,
                Booking::STATUS_CHECKED_OUT,
                Booking::STATUS_CANCELLED,
            ])],
            'agency_name' => ['nullable', 'string', 'max:255'],
            'corporate_id' => ['nullable', 'uuid'],
            'special_requests' => ['nullable', 'string', 'max:1000'],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
            'total_amount' => ['sometimes', 'numeric', 'min:0'],
            'discount_amount' => ['sometimes', 'numeric', 'min:0'],
            'tax_amount' => ['sometimes', 'numeric', 'min:0'],
            'paid_amount' => ['sometimes', 'numeric', 'min:0'],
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
            'guest_id.exists' => 'Указанный гость не найден',
            'room_id.exists' => 'Указанный номер не найден',
            'check_in.date' => 'Неверный формат даты заезда',
            'check_out.after' => 'Дата выезда должна быть позже даты заезда',
            'adults.min' => 'Количество взрослых должно быть минимум 1',
            'status.in' => 'Неверный статус бронирования',
            'total_amount.min' => 'Сумма не может быть отрицательной',
            'discount_amount.min' => 'Скидка не может быть отрицательной',
            'tax_amount.min' => 'Налог не может быть отрицательным',
            'paid_amount.min' => 'Оплаченная сумма не может быть отрицательной',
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
            'status' => 'статус',
            'agency_name' => 'название агентства',
            'corporate_id' => 'корпоративный ID',
            'special_requests' => 'особые пожелания',
            'internal_notes' => 'внутренние заметки',
            'total_amount' => 'общая сумма',
            'discount_amount' => 'скидка',
            'tax_amount' => 'налог',
            'paid_amount' => 'оплаченная сумма',
            'services' => 'услуги',
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            // If check_in or check_out is being updated, validate the date range
            if ($this->has('check_in') || $this->has('check_out')) {
                $booking = $this->route('booking');
                
                $checkIn = $this->input('check_in', $booking?->check_in);
                $checkOut = $this->input('check_out', $booking?->check_out);

                if ($checkIn && $checkOut) {
                    $checkInDate = \Carbon\Carbon::parse($checkIn);
                    $checkOutDate = \Carbon\Carbon::parse($checkOut);

                    if (!$checkOutDate->gt($checkInDate)) {
                        $validator->errors()->add('check_out', 'Дата выезда должна быть позже даты заезда');
                    }
                }
            }
        });
    }
}