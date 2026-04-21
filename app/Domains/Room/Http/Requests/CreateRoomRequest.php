<?php

namespace App\Domains\Room\Http\Requests;

use App\Domains\Room\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateRoomRequest extends FormRequest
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
            'room_number' => ['sometimes', 'string', 'max:10', 'unique:rooms,room_number'],
            'floor' => ['required', 'integer', 'min:1', 'max:100'],
            'category_id' => ['required', 'uuid', 'exists:room_categories,id'],
            'status' => ['sometimes', Rule::in([
                Room::STATUS_AVAILABLE,
                Room::STATUS_OCCUPIED,
                Room::STATUS_MAINTENANCE,
                Room::STATUS_CLEANING,
            ])],
            'capacity' => ['sometimes', 'integer', 'min:1', 'max:20'],
            'size' => ['nullable', 'integer', 'min:10', 'max:1000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['string', 'max:100'],
            'features' => ['nullable', 'array'],
            'features.*' => ['string', 'max:100'],
            'view_type' => ['nullable', 'string', 'max:50'],
            'is_smoking_allowed' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'images' => ['nullable', 'array'],
            'images.*.url' => ['required_with:images', 'url', 'max:500'],
            'images.*.caption' => ['nullable', 'string', 'max:255'],
            'images.*.is_primary' => ['sometimes', 'boolean'],
            'images.*.order' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'room_number.unique' => 'Номер комнаты уже существует',
            'floor.required' => 'Необходимо указать этаж',
            'floor.min' => 'Этаж должен быть от 1 до 100',
            'floor.max' => 'Этаж должен быть от 1 до 100',
            'category_id.required' => 'Необходимо указать категорию номера',
            'category_id.exists' => 'Указанная категория не найдена',
            'capacity.min' => 'Вместимость должна быть минимум 1',
            'capacity.max' => 'Вместимость не может быть больше 20',
            'size.min' => 'Площадь должна быть минимум 10 кв.м',
            'size.max' => 'Площадь не может быть больше 1000 кв.м',
            'description.max' => 'Описание не может быть длиннее 2000 символов',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'room_number' => 'номер комнаты',
            'floor' => 'этаж',
            'category_id' => 'категория номера',
            'status' => 'статус',
            'capacity' => 'вместимость',
            'size' => 'площадь',
            'description' => 'описание',
            'amenities' => 'удобства',
            'features' => 'особенности',
            'view_type' => 'тип вида',
            'is_smoking_allowed' => 'разрешено курение',
            'is_active' => 'активность',
            'images' => 'изображения',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Set defaults
        $this->merge([
            'capacity' => $this->capacity ?? 2,
            'is_smoking_allowed' => $this->is_smoking_allowed ?? false,
            'is_active' => $this->is_active ?? true,
        ]);
    }
}