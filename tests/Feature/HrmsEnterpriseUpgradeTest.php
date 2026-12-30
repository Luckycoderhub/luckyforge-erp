<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\EmployeeStatus;
use App\Enums\EmploymentType;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\HrmsFine;
use App\Models\HrmsGeofence;
use App\Models\HrmsGrievance;
use App\Models\HrmsShift;
use App\Models\Payroll;
use App\Models\Role;
use App\Models\SalaryStructure;
use App\Models\User;
use App\Services\HrmsService;
use Carbon\Carbon;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HrmsEnterpriseUpgradeTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $hrUser;
    protected User $staffUser;
    protected Employee $staffEmployee;
    protected Department $department;
    protected Designation $designation;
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
            $this->adminUser->roles()->syncWithoutDetaching([$adminRole->id]);
        }

        // HR Manager User
        $this->hrUser = User::factory()->create([
            'name' => 'Sarah HR Lead',
            'email' => 'sarah.hr@erp.local',
            'role' => \App\Enums\Role::SALES_MANAGER,
        ]);
        $hrRole = Role::where('slug', 'sales_manager')->first();
        if ($hrRole) {
            $this->hrUser->roles()->syncWithoutDetaching([$hrRole->id]);
        }

        // Staff User
        $this->staffUser = User::factory()->create([
            'name' => 'Vikram Patel',
            'email' => 'vikram.patel@erp.local',
            'role' => \App\Enums\Role::INVENTORY_CLERK,
        ]);
        $staffRole = Role::where('slug', 'inventory_clerk')->first();
        if ($staffRole) {
            $this->staffUser->roles()->syncWithoutDetaching([$staffRole->id]);
        }

        // Department & Designation with default salary package
        $this->department = Department::create([
            'name' => 'Advanced Manufacturing',
            'code' => 'MFG',
            'is_active' => true,
        ]);

        $this->designation = Designation::create([
            'department_id' => $this->department->id,
            'name' => 'Robotics Specialist',
            'code' => 'ROB-01',
            'default_monthly_salary' => 45000.00,
            'is_active' => true,
        ]);

        // Staff Employee
        $this->staffEmployee = Employee::create([
            'user_id' => $this->staffUser->id,
            'employee_code' => 'EMP-TEST-001',
            'first_name' => 'Vikram',
            'last_name' => 'Patel',
            'email' => 'vikram.patel@erp.local',
            'department_id' => $this->department->id,
            'designation_id' => $this->designation->id,
            'date_of_joining' => Carbon::parse('2025-01-01'),
            'status' => EmployeeStatus::ACTIVE,
            'employment_type' => EmploymentType::FULL_TIME,
        ]);
    }

    /**
     * Test 1: Zero-attendance employees earn ₹0.00 gross earnings and full Loss of Pay (LOP) is recorded.
     */
    public function test_zero_attendance_employee_earns_zero_gross_and_full_loss_of_pay(): void
    {
        // Staff employee has ZERO attendance for 2026-03
        $payrollResult = $this->hrmsService->generateMonthlyPayroll('2026-03', null, $this->adminUser);

        $this->assertGreaterThanOrEqual(1, $payrollResult['total_generated']);

        $slip = Payroll::where('employee_id', $this->staffEmployee->id)
            ->where('month', '2026-03')
            ->first();

        $this->assertNotNull($slip, 'Payroll slip must be generated for employee');
        $this->assertEquals(0, $slip->attendance_days);
        $this->assertEquals(0.00, (float) $slip->gross_earnings, 'Zero attendance gross must be 0.00');
        $this->assertEquals(0.00, (float) $slip->basic_salary, 'Zero attendance basic must be 0.00');
        $this->assertEquals(0.00, (float) $slip->net_salary, 'Zero attendance net must be 0.00');

        // Verify Loss of Pay fields
        $this->assertEquals(31, $slip->loss_of_pay_days, 'Loss of pay days must be 31 for zero attendance in March (total days in month)');
        $this->assertGreaterThan(0.00, (float) $slip->loss_of_pay_amount, 'Loss of pay amount must reflect full base salary');
        $this->assertEquals(45000.00, (float) $slip->loss_of_pay_amount, 'Loss of pay amount must equal benchmark salary of 45,000');
    }

    /**
     * Test 2: Designation default salary package is applied when employee has no custom override,
     * but individual SalaryStructure takes precedence.
     */
    public function test_designation_default_salary_package_cascade_and_individual_override(): void
    {
        // Case A: Designation default package applies (45,000.00)
        // Create 20 days attendance for 2026-04
        for ($day = 1; $day <= 20; $day++) {
            Attendance::create([
                'employee_id' => $this->staffEmployee->id,
                'date' => Carbon::parse("2026-04-{$day}"),
                'check_in' => Carbon::parse("2026-04-{$day} 09:00:00"),
                'check_out' => Carbon::parse("2026-04-{$day} 18:00:00"),
                'total_hours' => 9.0,
                'status' => AttendanceStatus::PRESENT,
            ]);
        }

        $this->hrmsService->generateMonthlyPayroll('2026-04', null, $this->adminUser);
        $slipA = Payroll::where('employee_id', $this->staffEmployee->id)
            ->where('month', '2026-04')
            ->first();

        $this->assertNotNull($slipA, 'Payroll slip A must exist');
        $this->assertEquals(45000.00, (float) $slipA->gross_earnings, 'Gross earnings should be based on designation package of 45,000');

        // Case B: Individual SalaryStructure override takes priority
        SalaryStructure::create([
            'employee_id' => $this->staffEmployee->id,
            'monthly_ctc' => 80000.00,
            'basic_salary' => 40000.00,
            'hra' => 20000.00,
            'special_allowance' => 20000.00,
        ]);

        // Re-generate payroll for 2026-04
        $this->hrmsService->generateMonthlyPayroll('2026-04', null, $this->adminUser);
        $slipB = Payroll::where('employee_id', $this->staffEmployee->id)
            ->where('month', '2026-04')
            ->first();

        $this->assertNotNull($slipB, 'Payroll slip B must exist');
        $this->assertEquals(80000.00, (float) $slipB->gross_earnings, 'Individual SalaryStructure of 80,000 should override designation package');
        $this->assertEquals(40000.00, (float) $slipB->basic_salary);
    }

    /**
     * Test 3: Geo-fenced attendance validation using GPS coordinates and Haversine distance.
     */
    public function test_geofence_boundary_verification_with_gps_coordinates(): void
    {
        // Corporate Office Geofence at Mumbai (19.0760900, 72.8774260) with 200m allowance
        $geofence = HrmsGeofence::create([
            'name' => 'Mumbai Head Office',
            'latitude' => 19.0760900,
            'longitude' => 72.8774260,
            'radius_meters' => 200,
            'is_active' => true,
        ]);

        // Case A: Punch inside geofence (~20 meters away)
        $insideLat = 19.0762000;
        $insideLng = 72.8774500;
        $this->assertTrue($geofence->isPointWithin($insideLat, $insideLng));

        $attendanceInside = $this->hrmsService->checkIn(
            $this->staffEmployee,
            '192.168.1.50',
            'Punching from reception desk',
            $insideLat,
            $insideLng
        );

        $this->assertTrue($attendanceInside->is_geofence_verified);
        $this->assertEquals($insideLat, (float) $attendanceInside->check_in_lat);
        $this->assertEquals($insideLng, (float) $attendanceInside->check_in_lng);

        // Check out to reset for next test
        $this->hrmsService->checkOut($this->staffEmployee, null, $insideLat, $insideLng);

        // Case B: Punch outside geofence (~5 kilometers away)
        $outsideLat = 19.1200000;
        $outsideLng = 72.9000000;
        $this->assertFalse($geofence->isPointWithin($outsideLat, $outsideLng));

        // Use a different date to avoid unique check-in constraint
        Carbon::setTestNow(now()->addDay());

        try {
            $this->hrmsService->checkIn(
                $this->staffEmployee,
                '203.0.113.19',
                'Punching from remote cafe',
                $outsideLat,
                $outsideLng
            );
            $this->fail('An out-of-bounds check-in must be rejected.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('geofence', $exception->errors());
            $this->assertDatabaseMissing('attendances', [
                'employee_id' => $this->staffEmployee->id,
                'date' => now()->toDateString(),
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * Test 4: Shift timing master with late arrival grace period calculation.
     */
    public function test_shift_timing_master_and_late_arrival_grace_period(): void
    {
        $shift = HrmsShift::create([
            'name' => 'General Day Shift',
            'code' => 'SHIFT-GEN',
            'start_time' => '09:00:00',
            'end_time' => '18:00:00',
            'grace_period_minutes' => 15,
            'half_day_hours' => 4.5,
            'full_day_hours' => 8.5,
            'is_active' => true,
        ]);

        // Cutoff is 09:15:00
        $this->assertFalse($shift->isLate('09:05:00'), '09:05 is within 15 min grace, not late');
        $this->assertFalse($shift->isLate('09:15:00'), '09:15 is exactly on grace cutoff, not late');
        $this->assertTrue($shift->isLate('09:16:00'), '09:16 is past grace cutoff, must be late');
        $this->assertTrue($shift->isLate('10:00:00'), '10:00 is late');
    }

    /**
     * Test 5: Employees can create and log self-assigned work items from My Workspace.
     */
    public function test_employee_can_log_self_assigned_task(): void
    {
        $response = $this->actingAs($this->staffUser)
            ->post(route('hrms.tasks.store-self'), [
                'title' => 'Calibrate Industrial Robotic Arm Axis 4',
                'description' => 'Periodic precision alignment and torque telemetry test',
                'priority' => 'high',
                'status' => 'in_progress',
                'due_date' => now()->addDays(2)->toDateString(),
                'estimated_hours' => 3.5,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('employee_tasks', [
            'assigned_to_id' => $this->staffEmployee->id,
            'assigned_by_id' => $this->staffUser->id,
            'title' => 'Calibrate Industrial Robotic Arm Axis 4',
            'priority' => 'high',
            'status' => 'in_progress',
        ]);
    }

    /**
     * Test 6: Disciplinary fines engine automatically deducts fines from monthly payroll and updates status.
     */
    public function test_disciplinary_fine_automatic_deduction_in_monthly_payroll(): void
    {
        // 1. Create a disciplinary fine of ₹1,200.00 for employee for 2026-05
        $fine = HrmsFine::create([
            'employee_id' => $this->staffEmployee->id,
            'issued_by_id' => $this->adminUser->id,
            'reason_title' => 'Unexcused Equipment Misuse',
            'description' => 'Operating laser cutter without wearing mandatory safety visor',
            'amount' => 1200.00,
            'incident_date' => '2026-05-10',
            'deduct_year' => 2026,
            'deduct_month' => 5,
            'status' => 'pending',
        ]);

        $this->assertStringStartsWith('FN-2026-', $fine->fine_number);
        $this->assertEquals('pending', $fine->status);

        // 2. Provide attendance for 2026-05 so employee has net salary
        for ($day = 1; $day <= 20; $day++) {
            Attendance::create([
                'employee_id' => $this->staffEmployee->id,
                'date' => Carbon::parse("2026-05-{$day}"),
                'check_in' => Carbon::parse("2026-05-{$day} 09:00:00"),
                'check_out' => Carbon::parse("2026-05-{$day} 18:00:00"),
                'total_hours' => 9.0,
                'status' => AttendanceStatus::PRESENT,
            ]);
        }

        // 3. Generate monthly payroll for 2026-05
        $this->hrmsService->generateMonthlyPayroll('2026-05', null, $this->adminUser);

        $slip = Payroll::where('employee_id', $this->staffEmployee->id)
            ->where('month', '2026-05')
            ->first();

        $this->assertNotNull($slip, 'Payroll slip for 2026-05 must exist');
        $this->assertEquals(1200.00, (float) $slip->fines_deduction, 'Slip must show 1200 fine deduction');

        // 4. Verify the fine record status changed to 'applied'
        $fine->refresh();
        $this->assertEquals('applied', $fine->status, 'Fine status must transition to applied');

        // 5. Test fine waiving endpoint
        $anotherFine = HrmsFine::create([
            'employee_id' => $this->staffEmployee->id,
            'issued_by_id' => $this->adminUser->id,
            'reason_title' => 'Late Gate Entry Warning',
            'amount' => 300.00,
            'incident_date' => '2026-05-12',
            'deduct_year' => 2026,
            'deduct_month' => 5,
            'status' => 'pending',
        ]);

        $waiveResponse = $this->actingAs($this->adminUser)
            ->post(route('hrms.fines.waive', $anotherFine->id));

        $waiveResponse->assertRedirect();
        $anotherFine->refresh();
        $this->assertEquals('waived', $anotherFine->status);
    }

    /**
     * Test 7: Confidential Employee Grievance & Complaint Desk submission and HR resolution workflow.
     */
    public function test_confidential_grievance_desk_lifecycle(): void
    {
        // 1. Employee submits confidential grievance
        $submitResponse = $this->actingAs($this->staffUser)
            ->post(route('hrms.grievances.store'), [
                'subject' => 'Excessive noise levels without ear protection in Section C',
                'category' => 'facilities',
                'priority' => 'urgent',
                'details' => 'Decibel readings routinely exceed 95dB during stamping press cycle.',
                'is_confidential' => 1,
            ]);

        $submitResponse->assertRedirect();
        $submitResponse->assertSessionHas('success');

        $grievance = HrmsGrievance::where('employee_id', $this->staffEmployee->id)->latest()->first();
        $this->assertNotNull($grievance);
        $this->assertStringStartsWith('GRV-2026-', $grievance->ticket_number);
        $this->assertEquals('open', $grievance->status);
        $this->assertTrue($grievance->is_confidential);

        // 2. Regular employee can view grievance index with their own ticket
        $indexResponse = $this->actingAs($this->staffUser)
            ->get(route('hrms.grievances.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee($grievance->ticket_number);

        // 3. HR manager updates status to 'in_review' then 'resolved'
        $resolveResponse = $this->actingAs($this->adminUser)
            ->post(route('hrms.grievances.update-status', $grievance->id), [
                'status' => 'resolved',
                'assigned_hr_id' => $this->adminUser->id,
                'resolution_notes' => 'Acoustic dampers installed on press hydraulic dampers and 3M earmuffs distributed to all staff.',
            ]);

        $resolveResponse->assertRedirect();
        $grievance->refresh();
        $this->assertEquals('resolved', $grievance->status);
        $this->assertNotNull($grievance->resolved_at);
        $this->assertStringContainsString('Acoustic dampers', $grievance->resolution_notes);
    }

    /**
     * Test 8: Multi-mode payroll disbursement and bulk payroll actions (Bulk Approve & Bulk Pay).
     */
    public function test_multi_mode_payroll_disbursement_and_bulk_actions(): void
    {
        // Create 2 draft payroll slips for testing bulk transitions
        $slip1 = Payroll::create([
            'employee_id' => $this->staffEmployee->id,
            'payroll_code' => 'PAY-2026-TEST1',
            'month' => '2026-06',
            'status' => 'draft',
            'attendance_days' => 20,
            'total_hours_worked' => 180,
            'basic_salary' => 22500.00,
            'hra' => 11250.00,
            'gross_earnings' => 45000.00,
            'total_deductions' => 5400.00,
            'net_salary' => 39600.00,
            'generated_by_id' => $this->adminUser->id,
        ]);

        $slip2 = Payroll::create([
            'employee_id' => $this->staffEmployee->id,
            'payroll_code' => 'PAY-2026-TEST2',
            'month' => '2026-07',
            'status' => 'draft',
            'attendance_days' => 20,
            'total_hours_worked' => 180,
            'basic_salary' => 22500.00,
            'hra' => 11250.00,
            'gross_earnings' => 45000.00,
            'total_deductions' => 5400.00,
            'net_salary' => 39600.00,
            'generated_by_id' => $this->adminUser->id,
        ]);

        // Action 1: Bulk Approve
        $approveResponse = $this->actingAs($this->adminUser)
            ->post(route('hrms.payroll.bulk-approve'), [
                'payroll_ids' => [$slip1->id, $slip2->id],
            ]);

        $approveResponse->assertRedirect();
        $slip1->refresh();
        $slip2->refresh();
        $this->assertEquals('approved', $slip1->status);
        $this->assertEquals('approved', $slip2->status);

        // Action 2: Bulk Pay with UPI disbursement mode
        $payResponse = $this->actingAs($this->adminUser)
            ->post(route('hrms.payroll.bulk-pay'), [
                'payroll_ids' => [$slip1->id, $slip2->id],
                'disbursement_mode' => 'upi',
                'payment_date' => '2026-07-31',
            ]);

        $payResponse->assertRedirect();
        $slip1->refresh();
        $slip2->refresh();

        $this->assertEquals('paid', $slip1->status);
        $this->assertEquals('paid', $slip2->status);
        $this->assertEquals('upi', $slip1->disbursement_mode);
        $this->assertEquals('upi', $slip2->disbursement_mode);
        $this->assertNotNull($slip1->payment_date);
    }
}
