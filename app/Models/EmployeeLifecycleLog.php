<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeLifecycleLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'action_by_user_id',
        'event_type',
        'effective_date',
        'reason',
        'meta_data',
    ];

    protected function casts(): array
    {
        return [
            'effective_date' => 'date',
            'meta_data' => 'array',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function actionBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'action_by_user_id');
    }

    public function eventBadgeClass(): string
    {
        return match ($this->event_type) {
            'resigned' => 'bg-amber-500/15 text-amber-700 dark:text-amber-400 border border-amber-500/30',
            'terminated' => 'bg-rose-500/15 text-rose-700 dark:text-rose-400 border border-rose-500/30',
            'rejoined' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border border-emerald-500/30',
            'promoted' => 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-400 border border-indigo-500/30',
            default => 'bg-slate-500/15 text-slate-700 dark:text-slate-400 border border-slate-500/30',
        };
    }

    public function eventLabel(): string
    {
        return match ($this->event_type) {
            'resigned' => 'Resignation Processed',
            'terminated' => 'Exit Clearance / Termination',
            'rejoined' => 'Re-joined & Access Restored',
            'promoted' => 'Designation Promotion',
            default => ucfirst(str_replace('_', ' ', $this->event_type)),
        };
    }
}
