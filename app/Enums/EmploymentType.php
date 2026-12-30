<?php

namespace App\Enums;

enum EmploymentType: string
{
    case FULL_TIME = 'full_time';
    case PART_TIME = 'part_time';
    case CONTRACT = 'contract';
    case INTERN = 'intern';

    public function label(): string
    {
        return match ($this) {
            self::FULL_TIME => 'Full Time',
            self::PART_TIME => 'Part Time',
            self::CONTRACT => 'Contract',
            self::INTERN => 'Intern',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::FULL_TIME => 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-400 border-indigo-500/30',
            self::PART_TIME => 'bg-cyan-500/15 text-cyan-700 dark:text-cyan-400 border-cyan-500/30',
            self::CONTRACT => 'bg-purple-500/15 text-purple-700 dark:text-purple-400 border-purple-500/30',
            self::INTERN => 'bg-amber-500/15 text-amber-700 dark:text-amber-400 border-amber-500/30',
        };
    }
}
