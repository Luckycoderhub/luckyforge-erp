<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case PRESENT = 'present';
    case HALF_DAY = 'half_day';
    case LATE = 'late';
    case ABSENT = 'absent';
    case ON_LEAVE = 'on_leave';

    public function label(): string
    {
        return match ($this) {
            self::PRESENT => 'Present',
            self::HALF_DAY => 'Half Day',
            self::LATE => 'Late Arrival',
            self::ABSENT => 'Absent',
            self::ON_LEAVE => 'On Leave',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PRESENT => '#10b981', // Emerald
            self::HALF_DAY => '#f59e0b', // Amber
            self::LATE => '#f97316',     // Orange
            self::ABSENT => '#ef4444',   // Rose
            self::ON_LEAVE => '#6366f1', // Indigo
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PRESENT => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border-emerald-500/30',
            self::HALF_DAY => 'bg-amber-500/15 text-amber-700 dark:text-amber-400 border-amber-500/30',
            self::LATE => 'bg-orange-500/15 text-orange-700 dark:text-orange-400 border-orange-500/30',
            self::ABSENT => 'bg-rose-500/15 text-rose-700 dark:text-rose-400 border-rose-500/30',
            self::ON_LEAVE => 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-400 border-indigo-500/30',
        };
    }
}
