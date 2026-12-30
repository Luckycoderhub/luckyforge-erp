<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsGrievance extends Model
{
    use HasFactory;

    protected $table = 'hrms_grievances';

    protected $fillable = [
        'ticket_number',
        'employee_id',
        'subject',
        'category',
        'details',
        'is_confidential',
        'priority',
        'status',
        'assigned_hr_id',
        'resolution_notes',
        'resolved_at',
    ];

    protected $casts = [
        'is_confidential' => 'boolean',
        'resolved_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function ($grievance) {
            if (empty($grievance->ticket_number)) {
                $year = date('Y');
                $count = static::whereYear('created_at', $year)->count() + 1;
                $grievance->ticket_number = sprintf('GRV-%s-%04d', $year, $count);
            }
        });
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function assignedHr(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_hr_id');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', ['open', 'in_review']);
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'resolved'  => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border-emerald-500/30',
            'in_review' => 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-400 border-indigo-500/30',
            'open'      => 'bg-amber-500/15 text-amber-700 dark:text-amber-400 border-amber-500/30',
            'closed'    => 'bg-slate-500/15 text-slate-700 dark:text-slate-400 border-slate-500/30',
            default     => 'bg-slate-500/15 text-slate-700 dark:text-slate-400 border-slate-500/30',
        };
    }

    public function priorityBadgeClass(): string
    {
        return match ($this->priority) {
            'urgent' => 'bg-rose-500/15 text-rose-700 dark:text-rose-400 border-rose-500/30 font-bold',
            default  => 'bg-slate-500/15 text-slate-700 dark:text-slate-400 border-slate-500/30',
        };
    }
}
