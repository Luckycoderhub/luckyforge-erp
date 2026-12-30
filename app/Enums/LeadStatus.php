<?php

namespace App\Enums;

enum LeadStatus: string
{
    case NEW = 'new';
    case CONTACTED = 'contacted';
    case QUALIFIED = 'qualified';
    case PROPOSAL_SENT = 'proposal_sent';
    case WON = 'won';
    case LOST = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::NEW => 'New Lead',
            self::CONTACTED => 'Contacted',
            self::QUALIFIED => 'Qualified Opportunity',
            self::PROPOSAL_SENT => 'Proposal Sent',
            self::WON => 'Closed Won',
            self::LOST => 'Closed Lost',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::NEW => 'New',
            self::CONTACTED => 'Contacted',
            self::QUALIFIED => 'Qualified',
            self::PROPOSAL_SENT => 'Proposal Sent',
            self::WON => 'Won',
            self::LOST => 'Lost',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::NEW => '#64748b',          // slate
            self::CONTACTED => '#0ea5e9',    // sky
            self::QUALIFIED => '#f59e0b',    // amber
            self::PROPOSAL_SENT => '#8b5cf6',// violet
            self::WON => '#10b981',          // emerald
            self::LOST => '#ef4444',         // red
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::NEW => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 border-slate-300 dark:border-slate-700',
            self::CONTACTED => 'bg-sky-100 text-sky-800 dark:bg-sky-950/60 dark:text-sky-300 border-sky-300 dark:border-sky-800',
            self::QUALIFIED => 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 border-amber-300 dark:border-amber-800',
            self::PROPOSAL_SENT => 'bg-violet-100 text-violet-800 dark:bg-violet-950/60 dark:text-violet-300 border-violet-300 dark:border-violet-800',
            self::WON => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 border-emerald-300 dark:border-emerald-800',
            self::LOST => 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300 border-rose-300 dark:border-rose-800',
        };
    }

    public function isClosed(): bool
    {
        return in_array($this, [self::WON, self::LOST], true);
    }

    public function isOpen(): bool
    {
        return !$this->isClosed();
    }

    public function stageOrder(): int
    {
        return match ($this) {
            self::NEW => 1,
            self::CONTACTED => 2,
            self::QUALIFIED => 3,
            self::PROPOSAL_SENT => 4,
            self::WON => 5,
            self::LOST => 6,
        };
    }

    /**
     * @return array<int, self>
     */
    public static function pipelineStages(): array
    {
        return [
            self::NEW,
            self::CONTACTED,
            self::QUALIFIED,
            self::PROPOSAL_SENT,
            self::WON,
            self::LOST,
        ];
    }
}
