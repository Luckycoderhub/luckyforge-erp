<?php

namespace App\Models;

use App\Enums\ProjectPriority;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\HasAuditTrail;

class Project extends Model
{
    use HasAuditTrail;
    protected $fillable = [
        'project_number',
        'name',
        'description',
        'customer_id',
        'manager_id',
        'status',
        'priority',
        'start_date',
        'due_date',
        'budget',
    ];

    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'priority' => ProjectPriority::class,
            'start_date' => 'date',
            'due_date' => 'date',
            'budget' => 'decimal:4',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'customer_id');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(ProjectMilestone::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ProjectTask::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(ProjectExpense::class);
    }

    /**
     * Compute progress percentage from actual database task states.
     */
    public function getProgressPercentageAttribute(): float
    {
        $actionableTasks = $this->tasks()->where('status', '!=', TaskStatus::CANCELLED->value)->get();
        $total = $actionableTasks->count();

        if ($total === 0) {
            return 0.0;
        }

        $done = $actionableTasks->where('status', TaskStatus::DONE)->count();

        return round(($done / $total) * 100, 2);
    }

    /**
     * Compute total actual costs accumulated from expenses.
     */
    public function getTotalCostAttribute(): float
    {
        return round((float) $this->expenses()->sum('amount'), 4);
    }

    /**
     * Compute budget variance (Remaining budget).
     */
    public function getBudgetVarianceAttribute(): float
    {
        return round((float) $this->budget - $this->total_cost, 4);
    }
}
