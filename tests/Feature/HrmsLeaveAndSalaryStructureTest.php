<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\EmployeeStatus;
use App\Enums\EmploymentType;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\LeaveAllocation;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Role;
use App\Models\SalaryStructure;
use App\Models\User;
use App\Services\HrmsService;
use Carbon\Carbon;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HrmsLeaveAndSalaryStructureTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $managerUser;
    protected User $staffUser;
    protected Department $department;
    protected Designation $designation;
    protected Employee $managerEmployee;
    protected Employee $staffEmployee;
    protected HrmsService $hrmsService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);

        $this->hrmsService = app(HrmsService::class);

        // Admin User
        $this->adminUser = User::factory()->create([
            'name' => 'HR Director',
            'email' => 'hr.director@erp.local',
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
            ['code' => 'ENG-LEAD'],
            ['name' => 'Engineering Lead', 'department_id' => $this->department->id, 'is_active' => true]
        );

        // Manager User & Employee
        $this->managerUser = User::factory()->create([
            'name' => 'Engineering Supervisor',
            'email' => 'supervisor@erp.local',
            'role' => \App\Enums\Role::SALES_MANAGER,
        ]);
        $mgrRole = Role::where('slug', 'sales_manager')->first();
        if ($mgrRole) {
            $this->managerUser->roles()->attach($mgrRole);
        }

        $this->managerEmployee = Employee::create([
            'employee_code' => 'EMP-MGR-001',
            'first_name' => 'Marcus',
            'last_name' => 'Aurelius',
            'email' => 'supervisor@erp.local',
            'department_id' => $this->department->id,
            'designation_id' => $this->designation->id,
            'user_id' => $this->managerUser->id,
            'date_of_joining' => Carbon::now()->subYears(3),
            'status' => EmployeeStatus::ACTIVE,
            'employment_type' => EmploymentType::FULL_TIME,
            'basic_salary' => 95000.00,
        ]);

        // Staff User & Employee
        $this->staffUser = User::factory()->create([
            'name' => 'Alex Developer',
            'email' => 'alex.dev@erp.local',
            'role' => \App\Enums\Role::INVENTORY_CLERK,
            'is_active' => true,
        ]);
        $staffRole = Role::where('slug', 'inventory_clerk')->first();
        if ($staffRole) {
            $this->staffUser->roles()->attach($staffRole);
        }

        $this->staffEmployee = Employee::create([
            'employee_code' => 'EMP-DEV-002',
            'first_name' => 'Alex',
            'last_name' => 'Developer',
            'email' => 'alex.dev@erp.local',
            'department_id' => $this->department->id,
            'designation_id' => $this->designation->id,
            'reporting_manager_id' => $this->managerEmployee->id,
            'user_id' => $this->staffUser->id,
            'date_of_joining' => Carbon::now()->subMonths(8),
            'status' => EmployeeStatus::ACTIVE,
            'employment_type' => EmploymentType::FULL_TIME,
            'basic_salary' => 50000.00,
        ]);
    }

    /**
     * Test 1: Default leave policies are seeded/initialized properly.
     */
    public function test_default_leave_types_are_initialized_with_policies(): void
    {
        LeaveType::ensureDefaultTypesExist();

        $this->assertDatabaseHas('leave_types', ['code' => 'PL', 'is_paid' => true]);
        $this->assertDatabaseHas('leave_types', ['code' => 'CL', 'is_paid' => true]);
        $this->assertDatabaseHas('leave_types', ['code' => 'SL', 'is_paid' => true]);
        $this->assertDatabaseHas('leave_types', ['code' => 'LWP', 'is_paid' => false]);
    }

    /**
     * Test 2: Employee annual leave allocations are generated on-demand.
     */
    public function test_employee_ensure_leave_allocations_creates_annual_quotas(): void
    {
        LeaveType::ensureDefaultTypesExist();

        $year = (int) date('Y');
        $this->staffEmployee->ensureLeaveAllocations($year);

        $allocations = LeaveAllocation::where('employee_id', $this->staffEmployee->id)
            ->where('year', $year)
            ->get();

        $this->assertGreaterThanOrEqual(4, $allocations->count());

        $plAlloc = $allocations->firstWhere('leaveType.code', 'PL');
        $this->assertNotNull($plAlloc);
        $this->assertEquals(12.0, (float) $plAlloc->allocated_days);
        $this->assertEquals(0.0, (float) $plAlloc->used_days);
        $this->assertEquals(12.0, (float) $plAlloc->remaining_days);
    }

    /**
     * Test 3: Employee submits a valid leave request.
     */
    public function test_employee_can_apply_for_leave_within_quota(): void
    {
        LeaveType::ensureDefaultTypesExist();
        $this->staffEmployee->ensureLeaveAllocations((int) date('Y'));

        $plType = LeaveType::where('code', 'PL')->first();

        $response = $this->actingAs($this->staffUser)->post(route('hrms.leaves.apply'), [
            'leave_type_id' => $plType->id,
            'start_date' => Carbon::now()->addDays(5)->toDateString(),
            'end_date' => Carbon::now()->addDays(7)->toDateString(), // 3 days
            'reason' => 'Annual family vacation leave',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('leave_requests', [
            'employee_id' => $this->staffEmployee->id,
            'leave_type_id' => $plType->id,
            'total_days' => 3.0,
            'status' => 'pending',
            'reason' => 'Annual family vacation leave',
        ]);
    }

    /**
     * Test 4: Leave request validation rejects invalid dates and quota exceedance.
     */
    public function test_leave_application_validates_dates_and_quota(): void
    {
        LeaveType::ensureDefaultTypesExist();
        $this->staffEmployee->ensureLeaveAllocations((int) date('Y'));

        $clType = LeaveType::where('code', 'CL')->first(); // Quota: 8 days

        // End date before start date
        $invalidDates = $this->actingAs($this->staffUser)->post(route('hrms.leaves.apply'), [
            'leave_type_id' => $clType->id,
            'start_date' => Carbon::now()->addDays(10)->toDateString(),
            'end_date' => Carbon::now()->addDays(5)->toDateString(),
            'reason' => 'Bad dates',
        ]);
        $invalidDates->assertSessionHasErrors('end_date');

        // Requesting 15 days when only 8 days allocated
        $exceedQuota = $this->actingAs($this->staffUser)->post(route('hrms.leaves.apply'), [
            'leave_type_id' => $clType->id,
            'start_date' => Carbon::now()->addDays(1)->toDateString(),
            'end_date' => Carbon::now()->addDays(15)->toDateString(), // 15 days
            'reason' => 'Exceeding quota',
        ]);
        $exceedQuota->assertSessionHasErrors('total_days');
    }

    /**
     * Test 5: Manager approves leave request, which deducts allocation balance.
     */
    public function test_manager_can_approve_leave_request_and_balance_is_deducted(): void
    {
        LeaveType::ensureDefaultTypesExist();
        $year = Carbon::now()->addDays(2)->year;
        $this->staffEmployee->ensureLeaveAllocations($year);

        $plType = LeaveType::where('code', 'PL')->first();

        $leaveRequest = LeaveRequest::create([
            'employee_id' => $this->staffEmployee->id,
            'leave_type_id' => $plType->id,
            'start_date' => Carbon::now()->addDays(2)->toDateString(),
            'end_date' => Carbon::now()->addDays(4)->toDateString(), // 3 days
            'total_days' => 3.0,
            'reason' => 'Personal off',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->adminUser)->post(route('hrms.leaves.approve', $leaveRequest->id), [
            'manager_notes' => 'Approved, have a good break!',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $leaveRequest->refresh();
        $this->assertEquals('approved', $leaveRequest->status);
        $this->assertEquals($this->adminUser->id, $leaveRequest->action_by_user_id);
        $this->assertNotNull($leaveRequest->action_at);
        $this->assertEquals('Approved, have a good break!', $leaveRequest->manager_notes);

        // Verify balance deduction
        $alloc = LeaveAllocation::where('employee_id', $this->staffEmployee->id)
            ->where('leave_type_id', $plType->id)
            ->where('year', $year)
            ->first();

        $this->assertEquals(3.0, (float) $alloc->used_days);
        $this->assertEquals(9.0, (float) $alloc->remaining_days);
    }

    /**
     * Test 6: Manager rejects leave request with audit feedback.
     */
    public function test_manager_can_reject_leave_request_with_notes(): void
    {
        LeaveType::ensureDefaultTypesExist();
        $year = (int) date('Y');
        $this->staffEmployee->ensureLeaveAllocations($year);

        $slType = LeaveType::where('code', 'SL')->first();

        $leaveRequest = LeaveRequest::create([
            'employee_id' => $this->staffEmployee->id,
            'leave_type_id' => $slType->id,
            'start_date' => Carbon::now()->addDays(1)->toDateString(),
            'end_date' => Carbon::now()->addDays(2)->toDateString(),
            'total_days' => 2.0,
            'reason' => 'Doctor consultation',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->adminUser)->post(route('hrms.leaves.reject', $leaveRequest->id), [
            'manager_notes' => 'Critical release scheduled on those dates. Please reschedule.',
        ]);

        $response->assertRedirect();
        $leaveRequest->refresh();
        $this->assertEquals('rejected', $leaveRequest->status);
        $this->assertEquals('Critical release scheduled on those dates. Please reschedule.', $leaveRequest->manager_notes);

        // Allocation balance is NOT deducted
        $alloc = LeaveAllocation::where('employee_id', $this->staffEmployee->id)
            ->where('leave_type_id', $slType->id)
            ->where('year', $year)
            ->first();

        $this->assertEquals(0.0, (float) $alloc->used_days);
    }

    /**
     * Test 7: Employee cancels an approved leave request, refunding allocated days.
     */
    public function test_cancelling_approved_leave_restores_balance(): void
    {
        LeaveType::ensureDefaultTypesExist();
        $year = Carbon::now()->addDays(3)->year;
        $this->staffEmployee->ensureLeaveAllocations($year);

        $plType = LeaveType::where('code', 'PL')->first();

        $leaveRequest = LeaveRequest::create([
            'employee_id' => $this->staffEmployee->id,
            'leave_type_id' => $plType->id,
            'start_date' => Carbon::now()->addDays(3)->toDateString(),
            'end_date' => Carbon::now()->addDays(6)->toDateString(), // 4 days
            'total_days' => 4.0,
            'reason' => 'Trip plans',
            'status' => 'pending',
        ]);

        // First approve it
        $this->hrmsService->approveLeave($leaveRequest, $this->adminUser, 'Approved');
        $alloc = LeaveAllocation::where('employee_id', $this->staffEmployee->id)
            ->where('leave_type_id', $plType->id)
            ->where('year', $year)
            ->first();
        $this->assertEquals(4.0, (float) $alloc->used_days);

        // Now cancel by employee
        $response = $this->actingAs($this->staffUser)->post(route('hrms.leaves.cancel', $leaveRequest->id));
        $response->assertRedirect();

        $leaveRequest->refresh();
        $this->assertEquals('cancelled', $leaveRequest->status);

        // Allocation balance refunded
        $alloc->refresh();
        $this->assertEquals(0.0, (float) $alloc->used_days);
        $this->assertEquals(12.0, (float) $alloc->remaining_days);
    }

    /**
     * Test 8: Save and update individualized salary structure.
     */
    public function test_admin_can_configure_individualized_salary_structure(): void
    {
        $response = $this->actingAs($this->adminUser)->post(route('hrms.employees.salary-structure', $this->staffEmployee->id), [
            'monthly_ctc' => 60000.00,
            'basic_salary' => 30000.00,
            'hra' => 15000.00,
            'special_allowance' => 10000.00,
            'conveyance_allowance' => 5000.00,
            'is_pf_applicable' => 1,
            'is_esi_applicable' => 0,
            'is_pt_applicable' => 1,
            'custom_tds_monthly' => 2000.00,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('salary_structures', [
            'employee_id' => $this->staffEmployee->id,
            'monthly_ctc' => 60000.00,
            'basic_salary' => 30000.00,
            'hra' => 15000.00,
            'special_allowance' => 10000.00,
            'conveyance_allowance' => 5000.00,
            'is_pf_applicable' => true,
            'is_esi_applicable' => false,
            'is_pt_applicable' => true,
            'custom_tds_monthly' => 2000.00,
        ]);
    }

    /**
     * Test 9: Monthly payroll calculation respects individualized salary structure and statutory exemptions.
     */
    public function test_payroll_generation_integrates_individualized_salary_structure(): void
    {
        // Setup individual salary structure
        SalaryStructure::create([
            'employee_id' => $this->staffEmployee->id,
            'monthly_ctc' => 80000.00,
            'basic_salary' => 40000.00,
            'hra' => 20000.00,
            'special_allowance' => 12000.00,
            'conveyance_allowance' => 8000.00,
            'is_pf_applicable' => false, // PF exempted!
            'is_esi_applicable' => false,
            'is_pt_applicable' => false, // PT exempted!
            'custom_tds_monthly' => 3500.00, // Custom TDS
        ]);

        $month = 3;
        $year = 2026;

        // Log 22 full present attendances for March 2026
        for ($d = 1; $d <= 22; $d++) {
            Attendance::create([
                'employee_id' => $this->staffEmployee->id,
                'date' => Carbon::create($year, $month, $d)->toDateString(),
                'check_in' => Carbon::create($year, $month, $d, 9, 0, 0),
                'check_out' => Carbon::create($year, $month, $d, 18, 0, 0),
                'total_hours' => 8.0,
                'status' => AttendanceStatus::PRESENT,
            ]);
        }

        $result = $this->hrmsService->generateMonthlyPayroll('2026-03', $this->staffEmployee->id, $this->adminUser);

        $staffPayroll = collect($result['payrolls'])->firstWhere('employee_id', $this->staffEmployee->id);
        $this->assertNotNull($staffPayroll);

        // Earnings: Basic (40000) + HRA (20000) + Conveyance (8000) + Special (12000) = 80000 Gross
        $this->assertEquals(40000.00, (float) $staffPayroll->basic_salary);
        $this->assertEquals(20000.00, (float) $staffPayroll->hra);
        $this->assertEquals(8000.00, (float) $staffPayroll->conveyance_allowance);
        $this->assertEquals(12000.00, (float) $staffPayroll->special_allowance);
        $this->assertEquals(80000.00, (float) $staffPayroll->gross_earnings);

        // Deductions: PF is exempted (0.00), PT is exempted (0.00), TDS is 3500.00
        $this->assertEquals(0.00, (float) $staffPayroll->provident_fund);
        $this->assertEquals(0.00, (float) $staffPayroll->professional_tax);
        $this->assertEquals(3500.00, (float) $staffPayroll->income_tax_tds);
        $this->assertEquals(3500.00, (float) $staffPayroll->total_deductions);

        // Net pay: 80000 - 3500 = 76500.00
        $this->assertEquals(76500.00, (float) $staffPayroll->net_salary);
    }

    /**
     * Test 10: Unauthorized user cannot modify salary structure.
     */
    public function test_unauthorized_user_cannot_modify_salary_structure(): void
    {
        $response = $this->actingAs($this->staffUser)->post(route('hrms.employees.salary-structure', $this->managerEmployee->id), [
            'monthly_ctc' => 999999.00,
            'basic_salary' => 500000.00,
        ]);

        $response->assertStatus(403);
    }

    /**
     * Test 11: Views render properly without Blade compilation issues.
     */
    public function test_hrms_views_render_successfully(): void
    {
        LeaveType::ensureDefaultTypesExist();
        $this->staffEmployee->ensureLeaveAllocations((int) date('Y'));

        // Leaves Index view
        $leavesResponse = $this->actingAs($this->adminUser)->get(route('hrms.leaves.index'));
        $leavesResponse->assertStatus(200);
        $leavesResponse->assertSee('Leave Management &amp; Time-Off System', false);

        // Employee Show view with Salary and Leaves tabs
        $empShowResponse = $this->actingAs($this->adminUser)->get(route('hrms.employees.show', $this->staffEmployee->id));
        $empShowResponse->assertStatus(200);
        $empShowResponse->assertSee('Salary Structure');
        $empShowResponse->assertSee('Leave Balances');

        // My Workspace view with Leave Balances widget
        $workspaceResponse = $this->actingAs($this->staffUser)->get(route('hrms.my-workspace'));
        $workspaceResponse->assertStatus(200);
        $workspaceResponse->assertSee('Leave Balances &amp; Time-Off', false);
    }
}
