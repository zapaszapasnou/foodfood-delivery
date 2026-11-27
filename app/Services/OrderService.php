<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\BusinessException;
use App\Models\Dish;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderService
{
    private const MIN_ORDER_SUM = 5000;

    public function create(User $user, array $data): Order
{
    return $this->createOrder($user, $data);
}

    public function createOrder(User $user, array $data): Order
    {
        return DB::transaction(function () use ($user, $data) {
            // Схлопываем дубликаты блюд в позициях заказа
            $quantities = [];
            foreach ($data['items'] as $item) {
                $dishId = (int) $item['dish_id'];
                $quantities[$dishId] = ($quantities[$dishId] ?? 0) + (int) $item['quantity'];
            }

            $dishes = Dish::query()
                ->whereIn('id', array_keys($quantities))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $total = 0;
            $pivotData = [];

            foreach ($quantities as $dishId => $quantity) {
                /** @var Dish|null $dish */
                $dish = $dishes->get($dishId);

                if (!$dish || $dish->is_available !== true) {
                    throw new BusinessException(
                        sprintf('Блюдо "%s" недоступно для заказа.', $dish?->name ?? "#{$dishId}"),
                        422
                    );
                }

                $price = $dish->price;
                $total += $price * $quantity;

                $pivotData[$dishId] = [
                    'quantity' => $quantity,
                    'price'    => $price,
                ];
            }

            if ($total < self::MIN_ORDER_SUM) {
                throw new BusinessException(
                    sprintf('Минимальная сумма заказа — %d. Текущая сумма: %s.', self::MIN_ORDER_SUM, $total),
                    422
                );
            }

            $order = Order::create([
                'user_id'     => $user->id,
                'address'     => $data['address'],
                'phone'       => $data['phone'],
                'comment'     => $data['comment'] ?? null,
                'status'      => OrderStatus::NEW,
                'total_price' => $total,
            ]);

            $order->dishes()->attach($pivotData);

            Log::info('Создан новый заказ', [
                'order_id'    => $order->id,
                'user_id'     => $user->id,
                'total_price' => $total,
                'items_count' => count($pivotData),
            ]);

            return $order->load(['dishes', 'user']);
        });
    }

    public function changeStatus(Order $order, OrderStatus $newStatus): Order
    {
        if (!$order->status->canTransitionTo($newStatus)) {
            throw new BusinessException(
                sprintf(
                    'Недопустимый переход статуса заказа: %s → %s.',
                    $order->status->value,
                    $newStatus->value
                ),
                409
            );
        }

        $oldStatus = $order->status;

        $order->update(['status' => $newStatus]);

        Log::info('Изменён статус заказа', [
            'order_id' => $order->id,
            'from'     => $oldStatus->value,
            'to'       => $newStatus->value,
        ]);

        return $order->refresh();
    }
}
