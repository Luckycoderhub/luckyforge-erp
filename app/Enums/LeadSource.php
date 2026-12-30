<?php

namespace App\Enums;

enum LeadSource: string
{
    case DIRECT = 'direct';
    case WEBSITE = 'website';
    case TRADE_SHOW = 'trade_show';
    case COLD_CALL = 'cold_call';
    case REFERRAL = 'referral';

    public function label(): string
    {
        return match ($this) {
            self::DIRECT => 'Direct Outreach',
            self::WEBSITE => 'Website Inbound',
            self::TRADE_SHOW => 'Trade Show / Expo',
            self::COLD_CALL => 'Cold Calling',
            self::REFERRAL => 'Partner Referral',
        };
    }
}
