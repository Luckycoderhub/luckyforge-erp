<?php

namespace App\Enums;

enum LeadActivityType: string
{
    case CALL = 'call';
    case EMAIL = 'email';
    case MEETING = 'meeting';
    case NOTE = 'note';
    case STAGE_CHANGE = 'stage_change';
    case DEMO = 'demo';
    case DEMO_SCHEDULED = 'demo_scheduled';
    case SITE_VISIT = 'site_visit';

    public function label(): string
    {
        return match ($this) {
            self::CALL => 'Phone Call',
            self::EMAIL => 'Email Correspondence',
            self::MEETING => 'Client Meeting',
            self::NOTE => 'Internal Note',
            self::STAGE_CHANGE => 'Stage Transition',
            self::DEMO, self::DEMO_SCHEDULED => 'Product Demo',
            self::SITE_VISIT => 'Client Site Visit',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::CALL => 'phone',
            self::EMAIL => 'mail',
            self::MEETING => 'calendar',
            self::NOTE => 'document-text',
            self::STAGE_CHANGE => 'arrow-path',
            self::DEMO, self::DEMO_SCHEDULED => 'computer-desktop',
            self::SITE_VISIT => 'map-pin',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::CALL => '#059669',
            self::EMAIL => '#8b5cf6',
            self::MEETING => '#0284c7',
            self::NOTE => '#64748b',
            self::STAGE_CHANGE => '#10b981',
            self::DEMO, self::DEMO_SCHEDULED => '#9333ea',
            self::SITE_VISIT => '#d97706',
        };
    }
}
