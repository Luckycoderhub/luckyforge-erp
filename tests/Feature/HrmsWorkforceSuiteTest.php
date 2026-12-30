<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\EmployeeStatus;
use App\Enums\EmployeeTaskPriority;
use App\Enums\EmployeeTaskStatus;
use App\Enums\EmploymentType;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\EmployeeTask;
use App\Models\Role;
use App\Models\User;
use App\Services\HrmsService;
use Carbon\Carbon;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HrmsWorkforceSuiteTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $staffUser;
    protected User $unauthorizedUser;
    protected Department $department;
    protected Designation $designation;
    protected Employee $employee;
    protected HrmsService $hrmsService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);

        $this->hrmsService = app(HrmsService::class);

        // Admin User with full access
        $this->adminUser = User::factory()->create([
            'name' => 'HR Director',
            'email' => 'hr.director@erp.local',
            'role' => \App\Enums\Role::ADMIN,
        ]);
        $adminRole = Role::where('slug', 'admin')->first();
        if ($adminRole) {
            $this->adminUser->roles()->attach($adminRole);
        }

        // Regular Staff User
        $this->staffUser = User::factory()->create([
            'name' => 'Alice Engineer',
            'email' => 'alice.eng@erp.local',
            'role' => \App\Enums\Role::INVENTORY_CLERK,
        ]);

        $employeeRole = Role::firstOrCreate(
            ['slug' => 'employee_staff'],
            ['name' => 'Staff Member', 'description' => 'General Employee Role', 'badge_color' => 'blue']
        );
        $workspacePerm = \App\Models\Permission::where('slug', 'hrms.workspace')->first();
        if ($workspacePerm) {
            $employeeRole->permissions()->syncWithoutDetaching([$workspacePerm->id]);
        }
        $this->staffUser->roles()->attach($employeeRole);

        // Unauthorized User (e.g. security guard with no HRMS permissions)
        $this->unauthorizedUser = User::factory()->create([
            'name' => 'Bob Guard',
            'email' => 'bob.guard@erp.local',
            'role' => \App\Enums\Role::SECURITY_GUARD,
        ]);
        $guardRole = Role::where('slug', 'security_guard')->first();
        if ($guardRole) {
            $this->unauthorizedUser->roles()->attach($guardRole);
        }

        // Create Department and Designation
        $this->department = Department::create([
            'name' => 'Engineering & R&D',
            'code' => 'ENG',
            'description' => 'Core software engineering',
            'manager_user_id' => $this->adminUser->id,
            'is_active' => true,
        ]);

        $this->designation = Designation::create([
            'department_id' => $this->department->id,
            'name' => 'Senior Systems Engineer',
            'code' => 'SR-ENG',
            'description' => 'Architect and systems engineer',
            'is_active' => true,
        ]);

        // Create Employee dual-bound to staffUser
        $this->employee = Employee::create([
            'user_id' => $this->staffUser->id,
            'first_name' => 'Alice',
            'last_name' => 'Engineer',
            'email' => $this->staffUser->email,
            'department_id' => $this->department->id,
            'designation_id' => $this->designation->id,
            'date_of_joining' => '2026-01-01',
            'employment_type' => EmploymentType::FULL_TIME,
            'status' => EmployeeStatus::ACTIVE,
        ]);
    }

    /**
     * Test 1: Department & Designation Structure and validation constraints.
     */
    public function test_department_and_designation_lifecycle_and_constraints(): void
    {
        $this->actingAs($this->adminUser);

        // Create new department via HTTP
        $deptResponse = $this->post(route('hrms.departments.store'), [
            'name' => 'Finance & Treasury',
            'code' => 'FIN',
            'description' => 'Corporate accounts',
            'is_active' => '1',
        ]);
        $deptResponse->assertRedirect();
        $this->assertDatabaseHas('departments', ['code' => 'FIN', 'name' => 'Finance & Treasury']);

        $finDept = Department::where('code', 'FIN')->first();

        // Create designation under Finance
        $desigResponse = $this->post(route('hrms.designations.store'), [
            'department_id' => $finDept->id,
            'name' => 'Treasury Analyst',
            'code' => 'TR-ANL',
            'is_active' => '1',
        ]);
        $desigResponse->assertRedirect();
        $this->assertDatabaseHas('designations', ['code' => 'TR-ANL', 'department_id' => $finDept->id]);

        // Attempt deleting department with assigned employee should be blocked
        $deleteBlocked = $this->delete(route('hrms.departments.destroy', $this->department->id));
        $deleteBlocked->assertRedirect();
        $this->assertDatabaseHas('departments', ['id' => $this->department->id]);

        // Deleting empty department should succeed
        $deleteFin = $this->delete(route('hrms.departments.destroy', $finDept->id));
        $deleteFin->assertRedirect();
        $this->assertDatabaseMissing('departments', ['id' => $finDept->id]);
    }

    /**
     * Test 2: Employee Core Models, auto-code generation, and dual-binding with User.
     */
    public function test_employee_dual_binding_and_auto_code_generation(): void
    {
        // Assert auto employee_code format EMP-YYYY-XXXX
        $this->assertMatchesRegularExpression('/^EMP-\d{4}-\d{4}$/', $this->employee->employee_code);

        // Assert dual-binding
        $this->assertEquals($this->employee->id, $this->staffUser->fresh()->employee->id);
        $this->assertEquals($this->staffUser->id, $this->employee->fresh()->user->id);
        $this->assertEquals('Alice Engineer', $this->employee->full_name);

        // Test ensureEmployeeForUser for a user without an employee record
        $newUser = User::factory()->create([
            'name' => 'David Specialist',
            'email' => 'david.spec@erp.local',
        ]);

        $ensuredEmployee = $this->hrmsService->ensureEmployeeForUser($newUser);
        $this->assertNotNull($ensuredEmployee);
        $this->assertEquals($newUser->id, $ensuredEmployee->user_id);
        $this->assertEquals('David', $ensuredEmployee->first_name);
        $this->assertEquals('Specialist', $ensuredEmployee->last_name);
        $this->assertEquals($newUser->email, $ensuredEmployee->email);
        $this->assertMatchesRegularExpression('/^EMP-\d{4}-\d{4}$/', $ensuredEmployee->employee_code);
    }

    /**
     * Test 3: Live Check-In, Check-Out, and Active Stopwatch Duration Calculation.
     */
    public function test_live_attendance_punch_clock_and_stopwatch_lifecycle(): void
    {
        $this->actingAs($this->staffUser);

        // Freeze time to 09:00 AM (on-time arrival)
        Carbon::setTestNow(Carbon::parse('2026-10-26 09:00:00'));

        // 1. Clock in via JSON endpoint
        $checkInResponse = $this->postJson(route('hrms.attendance.check-in'), [
            'notes' => 'Morning shift start from workstation',
        ]);

        $checkInResponse->assertOk()
            ->assertJson([
                'success' => true,
                'status' => 'present',
            ]);

        $this->assertTrue($this->employee->fresh()->is_checked_in);
        $this->assertEquals(AttendanceStatus::PRESENT, $this->employee->fresh()->today_attendance->status);

        // 2. Advance time by 3 hours and 30 minutes
        Carbon::setTestNow(Carbon::parse('2026-10-26 12:30:00'));

        // Poll status endpoint
        $statusResponse = $this->getJson(route('hrms.attendance.status'));
        $statusResponse->assertOk()
            ->assertJson([
                'is_checked_in' => true,
                'active_seconds' => 12600, // 3.5 hours * 3600
                'status' => 'present',
            ]);

        // 3. Prevent duplicate check-in
        $duplicateCheckIn = $this->postJson(route('hrms.attendance.check-in'));
        $duplicateCheckIn->assertStatus(422);

        // 4. Advance time to 17:30 (8.5 total hours) and clock out
        Carbon::setTestNow(Carbon::parse('2026-10-26 17:30:00'));

        $checkOutResponse = $this->postJson(route('hrms.attendance.check-out'), [
            'notes' => 'Finished daily sprint deliverables',
        ]);

        $checkOutResponse->assertOk()
            ->assertJson([
                'success' => true,
                'total_hours' => 8.5,
            ]);

        $this->assertFalse($this->employee->fresh()->is_checked_in);
        $this->assertEquals(8.5, (float) $this->employee->fresh()->today_attendance->total_hours);

        Carbon::setTestNow(); // Reset time freeze
    }

    /**
     * Test 4: Late Arrival detection when clocking in after 09:30 AM.
     */
    public function test_late_arrival_status_triggered_after_cut_off(): void
    {
        $this->actingAs($this->staffUser);

        // Set time to 10:15 AM
        Carbon::setTestNow(Carbon::parse('2026-10-27 10:15:00'));

        $response = $this->postJson(route('hrms.attendance.check-in'));
        $response->assertOk()
            ->assertJson([
                'success' => true,
                'status' => 'late',
            ]);

        $attendance = Attendance::where('employee_id', $this->employee->id)
            ->whereDate('date', '2026-10-27')
            ->first();

        $this->assertEquals(AttendanceStatus::LATE, $attendance->status);

        Carbon::setTestNow();
    }

    /**
     * Test 5: Manual Attendance adjustment by HR Supervisor.
     */
    public function test_manual_attendance_adjustment_by_authorized_user(): void
    {
        $this->actingAs($this->adminUser);

        $response = $this->post(route('hrms.attendance.manual'), [
            'employee_id' => $this->employee->id,
            'date' => '2026-10-25',
            'check_in' => '09:00',
            'check_out' => '17:00',
            'total_hours' => 8.0,
            'status' => 'present',
            'notes' => 'Approved manual punch override',
        ]);

        $response->assertRedirect();
        $saved = Attendance::where('employee_id', $this->employee->id)->whereDate('date', '2026-10-25')->first();
        $this->assertNotNull($saved);
        $this->assertEquals(AttendanceStatus::PRESENT, $saved->status);
        $this->assertEquals(8.0, (float) $saved->total_hours);
    }

    /**
     * Test 6: Employee Task Delegation, auto task_code, and Kanban status transitions.
     */
    public function test_task_delegation_board_and_kanban_state_transitions(): void
    {
        $this->actingAs($this->adminUser);

        // 1. Delegate task
        $createResponse = $this->post(route('hrms.tasks.store'), [
            'title' => 'Optimize ERP Database Indices',
            'description' => 'Add composite indexes for attendance queries',
            'assigned_to_id' => $this->employee->id,
            'priority' => 'urgent',
            'status' => 'todo',
            'estimated_hours' => 4.5,
            'due_date' => now()->addDays(2)->toDateString(),
        ]);

        $createResponse->assertRedirect();

        $task = EmployeeTask::where('assigned_to_id', $this->employee->id)->latest()->first();
        $this->assertNotNull($task);
        $this->assertMatchesRegularExpression('/^TSK-\d{4}-\d{4}$/', $task->task_code);
        $this->assertEquals(EmployeeTaskPriority::URGENT, $task->priority);
        $this->assertEquals(EmployeeTaskStatus::TODO, $task->status);
        $this->assertEquals($this->adminUser->id, $task->assigned_by_id);

        // 2. Assignee updates status to in_progress
        $this->actingAs($this->staffUser);
        $updateProg = $this->patchJson(route('hrms.tasks.update-status', $task->id), [
            'status' => 'in_progress',
            'actual_hours' => 1.5,
        ]);
        $updateProg->assertOk()->assertJson(['success' => true, 'status' => 'in_progress']);
        $this->assertEquals(EmployeeTaskStatus::IN_PROGRESS, $task->fresh()->status);
        $this->assertEquals(1.5, (float) $task->fresh()->actual_hours);

        // 3. Move to completed sets completed_at
        $updateDone = $this->patchJson(route('hrms.tasks.update-status', $task->id), [
            'status' => 'completed',
            'actual_hours' => 4.0,
        ]);
        $updateDone->assertOk()->assertJson(['success' => true, 'status' => 'completed']);
        $this->assertEquals(EmployeeTaskStatus::COMPLETED, $task->fresh()->status);
        $this->assertNotNull($task->fresh()->completed_at);
        $this->assertEquals(4.0, (float) $task->fresh()->actual_hours);
    }

    /**
     * Test 7: 52-Week GitHub-style Heatmap generation engine.
     */
    public function test_github_style_52_week_heatmap_engine(): void
    {
        // Seed attendance and completed task for the employee
        Attendance::create([
            'employee_id' => $this->employee->id,
            'date' => now()->toDateString(),
            'check_in' => now()->subHours(8),
            'check_out' => now(),
            'total_hours' => 8.0,
            'status' => AttendanceStatus::PRESENT,
        ]);

        EmployeeTask::create([
            'task_code' => 'TSK-2026-9999',
            'title' => 'Heatmap Test Task',
            'assigned_to_id' => $this->employee->id,
            'assigned_by_id' => $this->adminUser->id,
            'priority' => EmployeeTaskPriority::HIGH,
            'status' => EmployeeTaskStatus::COMPLETED,
            'completed_at' => now(),
            'estimated_hours' => 2.0,
            'actual_hours' => 2.0,
        ]);

        $heatmap = $this->hrmsService->generate52WeekHeatmap($this->employee);

        $this->assertIsArray($heatmap);
        $this->assertArrayHasKey('weeks', $heatmap);
        $this->assertArrayHasKey('stats', $heatmap);

        // Must generate 52 or 53 rolling calendar weeks covering the full annual grid
        $this->assertGreaterThanOrEqual(52, count($heatmap['weeks']));
        $this->assertLessThanOrEqual(53, count($heatmap['weeks']));

        // Each week must contain 7 days (Monday through Sunday)
        foreach ($heatmap['weeks'] as $week) {
            $this->assertCount(7, $week);
        }

        // Stats must reflect the activity
        $this->assertGreaterThanOrEqual(8.0, $heatmap['stats']['total_logged_hours']);
        $this->assertGreaterThanOrEqual(1, $heatmap['stats']['tasks_done']);
        $this->assertGreaterThanOrEqual(1, $heatmap['stats']['days_active']);
    }

    /**
     * Test 8: Employee Self-Service "My Workspace" Cockpit access.
     */
    public function test_my_workspace_cockpit_view(): void
    {
        $this->actingAs($this->staffUser);

        $response = $this->get(route('hrms.my-workspace'));
        $response->assertOk();
        $response->assertViewIs('hrms.workspace.index');
        $response->assertViewHas(['employee', 'todayAttendance', 'isCheckedIn', 'activeShiftSeconds', 'heatmapData', 'myTasks']);
        $response->assertSee('My Workspace');
        $response->assertSee('Alice Engineer');
        $response->assertSee('Heatmap');
    }

    /**
     * Test 9: HR Command Center Dashboard access and authorization.
     */
    public function test_hr_command_center_executive_dashboard(): void
    {
        $this->actingAs($this->adminUser);

        $response = $this->get(route('hrms.dashboard'));
        $response->assertOk();
        $response->assertViewIs('hrms.dashboard');
        $response->assertViewHas(['metrics', 'date']);
        $response->assertSee('Enterprise HR Command Center');
        $response->assertSee('Total Headcount');
    }

    /**
     * Test 10: RBAC authorization gating on HRMS routes.
     */
    public function test_rbac_authorization_gating_on_hrms_features(): void
    {
        // Unauthorized user without hrms.view or admin role cannot access HR Command Center
        $this->actingAs($this->unauthorizedUser);

        $response = $this->get(route('hrms.dashboard'));
        $response->assertForbidden();

        // Unauthorized user cannot access Employee Directory management
        $dirResponse = $this->get(route('hrms.employees.index'));
        $dirResponse->assertForbidden();

        // Unauthorized user cannot create employees
        $createResponse = $this->get(route('hrms.employees.create'));
        $createResponse->assertForbidden();

        // Unauthorized user cannot access Department management
        $deptResponse = $this->get(route('hrms.departments.index'));
        $deptResponse->assertForbidden();
    }

    /**
     * Test 11: Employee 360-degree profile view renders complete history.
     */
    public function test_employee_360_profile_view(): void
    {
        $this->actingAs($this->adminUser);

        $response = $this->get(route('hrms.employees.show', $this->employee->id));
        $response->assertOk();
        $response->assertViewIs('hrms.employees.show');
        $response->assertViewHas(['employee', 'heatmapData', 'tasks', 'recentAttendances']);
        $response->assertSee($this->employee->full_name);
        $response->assertSee($this->employee->employee_code);
    }
}
