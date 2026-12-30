<?php

namespace App\Enums;

enum EmployeeTaskPriority: string
{
    case LOW = 'low';
    case MEDIUM = 'medium';
    case HIGH = 'high';
    case URGENT = 'urgent';

    public function label(): string
    {
        return match ($this) {
            self::LOW => 'Low',
            self::MEDIUM => 'Medium',
            self::HIGH => 'High',
            self::URGENT => 'Urgent',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::LOW => 'bg-slate-500/15 text-slate-700 dark:text-slate-300 border-slate-500/30',
            self::MEDIUM => 'bg-sky-500/15 text-sky-700 dark:text-sky-400 border-sky-500/30',
            self::HIGH => 'bg-amber-500/15 text-amber-700 dark:text-amber-400 border-amber-500/30',
            self::URGENT => 'bg-rose-500/15 text-rose-700 dark:text-rose-400 border-rose-500/30 font-bold',
        };
    }
}
