<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Dish;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeliveryApiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function customer(): User
    {
        return User::factory()->create(['role' => 'customer']);
    }

    public function test_user_can_register(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name'                  => 'Test User',
            'email'                 => 'test@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['user' => ['id', 'name', 'email'], 'token']);

        $this->assertDatabaseHas('users', ['email' => 'test@example.com']);
    }

    public function test_login_with_wrong_password_returns_401(): void
    {
        $user = User::factory()->create(['password' => 'correct-password']);

        $this->postJson('/api/v1/auth/login', [
            'email'    => $user->email,
            'password' => 'wrong-password',
        ])->assertUnauthorized();
    }

    public function test_menu_can_be_filtered_and_paginated(): void
    {
        $pizza = Category::factory()->create();
        $drinks = Category::factory()->create();

        Dish::factory()->count(7)->create(['category_id' => $pizza->id, 'is_available' => true]);
        Dish::factory()->count(3)->create(['category_id' => $drinks->id, 'is_available' => true]);

        $response = $this->getJson("/api/v1/dishes?category_id={$pizza->id}&per_page=5");

        $response->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.total', 7)
            ->assertJsonPath('meta.per_page', 5);
    }

    public function test_customer_cannot_create_dish(): void
    {
        Sanctum::actingAs($this->customer());

        $category = Category::factory()->create();

        $this->postJson('/api/v1/dishes', [
            'category_id'  => $category->id,
            'name'         => 'Forbidden Dish',
            'description'  => 'Should not be created',
            'price'        => 3000,
            'is_available' => true,
        ])->assertForbidden();

        $this->assertDatabaseMissing('dishes', ['name' => 'Forbidden Dish']);
    }

    public function test_admin_can_create_dish(): void
    {
        Sanctum::actingAs($this->admin());

        $category = Category::factory()->create();

        $this->postJson('/api/v1/dishes', [
            'category_id'  => $category->id,
            'name'         => 'Margherita',
            'description'  => 'Classic pizza',
            'price'        => 3500,
            'is_available' => true,
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Margherita');

        $this->assertDatabaseHas('dishes', ['name' => 'Margherita', 'price' => 3500]);
    }

    public function test_customer_can_create_order(): void
    {
        $user = $this->customer();
        Sanctum::actingAs($user);

        $dish = Dish::factory()->create(['price' => 3000, 'is_available' => true]);

        $this->postJson('/api/v1/orders', [
            'address' => 'Astana, Kabanbay Batyr 1',
            'items'   => [['dish_id' => $dish->id, 'quantity' => 2]],
        ])->assertCreated();

        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'total'   => 6000,
            'status'  => 'new',
        ]);
        $this->assertDatabaseHas('order_dish', [
            'dish_id'  => $dish->id,
            'quantity' => 2,
        ]);
    }

    public function test_order_fails_when_dish_is_unavailable(): void
    {
        Sanctum::actingAs($this->customer());

        $dish = Dish::factory()->create(['price' => 6000, 'is_available' => false]);

        $this->postJson('/api/v1/orders', [
            'address' => 'Astana, Kabanbay Batyr 1',
            'items'   => [['dish_id' => $dish->id, 'quantity' => 1]],
        ])->assertUnprocessable();

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_fails_when_total_is_below_minimum(): void
    {
        Sanctum::actingAs($this->customer());

        $dish = Dish::factory()->create(['price' => 2000, 'is_available' => true]);

        $this->postJson('/api/v1/orders', [
            'address' => 'Astana, Kabanbay Batyr 1',
            'items'   => [['dish_id' => $dish->id, 'quantity' => 2]],
        ])->assertUnprocessable();

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_admin_can_change_order_status(): void
    {
        Sanctum::actingAs($this->admin());

        $order = Order::factory()->create(['status' => 'new']);

        $this->patchJson("/api/v1/orders/{$order->id}/status", ['status' => 'confirmed'])
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed');

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'confirmed']);
    }

    public function test_forbidden_status_transition_returns_409(): void
    {
        Sanctum::actingAs($this->admin());

        $order = Order::factory()->create(['status' => 'delivered']);

        $this->patchJson("/api/v1/orders/{$order->id}/status", ['status' => 'new'])
            ->assertConflict();

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'delivered']);
    }
}
