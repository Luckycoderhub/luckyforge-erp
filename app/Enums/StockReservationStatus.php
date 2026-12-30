<?php

namespace App\Enums;

enum StockReservationStatus: string
{
    case ACTIVE = 'active';
    case FULFILLED = 'fulfilled';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Active Allocation',
            self::FULFILLED => 'Fulfilled / Dispatched',
            self::CANCELLED => 'Cancelled / Released',
        };
    }
}
