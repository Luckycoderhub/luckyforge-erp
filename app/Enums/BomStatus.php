<?php

namespace App\Enums;

enum BomStatus: string
{
    case DRAFT = 'draft';
    case SUBMITTED = 'submitted';
    case APPROVED = 'approved';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::SUBMITTED => 'Submitted for Approval',
            self::APPROVED => 'Approved / Active',
            self::CANCELLED => 'Cancelled / Obsolete',
        };
    }

    public function canEdit(): bool
    {
        return $this === self::DRAFT;
    }
}
