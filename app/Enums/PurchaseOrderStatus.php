<?php

namespace App\Enums;

enum PurchaseOrderStatus: string
{
    case DRAFT = 'draft';
    case SUBMITTED = 'submitted';
    case APPROVED = 'approved';
    case PARTIALLY_RECEIVED = 'partially_received';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::SUBMITTED => 'Submitted for Approval',
            self::APPROVED => 'Approved / Issued to Vendor',
            self::PARTIALLY_RECEIVED => 'Partially Received',
            self::COMPLETED => 'Fully Received & Closed',
            self::CANCELLED => 'Cancelled',
        };
    }

    public function canReceiveGoods(): bool
    {
        return in_array($this, [self::APPROVED, self::PARTIALLY_RECEIVED], true);
    }
}
