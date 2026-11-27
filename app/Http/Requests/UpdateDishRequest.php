<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDishRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id'  => ['sometimes', 'required', 'integer', 'exists:categories,id'],
            'name'         => ['sometimes', 'required', 'string', 'max:255'],
            'description'  => ['sometimes', 'nullable', 'string'],
            'price'        => ['sometimes', 'required', 'numeric', 'min:1'],
            'is_available' => ['sometimes', 'required', 'boolean'],
            'tag_ids'      => ['sometimes', 'nullable', 'array'],
            'tag_ids.*'    => ['integer', 'distinct', 'exists:tags,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required'  => 'Укажите категорию.',
            'category_id.exists'    => 'Выбранная категория не существует.',
            'name.required'         => 'Укажите название блюда.',
            'name.max'              => 'Название не должно превышать :max символов.',
            'description.string'    => 'Описание должно быть строкой.',
            'price.required'        => 'Укажите цену.',
            'price.numeric'         => 'Цена должна быть числом.',
            'price.min'             => 'Цена должна быть не менее :min.',
            'is_available.required' => 'Укажите доступность блюда.',
            'is_available.boolean'  => 'Поле доступности должно быть логическим значением.',
            'tag_ids.array'         => 'Теги должны быть переданы массивом.',
            'tag_ids.*.exists'      => 'Один из выбранных тегов не существует.',
            'tag_ids.*.distinct'    => 'Теги не должны повторяться.',
        ];
    }
}
