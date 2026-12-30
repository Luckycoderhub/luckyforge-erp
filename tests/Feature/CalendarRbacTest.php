<?php

namespace Tests\Feature;

use App\Enums\BomStatus;
use App\Enums\PartnerType;
use App\Enums\ProductType;
use App\Enums\Role as RoleEnum;
use App\Enums\SalesOrderStatus;
use App\Models\Bom;
use App\Models\ManufacturingOrder;
use App\Models\Partner;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\PurchaseOrder;
use App\Models\Role;
use App\Models\SalesOrder;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarRbacTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $salesUser;
    private User $prodUser;
    private User $purchasingUser;

    private SalesOrder $salesOrder;
    private ManufacturingOrder $mo;
    private PurchaseOrder $po;
    private ProjectMilestone $milestone;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);

        $this->admin = User::factory()->create([
            'email' => 'admin_test@enterprise.local',
            'role' => RoleEnum::ADMIN,
        ]);
        $this->admin->assignRole('admin');

        $this->salesUser = User::factory()->create([
            'email' => 'sales_test@enterprise.local',
            'role' => RoleEnum::SALES_REP,
        ]);
        $this->salesUser->assignRole('sales_rep');

        $this->prodUser = User::factory()->create([
            'email' => 'prod_test@enterprise.local',
            'role' => RoleEnum::PRODUCTION_MANAGER,
        ]);
        $this->prodUser->assignRole('production_manager');

        $this->purchasingUser = User::factory()->create([
            'email' => 'purchasing_test@enterprise.local',
            'role' => RoleEnum::PURCHASING_OFFICER,
        ]);
        $this->purchasingUser->assignRole('purchasing_officer');

        $uom = UnitOfMeasure::create(['code' => 'PCS', 'name' => 'Pieces', 'symbol' => 'pcs']);
        $whRaw = Warehouse::create(['code' => 'WH-RAW-CAL', 'name' => 'Raw Materials WH']);
        $whFg = Warehouse::create(['code' => 'WH-FG-CAL', 'name' => 'Finished Goods WH']);

        $product = Product::create([
            'sku' => 'CAL-PROD-01',
            'name' => 'Calendar Test Product',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $uom->id,
            'standard_cost' => 50,
            'selling_price' => 100,
        ]);

        $bom = Bom::create([
            'bom_number' => 'BOM-CAL-01',
            'product_id' => $product->id,
            'output_quantity' => 1.0000,
            'status' => BomStatus::APPROVED,
            'is_active' => true,
        ]);

        $customer = Partner::create([
            'partner_number' => 'CUST-CAL-01',
            'name' => 'Calendar Customer Corp',
            'type' => PartnerType::CUSTOMER,
        ]);

        $supplier = Partner::create([
            'partner_number' => 'SUPP-CAL-01',
            'name' => 'Calendar Supplier Ltd',
            'type' => PartnerType::SUPPLIER,
        ]);

        // 1. Sales Order
        $this->salesOrder = SalesOrder::create([
            'so_number' => 'SO-CAL-100',
            'customer_id' => $customer->id,
            'order_date' => now(),
            'delivery_due_date' => now()->addDays(5),
            'status' => SalesOrderStatus::CONFIRMED,
            'total_amount' => 5000,
        ]);

        // 2. Manufacturing Order
        $this->mo = ManufacturingOrder::create([
            'mo_number' => 'MO-CAL-200',
            'bom_id' => $bom->id,
            'product_id' => $product->id,
            'source_warehouse_id' => $whRaw->id,
            'destination_warehouse_id' => $whFg->id,
            'planned_quantity' => 25,
            'planned_start_date' => now()->addDays(1),
            'planned_end_date' => now()->addDays(4),
            'status' => \App\Enums\ManufacturingOrderStatus::CONFIRMED,
        ]);

        // 3. Purchase Order
        $this->po = PurchaseOrder::create([
            'po_number' => 'PO-CAL-300',
            'supplier_id' => $supplier->id,
            'order_date' => now(),
            'expected_delivery_date' => now()->addDays(7),
            'status' => \App\Enums\PurchaseOrderStatus::APPROVED,
            'total_amount' => 3000,
        ]);

        // 4. Project Milestone
        $project = Project::create([
            'project_number' => 'PRJ-CAL-400',
            'name' => 'Calendar Overhaul Project',
            'status' => \App\Enums\ProjectStatus::IN_PROGRESS,
            'start_date' => now(),
        ]);

        $this->milestone = ProjectMilestone::create([
            'project_id' => $project->id,
            'title' => 'Deliver Phase 1',
            'due_date' => now()->addDays(10),
            'is_reached' => false,
        ]);
    }

    public function test_sales_rep_only_sees_sales_events_on_calendar(): void
    {
        $this->actingAs($this->salesUser);

        $response = $this->getJson(route('calendar.events'));
        $response->assertStatus(200);

        $events = $response->json();
        $this->assertNotEmpty($events);

        $domains = collect($events)->pluck('extendedProps.domain')->unique()->all();
        $this->assertEquals(['sales'], $domains);

        $titles = collect($events)->pluck('title')->implode(' ');
        $this->assertStringContainsString('SO-CAL-100', $titles);
        $this->assertStringNotContainsString('MO-CAL-200', $titles);
        $this->assertStringNotContainsString('PO-CAL-300', $titles);
        $this->assertStringNotContainsString('Deliver Phase 1', $titles);
    }

    public function test_production_manager_only_sees_manufacturing_events_on_calendar(): void
    {
        $this->actingAs($this->prodUser);

        $response = $this->getJson(route('calendar.events'));
        $response->assertStatus(200);

        $events = $response->json();
        $this->assertNotEmpty($events);

        $domains = collect($events)->pluck('extendedProps.domain')->unique()->all();
        $this->assertEquals(['manufacturing'], $domains);

        $titles = collect($events)->pluck('title')->implode(' ');
        $this->assertStringContainsString('MO-CAL-200', $titles);
        $this->assertStringNotContainsString('SO-CAL-100', $titles);
        $this->assertStringNotContainsString('PO-CAL-300', $titles);
    }

    public function test_purchasing_officer_only_sees_po_events_on_calendar(): void
    {
        $this->actingAs($this->purchasingUser);

        $response = $this->getJson(route('calendar.events'));
        $response->assertStatus(200);

        $events = $response->json();
        $this->assertNotEmpty($events);

        $domains = collect($events)->pluck('extendedProps.domain')->unique()->all();
        $this->assertEquals(['purchasing'], $domains);

        $titles = collect($events)->pluck('title')->implode(' ');
        $this->assertStringContainsString('PO-CAL-300', $titles);
        $this->assertStringNotContainsString('SO-CAL-100', $titles);
        $this->assertStringNotContainsString('MO-CAL-200', $titles);
    }

    public function test_admin_sees_all_events_across_all_domains(): void
    {
        $this->actingAs($this->admin);

        $response = $this->getJson(route('calendar.events'));
        $response->assertStatus(200);

        $events = $response->json();
        $domains = collect($events)->pluck('extendedProps.domain')->unique()->sort()->values()->all();

        $this->assertContains('sales', $domains);
        $this->assertContains('manufacturing', $domains);
        $this->assertContains('purchasing', $domains);
        $this->assertContains('projects', $domains);
    }

    public function test_calendar_page_only_renders_permitted_filter_checkboxes(): void
    {
        // Sales Rep should see Sales filter but NOT Work Orders or PO filter
        $this->actingAs($this->salesUser);

        $response = $this->get(route('calendar.index'));
        $response->assertStatus(200);
        $response->assertSee('id="filter-sales"', false);
        $response->assertDontSee('id="filter-manufacturing"', false);
        $response->assertDontSee('id="filter-purchasing"', false);
        $response->assertDontSee('id="filter-projects"', false);

        // Admin should see all 4 filters
        $this->actingAs($this->admin);

        $adminResponse = $this->get(route('calendar.index'));
        $adminResponse->assertStatus(200);
        $adminResponse->assertSee('id="filter-manufacturing"', false);
        $adminResponse->assertSee('id="filter-sales"', false);
        $adminResponse->assertSee('id="filter-purchasing"', false);
        $adminResponse->assertSee('id="filter-projects"', false);
    }

    public function test_live_permission_toggle_instantly_updates_calendar_feed(): void
    {
        // 1. Production Manager initially cannot see Sales data
        $this->actingAs($this->prodUser);

        $response1 = $this->getJson(route('calendar.events'));
        $this->assertStringNotContainsString('SO-CAL-100', collect($response1->json())->pluck('title')->implode(' '));

        // 2. Admin grants 'sales.view' permission to production_manager role live via role toggle
        $salesPerm = Permission::where('slug', 'sales.view')->first();
        $prodRole = Role::where('slug', 'production_manager')->first();

        $this->actingAs($this->admin);
        $toggleResponse = $this->postJson(route('admin.roles.toggle'), [
            'role_id' => $prodRole->id,
            'permission_id' => $salesPerm->id,
            'assigned' => true,
        ]);
        $toggleResponse->assertStatus(200);

        // 3. Production Manager immediately ("live") sees both manufacturing and sales data on calendar!
        $this->actingAs($this->prodUser);

        $response2 = $this->getJson(route('calendar.events'));
        $titles = collect($response2->json())->pluck('title')->implode(' ');

        $this->assertStringContainsString('MO-CAL-200', $titles);
        $this->assertStringContainsString('SO-CAL-100', $titles);
        $this->assertStringNotContainsString('PO-CAL-300', $titles);

        // 4. Admin revokes 'sales.view' permission from production_manager
        $this->actingAs($this->admin);
        $this->postJson(route('admin.roles.toggle'), [
            'role_id' => $prodRole->id,
            'permission_id' => $salesPerm->id,
            'assigned' => false,
        ])->assertStatus(200);

        // 5. Production Manager immediately loses access to sales events on calendar
        $this->actingAs($this->prodUser);
        $response3 = $this->getJson(route('calendar.events'));
        $titlesAfterRevoke = collect($response3->json())->pluck('title')->implode(' ');

        $this->assertStringContainsString('MO-CAL-200', $titlesAfterRevoke);
        $this->assertStringNotContainsString('SO-CAL-100', $titlesAfterRevoke);
    }
}
