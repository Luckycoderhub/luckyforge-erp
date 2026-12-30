<?php

namespace App\Enums;

enum MaterialRequestStatus: string
{
    case DRAFT = 'draft';
    case SUBMITTED = 'submitted';
    case ORDERED = 'ordered';
    case PARTIALLY_RECEIVED = 'partially_received';
    case RECEIVED = 'received';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::SUBMITTED => 'Submitted / Pending PO',
            self::ORDERED => 'Purchase Order Placed',
            self::PARTIALLY_RECEIVED => 'Partially Received',
            self::RECEIVED => 'Fully Received',
            self::CANCELLED => 'Cancelled',
        };
    }
}
