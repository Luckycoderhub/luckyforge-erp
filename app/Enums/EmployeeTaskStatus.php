<?php

namespace App\Enums;

enum EmployeeTaskStatus: string
{
    case TODO = 'todo';
    case IN_PROGRESS = 'in_progress';
    case REVIEW = 'review';
    case COMPLETED = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::TODO => 'To-Do',
            self::IN_PROGRESS => 'In Progress',
            self::REVIEW => 'Review / QA',
            self::COMPLETED => 'Completed',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::TODO => 'bg-slate-500/15 text-slate-700 dark:text-slate-300 border-slate-500/30',
            self::IN_PROGRESS => 'bg-amber-500/15 text-amber-700 dark:text-amber-400 border-amber-500/30',
            self::REVIEW => 'bg-purple-500/15 text-purple-700 dark:text-purple-400 border-purple-500/30',
            self::COMPLETED => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border-emerald-500/30',
        };
    }
}
