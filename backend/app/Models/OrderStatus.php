<?php

namespace App\Models;

enum OrderStatus: int
{
    case Pending = 0;
    case Confirmed = 1;
    case Shipping = 2;
    case Cancelled = 3;

    public function canChangeTo(self $next): bool
    {
        return match ($this) {
            self::Pending => in_array($next, [self::Confirmed, self::Cancelled], true),
            self::Confirmed => $next === self::Shipping,
            self::Shipping, self::Cancelled => false,
        };
    }
}
