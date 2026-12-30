<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsFine extends Model
{
    use HasFactory;

    protected $table = 'hrms_fines';

    protected $fillable = [
        'fine_number',
        'employee_id',
        'issued_by_id',
        'reason_title',
        'description',
        'amount',
        'incident_date',
        'deduct_year',
        'deduct_month',
        'status',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'incident_date' => 'date',
        'deduct_year' => 'integer',
        'deduct_month' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function ($fine) {
            if (empty($fine->fine_number)) {
                $year = date('Y');
                $count = static::whereYear('created_at', $year)->count() + 1;
                $fine->fine_number = sprintf('FN-%s-%04d', $year, $count);
            }
        });
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by_id');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeForPeriod(Builder $query, int $year, int $month): Builder
    {
        return $query->where('deduct_year', $year)->where('deduct_month', $month);
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'applied' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border-emerald-500/30',
            'pending' => 'bg-amber-500/15 text-amber-700 dark:text-amber-400 border-amber-500/30',
            'waived'  => 'bg-slate-500/15 text-slate-700 dark:text-slate-400 border-slate-500/30',
            default   => 'bg-slate-500/15 text-slate-700 dark:text-slate-400 border-slate-500/30',
        };
    }
}
