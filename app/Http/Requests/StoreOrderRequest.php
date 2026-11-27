<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'address'          => ['required', 'string', 'max:500'],
            'phone'            => ['required', 'string', 'max:20'],
            'comment'          => ['nullable', 'string', 'max:1000'],
            'items'            => ['required', 'array', 'min:1'],
            'items.*.dish_id'  => ['required', 'integer', 'exists:dishes,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'address.required'          => 'Укажите адрес доставки.',
            'phone.required'            => 'Укажите телефон.',
            'comment.max'               => 'Комментарий не должен превышать :max символов.',
            'items.required'            => 'Добавьте в заказ хотя бы одно блюдо.',
            'items.array'               => 'Состав заказа должен быть массивом.',
            'items.min'                 => 'Добавьте в заказ хотя бы одно блюдо.',
            'items.*.dish_id.required'  => 'Укажите блюдо.',
            'items.*.dish_id.exists'    => 'Выбранное блюдо не существует.',
            'items.*.quantity.required' => 'Укажите количество.',
            'items.*.quantity.integer'  => 'Количество должно быть целым числом.',
            'items.*.quantity.min'      => 'Количество должно быть не менее :min.',
        ];
    }
}
