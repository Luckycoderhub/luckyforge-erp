<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'shift_id',
        'date',
        'check_in',
        'check_out',
        'total_hours',
        'status',
        'ip_address',
        'check_in_lat',
        'check_in_lng',
        'is_geofence_verified',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'check_in' => 'datetime',
            'check_out' => 'datetime',
            'total_hours' => 'decimal:2',
            'check_in_lat' => 'float',
            'check_in_lng' => 'float',
            'is_geofence_verified' => 'boolean',
            'status' => AttendanceStatus::class,
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(HrmsShift::class, 'shift_id');
    }

    public function calculateHours(): float
    {
        if (!$this->check_in || !$this->check_out) {
            return 0.00;
        }

        $minutes = $this->check_in->diffInMinutes($this->check_out);
        return round($minutes / 60, 2);
    }

    public function isOpen(): bool
    {
        return !is_null($this->check_in) && is_null($this->check_out);
    }

    public function scopeForDate(Builder $query, string|Carbon $date): Builder
    {
        $d = $date instanceof Carbon ? $date->toDateString() : $date;
        return $query->whereDate('date', $d);
    }

    public function scopeForMonth(Builder $query, int $year, int $month): Builder
    {
        return $query->whereYear('date', $year)->whereMonth('date', $month);
    }

    public function scopeOpenShift(Builder $query): Builder
    {
        return $query->whereNotNull('check_in')->whereNull('check_out');
    }
}
