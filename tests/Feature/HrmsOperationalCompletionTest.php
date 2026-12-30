<?php

namespace Tests\Feature;

use App\Enums\EmploymentType;
use App\Enums\Role;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\HrmsGeofence;
use App\Models\HrmsGrievance;
use App\Models\HrmsShift;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Payroll;
use App\Models\Role as RoleModel;
use App\Models\SalaryStructure;
use App\Models\User;
use App\Services\HrmsService;
use Carbon\Carbon;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HrmsOperationalCompletionTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $hrUser;

    protected Department $dept;

    protected Designation $desig;

    protected Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);

        $this->adminUser = User::factory()->create([
            'email' => 'admin_test@enterprise.local',
            'role' => Role::ADMIN,
            'is_active' => true,
        ]);
        $adminRole = RoleModel::where('slug', 'admin')->first();
        if ($adminRole) {
            $this->adminUser->roles()->sync([$adminRole->id]);
        }

        $this->hrUser = User::factory()->create([
            'email' => 'hr_test@enterprise.local',
            'role' => Role::HR_MANAGER,
            'is_active' => true,
        ]);
        $hrRole = RoleModel::where('slug', 'hr_manager')->first();
        if ($hrRole) {
            $this->hrUser->roles()->sync([$hrRole->id]);
        }

        $this->dept = Department::create([
            'name' => 'Human Resources & Workforce',
            'code' => 'HR-TEST',
            'is_active' => true,
        ]);

        $this->desig = Designation::create([
            'department_id' => $this->dept->id,
            'name' => 'Senior HR Business Partner',
            'code' => 'SHRBP-TEST',
            'level' => 3,
            'default_monthly_ctc' => 75000.00,
            'default_basic_salary' => 37500.00,
            'is_active' => true,
        ]);

        $this->employee = Employee::create([
            'user_id' => $this->hrUser->id,
            'department_id' => $this->dept->id,
            'designation_id' => $this->desig->id,
            'employee_code' => 'EMP-HR-999',
            'first_name' => 'Elena',
            'last_name' => 'Rostova',
            'email' => 'hr_test@enterprise.local',
            'date_of_joining' => now()->subMonths(6),
            'employment_type' => EmploymentType::FULL_TIME,
            'status' => 'active',
            'basic_salary' => 37500.00,
        ]);
    }

    /**
     * Requirement 1 & 2: HR Manager role registered and demo account seeded with full hrms permissions.
     */
    public function test_hr_manager_role_registered_and_seeded_with_permissions(): void
    {
        $this->assertEquals('hr_manager', Role::HR_MANAGER->value);
        $this->assertEquals('HR Manager', Role::HR_MANAGER->label());

        $hrRole = RoleModel::where('slug', 'hr_manager')->first();
        $this->assertNotNull($hrRole);

        $expectedPerms = [
            'hrms.view',
            'hrms.workspace',
            'hrms.employees.manage',
            'hrms.attendance.manage',
            'hrms.tasks.manage',
            'hrms.departments.manage',
            'hrms.leaves.apply',
            'hrms.leaves.manage',
            'hrms.payroll.manage',
            'hrms.salary_structure.manage',
            'hrms.shifts.manage',
            'hrms.fines.manage',
            'hrms.grievances.manage',
        ];

        foreach ($expectedPerms as $perm) {
            $this->assertTrue(
                $this->hrUser->hasPermission($perm),
                "HR user must have [{$perm}] permission."
            );
        }

        // Demo HR account seeded via DatabaseSeeder
        $this->artisan('db:seed');
        $demoHr = User::where('email', 'hr@enterprise.local')->first();
        $this->assertNotNull($demoHr);
        $this->assertTrue($demoHr->is_active);
        $this->assertEquals(Role::HR_MANAGER, $demoHr->role);
        $this->assertTrue($demoHr->hasRole('hr_manager'));
    }

    public function test_tasks_board_navigation_tab_is_permission_gated(): void
    {
        $this->actingAs($this->hrUser);
        $authorizedNavigation = view('hrms.partials.subnav')->render();
        $this->assertStringContainsString('Tasks Board', $authorizedNavigation);

        $salesRep = User::factory()->create([
            'email' => 'sales_nav_test@enterprise.local',
            'role' => Role::SALES_REP,
            'is_active' => true,
        ]);
        $salesRole = RoleModel::where('slug', 'sales_rep')->firstOrFail();
        $salesRep->roles()->sync([$salesRole->id]);

        $this->actingAs($salesRep);
        $unauthorizedNavigation = view('hrms.partials.subnav')->render();
        $this->assertStringNotContainsString('Tasks Board', $unauthorizedNavigation);
    }

    /**
     * Requirement 3: /admin/users/create and /admin/users/edit include HR Manager role dropdown.
     */
    public function test_admin_users_create_and_edit_views_include_hr_manager_role(): void
    {
        $responseCreate = $this->actingAs($this->adminUser)->get(route('admin.users.create'));
        $responseCreate->assertStatus(200);
        $responseCreate->assertSee('HR Manager');
        $responseCreate->assertSee('hr_manager');

        $responseEdit = $this->actingAs($this->adminUser)->get(route('admin.users.edit', $this->hrUser->id));
        $responseEdit->assertStatus(200);
        $responseEdit->assertSee('HR Manager');
        $responseEdit->assertSee('hr_manager');

        // Can create a new staff user with HR Manager role
        $createPost = $this->actingAs($this->adminUser)->post(route('admin.users.store'), [
            'name' => 'Junior HR Specialist',
            'email' => 'junior_hr@enterprise.local',
            'password' => 'secret12345',
            'password_confirmation' => 'secret12345',
            'role' => 'hr_manager',
            'is_active' => true,
        ]);
        $createPost->assertRedirect(route('admin.users.index'));

        $newUser = User::where('email', 'junior_hr@enterprise.local')->first();
        $this->assertNotNull($newUser);
        $this->assertEquals(Role::HR_MANAGER, $newUser->role);
        $this->assertTrue($newUser->hasRole('hr_manager'));
    }

    /**
     * Requirement 4 & Bug Fix: Web Payslip Detail View and no "count" array key error.
     */
    public function test_web_payslip_detail_view_and_payroll_index_no_count_error(): void
    {
        $currentMonth = date('Y-m');

        // Create a payroll record
        $payroll = Payroll::create([
            'employee_id' => $this->employee->id,
            'month' => $currentMonth,
            'attendance_days' => 20,
            'loss_of_pay_days' => 0,
            'total_hours_worked' => 160.00,
            'basic_salary' => 37500.00,
            'hra' => 15000.00,
            'conveyance_allowance' => 1600.00,
            'special_allowance' => 20900.00,
            'gross_earnings' => 75000.00,
            'provident_fund' => 4500.00,
            'esic' => 0.00,
            'professional_tax' => 200.00,
            'income_tax_tds' => 2500.00,
            'loss_of_pay_amount' => 0.00,
            'fines_deduction' => 0.00,
            'total_deductions' => 7200.00,
            'net_salary' => 67800.00,
            'status' => 'approved',
            'disbursement_mode' => 'bank_transfer',
            'payment_method' => 'bank_transfer',
            'generated_by_id' => $this->hrUser->id,
        ]);

        // 1. Check payroll index does not throw Undefined array key "count"
        $indexResponse = $this->actingAs($this->hrUser)->get(route('hrms.payroll.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee($payroll->payroll_code);
        $indexResponse->assertSee(route('hrms.payroll.show', $payroll->id));

        // 2. Check payslip detail view loads successfully with full itemization
        $showResponse = $this->actingAs($this->hrUser)->get(route('hrms.payroll.show', $payroll->id));
        $showResponse->assertStatus(200);
        $showResponse->assertSee($payroll->payroll_code);
        $showResponse->assertSee('Elena Rostova');
        $showResponse->assertSee('37,500.00'); // Basic
        $showResponse->assertSee('15,000.00'); // HRA
        $showResponse->assertSee('75,000.00'); // Gross
        $showResponse->assertSee('67,800.00'); // Net
        $showResponse->assertSee('Download PDF Payslip');
    }

    /**
     * Requirement 5: Interactive Salary & CTC Package Configuration endpoint.
     */
    public function test_salary_ctc_package_configuration(): void
    {
        $response = $this->actingAs($this->hrUser)->post(
            route('hrms.employees.salary-structure', $this->employee->id),
            [
                'monthly_ctc' => 80000.00,
                'basic_salary' => 40000.00,
                'hra' => 16000.00,
                'conveyance_allowance' => 1600.00,
                'special_allowance' => 22400.00,
                'is_pf_applicable' => 1,
                'is_esi_applicable' => 0,
                'is_pt_applicable' => 1,
                'custom_tds_monthly' => 3000.00,
            ]
        );

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $structure = SalaryStructure::where('employee_id', $this->employee->id)->first();
        $this->assertNotNull($structure);
        $this->assertEquals(80000.00, (float) $structure->monthly_ctc);
        $this->assertEquals(40000.00, (float) $structure->basic_salary);
        $this->assertEquals(16000.00, (float) $structure->hra);
        $this->assertEquals(80000.00, (float) $structure->gross_monthly);
        $this->assertTrue((bool) $structure->is_pf_applicable);
        $this->assertFalse((bool) $structure->is_esi_applicable);
        $this->assertEquals(3000.00, (float) $structure->custom_tds_monthly);

        // Verify Employee 360 page renders button and interactive modal
        $profileResponse = $this->actingAs($this->hrUser)->get(route('hrms.employees.show', $this->employee->id));
        $profileResponse->assertStatus(200);
        $profileResponse->assertSee('Configure Salary &amp; CTC', false);
        $profileResponse->assertSee('modal-salary-structure');
    }

    /**
     * Requirement 6: Inline Edit and Delete/Deactivate for Shifts and Geofences.
     */
    public function test_shifts_and_geofences_edit_and_delete_actions(): void
    {
        // 1. Shift creation, update, and deactivation/delete
        $shift = HrmsShift::create([
            'name' => 'Original Shift Timing',
            'code' => 'S-ORIG',
            'start_time' => '08:00',
            'end_time' => '17:00',
            'grace_period_minutes' => 10,
            'half_day_hours' => 4.0,
            'full_day_hours' => 8.0,
            'is_active' => true,
        ]);

        $updateShift = $this->actingAs($this->hrUser)->put(route('hrms.shifts.update', $shift->id), [
            'name' => 'Updated Morning Shift',
            'code' => 'S-ORIG',
            'start_time' => '08:30',
            'end_time' => '17:30',
            'grace_period_minutes' => 20,
            'half_day_hours' => 4.5,
            'full_day_hours' => 8.5,
            'is_active' => true,
        ]);
        $updateShift->assertRedirect();
        $this->assertEquals('Updated Morning Shift', $shift->fresh()->name);
        $this->assertEquals(20, $shift->fresh()->grace_period_minutes);

        $deleteShift = $this->actingAs($this->hrUser)->delete(route('hrms.shifts.destroy', $shift->id));
        $deleteShift->assertRedirect();
        $this->assertDatabaseMissing('hrms_shifts', ['id' => $shift->id]);

        // 2. Geofence creation, update, and delete
        $geofence = HrmsGeofence::create([
            'name' => 'Old Factory Perimeter',
            'latitude' => 19.0760,
            'longitude' => 72.8774,
            'radius_meters' => 150,
            'is_active' => true,
        ]);

        $updateFence = $this->actingAs($this->hrUser)->put(route('hrms.geofences.update', $geofence->id), [
            'name' => 'Updated Advanced Hub Boundary',
            'latitude' => 19.0800,
            'longitude' => 72.8800,
            'radius_meters' => 300,
            'is_active' => true,
        ]);
        $updateFence->assertRedirect();
        $this->assertEquals('Updated Advanced Hub Boundary', $geofence->fresh()->name);
        $this->assertEquals(300, $geofence->fresh()->radius_meters);

        $deleteFence = $this->actingAs($this->hrUser)->delete(route('hrms.geofences.destroy', $geofence->id));
        $deleteFence->assertRedirect();
        $this->assertDatabaseMissing('hrms_geofences', ['id' => $geofence->id]);
    }

    /**
     * Test 6: Approving a leave request automatically creates/syncs Attendance records
     * for every date between start_date and end_date with status 'on_leave'.
     */
    public function test_leave_approval_synchronizes_attendance_for_entire_period(): void
    {
        $leaveType = LeaveType::create([
            'name' => 'Annual Leave',
            'code' => 'AL-TEST',
            'annual_quota' => 15,
            'is_paid' => true,
            'color' => '#10b981',
            'is_active' => true,
        ]);

        $leaveReq = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-06-10',
            'end_date' => '2026-06-12',
            'total_days' => 3.0,
            'reason' => 'Family vacation',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->hrUser)->post(
            route('hrms.leaves.approve', $leaveReq->id),
            ['manager_notes' => 'Approved, enjoy the vacation!']
        );

        $response->assertRedirect();
        $this->assertEquals('approved', $leaveReq->fresh()->status);

        // Verify Attendance created for each of the 3 days
        foreach (['2026-06-10', '2026-06-11', '2026-06-12'] as $date) {
            $att = Attendance::where('employee_id', $this->employee->id)
                ->whereDate('date', $date)
                ->first();

            $this->assertNotNull($att, "Attendance record must exist for {$date}");
            $this->assertEquals('on_leave', $att->status->value);
            $this->assertStringContainsString('Approved Leave: Annual Leave', $att->notes);
        }
    }

    /**
     * Geofenced check-in rejects coordinates outside active workplace perimeters.
     */
    public function test_geofenced_check_in_blocks_out_of_bounds_coordinates(): void
    {
        HrmsGeofence::create([
            'name' => 'HQ Perimeter',
            'latitude' => 19.0760,
            'longitude' => 72.8774,
            'radius_meters' => 100,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->hrUser)
            ->from(route('hrms.workspace'))
            ->followingRedirects()
            ->post(route('hrms.attendance.punch'), [
                'latitude' => 19.5000,
                'longitude' => 73.5000,
                'notes' => 'Remote check-in attempt',
            ]);

        $response->assertOk()
            ->assertSee('Outside Workplace Perimeter')
            ->assertSee('cannot check in or check out from this location');

        $this->assertDatabaseMissing('attendances', [
            'employee_id' => $this->employee->id,
            'date' => now()->toDateString(),
        ]);
    }

    public function test_workspace_disables_punch_until_active_geofence_location_is_verified(): void
    {
        HrmsGeofence::create([
            'name' => 'HQ Perimeter',
            'latitude' => 19.0760,
            'longitude' => 72.8774,
            'radius_meters' => 100,
            'is_active' => true,
        ]);

        $this->actingAs($this->hrUser)
            ->get(route('hrms.workspace'))
            ->assertOk()
            ->assertSee('id="punch-in-btn" disabled', false)
            ->assertSee('navigator.geolocation.watchPosition', false)
            ->assertSee('You are outside the designated work perimeter. Check-in and check-out are disabled until you enter the workplace zone.');
    }

    public function test_geofenced_punches_require_location_and_block_out_of_bounds_check_out(): void
    {
        HrmsGeofence::create([
            'name' => 'HQ Perimeter',
            'latitude' => 19.0760,
            'longitude' => 72.8774,
            'radius_meters' => 100,
            'is_active' => true,
        ]);

        $missingLocation = $this->actingAs($this->hrUser)
            ->from(route('hrms.workspace'))
            ->post(route('hrms.attendance.check-in'));
        $missingLocation->assertRedirect(route('hrms.workspace'))
            ->assertSessionHasErrors(['geofence']);

        $invalidLocation = $this->actingAs($this->hrUser)
            ->from(route('hrms.workspace'))
            ->post(route('hrms.attendance.check-in'), [
                'latitude' => 'not-a-coordinate',
                'longitude' => 72.8774,
            ]);
        $invalidLocation->assertRedirect(route('hrms.workspace'))
            ->assertSessionHasErrors(['geofence']);

        $this->actingAs($this->hrUser)->post(route('hrms.attendance.check-in'), [
            'latitude' => 19.0760,
            'longitude' => 72.8774,
        ])->assertRedirect();

        $attendance = Attendance::where('employee_id', $this->employee->id)
            ->whereDate('date', now()->toDateString())
            ->first();

        $this->assertNotNull($attendance);
        $this->assertTrue((bool) $attendance->is_geofence_verified);

        $blockedCheckOut = $this->actingAs($this->hrUser)
            ->from(route('hrms.workspace'))
            ->post(route('hrms.attendance.check-out'), [
                'latitude' => 19.5000,
                'longitude' => 73.5000,
            ]);
        $blockedCheckOut->assertRedirect(route('hrms.workspace'))
            ->assertSessionHasErrors(['geofence']);
        $this->assertNull($attendance->fresh()->check_out);

        $this->actingAs($this->hrUser)->post(route('hrms.attendance.check-out'), [
            'latitude' => 19.0760,
            'longitude' => 72.8774,
        ])->assertRedirect();
        $this->assertNotNull($attendance->fresh()->check_out);
    }

    /**
     * Test 8: Zero attendance employee loss_of_pay_days strictly matches total calendar days in month (28, 30, 31).
     */
    public function test_zero_attendance_loss_of_pay_days_matches_full_month_calendar_days(): void
    {
        $hrmsService = app(HrmsService::class);

        // April has 30 days
        $aprilPayroll = $hrmsService->generateMonthlyPayroll('2026-04', $this->employee->id, $this->hrUser);
        $aprilSlip = $aprilPayroll['payrolls'][0];
        $this->assertEquals(30, $aprilSlip->loss_of_pay_days);
        $this->assertEquals(0.00, (float) $aprilSlip->gross_earnings);

        // February has 28 days in 2026
        $febPayroll = $hrmsService->generateMonthlyPayroll('2026-02', $this->employee->id, $this->hrUser);
        $febSlip = $febPayroll['payrolls'][0];
        $this->assertEquals(28, $febSlip->loss_of_pay_days);
        $this->assertEquals(0.00, (float) $febSlip->gross_earnings);

        // March has 31 days
        $marchPayroll = $hrmsService->generateMonthlyPayroll('2026-03', $this->employee->id, $this->hrUser);
        $marchSlip = $marchPayroll['payrolls'][0];
        $this->assertEquals(31, $marchSlip->loss_of_pay_days);
        $this->assertEquals(0.00, (float) $marchSlip->gross_earnings);
    }

    /**
     * Test 9: HR officer assignment dual-check retrieves users with HR manager role enum or relation.
     */
    public function test_hr_officer_assignment_dual_check_retrieves_enum_and_relation_roles(): void
    {
        // User with direct enum role
        $directHr = User::factory()->create([
            'name' => 'Sarah Connor',
            'email' => 'sarah@enterprise.local',
            'role' => Role::HR_MANAGER,
            'is_active' => true,
        ]);

        // User with relation role
        $relationHr = User::factory()->create([
            'name' => 'John Connor',
            'email' => 'john@enterprise.local',
            'role' => Role::SALES_REP,
            'is_active' => true,
        ]);
        $hrRole = RoleModel::where('slug', 'hr_manager')->first();
        if ($hrRole) {
            $relationHr->roles()->attach($hrRole->id);
        }

        $response = $this->actingAs($this->hrUser)->get(route('hrms.grievances.index'));
        $response->assertOk();
        $response->assertViewHas('hrUsers');

        $hrUsers = $response->viewData('hrUsers');
        $this->assertTrue($hrUsers->contains('id', $directHr->id));
        $this->assertTrue($hrUsers->contains('id', $relationHr->id));

        // Test role_name accessor
        $this->assertEquals('HR Manager', $directHr->role_name);
        $this->assertEquals('HR Manager', $relationHr->role_name);
    }

    /**
     * Test 10: Shift assignment to employee and bulk staff roster assignment.
     */
    public function test_shift_roster_assignment_and_employee_relationship(): void
    {
        $shiftA = HrmsShift::create([
            'name' => 'Morning Alpha',
            'code' => 'S-ALPHA',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'grace_period_minutes' => 15,
            'half_day_hours' => 4.5,
            'full_day_hours' => 8.5,
            'is_active' => true,
        ]);

        $shiftB = HrmsShift::create([
            'name' => 'Evening Beta',
            'code' => 'S-BETA',
            'start_time' => '14:00:00',
            'end_time' => '23:00:00',
            'grace_period_minutes' => 20,
            'half_day_hours' => 4.5,
            'full_day_hours' => 8.5,
            'is_active' => true,
        ]);

        // Assign employee to Shift A
        $this->employee->update(['shift_id' => $shiftA->id]);
        $this->assertEquals($shiftA->id, $this->employee->fresh()->shift?->id);
        $this->assertEquals(1, $shiftA->employees()->count());

        // Assign employee to Shift B via assign-staff endpoint
        $response = $this->actingAs($this->hrUser)->post(route('hrms.shifts.assign-staff', $shiftB->id), [
            'employee_ids' => [$this->employee->id],
            'sync_exclusive' => 1,
        ]);

        $response->assertRedirect();
        $this->assertEquals($shiftB->id, $this->employee->fresh()->shift_id);
        $this->assertEquals(0, $shiftA->employees()->count());
        $this->assertEquals(1, $shiftB->employees()->count());
    }

    /**
     * Test 11: checkIn uses employee assigned shift when no shiftId is explicitly passed.
     */
    public function test_check_in_uses_employee_assigned_shift_for_late_threshold(): void
    {
        $lateShift = HrmsShift::create([
            'name' => 'Afternoon Flex',
            'code' => 'S-FLEX',
            'start_time' => '12:00:00',
            'end_time' => '21:00:00',
            'grace_period_minutes' => 15,
            'half_day_hours' => 4.5,
            'full_day_hours' => 8.5,
            'is_active' => true,
        ]);

        $this->employee->update(['shift_id' => $lateShift->id]);

        // Travel to 10:30 AM today - for a 12:00 shift this is early (present)
        Carbon::setTestNow(Carbon::parse(date('Y-m-d').' 10:30:00'));

        $hrmsService = app(HrmsService::class);
        $attendance = $hrmsService->checkIn($this->employee);

        $this->assertEquals($lateShift->id, $attendance->shift_id);
        $this->assertEquals('present', $attendance->status->value);

        Carbon::setTestNow(); // Reset time
    }

    /**
     * Test 12: Shift and Geofence update actions return back with success.
     */
    public function test_shift_and_geofence_update_actions(): void
    {
        $shift = HrmsShift::create([
            'name' => 'Original Shift',
            'code' => 'S-ORIG',
            'start_time' => '09:00:00',
            'end_time' => '18:00:00',
            'grace_period_minutes' => 15,
            'half_day_hours' => 4.5,
            'full_day_hours' => 8.5,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->hrUser)->put(route('hrms.shifts.update', $shift->id), [
            'name' => 'Updated Shift Name',
            'code' => 'S-UPD',
            'start_time' => '09:30',
            'end_time' => '18:30',
            'grace_period_minutes' => 20,
            'half_day_hours' => 4.5,
            'full_day_hours' => 8.5,
            'is_active' => 1,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Updated successfully.');
        $this->assertEquals('Updated Shift Name', $shift->fresh()->name);

        $geofence = HrmsGeofence::create([
            'name' => 'Original Fence',
            'latitude' => 19.0760,
            'longitude' => 72.8774,
            'radius_meters' => 200,
            'is_active' => true,
        ]);

        $geoResponse = $this->actingAs($this->hrUser)->put(route('hrms.geofences.update', $geofence->id), [
            'name' => 'Updated Fence',
            'latitude' => 19.0800,
            'longitude' => 72.8800,
            'radius_meters' => 300,
            'is_active' => 1,
        ]);

        $geoResponse->assertRedirect();
        $geoResponse->assertSessionHas('success', 'Updated successfully.');
        $this->assertEquals('Updated Fence', $geofence->fresh()->name);
        $this->assertEquals(300, $geofence->fresh()->radius_meters);
    }

    /**
     * Test 13: Grievance investigator assignment persists and does not revert to unassigned.
     */
    public function test_grievance_investigator_assignment_persists(): void
    {
        $grievance = HrmsGrievance::create([
            'employee_id' => $this->employee->id,
            'subject' => 'Dispute regarding working conditions',
            'category' => 'workplace',
            'details' => 'Detailed grievance notes regarding AC unit in section 4.',
            'priority' => 'normal',
            'is_confidential' => false,
            'status' => 'open',
        ]);

        $this->assertNull($grievance->assigned_hr_id);

        $response = $this->actingAs($this->hrUser)->post(route('hrms.grievances.update-status', $grievance->id), [
            'status' => 'in_review',
            'assigned_hr_id' => $this->hrUser->id,
            'resolution_notes' => 'Investigator assigned and reviewing facility telemetry.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $refreshed = $grievance->fresh();
        $this->assertEquals($this->hrUser->id, $refreshed->assigned_hr_id);
        $this->assertEquals('in_review', $refreshed->status);
        $this->assertNotNull($refreshed->assignedHr);
        $this->assertEquals($this->hrUser->name, $refreshed->assignedHr->name);

        // Render index view and verify investigator name is rendered
        $viewResponse = $this->actingAs($this->hrUser)->get(route('hrms.grievances.index'));
        $viewResponse->assertOk();
        $viewResponse->assertSee($this->hrUser->name);
    }

    /**
     * Test 14: Visual Shift Roster Board renders HTTP 200 with shifts and unassigned staff.
     */
    public function test_visual_shift_roster_board_renders(): void
    {
        $shift = HrmsShift::create([
            'name' => 'General Day Shift',
            'code' => 'S-GEN',
            'start_time' => '09:00:00',
            'end_time' => '18:00:00',
            'grace_period_minutes' => 15,
            'half_day_hours' => 4.5,
            'full_day_hours' => 8.5,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->hrUser)->get(route('hrms.shifts.roster'));
        $response->assertOk();
        $response->assertViewHas(['shifts', 'departments', 'unassignedEmployees']);
        $response->assertSee('Visual Shift Roster');
        $response->assertSee('General Day Shift');
    }

    /**
     * Test 15: All HRMS suite routes render without Blade compilation errors.
     */
    public function test_all_hrms_suite_routes_render(): void
    {
        $routes = [
            'hrms.workspace',
            'hrms.my-workspace',
            'hrms.dashboard',
            'hrms.employees.index',
            'hrms.attendance.index',
            'hrms.shifts.index',
            'hrms.shifts.roster',
            'hrms.tasks.index',
            'hrms.departments.index',
            'hrms.payroll.index',
            'hrms.leaves.index',
            'hrms.fines.index',
            'hrms.grievances.index',
        ];

        foreach ($routes as $route) {
            $response = $this->actingAs($this->hrUser)->get(route($route));
            $response->assertOk();
        }
    }
}
