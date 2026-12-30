<?php

namespace Tests\Feature;

use App\Enums\PartnerType;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\ExpenseCategory;
use App\Models\ExpenseClaim;
use App\Models\ExpenseItem;
use App\Models\Partner;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseBatchPayoutTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Employee $employee;
    private Partner $vendor;
    private ExpenseCategory $travelCat;
    private ExpenseCategory $vendorCat;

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

        $dept = Department::create(['name' => 'Field Engineering', 'code' => 'ENG', 'is_active' => true]);
        $desig = Designation::create([
            'department_id' => $dept->id,
            'name' => 'Service Engineer',
            'code' => 'SE',
            'is_active' => true,
        ]);

        $empUser = User::factory()->create([
            'name' => 'Sanjay Verma',
            'email' => 'sanjay.verma@erp.test',
            'role' => 'inventory_clerk',
        ]);
        $this->employee = Employee::create([
            'user_id' => $empUser->id,
            'department_id' => $dept->id,
            'designation_id' => $desig->id,
            'employee_code' => 'EMP-EXP-01',
            'first_name' => 'Sanjay',
            'last_name' => 'Verma',
            'email' => 'sanjay.verma@erp.test',
            'status' => 'active',
            'date_of_joining' => now()->subMonths(10),
            'bank_name' => 'HDFC Bank',
            'bank_account_number' => '50100234567890',
            'bank_ifsc_code' => 'HDFC0001234',
        ]);

        $this->vendor = Partner::create([
            'partner_number' => 'VND-2026-0001',
            'name' => 'Apex Tooling Solutions Ltd',
            'type' => PartnerType::SUPPLIER->value,
            'email' => 'accounts@apextools.test',
            'phone' => '+91 20 2747 1122',
            'is_active' => true,
        ]);

        $this->travelCat = ExpenseCategory::create([
            'name' => 'Client Site Travel & Fuel',
            'code' => 'TRAV-FUEL',
            'description' => 'Field travel allowances, toll gates and cab receipts',
            'is_active' => true,
        ]);

        $this->vendorCat = ExpenseCategory::create([
            'name' => 'Shopfloor Tools & Consumables',
            'code' => 'TOOLS-CONS',
            'description' => 'Direct vendor purchase of hand tools, bits and consumables',
            'is_active' => true,
        ]);
    }

    public function test_can_manage_expense_category_lifecycle(): void
    {
        // 1. Create category
        $createRes = $this->actingAs($this->admin)
            ->from(route('finance.expenses.index'))
            ->post(route('finance.expenses.categories.store'), [
                'name' => 'Conference & Training',
                'code' => 'CONF-TRN',
                'description' => 'Technical seminars and certifications',
                'is_active' => '1',
            ]);
        $createRes->assertRedirect(route('finance.expenses.index'));
        $this->assertDatabaseHas('expense_categories', ['code' => 'CONF-TRN']);

        $category = ExpenseCategory::where('code', 'CONF-TRN')->first();

        // 2. Update category
        $updateRes = $this->actingAs($this->admin)
            ->from(route('finance.expenses.index'))
            ->put(route('finance.expenses.categories.update', $category->id), [
                'name' => 'Conference & Skill Certifications',
                'code' => 'CONF-CERT',
                'description' => 'Updated description for technical courses',
                'is_active' => '1',
            ]);
        $updateRes->assertRedirect(route('finance.expenses.index'));
        $this->assertDatabaseHas('expense_categories', [
            'id' => $category->id,
            'name' => 'Conference & Skill Certifications',
            'code' => 'CONF-CERT',
        ]);

        // 3. Toggle category
        $toggleRes = $this->actingAs($this->admin)
            ->from(route('finance.expenses.index'))
            ->patch(route('finance.expenses.categories.toggle', $category->id));
        $toggleRes->assertRedirect(route('finance.expenses.index'));
        $category->refresh();
        $this->assertFalse((bool)$category->is_active);

        // 4. Delete unused category
        $delRes = $this->actingAs($this->admin)
            ->from(route('finance.expenses.index'))
            ->delete(route('finance.expenses.categories.destroy', $category->id));
        $delRes->assertRedirect(route('finance.expenses.index'));
        $this->assertDatabaseMissing('expense_categories', ['id' => $category->id]);
    }

    public function test_cannot_delete_category_linked_to_existing_expense_items(): void
    {
        $claim = ExpenseClaim::create([
            'claim_number' => 'EXP-PROTECT-01',
            'employee_id' => $this->employee->id,
            'title' => 'Client Visit to Chakan',
            'claim_date' => now()->toDateString(),
            'status' => 'draft',
            'disbursement_mode' => 'reimbursement',
            'total_amount' => 1500.00,
            'created_by_id' => $this->admin->id,
        ]);

        ExpenseItem::create([
            'expense_claim_id' => $claim->id,
            'expense_category_id' => $this->travelCat->id,
            'expense_date' => now()->toDateString(),
            'amount' => 1500.00,
            'description' => 'Cab fare and highway tolls',
        ]);

        $response = $this->actingAs($this->admin)
            ->from(route('finance.expenses.index'))
            ->delete(route('finance.expenses.categories.destroy', $this->travelCat->id));

        $response->assertRedirect(route('finance.expenses.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('expense_categories', ['id' => $this->travelCat->id]);
    }

    public function test_can_export_bank_payout_batch_csv_for_approved_expenses(): void
    {
        // 1. Approved employee reimbursement claim
        $empClaim = ExpenseClaim::create([
            'claim_number' => 'EXP-BATCH-EMP-01',
            'employee_id' => $this->employee->id,
            'title' => 'Field Travel Claims - Week 42',
            'claim_date' => now()->toDateString(),
            'status' => 'approved',
            'disbursement_mode' => 'reimbursement',
            'total_amount' => 4250.00,
            'approved_at' => now(),
            'approved_by_id' => $this->admin->id,
            'created_by_id' => $this->admin->id,
        ]);

        ExpenseItem::create([
            'expense_claim_id' => $empClaim->id,
            'expense_category_id' => $this->travelCat->id,
            'expense_date' => now()->toDateString(),
            'amount' => 4250.00,
            'description' => 'Travel expenses to client site',
        ]);

        // 2. Approved direct company vendor bill
        $vendorClaim = ExpenseClaim::create([
            'claim_number' => 'EXP-BATCH-VND-01',
            'is_company_direct' => true,
            'payee_vendor_name' => 'Apex Tooling Solutions Ltd',
            'title' => 'Direct Tooling Invoice #APX-994',
            'claim_date' => now()->toDateString(),
            'status' => 'approved',
            'disbursement_mode' => 'direct_company',
            'total_amount' => 18750.00,
            'approved_at' => now(),
            'approved_by_id' => $this->admin->id,
            'created_by_id' => $this->admin->id,
        ]);

        ExpenseItem::create([
            'expense_claim_id' => $vendorClaim->id,
            'expense_category_id' => $this->vendorCat->id,
            'expense_date' => now()->toDateString(),
            'amount' => 18750.00,
            'description' => 'Replacement carbide milling cutters',
        ]);

        // 3. Draft claim (should NOT be in payout export)
        ExpenseClaim::create([
            'claim_number' => 'EXP-DRAFT-IGNORE',
            'employee_id' => $this->employee->id,
            'title' => 'Unapproved draft',
            'claim_date' => now()->toDateString(),
            'status' => 'draft',
            'disbursement_mode' => 'reimbursement',
            'total_amount' => 999.00,
            'created_by_id' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->get(route('finance.expenses.payout-batch'));

        $response->assertOk();
        $this->assertEquals('text/csv; charset=UTF-8', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment; filename="bank_payout_batch_', $response->headers->get('Content-Disposition'));

        $csvContent = $response->streamedContent();

        // Check CSV headers
        $this->assertStringContainsString('Batch Reference', $csvContent);
        $this->assertStringContainsString('Claim Number', $csvContent);
        $this->assertStringContainsString('Beneficiary Name', $csvContent);
        $this->assertStringContainsString('Bank Name', $csvContent);
        $this->assertStringContainsString('Account Number', $csvContent);
        $this->assertStringContainsString('IFSC Code', $csvContent);
        $this->assertStringContainsString('Amount (INR)', $csvContent);

        // Check employee claim row
        $this->assertStringContainsString('EXP-BATCH-EMP-01', $csvContent);
        $this->assertStringContainsString('Sanjay Verma', $csvContent);
        $this->assertStringContainsString('HDFC Bank', $csvContent);
        $this->assertStringContainsString('50100234567890', $csvContent);
        $this->assertStringContainsString('HDFC0001234', $csvContent);
        $this->assertStringContainsString('4250.00', $csvContent);

        // Check vendor claim row
        $this->assertStringContainsString('EXP-BATCH-VND-01', $csvContent);
        $this->assertStringContainsString('Apex Tooling Solutions Ltd', $csvContent);
        $this->assertStringContainsString('18750.00', $csvContent);

        // Draft should not be exported
        $this->assertStringNotContainsString('EXP-DRAFT-IGNORE', $csvContent);
    }
}
