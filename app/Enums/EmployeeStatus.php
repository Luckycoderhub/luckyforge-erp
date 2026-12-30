<?php

namespace App\Enums;

enum EmployeeStatus: string
{
    case ACTIVE = 'active';
    case PROBATION = 'probation';
    case ON_LEAVE = 'on_leave';
    case RESIGNED = 'resigned';
    case TERMINATED = 'terminated';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Active',
            self::PROBATION => 'Probation',
            self::ON_LEAVE => 'On Leave',
            self::RESIGNED => 'Resigned',
            self::TERMINATED => 'Terminated',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::ACTIVE => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border-emerald-500/30',
            self::PROBATION => 'bg-amber-500/15 text-amber-700 dark:text-amber-400 border-amber-500/30',
            self::ON_LEAVE => 'bg-sky-500/15 text-sky-700 dark:text-sky-400 border-sky-500/30',
            self::RESIGNED => 'bg-slate-500/15 text-slate-700 dark:text-slate-400 border-slate-500/30',
            self::TERMINATED => 'bg-rose-500/15 text-rose-700 dark:text-rose-400 border-rose-500/30',
        };
    }
}
