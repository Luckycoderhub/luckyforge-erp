<?php

namespace App\Enums;

enum SalesOrderStatus: string
{
    case DRAFT = 'draft';
    case CONFIRMED = 'confirmed';
    case PARTIALLY_DELIVERED = 'partially_delivered';
    case DELIVERED = 'delivered';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft Quotation / Order',
            self::CONFIRMED => 'Confirmed / In Processing',
            self::PARTIALLY_DELIVERED => 'Partially Delivered',
            self::DELIVERED => 'Fully Delivered',
            self::CANCELLED => 'Cancelled',
        };
    }

    public function canDeliver(): bool
    {
        return in_array($this, [self::CONFIRMED, self::PARTIALLY_DELIVERED], true);
    }
}
