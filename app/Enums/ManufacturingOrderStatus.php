<?php

namespace App\Enums;

enum ManufacturingOrderStatus: string
{
    case DRAFT = 'draft';
    case CONFIRMED = 'confirmed';
    case IN_PROGRESS = 'in_progress';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::CONFIRMED => 'Confirmed / Scheduled',
            self::IN_PROGRESS => 'In Progress (Shop Floor)',
            self::COMPLETED => 'Completed & Closed',
            self::CANCELLED => 'Cancelled',
        };
    }

    public function canExecute(): bool
    {
        return in_array($this, [self::CONFIRMED, self::IN_PROGRESS], true);
    }
}
