<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Dish;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@food.kz'],
            [
                'name' => 'Admin',
                'phone' => '+7 701 000 00 01',
                'role' => UserRole::ADMIN,
                'password' => 'password',
                'email_verified_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'client@food.kz'],
            [
                'name' => 'Client',
                'phone' => '+7 701 000 00 02',
                'role' => UserRole::CLIENT,
                'password' => 'password',
                'email_verified_at' => now(),
            ]
        );

        $categories = collect(['Пицца', 'Бургеры', 'Суши и роллы', 'Напитки'])
            ->map(fn (string $name) => Category::query()->firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name]
            ));

        $tags = collect(['Острое', 'Вегетарианское', 'Хит', 'Новинка', 'Без глютена'])
            ->map(fn (string $name) => Tag::query()->firstOrCreate(['name' => $name]));

        $dishes = Dish::factory()
            ->count(15)
            ->sequence(fn ($sequence) => [
                'category_id' => $categories[$sequence->index % $categories->count()]->id,
            ])
            ->create();

        $dishes->each(function (Dish $dish) use ($tags) {
            $dish->tags()->attach(
                $tags->random(random_int(1, 3))->pluck('id')->all()
            );
        });
    }
}
