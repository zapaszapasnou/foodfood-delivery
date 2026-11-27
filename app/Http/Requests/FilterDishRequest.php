<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FilterDishRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('sort') && str_contains((string) $this->sort, '_')) {
            [$field, $direction] = explode('_', (string) $this->sort, 2);
            if (in_array($direction, ['asc', 'desc'], true)) {
                $this->merge([
                    'sort' => $field,
                    'order' => $direction,
                ]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'price_min'   => ['nullable', 'numeric', 'min:0'],
            'price_max'   => ['nullable', 'numeric', 'min:0', 'gte:price_min'],
            'min_price'   => ['nullable', 'numeric', 'min:0'],
            'max_price'   => ['nullable', 'numeric', 'min:0'],
            'search'      => ['nullable', 'string', 'max:255'],
            'sort'        => ['nullable', 'in:price,name,created_at'],
            'order'       => ['nullable', 'in:asc,desc'],
            'per_page'    => ['nullable', 'integer', 'min:1', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.integer' => 'Категория должна быть целым числом.',
            'category_id.exists'  => 'Выбранная категория не существует.',
            'price_min.numeric'   => 'Минимальная цена должна быть числом.',
            'price_min.min'       => 'Минимальная цена не может быть отрицательной.',
            'price_max.numeric'   => 'Максимальная цена должна быть числом.',
            'price_max.gte'       => 'Максимальная цена не может быть меньше минимальной.',
            'min_price.numeric'   => 'Минимальная цена должна быть числом.',
            'min_price.min'       => 'Минимальная цена не может быть отрицательной.',
            'max_price.numeric'   => 'Максимальная цена должна быть числом.',
            'max_price.min'       => 'Максимальная цена не может быть отрицательной.',
            'search.string'       => 'Поисковый запрос должен быть строкой.',
            'search.max'          => 'Поисковый запрос не должен превышать :max символов.',
            'sort.in'             => 'Сортировка возможна только по полям: price, name, created_at.',
            'order.in'            => 'Направление сортировки: asc или desc.',
            'per_page.integer'    => 'Количество на странице должно быть целым числом.',
            'per_page.min'        => 'Минимальное количество на странице — :min.',
            'per_page.max'        => 'Максимальное количество на странице — :max.',
        ];
    }
}