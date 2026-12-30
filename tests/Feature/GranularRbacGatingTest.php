<?php

namespace Tests\Feature;

use App\Enums\DeliveryNoteStatus;
use App\Enums\PartnerType;
use App\Enums\ProductType;
use App\Enums\SalesOrderStatus;
use App\Models\DeliveryNote;
use App\Models\Partner;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Project;
use App\Models\PurchaseOrder;
use App\Models\Role;
use App\Models\SalesOrder;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GranularRbacGatingTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $unauthorizedUser;
    protected Warehouse $warehouse;
    protected Partner $customer;
    protected Partner $supplier;
    protected Product $product;
    protected UnitOfMeasure $uom;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);

        $this->admin = User::factory()->create([
            'email' => 'admin_test@erp.local',
            'role' => \App\Enums\Role::ADMIN,
        ]);
        $this->admin->roles()->attach(Role::where('slug', 'admin')->first());

        $this->unauthorizedUser = User::factory()->create([
            'email' => 'unauth_user@erp.local',
            'role' => \App\Enums\Role::SECURITY_GUARD,
        ]);

        $this->uom = UnitOfMeasure::create(['code' => 'PCS', 'name' => 'Pieces', 'symbol' => 'pcs']);
        $this->warehouse = Warehouse::create(['code' => 'WH-TEST-01', 'name' => 'Test Central Depot', 'is_active' => true]);
        WarehouseLocation::create([
            'warehouse_id' => $this->warehouse->id,
            'code' => 'BIN-01-A',
            'is_active' => true,
        ]);

        $this->customer = Partner::create([
            'partner_number' => 'CUST-TEST-01',
            'name' => 'Test Customer LLC',
            'type' => PartnerType::CUSTOMER,
        ]);

        $this->supplier = Partner::create([
            'partner_number' => 'SUPP-TEST-01',
            'name' => 'Test Supplier Inc',
            'type' => PartnerType::SUPPLIER,
        ]);

        $this->product = Product::create([
            'sku' => 'PROD-TEST-01',
            'name' => 'Test Standard Component',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $this->uom->id,
            'standard_cost' => 50.00,
            'selling_price' => 100.00,
            'is_active' => true,
        ]);
    }

    public function test_sales_order_creation_rbac_and_button_gating(): void
    {
        // Create a custom sales rep role that only has sales.order.view
        $viewPerm = Permission::where('slug', 'sales.order.view')->first();
        $restrictedRole = Role::create([
            'slug' => 'sales-viewer-only',
            'name' => 'Sales Viewer Only',
            'color' => 'blue',
        ]);
        $restrictedRole->permissions()->attach($viewPerm);

        $salesUser = User::factory()->create([
            'email' => 'sales_view_only@erp.local',
            'role' => \App\Enums\Role::SALES_REP,
        ]);
        $salesUser->roles()->attach($restrictedRole);

        // 1. User with view-only cannot see "Create Sales Order" button
        $res = $this->actingAs($salesUser)->get(route('sales.orders.index'));
        $res->assertStatus(200);
        $res->assertDontSee('Create Sales Order');

        // 2. User without sales.order.create permission receives 403 on mutation POST /sales/orders
        $postRes = $this->actingAs($salesUser)->post(route('sales.orders.store'), [
            'so_number' => 'SO-BLOCKED-01',
            'customer_id' => $this->customer->id,
            'order_date' => now()->toDateString(),
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 100],
            ],
        ]);
        $postRes->assertStatus(403);

        // 3. User with permission can see "Create Sales Order" button
        $createPerm = Permission::where('slug', 'sales.order.create')->first();
        $restrictedRole->permissions()->attach($createPerm);
        $salesUser->load('roles.permissions');

        $resAllowed = $this->actingAs($salesUser)->get(route('sales.orders.index'));
        $resAllowed->assertStatus(200);
        $resAllowed->assertSee('Create Sales Order');
    }

    public function test_sales_order_confirmation_rbac_gate(): void
    {
        $order = SalesOrder::create([
            'so_number' => 'SO-TEST-CONF-01',
            'customer_id' => $this->customer->id,
            'order_date' => now(),
            'status' => SalesOrderStatus::DRAFT,
            'total_amount' => 100.00,
        ]);

        $salesRole = Role::create([
            'slug' => 'sales-no-confirm',
            'name' => 'Sales No Confirm',
            'color' => 'blue',
        ]);
        $salesUser = User::factory()->create([
            'email' => 'sales_no_conf@erp.local',
            'role' => \App\Enums\Role::SALES_REP,
        ]);
        $salesUser->roles()->attach($salesRole);

        // User without sales.order.confirm blocked with 403
        $res = $this->actingAs($salesUser)->post(route('sales.orders.confirm', $order->id), [
            'warehouse_id' => $this->warehouse->id,
        ]);
        $res->assertStatus(403);

        // User with permission passes gate
        $confirmPerm = Permission::where('slug', 'sales.order.confirm')->first();
        $salesRole->permissions()->attach($confirmPerm);
        $salesUser->load('roles.permissions');

        $resAllowed = $this->actingAs($salesUser)->post(route('sales.orders.confirm', $order->id), [
            'warehouse_id' => $this->warehouse->id,
        ]);
        $resAllowed->assertStatus(302); // Redirect back on confirmation
    }

    public function test_gate_pass_verification_rbac_gate(): void
    {
        $order = SalesOrder::create([
            'so_number' => 'SO-TEST-GP-01',
            'customer_id' => $this->customer->id,
            'order_date' => now(),
            'status' => SalesOrderStatus::CONFIRMED,
            'total_amount' => 100.00,
        ]);

        $delivery = DeliveryNote::create([
            'delivery_number' => 'DN-TEST-01',
            'sales_order_id' => $order->id,
            'warehouse_id' => $this->warehouse->id,
            'delivery_date' => now(),
            'status' => DeliveryNoteStatus::DISPATCHED,
        ]);

        $guardRole = Role::create([
            'slug' => 'guard-restricted',
            'name' => 'Restricted Guard',
            'color' => 'slate',
        ]);
        $guardUser = User::factory()->create([
            'email' => 'guard_unauth@erp.local',
            'role' => \App\Enums\Role::SECURITY_GUARD,
        ]);
        $guardUser->roles()->attach($guardRole);

        // Unauthorized user receives 403
        $res = $this->actingAs($guardUser)->post(route('logistics.gate-pass.verify', $delivery->id), [
            'driver_name' => 'John Driver',
        ]);
        $res->assertStatus(403);

        // User with deliveries.gate_pass.verify permission can verify
        $gatePassPerm = Permission::where('slug', 'deliveries.gate_pass.verify')->first();
        $guardRole->permissions()->attach($gatePassPerm);
        $guardUser->load('roles.permissions');

        $resAllowed = $this->actingAs($guardUser)->post(route('logistics.gate-pass.verify', $delivery->id), [
            'driver_name' => 'John Driver',
        ]);
        $resAllowed->assertStatus(302);
        $this->assertNotNull($delivery->fresh()->gate_exited_at);
    }

    public function test_purchasing_orders_and_receipts_rbac_gates(): void
    {
        // 1. PO creation blocked
        $resPo = $this->actingAs($this->unauthorizedUser)->post(route('purchasing.orders.store'), [
            'po_number' => 'PO-TEST-01',
            'supplier_id' => $this->supplier->id,
            'order_date' => now()->toDateString(),
            'items' => [
                ['product_id' => $this->product->id, 'ordered_quantity' => 10, 'unit_price' => 50],
            ],
        ]);
        $resPo->assertStatus(403);

        $po = PurchaseOrder::create([
            'po_number' => 'PO-TEST-APPR-01',
            'supplier_id' => $this->supplier->id,
            'order_date' => now(),
            'status' => 'draft',
            'total_amount' => 500.00,
        ]);

        // 2. PO approve blocked
        $resApprove = $this->actingAs($this->unauthorizedUser)->post(route('purchasing.orders.approve', $po->id));
        $resApprove->assertStatus(403);

        // 3. GRN intake blocked without purchasing.receipt.process
        $resGrn = $this->actingAs($this->unauthorizedUser)->post(route('purchasing.receipts.store', $po->id), [
            'grn_number' => 'GRN-TEST-01',
            'warehouse_id' => $this->warehouse->id,
            'received_date' => now()->toDateString(),
            'items' => [],
        ]);
        $resGrn->assertStatus(403);
    }

    public function test_project_tasks_and_expenses_rbac_gates(): void
    {
        $project = Project::create([
            'project_number' => 'PRJ-TEST-01',
            'name' => 'Internal Factory Re-tooling',
            'status' => 'planning',
            'budget' => 50000.00,
        ]);

        $projectRole = Role::create([
            'slug' => 'pm-restricted',
            'name' => 'Restricted Project Role',
            'color' => 'indigo',
        ]);
        $pmUser = User::factory()->create([
            'email' => 'pm_restricted@erp.local',
            'role' => \App\Enums\Role::PROJECT_MANAGER,
        ]);
        $pmUser->roles()->attach($projectRole);

        // 1. Task store blocked without projects.manage
        $resTask = $this->actingAs($pmUser)->post(route('projects.tasks.store', $project->id), [
            'title' => 'Assemble Chassis Frame',
            'priority' => 'high',
        ]);
        $resTask->assertStatus(403);

        // 2. Expense store blocked without projects.expense.log
        $resExpense = $this->actingAs($pmUser)->post(route('projects.expenses.store', $project->id), [
            'description' => 'Drill bits replacement',
            'amount' => 120.00,
            'expense_date' => now()->toDateString(),
        ]);
        $resExpense->assertStatus(403);

        // 3. User with projects.expense.log can log expense
        $expPerm = Permission::where('slug', 'projects.expense.log')->first();
        $projectRole->permissions()->attach($expPerm);
        $pmUser->load('roles.permissions');

        $resAllowed = $this->actingAs($pmUser)->post(route('projects.expenses.store', $project->id), [
            'description' => 'Drill bits replacement',
            'amount' => 120.00,
            'expense_date' => now()->toDateString(),
        ]);
        $resAllowed->assertStatus(302);
    }

    public function test_inventory_adjustments_and_transfers_rbac_gates(): void
    {
        // 1. Adjustment blocked without inventory.adjust
        $resAdj = $this->actingAs($this->unauthorizedUser)->post(route('inventory.adjustments.store'), [
            'warehouse_id' => $this->warehouse->id,
            'product_id' => $this->product->id,
            'direction' => 'in',
            'quantity' => 5,
            'notes' => 'Cycle count surplus',
        ]);
        $resAdj->assertStatus(403);

        // 2. Internal transfer blocked without inventory.transfer
        $resTransfer = $this->actingAs($this->unauthorizedUser)->post(route('inventory.transfers.store'), [
            'warehouse_id' => $this->warehouse->id,
            'product_id' => $this->product->id,
            'source_location_id' => 1,
            'destination_location_id' => 1,
            'quantity' => 2,
        ]);
        $resTransfer->assertStatus(403);
    }

    public function test_master_data_products_rbac_gates(): void
    {
        // 1. Non-admin blocked from creating master data product
        $resProd = $this->actingAs($this->unauthorizedUser)->post(route('master-data.products.store'), [
            'sku' => 'PROD-RBAC-NEW',
            'name' => 'RBAC Test New Product',
            'type' => ProductType::FINISHED_GOODS->value,
            'unit_of_measure_id' => $this->uom->id,
            'standard_cost' => 20,
            'selling_price' => 45,
        ]);
        $resProd->assertStatus(403);

        // 2. Admin can create product
        $resAllowed = $this->actingAs($this->admin)->post(route('master-data.products.store'), [
            'sku' => 'PROD-RBAC-NEW',
            'name' => 'RBAC Test New Product',
            'type' => ProductType::FINISHED_GOODS->value,
            'unit_of_measure_id' => $this->uom->id,
            'standard_cost' => 20,
            'selling_price' => 45,
        ]);
        $resAllowed->assertStatus(302);
    }

    public function test_admin_sidebar_studio_rbac_gates(): void
    {
        // Non-admin receives 403
        $res = $this->actingAs($this->unauthorizedUser)->post(route('admin.sidebar.store'), [
            'label' => 'Unauthorized Item',
            'route' => 'dashboard',
            'section_label' => 'Security',
            'icon' => 'home',
        ]);
        $res->assertStatus(403);

        // Admin succeeds
        $resAdmin = $this->actingAs($this->admin)->post(route('admin.sidebar.store'), [
            'label' => 'Authorized Item',
            'route' => 'dashboard',
            'section_label' => 'Security',
            'icon' => 'home',
        ]);
        $resAdmin->assertStatus(302);
    }
}
