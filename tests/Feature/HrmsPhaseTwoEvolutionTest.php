<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\EmployeeStatus;
use App\Enums\EmployeeTaskStatus;
use App\Enums\EmploymentType;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\EmployeeLifecycleLog;
use App\Models\EmployeeTask;
use App\Models\Payroll;
use App\Models\Role;
use App\Models\User;
use App\Services\HrmsService;
use Carbon\Carbon;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HrmsPhaseTwoEvolutionTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $staffUser;
    protected Department $department;
    protected Designation $designation;
    protected Employee $employee;
    protected HrmsService $hrmsService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);

        $this->hrmsService = app(HrmsService::class);

        // Admin User
        $this->adminUser = User::factory()->create([
            'name' => 'HR Director Vance',
            'email' => 'vance.director@erp.local',
            'role' => \App\Enums\Role::ADMIN,
        ]);
        $adminRole = Role::where('slug', 'admin')->first();
        if ($adminRole) {
            $this->adminUser->roles()->attach($adminRole);
        }

        // Department & Designation
        $this->department = Department::firstOrCreate(
            ['code' => 'ENG'],
            ['name' => 'Engineering', 'is_active' => true]
        );

        $this->designation = Designation::firstOrCreate(
            ['code' => 'SRE'],
            ['department_id' => $this->department->id, 'name' => 'Site Reliability Engineer', 'is_active' => true]
        );

        // Staff User & Employee
        $this->staffUser = User::factory()->create([
            'name' => 'Sarah Connor',
            'email' => 'sarah.connor@erp.local',
            'role' => \App\Enums\Role::INVENTORY_CLERK,
            'is_active' => true,
        ]);

        $workspacePerm = \App\Models\Permission::where('slug', 'hrms.workspace')->first();
        $employeeRole = Role::firstOrCreate(
            ['slug' => 'employee_staff'],
            ['name' => 'Staff Member', 'description' => 'Staff Role', 'badge_color' => 'blue']
        );
        if ($workspacePerm) {
            $employeeRole->permissions()->syncWithoutDetaching([$workspacePerm->id]);
        }
        $this->staffUser->roles()->attach($employeeRole);

        $this->employee = Employee::create([
            'user_id' => $this->staffUser->id,
            'department_id' => $this->department->id,
            'designation_id' => $this->designation->id,
            'employee_code' => 'EMP-2026-0099',
            'first_name' => 'Sarah',
            'last_name' => 'Connor',
            'email' => 'sarah.connor@erp.local',
            'phone' => '+15550001',
            'date_of_joining' => Carbon::parse('2026-01-15'),
            'status' => EmployeeStatus::ACTIVE,
            'employment_type' => EmploymentType::FULL_TIME,
            'basic_salary' => 50000.00,
            'emergency_contact' => json_encode(['name' => 'John Connor', 'phone' => '+15559999']),
        ]);
    }

    // =========================================================================
    // 1. Interactive 52-Week Heatmap & Day Inspector Tests
    // =========================================================================

    public function test_heatmap_generates_month_header_offsets_and_detailed_day_telemetry(): void
    {
        // Log attendance on a known date in 2026
        $targetDate = Carbon::parse('2026-05-15');
        Attendance::create([
            'employee_id' => $this->employee->id,
            'date' => $targetDate->toDateString(),
            'check_in' => Carbon::parse('2026-05-15 09:15:00'),
            'check_out' => Carbon::parse('2026-05-15 18:00:00'),
            'total_hours' => 8.75,
            'status' => AttendanceStatus::PRESENT,
            'ip_address' => '192.168.1.105',
            'notes' => 'Productive sprint review',
        ]);

        // Complete a task on that date
        EmployeeTask::create([
            'task_code' => 'TSK-2026-0042',
            'assigned_to_id' => $this->employee->id,
            'assigned_by_id' => $this->adminUser->id,
            'title' => 'Refactor Payment Gateway Service',
            'status' => EmployeeTaskStatus::COMPLETED,
            'completed_at' => Carbon::parse('2026-05-15 16:30:00'),
        ]);

        $heatmap = $this->hrmsService->generate52WeekHeatmap($this->employee, 2026);

        // Verify top months array structure
        $this->assertArrayHasKey('months', $heatmap);
        $this->assertNotEmpty($heatmap['months']);
        $firstMonth = $heatmap['months'][0];
        $this->assertArrayHasKey('label', $firstMonth);
        $this->assertArrayHasKey('col', $firstMonth);
        $this->assertSame('Jan', $firstMonth['label']);
        $this->assertSame(0, $firstMonth['col']);

        // Check weeks and days
        $this->assertArrayHasKey('weeks', $heatmap);
        $this->assertGreaterThanOrEqual(52, count($heatmap['weeks']));

        // Find the target day in the weeks grid
        $foundDay = null;
        foreach ($heatmap['weeks'] as $week) {
            foreach ($week as $day) {
                if ($day['date'] === '2026-05-15') {
                    $foundDay = $day;
                    break 2;
                }
            }
        }

        $this->assertNotNull($foundDay);
        $this->assertTrue($foundDay['has_data']);
        $this->assertGreaterThanOrEqual(1, $foundDay['intensity']);
        $this->assertSame('present', $foundDay['status']);
        $this->assertSame('09:15 AM', $foundDay['check_in']);
        $this->assertSame('06:00 PM', $foundDay['check_out']);
        $this->assertEquals(8.75, $foundDay['total_hours']);
        $this->assertSame('192.168.1.105', $foundDay['ip_address']);
        $this->assertSame('Productive sprint review', $foundDay['notes']);
        $this->assertSame(1, $foundDay['tasks_completed_count']);
        $this->assertCount(1, $foundDay['tasks']);
        $this->assertSame('TSK-2026-0042', $foundDay['tasks'][0]['code']);
        $this->assertSame('Refactor Payment Gateway Service', $foundDay['tasks'][0]['title']);
    }

    public function test_my_workspace_renders_heatmap_and_day_inspector_drawer(): void
    {
        $response = $this->actingAs($this->staffUser)->get(route('hrms.my-workspace'));
        $response->assertStatus(200);
        $response->assertSee('modal-day-inspector');
        $response->assertSee('inspectDay');
        $response->assertSee('Shift Telemetry', false);
    }

    // =========================================================================
    // 2. User-to-Employee Auto-Sync Engine Tests
    // =========================================================================

    public function test_sync_routine_creates_employees_for_unlinked_users(): void
    {
        // Create unlinked users with various roles
        $salesUser = User::factory()->create([
            'name' => 'Alexander Vance',
            'email' => 'alex.vance@erp.local',
            'role' => \App\Enums\Role::SALES_REP,
        ]);

        $securityUser = User::factory()->create([
            'name' => 'Marcus Holloway',
            'email' => 'marcus.guard@erp.local',
            'role' => \App\Enums\Role::SECURITY_GUARD,
        ]);

        $this->assertNull($salesUser->employee);
        $this->assertNull($securityUser->employee);

        // Run sync command via Artisan
        $this->artisan('hrms:sync-users')
            ->expectsOutputToContain('Synchronizing ERP users to Employee Directory')
            ->assertExitCode(0);

        // Reload users
        $salesUser->refresh();
        $securityUser->refresh();

        $this->assertNotNull($salesUser->employee);
        $this->assertSame('Alexander', $salesUser->employee->first_name);
        $this->assertSame('Vance', $salesUser->employee->last_name);
        $this->assertSame('SALES', $salesUser->employee->department->code);
        $this->assertStringStartsWith('EMP-2026-', $salesUser->employee->employee_code);

        $this->assertNotNull($securityUser->employee);
        $this->assertSame('Marcus', $securityUser->employee->first_name);
        $this->assertSame('LOG', $securityUser->employee->department->code);
    }

    public function test_admin_can_trigger_sync_unlinked_users_via_post_endpoint(): void
    {
        User::factory()->create([
            'name' => 'Gordon Freeman',
            'email' => 'gordon.freeman@erp.local',
            'role' => \App\Enums\Role::PRODUCTION_MANAGER,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->post(route('hrms.employees.sync-users'));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('employees', [
            'email' => 'gordon.freeman@erp.local',
            'first_name' => 'Gordon',
            'last_name' => 'Freeman',
        ]);
    }

    // =========================================================================
    // 3. Employee Lifecycle Governance (Resignation & Re-joining) Tests
    // =========================================================================

    public function test_admin_can_process_employee_resignation_with_audit_and_user_deactivation(): void
    {
        $this->assertTrue($this->staffUser->is_active);
        $this->assertSame(EmployeeStatus::ACTIVE, $this->employee->status);

        $response = $this->actingAs($this->adminUser)
            ->post(route('hrms.employees.resign', $this->employee->id), [
                'resignation_date' => '2026-10-01',
                'last_working_day' => '2026-10-31',
                'exit_reason' => 'Pursuing higher education abroad.',
                'deactivate_user' => '1',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->employee->refresh();
        $this->staffUser->refresh();

        $this->assertSame(EmployeeStatus::RESIGNED, $this->employee->status);
        $this->assertEquals('2026-10-01', $this->employee->resignation_date->toDateString());
        $this->assertEquals('2026-10-31', $this->employee->last_working_day->toDateString());
        $this->assertSame('Pursuing higher education abroad.', $this->employee->exit_reason);
        $this->assertFalse($this->staffUser->is_active);

        // Verify lifecycle log
        $log = EmployeeLifecycleLog::where('employee_id', $this->employee->id)
            ->where('event_type', 'resigned')
            ->first();
        $this->assertNotNull($log);
        $this->assertSame($this->adminUser->id, $log->action_by_user_id);
        $this->assertEquals('2026-10-31', $log->effective_date->toDateString());
    }

    public function test_admin_can_rejoin_employee_and_restore_system_account(): void
    {
        // First mark as resigned & deactivated
        $this->employee->update([
            'status' => EmployeeStatus::RESIGNED,
            'resignation_date' => '2026-06-01',
            'last_working_day' => '2026-06-30',
            'exit_reason' => 'Sabbatical',
        ]);
        $this->staffUser->update(['is_active' => false]);

        // Process re-joining with promotion/raise
        $response = $this->actingAs($this->adminUser)
            ->post(route('hrms.employees.rejoin', $this->employee->id), [
                'rejoined_at' => '2026-11-01',
                'basic_salary' => 65000.00,
                'reactivate_user' => '1',
                'notes' => 'Returned from sabbatical with advanced cloud architecture certification.',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->employee->refresh();
        $this->staffUser->refresh();

        $this->assertSame(EmployeeStatus::ACTIVE, $this->employee->status);
        $this->assertEquals('2026-11-01', $this->employee->rejoined_at->toDateString());
        $this->assertEquals(65000.00, (float) $this->employee->basic_salary);
        $this->assertTrue($this->staffUser->is_active);

        // Verify lifecycle log
        $log = EmployeeLifecycleLog::where('employee_id', $this->employee->id)
            ->where('event_type', 'rejoined')
            ->first();

        $this->assertNotNull($log);
        $this->assertEquals('2026-11-01', $log->effective_date->toDateString());
        $this->assertStringContainsString('cloud architecture', $log->reason);
        $this->assertSame(50000.0, (float) $log->meta_data['previous_salary']);
        $this->assertSame(65000.0, (float) $log->meta_data['new_salary']);
    }

    // =========================================================================
    // 4. Statutory Payroll & Payslip PDF Tests
    // =========================================================================

    public function test_monthly_payroll_calculation_computes_earnings_and_statutory_deductions(): void
    {
        $month = '2026-10';

        // Add 20 days attendance for the employee
        for ($day = 1; $day <= 20; $day++) {
            $date = sprintf('2026-10-%02d', $day);
            Attendance::create([
                'employee_id' => $this->employee->id,
                'date' => $date,
                'check_in' => Carbon::parse("{$date} 09:00:00"),
                'check_out' => Carbon::parse("{$date} 18:00:00"),
                'total_hours' => 9.00,
                'status' => AttendanceStatus::PRESENT,
            ]);
        }

        // Generate payroll
        $result = $this->hrmsService->generateMonthlyPayroll($month, $this->employee->id, $this->adminUser);
        $this->assertSame(1, $result['total_generated']);

        $payroll = Payroll::where('employee_id', $this->employee->id)->where('month', $month)->first();
        $this->assertNotNull($payroll);

        // Check basic earnings breakdown
        // Basic salary = 50,000 => Basic (50% = 25,000), HRA (20% = 10,000), Conveyance (10% = 5,000), Special (20% = 10,000)
        $this->assertEquals(50000.00, (float) $payroll->gross_earnings);
        $this->assertEquals(25000.00, (float) $payroll->basic_salary);
        $this->assertEquals(10000.00, (float) $payroll->hra);
        $this->assertEquals(5000.00, (float) $payroll->conveyance_allowance);
        $this->assertEquals(10000.00, (float) $payroll->special_allowance);

        // Check statutory deductions
        // PF = 12% of Basic (25,000) = 3,000
        $this->assertEquals(3000.00, (float) $payroll->provident_fund);
        // ESIC = Gross > 21,000 => 0
        $this->assertEquals(0.00, (float) $payroll->esic);
        // Professional Tax = Gross >= 15,000 => 200
        $this->assertEquals(200.00, (float) $payroll->professional_tax);
        // TDS = (Gross 50,000 - 41,667) * 10% = 833.30
        $this->assertGreaterThan(0, (float) $payroll->income_tax_tds);

        // Net salary should be gross - total_deductions
        $expectedNet = round($payroll->gross_earnings - $payroll->total_deductions, 2);
        $this->assertEquals($expectedNet, (float) $payroll->net_salary);

        $this->assertSame(20, $payroll->attendance_days);
        $this->assertEquals(180.00, (float) $payroll->total_hours_worked);
        $this->assertSame('draft', $payroll->status);
    }

    public function test_admin_can_generate_and_transition_payroll_status(): void
    {
        $response = $this->actingAs($this->adminUser)->post(route('hrms.payroll.generate'), [
            'month' => '2026-10',
            'employee_id' => $this->employee->id,
        ]);
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $payroll = Payroll::where('employee_id', $this->employee->id)->where('month', '2026-10')->firstOrFail();

        // Transition Draft -> Approved
        $response = $this->actingAs($this->adminUser)->patch(route('hrms.payroll.update-status', $payroll->id), [
            'status' => 'approved',
        ]);
        $response->assertRedirect();
        $this->assertSame('approved', $payroll->fresh()->status);

        // Transition Approved -> Paid
        $response = $this->actingAs($this->adminUser)->patch(route('hrms.payroll.update-status', $payroll->id), [
            'status' => 'paid',
            'payment_method' => 'bank_transfer',
            'notes' => 'Disbursed via HDFC Corporate Netbanking',
        ]);
        $response->assertRedirect();
        $freshPayroll = $payroll->fresh();
        $this->assertSame('paid', $freshPayroll->status);
        $this->assertNotNull($freshPayroll->payment_date);
    }

    public function test_admin_and_employee_can_download_a4_payslip_pdf(): void
    {
        $payroll = Payroll::create([
            'payroll_code' => 'PAY-2026-10-0001',
            'employee_id' => $this->employee->id,
            'month' => '2026-10',
            'attendance_days' => 22,
            'total_hours_worked' => 198.00,
            'basic_salary' => 25000.00,
            'hra' => 10000.00,
            'conveyance_allowance' => 5000.00,
            'special_allowance' => 10000.00,
            'gross_earnings' => 50000.00,
            'provident_fund' => 3000.00,
            'esic' => 0.00,
            'professional_tax' => 200.00,
            'income_tax_tds' => 833.00,
            'total_deductions' => 4033.00,
            'net_salary' => 45967.00,
            'status' => 'approved',
            'generated_by_id' => $this->adminUser->id,
        ]);

        // Employee herself can download her own payslip
        $empResponse = $this->actingAs($this->staffUser)->get(route('hrms.payroll.payslip', $payroll->id));
        $empResponse->assertStatus(200);
        $empResponse->assertHeader('content-type', 'application/pdf');

        // Admin can also download payslip
        $adminResponse = $this->actingAs($this->adminUser)->get(route('hrms.payroll.payslip', $payroll->id));
        $adminResponse->assertStatus(200);
        $adminResponse->assertHeader('content-type', 'application/pdf');
    }
}
