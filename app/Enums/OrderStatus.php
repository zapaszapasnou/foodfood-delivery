<?php

namespace App\Enums;

enum OrderStatus: string
{
    case NEW = 'new';
    case COOKING = 'cooking';
    case DELIVERING = 'delivering';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::NEW => in_array($next, [self::COOKING, self::CANCELLED], true),
            self::COOKING => in_array($next, [self::DELIVERING, self::CANCELLED], true),
            self::DELIVERING => $next === self::COMPLETED,
            self::COMPLETED, self::CANCELLED => false,
        };
    }
}
