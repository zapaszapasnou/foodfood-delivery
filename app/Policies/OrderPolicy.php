<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return $this->isOwnerOrAdmin($user, $order);
    }

    public function update(User $user, Order $order): bool
    {
        return $this->isOwnerOrAdmin($user, $order);
    }

    private function isOwnerOrAdmin(User $user, Order $order): bool
    {
        return $order->user_id === $user->id || $user->role === UserRole::ADMIN;
    }
}
