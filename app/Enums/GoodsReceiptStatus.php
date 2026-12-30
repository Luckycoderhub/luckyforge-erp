<?php

namespace App\Enums;

enum GoodsReceiptStatus: string
{
    case DRAFT = 'draft';
    case SUBMITTED = 'submitted';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft GRN',
            self::SUBMITTED => 'Submitted / Stock Posted',
            self::CANCELLED => 'Cancelled',
        };
    }
}
