<?php

namespace App\Enums;

enum DeliveryNoteStatus: string
{
    case DRAFT = 'draft';
    case DISPATCHED = 'dispatched';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft Delivery Note',
            self::DISPATCHED => 'Dispatched / Stock Decremented',
            self::CANCELLED => 'Cancelled',
        };
    }
}
