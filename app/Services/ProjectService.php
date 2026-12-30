<?php

namespace App\Services;

use App\Enums\ProjectPriority;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\ProjectExpense;
use App\Models\ProjectMilestone;
use App\Models\ProjectTask;
use App\Models\User;
use InvalidArgumentException;

class ProjectService
{
    /**
     * Create a new project record.
     *
     * @param array{
     *     project_number: string,
     *     name: string,
     *     description?: string|null,
     *     customer_id?: int|null,
     *     manager_id?: int|null,
     *     priority?: ProjectPriority|string|null,
     *     start_date?: string|null,
     *     due_date?: string|null,
     *     budget?: float|null
     * } $data
     */
    public function createProject(array $data): Project
    {
        return Project::create([
            'project_number' => $data['project_number'],
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'customer_id' => $data['customer_id'] ?? null,
            'manager_id' => $data['manager_id'] ?? null,
            'status' => ProjectStatus::PLANNING,
            'priority' => $data['priority'] ?? ProjectPriority::MEDIUM,
            'start_date' => $data['start_date'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'budget' => $data['budget'] ?? 0.0000,
        ]);
    }

    /**
     * Create a milestone for a project.
     */
    public function createMilestone(Project $project, string $title, ?string $dueDate = null, ?string $notes = null): ProjectMilestone
    {
        return ProjectMilestone::create([
            'project_id' => $project->id,
            'title' => $title,
            'due_date' => $dueDate,
            'is_reached' => false,
            'notes' => $notes,
        ]);
    }

    /**
     * Mark a milestone as reached.
     */
    public function reachMilestone(ProjectMilestone $milestone): void
    {
        $milestone->update([
            'is_reached' => true,
            'reached_at' => now(),
        ]);
    }

    /**
     * Create a task or subtask within a project.
     *
     * @param array{
     *     title: string,
     *     description?: string|null,
     *     milestone_id?: int|null,
     *     parent_id?: int|null,
     *     assigned_to?: int|null,
     *     priority?: ProjectPriority|string|null,
     *     due_date?: string|null,
     *     estimated_hours?: float|null
     * } $data
     */
    public function createTask(Project $project, array $data): ProjectTask
    {
        return ProjectTask::create([
            'project_id' => $project->id,
            'milestone_id' => $data['milestone_id'] ?? null,
            'parent_id' => $data['parent_id'] ?? null,
            'assigned_to' => $data['assigned_to'] ?? null,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'priority' => $data['priority'] ?? ProjectPriority::MEDIUM,
            'status' => TaskStatus::TODO,
            'due_date' => $data['due_date'] ?? null,
            'estimated_hours' => $data['estimated_hours'] ?? 0.00,
            'actual_hours' => 0.00,
        ]);
    }

    /**
     * Update task status and accumulate actual hours spent.
     */
    public function updateTaskProgress(ProjectTask $task, TaskStatus $status, float $actualHours = 0.0): void
    {
        $task->update([
            'status' => $status,
            'actual_hours' => round((float) $task->actual_hours + $actualHours, 2),
        ]);
    }

    /**
     * Record a direct cost or operational expense against a project.
     */
    public function recordExpense(
        Project $project,
        string $description,
        float $amount,
        string $expenseDate,
        ?User $recordedBy = null,
        ?string $notes = null
    ): ProjectExpense {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Expense amount must be greater than zero.');
        }

        return ProjectExpense::create([
            'project_id' => $project->id,
            'description' => $description,
            'amount' => $amount,
            'expense_date' => $expenseDate,
            'recorded_by' => $recordedBy?->id,
            'notes' => $notes,
        ]);
    }
}
