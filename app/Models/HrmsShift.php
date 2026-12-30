<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsShift extends Model
{
    use HasFactory;

    protected $table = 'hrms_shifts';

    protected $fillable = [
        'name',
        'code',
        'start_time',
        'end_time',
        'grace_period_minutes',
        'half_day_hours',
        'full_day_hours',
        'is_active',
    ];

    protected $casts = [
        'grace_period_minutes' => 'integer',
        'half_day_hours' => 'float',
        'full_day_hours' => 'float',
        'is_active' => 'boolean',
    ];

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'shift_id');
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class, 'shift_id');
    }

    /**
     * Determine if a check-in timestamp arrived past the grace period cutoff.
     */
    public function isLate(Carbon|string $checkInTime): bool
    {
        if (is_string($checkInTime)) {
            $checkInTime = Carbon::parse($checkInTime);
        }

        $startTime = Carbon::parse($this->start_time);
        $graceCutoff = $startTime->copy()->addMinutes($this->grace_period_minutes);

        $checkTime = Carbon::createFromTime(
            $checkInTime->hour,
            $checkInTime->minute,
            $checkInTime->second
        );

        $cutoffTime = Carbon::createFromTime(
            $graceCutoff->hour,
            $graceCutoff->minute,
            $graceCutoff->second
        );

        return $checkTime->gt($cutoffTime);
    }

    /**
     * Ensure default standard enterprise shifts exist.
     */
    public static function ensureDefaultShiftsExist(): void
    {
        $defaults = [
            [
                'code' => 'GEN-DAY',
                'name' => 'General Day Shift',
                'start_time' => '09:00:00',
                'end_time' => '18:00:00',
                'grace_period_minutes' => 15,
                'half_day_hours' => 4.5,
                'full_day_hours' => 8.5,
                'is_active' => true,
            ],
            [
                'code' => 'MORN',
                'name' => 'Morning Shift',
                'start_time' => '06:00:00',
                'end_time' => '15:00:00',
                'grace_period_minutes' => 15,
                'half_day_hours' => 4.5,
                'full_day_hours' => 8.5,
                'is_active' => true,
            ],
            [
                'code' => 'NIGHT',
                'name' => 'Evening / Night Shift',
                'start_time' => '21:00:00',
                'end_time' => '06:00:00',
                'grace_period_minutes' => 15,
                'half_day_hours' => 4.5,
                'full_day_hours' => 8.5,
                'is_active' => true,
            ],
        ];

        foreach ($defaults as $shift) {
            self::firstOrCreate(['code' => $shift['code']], $shift);
        }
    }
}
