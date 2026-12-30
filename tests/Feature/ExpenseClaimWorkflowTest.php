<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ExpenseCategory;
use App\Models\ExpenseClaim;
use App\Models\ExpenseItem;
use App\Models\Partner;
use App\Models\Payroll;
use App\Models\Role;
use App\Models\ServiceTicket;
use App\Models\User;
use App\Services\HrmsService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExpenseClaimWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $employeeUser;
    private Employee $employee;
    private ExpenseCategory $travelCategory;
    private ExpenseCategory $lodgingCategory;
    private ServiceTicket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);

        $this->admin = User::factory()->create([
            'name' => 'Finance Controller',
            'email' => 'finance.controller@erp.test',
            'role' => 'admin',
        ]);
        $adminRole = Role::where('slug', 'admin')->first();
        if ($adminRole) {
            $this->admin->roles()->sync([$adminRole->id]);
        }

        $dept = \App\Models\Department::create(['name' => 'Field Services', 'code' => 'FLD', 'is_active' => true]);
        $desig = \App\Models\Designation::create([
            'department_id' => $dept->id,
            'name' => 'Field Engineer',
            'code' => 'FE',
            'is_active' => true,
        ]);

        // Employee Claimant
        $this->employeeUser = User::factory()->create([
            'name' => 'Vikram Patel',
            'email' => 'vikram.field@erp.test',
            'role' => 'inventory_clerk',
        ]);
        $this->employee = Employee::create([
            'user_id' => $this->employeeUser->id,
            'department_id' => $dept->id,
            'designation_id' => $desig->id,
            'employee_code' => 'EMP-VIK-02',
            'first_name' => 'Vikram',
            'last_name' => 'Patel',
            'email' => 'vikram.field@erp.test',
            'status' => 'active',
            'date_of_joining' => now()->subYear(),
        ]);

        // Default categories
        ExpenseCategory::seedDefaults();
        $this->travelCategory = ExpenseCategory::where('code', 'EXP-TRAVEL')->first();
        $this->lodgingCategory = ExpenseCategory::where('code', 'EXP-HOTEL')->first();

        // Customer & Ticket
        $customer = Partner::create([
            'partner_number' => 'CUST-APX-01',
            'name' => 'Apex Automotive Tooling',
            'type' => 'customer',
        ]);

        $this->ticket = ServiceTicket::create([
            'ticket_number' => 'JOB-2026-EXP01',
            'customer_id' => $customer->id,
            'assigned_technician_id' => $this->employee->id,
            'machine_name' => 'VMC Milling Center 5-Axis',
            'site_location' => 'Chakan Auto Cluster, Pune',
            'priority' => 'high',
            'fault_description' => 'Spindle taper runout check',
            'status' => 'in_progress',
            'created_by_id' => $this->admin->id,
        ]);
    }

    public function test_expense_claims_ledger_screen(): void
    {
        $response = $this->actingAs($this->admin)->get(route('finance.expenses.index'));
        $response->assertOk();
        $response->assertSee('Employee Expense Claims')
            ->assertSee('Filters')
            ->assertSee('x-collapse')
            ->assertSee('Manage Categories');
    }

    public function test_project_manager_can_log_project_expenses_without_finance_desk_access(): void
    {
        $projectManager = User::factory()->create([
            'name' => 'Rohan Verma',
            'email' => 'rohan.verma@erp.test',
            'role' => 'project_manager',
        ]);
        $projectManagerRole = Role::where('slug', 'project_manager')->firstOrFail();
        $projectManager->roles()->sync([$projectManagerRole->id]);
        $projectManager->clearPermissionCache();

        $this->assertTrue($projectManager->hasPermission('projects.expense.log'));
        $this->assertFalse($projectManager->hasPermission('expenses.view'));
        $this->assertFalse($projectManager->hasPermission('expenses.create'));

        $this->actingAs($projectManager)
            ->get(route('finance.expenses.index'))
            ->assertForbidden();

        $this->actingAs($projectManager)
            ->post(route('finance.expenses.categories.store'), [])
            ->assertForbidden();
    }

    public function test_claim_lodgement_approval_and_disbursement_lifecycle(): void
    {
        Storage::fake('public');

        $receiptFile = UploadedFile::fake()->create('hotel_bill.pdf', 150, 'application/pdf');

        // 1. Lodge Multi-line Expense Claim linked to Service Ticket
        $storeResponse = $this->actingAs($this->employeeUser)->post(route('finance.expenses.store'), [
            'employee_id' => $this->employee->id,
            'service_ticket_id' => $this->ticket->id,
            'title' => 'Emergency Travel & Tooling Expenses for Apex Auto Breakdown',
            'claim_date' => now()->format('Y-m-d'),
            'purpose' => 'Inter-city travel, toll tax, tooling hire and overnight lodge',
            'items' => [
                [
                    'expense_category_id' => $this->travelCategory->id,
                    'expense_date' => now()->format('Y-m-d'),
                    'description' => 'Toll charges & fuel outlay Mumbai to Pune',
                    'amount' => 2450.00,
                    'merchant_name' => 'Indian Oil / FASTag',
                    'receipt_number' => 'FT-89321',
                ],
                [
                    'expense_category_id' => $this->lodgingCategory->id,
                    'expense_date' => now()->format('Y-m-d'),
                    'description' => 'Single night stay near Chakan plant',
                    'amount' => 3200.00,
                    'merchant_name' => 'Ginger Hotel Chakan',
                    'receipt_number' => 'INV-GNG-901',
                    'receipt_file' => $receiptFile,
                ],
            ],
        ]);

        $claim = ExpenseClaim::where('service_ticket_id', $this->ticket->id)->first();
        $this->assertNotNull($claim);
        $this->assertEquals('submitted', $claim->status);
        $this->assertEquals(5650.00, (float) $claim->total_claimed_amount);
        $this->assertCount(2, $claim->items);
        $storeResponse->assertRedirect(route('finance.expenses.show', $claim));

        // 2. View Claim Audit Cockpit
        $showResponse = $this->actingAs($this->admin)->get(route('finance.expenses.show', $claim));
        $showResponse->assertOk();
        $showResponse->assertSee('Emergency Travel & Tooling Expenses');
        $showResponse->assertSee('JOB-2026-EXP01');

        // 3. Finance Audit & Approval
        $approveResponse = $this->actingAs($this->admin)->post(route('finance.expenses.approve', $claim), [
            'approved_amount' => 5650.00,
        ]);

        $claim->refresh();
        $this->assertEquals('approved', $claim->status);
        $this->assertEquals(5650.00, (float) $claim->total_approved_amount);
        $this->assertEquals($this->admin->id, $claim->approved_by_id);
        $this->assertNotNull($claim->approved_at);

        // 4. Reimbursement Disbursement to Employee Account
        $disburseResponse = $this->actingAs($this->admin)->post(route('finance.expenses.disburse', $claim), [
            'payment_reference' => 'UTR-HDFC-2026-9812401',
            'reimbursement_notes' => 'Credited via NEFT to salary account',
        ]);

        $claim->refresh();
        $this->assertEquals('reimbursed', $claim->status);
        $this->assertEquals('UTR-HDFC-2026-9812401', $claim->payment_reference);
        $this->assertNotNull($claim->reimbursed_at);
    }

    public function test_claim_rejection_workflow(): void
    {
        $claim = ExpenseClaim::create([
            'claim_number' => 'CLM-TEST-REJECT',
            'employee_id' => $this->employee->id,
            'title' => 'Unverified Lunch Outlay',
            'claim_date' => now(),
            'total_amount' => 1800.00,
            'status' => 'submitted',
            'created_by_id' => $this->admin->id,
        ]);

        $rejectResponse = $this->actingAs($this->admin)->post(route('finance.expenses.reject', $claim), [
            'rejection_reason' => 'Per diem food expenses require customer meal voucher sign-off according to travel policy.',
        ]);

        $claim->refresh();
        $this->assertEquals('rejected', $claim->status);
        $this->assertStringContainsString('Per diem food expenses require', $claim->rejection_reason);
    }

    public function test_direct_company_operational_expense_workflow(): void
    {
        // 1. Lodge direct company bill without an employee
        $storeResponse = $this->actingAs($this->admin)->post(route('finance.expenses.store'), [
            'is_company_direct' => 1,
            'employee_id' => null,
            'payee_vendor_name' => 'Maharashtra State Electricity Distribution Co.',
            'payment_method' => 'bank_transfer',
            'title' => 'Factory Substation Power Bill - October 2026',
            'claim_date' => now()->format('Y-m-d'),
            'description' => 'HT industrial power tariff for production lines',
            'items' => [
                [
                    'expense_category_id' => $this->travelCategory->id,
                    'expense_date' => now()->format('Y-m-d'),
                    'description' => 'Commercial Electricity Demand Charges',
                    'amount' => 45000.00,
                    'merchant_name' => 'MSEDCL Pune Circle',
                ],
            ],
        ]);

        $claim = ExpenseClaim::where('payee_vendor_name', 'Maharashtra State Electricity Distribution Co.')->first();
        $this->assertNotNull($claim);
        $this->assertTrue($claim->is_company_direct);
        $this->assertNull($claim->employee_id);
        $this->assertEquals('Maharashtra State Electricity Distribution Co.', $claim->claimant_display_name);
        $this->assertEquals(45000.00, (float) $claim->total_amount);

        // 2. View in Ledger Screen
        $ledgerResponse = $this->actingAs($this->admin)->get(route('finance.expenses.index'));
        $ledgerResponse->assertOk();
        $ledgerResponse->assertSee('Company Direct');
        $ledgerResponse->assertSee('Maharashtra State Electricity Distribution Co.');

        // 3. Approve and Disburse
        $this->actingAs($this->admin)->post(route('finance.expenses.approve', $claim), [
            'approved_amount' => 45000.00,
        ]);
        $claim->refresh();
        $this->assertEquals('approved', $claim->status);

        $this->actingAs($this->admin)->post(route('finance.expenses.disburse', $claim), [
            'payment_reference' => 'NEFT-CORP-9921820',
        ]);
        $claim->refresh();
        $this->assertEquals('reimbursed', $claim->status);
        $this->assertEquals('NEFT-CORP-9921820', $claim->payment_reference);
    }

    public function test_independent_expense_and_field_service_with_crosslink(): void
    {
        // 1. Standalone expense claim with no service ticket
        $standaloneClaim = $this->actingAs($this->employeeUser)->post(route('finance.expenses.store'), [
            'employee_id' => $this->employee->id,
            'service_ticket_id' => null,
            'title' => 'Office Stationery & Printing Supplies',
            'claim_date' => now()->format('Y-m-d'),
            'items' => [
                [
                    'expense_category_id' => $this->travelCategory->id,
                    'expense_date' => now()->format('Y-m-d'),
                    'description' => 'A4 Paper reams & ink cartridge',
                    'amount' => 1200.00,
                ],
            ],
        ]);
        $claim = ExpenseClaim::where('title', 'Office Stationery & Printing Supplies')->first();
        $this->assertNotNull($claim);
        $this->assertNull($claim->service_ticket_id);

        // 2. Cross-link verified on service ticket show screen
        $this->assertCount(0, $this->ticket->expenseClaims);

        // Link a new claim to the ticket
        $this->actingAs($this->employeeUser)->post(route('finance.expenses.store'), [
            'employee_id' => $this->employee->id,
            'service_ticket_id' => $this->ticket->id,
            'title' => 'Emergency Spindle Grease Tube Purchase',
            'claim_date' => now()->format('Y-m-d'),
            'items' => [
                [
                    'expense_category_id' => $this->travelCategory->id,
                    'expense_date' => now()->format('Y-m-d'),
                    'description' => 'Kluber Isoflex NBU 15 High Speed Grease',
                    'amount' => 3800.00,
                ],
            ],
        ]);

        $this->ticket->refresh();
        $this->assertCount(1, $this->ticket->expenseClaims);

        $ticketView = $this->actingAs($this->admin)->get(route('services.tickets.show', $this->ticket));
        $ticketView->assertOk();
        $ticketView->assertSee('Linked Field Expenses and Technician Outlays');
        $ticketView->assertSee('Emergency Spindle Grease Tube Purchase');
    }

    public function test_expense_category_administration_crud_and_toggle(): void
    {
        // 1. Create Category via POST
        $storeResponse = $this->actingAs($this->admin)->post(route('finance.expenses.categories.store'), [
            'name' => 'Machinery Lubes & Chemicals',
            'code' => 'EXP-LUBES-99',
            'description' => 'Industrial spindle oils, cutting fluids, and grease',
            'max_limit' => 7500.00,
            'requires_receipt' => 1,
            'is_active' => 1,
        ]);
        $storeResponse->assertRedirect();

        $category = ExpenseCategory::where('code', 'EXP-LUBES-99')->first();
        $this->assertNotNull($category);
        $this->assertEquals('Machinery Lubes & Chemicals', $category->name);
        $this->assertEquals(7500.00, (float) $category->max_limit);
        $this->assertTrue($category->requires_receipt);
        $this->assertTrue($category->is_active);

        // 2. Update Category via PUT
        $updateResponse = $this->actingAs($this->admin)->put(route('finance.expenses.categories.update', $category->id), [
            'name' => 'High Grade Synthetic Lubes & Coolants',
            'code' => 'EXP-LUBES-MOD',
            'description' => 'Updated policy rules for imported synthetic lubricants',
            'max_limit' => 12000.00,
            'requires_receipt' => 1,
            'is_active' => 1,
        ]);
        $updateResponse->assertRedirect();

        $category->refresh();
        $this->assertEquals('High Grade Synthetic Lubes & Coolants', $category->name);
        $this->assertEquals('EXP-LUBES-MOD', $category->code);
        $this->assertEquals(12000.00, (float) $category->max_limit);

        // 3. Toggle Status via PATCH
        $toggleResponse = $this->actingAs($this->admin)->patch(route('finance.expenses.categories.toggle', $category->id));
        $toggleResponse->assertRedirect();
        $category->refresh();
        $this->assertFalse($category->is_active);

        // Toggle back to active
        $this->actingAs($this->admin)->patch(route('finance.expenses.categories.toggle', $category->id));
        $category->refresh();
        $this->assertTrue($category->is_active);
    }

    public function test_approved_payroll_expenses_hook_into_monthly_payroll_reimbursements(): void
    {
        $currentMonth = date('Y-m');

        // 1. Lodge expense claim with disbursement_mode = 'payroll'
        $lodgeResponse = $this->actingAs($this->employeeUser)->post(route('finance.expenses.store'), [
            'employee_id' => $this->employee->id,
            'disbursement_mode' => 'payroll',
            'title' => 'Monthly Client Travel Allowance Reimbursement',
            'claim_date' => date('Y-m-d'),
            'items' => [
                [
                    'expense_category_id' => $this->travelCategory->id,
                    'expense_date' => date('Y-m-d'),
                    'description' => 'Site Visit Cab & Toll Outlays',
                    'amount' => 4500.00,
                ],
            ],
        ]);
        $lodgeResponse->assertRedirect();

        $claim = ExpenseClaim::where('title', 'Monthly Client Travel Allowance Reimbursement')->first();
        $this->assertNotNull($claim);
        $this->assertEquals('payroll', $claim->disbursement_mode);
        $this->assertEquals('submitted', $claim->status);

        // 2. Approve the claim
        $approveResponse = $this->actingAs($this->admin)->post(route('finance.expenses.approve', $claim), [
            'approved_amount' => 4500.00,
        ]);
        $approveResponse->assertRedirect();
        $claim->refresh();
        $this->assertEquals('approved', $claim->status);
        $this->assertEquals(4500.00, (float) $claim->approved_amount);

        // 3. Generate Monthly Payroll for this employee
        $hrmsService = app(HrmsService::class);
        $result = $hrmsService->generateMonthlyPayroll($currentMonth, $this->employee->id, $this->admin);

        $this->assertEquals(1, $result['total_generated']);

        $payroll = Payroll::where('employee_id', $this->employee->id)
            ->where('month', $currentMonth)
            ->first();
        $this->assertNotNull($payroll);

        // Verify that the approved claim was absorbed as non-taxable reimbursement
        $this->assertEquals(4500.00, (float) $payroll->reimbursements);

        // Net salary should equal gross + reimbursements - total deductions
        $expectedNet = round(((float) $payroll->gross_earnings + 4500.00) - (float) $payroll->total_deductions, 2);
        $this->assertEquals($expectedNet, (float) $payroll->net_salary);

        // 4. Verify that the claim status transitioned to 'reimbursed' with payroll reference
        $claim->refresh();
        $this->assertEquals('reimbursed', $claim->status);
        $this->assertEquals("PAYROLL-{$payroll->payroll_code}", $claim->payment_reference);

        // 5. Verify the Payslip PDF renders the non-taxable reimbursement
        $payslipPdfResponse = $this->actingAs($this->admin)->get(route('hrms.payroll.payslip', $payroll->id));
        $payslipPdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', $payslipPdfResponse->headers->get('content-type'));
    }

    public function test_claim_edit_update_and_destroy_crud(): void
    {
        $claim = ExpenseClaim::create([
            'claim_number' => 'CLM-TEST-EDIT-01',
            'employee_id' => $this->employee->id,
            'title' => 'Initial Site Survey Travel Outlay',
            'claim_date' => now()->toDateString(),
            'total_amount' => 1500.00,
            'status' => 'submitted',
            'created_by_id' => $this->employeeUser->id,
        ]);

        $item = ExpenseItem::create([
            'expense_claim_id' => $claim->id,
            'expense_category_id' => $this->travelCategory->id,
            'expense_date' => now()->toDateString(),
            'description' => 'Initial Cab Fare',
            'amount' => 1500.00,
        ]);

        // 1. Visit edit page
        $editResponse = $this->actingAs($this->employeeUser)->get(route('finance.expenses.edit', $claim));
        $editResponse->assertOk();
        $editResponse->assertSee('Edit Expense Claim');
        $editResponse->assertSee('Initial Site Survey Travel Outlay');

        // 2. Update claim
        $updateResponse = $this->actingAs($this->employeeUser)->put(route('finance.expenses.update', $claim), [
            'employee_id' => $this->employee->id,
            'title' => 'Updated Site Survey & Client Meals',
            'claim_date' => now()->toDateString(),
            'items' => [
                [
                    'id' => $item->id,
                    'expense_category_id' => $this->travelCategory->id,
                    'expense_date' => now()->toDateString(),
                    'description' => 'Updated Cab & Toll Fare',
                    'amount' => 1750.00,
                ],
                [
                    'expense_category_id' => $this->lodgingCategory->id,
                    'expense_date' => now()->toDateString(),
                    'description' => 'Client Lunch Meeting',
                    'amount' => 850.00,
                ],
            ],
        ]);

        $updateResponse->assertRedirect(route('finance.expenses.show', $claim->id));

        $claim->refresh();
        $this->assertEquals('Updated Site Survey & Client Meals', $claim->title);
        $this->assertEquals(2600.00, (float) $claim->total_amount);
        $this->assertCount(2, $claim->items);

        // 3. Delete claim
        $deleteResponse = $this->actingAs($this->employeeUser)->delete(route('finance.expenses.destroy', $claim));
        $deleteResponse->assertRedirect(route('finance.expenses.index'));

        $this->assertDatabaseMissing('expense_claims', ['id' => $claim->id]);
        $this->assertDatabaseMissing('expense_items', ['id' => $item->id]);
    }
}
