<?php

namespace Tests\Feature;

use App\Enums\PartnerType;
use App\Enums\ProjectPriority;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\Partner;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ProjectManagementTest extends TestCase
{
    use RefreshDatabase;

    private ProjectService $projectService;

    private User $manager;

    private User $developer;

    private Partner $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->projectService = app(ProjectService::class);

        $this->manager = User::factory()->create([
            'name' => 'Project Manager Bob',
            'email' => 'pm@erp.local',
        ]);

        $this->developer = User::factory()->create([
            'name' => 'Developer Alice',
            'email' => 'alice@erp.local',
        ]);

        $this->client = Partner::create([
            'partner_number' => 'CUST-METRO',
            'name' => 'Metro Logistics Corp',
            'type' => PartnerType::CUSTOMER,
        ]);
    }

    public function test_can_create_project_with_team_milestones_and_tasks(): void
    {
        // 1. Create Project
        $project = $this->projectService->createProject([
            'project_number' => 'PRJ-2026-001',
            'name' => 'Warehouse Automation Enclosures',
            'customer_id' => $this->client->id,
            'manager_id' => $this->manager->id,
            'budget' => 50000.0000,
            'priority' => ProjectPriority::HIGH,
        ]);

        $this->assertEquals(ProjectStatus::PLANNING, $project->status);
        $this->assertEquals(50000.0000, (float) $project->budget);

        // Assign team member
        $project->members()->attach($this->developer->id, ['role' => 'Lead Engineer']);
        $this->assertCount(1, $project->members);

        // 2. Create Milestones
        $milestone = $this->projectService->createMilestone(
            $project,
            'Phase 1: Metal Structural Assembly',
            '2026-11-15'
        );

        $this->assertFalse($milestone->is_reached);

        // 3. Create Tasks and Subtasks
        $parentTask = $this->projectService->createTask($project, [
            'title' => 'Fabricate Industrial Cabinet Frames',
            'milestone_id' => $milestone->id,
            'assigned_to' => $this->developer->id,
            'estimated_hours' => 40.00,
        ]);

        $subTask = $this->projectService->createTask($project, [
            'title' => 'CNC Fiber Laser Cutting of 2mm Plates',
            'parent_id' => $parentTask->id,
            'milestone_id' => $milestone->id,
            'assigned_to' => $this->developer->id,
            'estimated_hours' => 12.00,
        ]);

        $this->assertEquals($parentTask->id, $subTask->parent_id);
        $this->assertCount(1, $parentTask->subtasks);

        // 4. Test Dynamic Progress Calculation
        // Currently 2 tasks, 0 completed = 0%
        $this->assertEquals(0.0, $project->progress_percentage);

        // Complete the subtask (1 out of 2 completed = 50%)
        $this->projectService->updateTaskProgress($subTask, TaskStatus::DONE, 10.50);
        $this->assertEquals(50.0, $project->fresh()->progress_percentage);
        $this->assertEquals(10.50, (float) $subTask->fresh()->actual_hours);

        // Complete the parent task (2 out of 2 completed = 100%)
        $this->projectService->updateTaskProgress($parentTask, TaskStatus::DONE, 35.00);
        $this->assertEquals(100.0, $project->fresh()->progress_percentage);

        // Reach Milestone
        $this->projectService->reachMilestone($milestone);
        $this->assertTrue($milestone->fresh()->is_reached);
        $this->assertNotNull($milestone->fresh()->reached_at);
    }

    public function test_project_cost_tracking_and_budget_variance(): void
    {
        $project = $this->projectService->createProject([
            'project_number' => 'PRJ-2026-002',
            'name' => 'Custom Cabinet Engineering Run',
            'budget' => 15000.0000,
        ]);

        // 1. Record direct expenses
        $this->projectService->recordExpense(
            $project,
            'Tooling and Laser Cutting Nozzles',
            3200.0000,
            '2026-10-21',
            $this->manager
        );

        $this->projectService->recordExpense(
            $project,
            'Third-Party Enclosure Powder Coat Testing',
            1800.5000,
            '2026-10-22',
            $this->manager
        );

        $refreshed = $project->fresh();

        // Total cost = 3200 + 1800.50 = 5000.50
        $this->assertEquals(5000.5000, $refreshed->total_cost);

        // Budget variance = 15000 - 5000.50 = 9999.50
        $this->assertEquals(9999.5000, $refreshed->budget_variance);
    }

    public function test_rejects_negative_expense_amount(): void
    {
        $project = $this->projectService->createProject([
            'project_number' => 'PRJ-NEGATIVE',
            'name' => 'Validation Run',
            'budget' => 1000.0000,
        ]);

        $this->expectException(InvalidArgumentException::class);

        $this->projectService->recordExpense(
            $project,
            'Invalid negative refund',
            -500.0000,
            '2026-10-21'
        );
    }
}
