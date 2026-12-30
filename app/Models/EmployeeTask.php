<?php

namespace App\Models;

use App\Enums\EmployeeTaskPriority;
use App\Enums\EmployeeTaskStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeTask extends Model
{
    use HasFactory;

    protected $fillable = [
        'task_code',
        'title',
        'description',
        'assigned_to_id',
        'assigned_by_id',
        'priority',
        'status',
        'due_date',
        'completed_at',
        'estimated_hours',
        'actual_hours',
    ];

    protected function casts(): array
    {
        return [
            'priority' => EmployeeTaskPriority::class,
            'status' => EmployeeTaskStatus::class,
            'due_date' => 'date',
            'completed_at' => 'datetime',
            'estimated_hours' => 'decimal:2',
            'actual_hours' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (EmployeeTask $task) {
            if (empty($task->task_code)) {
                $task->task_code = self::generateTaskCode();
            }
        });
    }

    public static function generateTaskCode(): string
    {
        $year = date('Y');
        $prefix = "TSK-{$year}-";
        $latest = self::where('task_code', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->value('task_code');

        if ($latest && preg_match('/(\d+)$/', $latest, $matches)) {
            $seq = str_pad((int) $matches[1] + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $seq = '0001';
        }

        return $prefix . $seq;
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'assigned_to_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by_id');
    }

    public function isOverdue(): bool
    {
        return $this->due_date && $this->due_date->isPast() && $this->status !== EmployeeTaskStatus::COMPLETED;
    }

    public function scopeTodo(Builder $query): Builder
    {
        return $query->where('status', EmployeeTaskStatus::TODO->value);
    }

    public function scopeInProgress(Builder $query): Builder
    {
        return $query->where('status', EmployeeTaskStatus::IN_PROGRESS->value);
    }

    public function scopeReview(Builder $query): Builder
    {
        return $query->where('status', EmployeeTaskStatus::REVIEW->value);
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', EmployeeTaskStatus::COMPLETED->value);
    }
}
