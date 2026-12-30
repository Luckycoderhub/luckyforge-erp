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
use Tests\TestCase;

class ProjectManagementUiTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private Partner $client;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = User::factory()->create([
            'name' => 'Project Manager Bob',
            'email' => 'pm@erp.local',
        ]);

        $this->client = Partner::create([
            'partner_number' => 'CUST-METRO',
            'name' => 'Metro Logistics Corp',
            'type' => PartnerType::CUSTOMER,
        ]);

        $this->project = app(ProjectService::class)->createProject([
            'project_number' => 'PRJ-TEST-001',
            'name' => 'Automated Packaging Station',
            'customer_id' => $this->client->id,
            'manager_id' => $this->manager->id,
            'budget' => 45000.0000,
            'priority' => ProjectPriority::HIGH,
        ]);
    }

    public function test_project_screens_render_successfully(): void
    {
        // 1. Index
        $this->get(route('projects.index'))->assertStatus(200);

        // 2. Create
        $this->get(route('projects.create'))->assertStatus(200);

        // 3. Show
        $this->get(route('projects.show', $this->project->id))->assertStatus(200);
    }

    public function test_can_create_project_via_web_form(): void
    {
        $response = $this->post(route('projects.store'), [
            'project_number' => 'PRJ-NEW-WEB',
            'name' => 'CNC Milling Station Upgrade',
            'customer_id' => $this->client->id,
            'manager_id' => $this->manager->id,
            'priority' => 'urgent',
            'budget' => 60000.0000,
            'start_date' => '2026-10-21',
            'due_date' => '2026-11-21',
        ]);

        $response->assertRedirect();
        $newProject = Project::where('project_number', 'PRJ-NEW-WEB')->firstOrFail();
        $this->assertEquals(ProjectStatus::PLANNING, $newProject->status);
        $this->assertEquals(60000.0000, (float) $newProject->budget);
    }

    public function test_project_task_milestone_and_expense_web_workflow(): void
    {
        // 1. Add Milestone
        $msResponse = $this->post(route('projects.milestones.store', $this->project->id), [
            'title' => 'Structural Frame Inspection',
            'due_date' => '2026-11-01',
        ]);
        $msResponse->assertRedirect();

        $milestone = $this->project->milestones()->firstOrFail();
        $this->assertFalse($milestone->is_reached);

        // 2. Reach Milestone
        $reachResponse = $this->post(route('projects.milestones.reach', [
            'id' => $this->project->id,
            'milestoneId' => $milestone->id,
        ]));
        $reachResponse->assertRedirect();
        $this->assertTrue($milestone->fresh()->is_reached);

        // 3. Add Task
        $taskResponse = $this->post(route('projects.tasks.store', $this->project->id), [
            'title' => 'Laser Cut Base Mounting Brackets',
            'milestone_id' => $milestone->id,
            'priority' => 'high',
            'estimated_hours' => 15.00,
        ]);
        $taskResponse->assertRedirect();

        $task = $this->project->tasks()->firstOrFail();
        $this->assertEquals(TaskStatus::TODO, $task->status);

        // 4. Update Task Status & Log Hours
        $statusResponse = $this->post(route('projects.tasks.status', [
            'id' => $this->project->id,
            'taskId' => $task->id,
        ]), [
            'status' => 'done',
            'logged_hours' => 12.50,
        ]);
        $statusResponse->assertRedirect();

        $this->assertEquals(TaskStatus::DONE, $task->fresh()->status);
        $this->assertEquals(12.50, (float) $task->fresh()->actual_hours);
        $this->assertEquals(100.0, $this->project->fresh()->progress_percentage);

        // 5. Record Direct Expense
        $expenseResponse = $this->post(route('projects.expenses.store', $this->project->id), [
            'description' => 'Laser Gas and Nozzle Consumables',
            'amount' => 1250.7500,
            'expense_date' => '2026-10-21',
        ]);
        $expenseResponse->assertRedirect();

        $this->assertEquals(1250.7500, (float) $this->project->fresh()->total_cost);
        $this->assertEquals(43749.2500, (float) $this->project->fresh()->budget_variance);
    }
}
