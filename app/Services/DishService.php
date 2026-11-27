<?php

namespace App\Services;

use App\Models\Dish;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class DishService
{
    public function create(array $data): Dish
    {
        return DB::transaction(function () use ($data) {
            $tagIds = Arr::get($data, 'tag_ids', []) ?? [];

            $dish = Dish::create(Arr::except($data, ['tag_ids']));
            $dish->tags()->sync($tagIds);

            return $dish->load(['category', 'tags']);
        });
    }

    public function update(Dish $dish, array $data): Dish
    {
        return DB::transaction(function () use ($dish, $data) {
            $dish->update(Arr::except($data, ['tag_ids']));

            if (array_key_exists('tag_ids', $data)) {
                $dish->tags()->sync($data['tag_ids'] ?? []);
            }

            return $dish->load(['category', 'tags']);
        });
    }
}
