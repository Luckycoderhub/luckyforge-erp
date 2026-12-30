<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case DRAFT = 'draft';
    case ISSUED = 'issued';
    case PARTIALLY_PAID = 'partially_paid';
    case PAID = 'paid';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft Invoice',
            self::ISSUED => 'Issued to Customer',
            self::PARTIALLY_PAID => 'Partially Paid',
            self::PAID => 'Paid in Full',
            self::CANCELLED => 'Cancelled',
        };
    }
}
