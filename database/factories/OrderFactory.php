<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'address' => fake()->streetAddress(),
            'phone' => fake()->numerify('+7 7## ### ## ##'),
            'comment' => fake()->optional()->sentence(),
            'total_price' => 0,
            'status' => OrderStatus::NEW,
        ];
    }
}
