<?php

namespace Tests\Feature;

use App\Enums\LeadActivityType;
use App\Enums\LeadPriority;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\PartnerType;
use App\Enums\SalesOrderStatus;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Partner;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\TaxRate;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarrantyPlan;
use App\Services\CrmService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrmModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $salesRep;
    private User $purchasingUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Admin Boss',
            'email' => 'admin@erp.test',
            'role' => 'admin',
        ]);

        $this->salesRep = User::factory()->create([
            'name' => 'Sarah Closer',
            'email' => 'sarah@erp.test',
            'role' => 'sales_rep',
        ]);

        $this->purchasingUser = User::factory()->create([
            'name' => 'Peter Buyer',
            'email' => 'peter@erp.test',
            'role' => 'purchasing_officer',
        ]);
    }

    public function test_sales_rep_and_admin_can_access_crm_dashboard(): void
    {
        $response = $this->actingAs($this->salesRep)->get(route('crm.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Enterprise CRM Performance Bento');
        $response->assertSee('Sales Representative Performance Leaderboard');

        // Unauthorized user is blocked
        $blocked = $this->actingAs($this->purchasingUser)->get(route('crm.dashboard'));
        $blocked->assertStatus(403);
    }

    public function test_leads_directory_create_and_edit_screens_render_successfully(): void
    {
        $lead = Lead::create([
            'company_name' => 'Acme Test Corp',
            'contact_name' => 'John Doe',
            'status' => LeadStatus::NEW,
            'priority' => LeadPriority::MEDIUM,
            'estimated_value' => 15000.00,
            'probability_percent' => 50,
            'created_by_id' => $this->salesRep->id,
            'assigned_to_id' => $this->salesRep->id,
        ]);

        // 1. Leads Index
        $indexResponse = $this->actingAs($this->salesRep)->get(route('crm.leads.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('Acme Test Corp');
        $indexResponse->assertSee($lead->lead_number);
        $indexResponse->assertSee('x-collapse', false);
        $indexResponse->assertSee('Apply Filters');
        $indexResponse->assertSee('id="lead-search"', false);

        // 2. Leads Create
        $createResponse = $this->actingAs($this->salesRep)->get(route('crm.leads.create'));
        $createResponse->assertStatus(200);
        $createResponse->assertSee('Capture New Prospect / Lead');

        // 3. Leads Edit
        $editResponse = $this->actingAs($this->salesRep)->get(route('crm.leads.edit', $lead->id));
        $editResponse->assertStatus(200);
        $editResponse->assertSee('Acme Test Corp');
    }

    public function test_crm_pipeline_kanban_renders_with_stages(): void
    {
        // Seed leads in various stages
        Lead::create([
            'company_name' => 'Tech Corp',
            'contact_name' => 'Alice Tech',
            'status' => LeadStatus::NEW,
            'priority' => LeadPriority::HIGH,
            'estimated_value' => 50000.00,
            'probability_percent' => 20,
            'created_by_id' => $this->salesRep->id,
            'assigned_to_id' => $this->salesRep->id,
        ]);

        Lead::create([
            'company_name' => 'Global Logistics',
            'contact_name' => 'Bob Freight',
            'status' => LeadStatus::PROPOSAL_SENT,
            'priority' => LeadPriority::URGENT,
            'estimated_value' => 120000.00,
            'probability_percent' => 70,
            'created_by_id' => $this->salesRep->id,
            'assigned_to_id' => $this->salesRep->id,
        ]);

        $response = $this->actingAs($this->salesRep)->get(route('crm.pipeline'));
        $response->assertStatus(200);
        $response->assertSee('Tech Corp');
        $response->assertSee('Global Logistics');
        $response->assertSee('Stage Value:');
    }

    public function test_can_create_lead_with_auto_generated_lead_number_and_activity(): void
    {
        $payload = [
            'company_name' => 'Modern Furniture Ltd',
            'contact_name' => 'Rajesh Sharma',
            'email' => 'rajesh@modernfurn.com',
            'phone' => '+91 9988776655',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'source' => 'website',
            'status' => 'new',
            'priority' => 'high',
            'estimated_value' => 85000.00,
            'probability_percent' => 40,
            'expected_close_date' => now()->addDays(20)->toDateString(),
            'assigned_to_id' => $this->salesRep->id,
            'notes' => 'Looking for modular executive desks in bulk.',
        ];

        $response = $this->actingAs($this->salesRep)->post(route('crm.leads.store'), $payload);

        $lead = Lead::where('company_name', 'Modern Furniture Ltd')->first();
        $this->assertNotNull($lead);
        $this->assertStringStartsWith('LEAD-', $lead->lead_number);
        $this->assertEquals(85000.00, (float) $lead->estimated_value);
        $this->assertEquals(34000.00, $lead->weighted_value); // 85000 * 40%

        // Check initial activity record
        $activity = LeadActivity::where('lead_id', $lead->id)->first();
        $this->assertNotNull($activity);
        $this->assertEquals(LeadActivityType::NOTE, $activity->activity_type);

        $response->assertRedirect(route('crm.leads.show', $lead->id));
    }

    public function test_drag_and_drop_stage_update_logs_transition_activity(): void
    {
        $lead = Lead::create([
            'company_name' => 'Solar Energy Co',
            'contact_name' => 'Sunil Verma',
            'status' => LeadStatus::NEW,
            'priority' => LeadPriority::MEDIUM,
            'estimated_value' => 200000.00,
            'probability_percent' => 30,
            'created_by_id' => $this->salesRep->id,
            'assigned_to_id' => $this->salesRep->id,
        ]);

        $response = $this->actingAs($this->salesRep)->patchJson(route('crm.leads.update-stage', $lead->id), [
            'status' => 'qualified',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $lead->refresh();
        $this->assertEquals(LeadStatus::QUALIFIED, $lead->status);

        // Verify transition activity was automatically recorded
        $transitionActivity = LeadActivity::where('lead_id', $lead->id)
            ->where('activity_type', LeadActivityType::STAGE_CHANGE)
            ->first();

        $this->assertNotNull($transitionActivity);
        $this->assertStringContainsString("Stage transitioned from 'New Lead' to 'Qualified Opportunity'", $transitionActivity->description);
    }

    public function test_closed_lost_stage_captures_lost_reason(): void
    {
        $lead = Lead::create([
            'company_name' => 'Auto Parts Inc',
            'contact_name' => 'Pooja Nair',
            'status' => LeadStatus::PROPOSAL_SENT,
            'priority' => LeadPriority::HIGH,
            'estimated_value' => 75000.00,
            'probability_percent' => 50,
            'created_by_id' => $this->salesRep->id,
            'assigned_to_id' => $this->salesRep->id,
        ]);

        $response = $this->actingAs($this->salesRep)->patchJson(route('crm.leads.update-stage', $lead->id), [
            'status' => 'lost',
            'lost_reason' => 'Client chose local vendor due to shorter lead times',
        ]);

        $response->assertStatus(200);

        $lead->refresh();
        $this->assertEquals(LeadStatus::LOST, $lead->status);
        $this->assertEquals('Client chose local vendor due to shorter lead times', $lead->lost_reason);
    }

    public function test_one_click_conversion_creates_partner_and_sales_order(): void
    {
        $lead = Lead::create([
            'company_name' => 'Delta Aerospace Pvt Ltd',
            'contact_name' => 'Captain Vikram',
            'email' => 'vikram@deltaaero.com',
            'phone' => '+91 91234 56789',
            'city' => 'Hyderabad',
            'state' => 'Telangana',
            'status' => LeadStatus::PROPOSAL_SENT,
            'priority' => LeadPriority::URGENT,
            'estimated_value' => 350000.00,
            'probability_percent' => 90,
            'expected_close_date' => now()->addDays(10)->toDateString(),
            'created_by_id' => $this->salesRep->id,
            'assigned_to_id' => $this->salesRep->id,
            'notes' => 'Custom titanium components supply contract.',
        ]);

        $response = $this->actingAs($this->salesRep)->post(route('crm.leads.convert', $lead->id));

        $lead->refresh();

        // 1. Lead must be marked WON with conversion timestamp
        $this->assertEquals(LeadStatus::WON, $lead->status);
        $this->assertNotNull($lead->converted_at);
        $this->assertNotNull($lead->converted_partner_id);
        $this->assertNotNull($lead->converted_sales_order_id);

        // 2. Partner (Customer) must exist
        $partner = Partner::find($lead->converted_partner_id);
        $this->assertNotNull($partner);
        $this->assertEquals('Delta Aerospace Pvt Ltd', $partner->name);
        $this->assertEquals(PartnerType::CUSTOMER, $partner->type);
        $this->assertEquals('vikram@deltaaero.com', $partner->email);

        // 3. Sales Order must be initialized in Draft
        $salesOrder = SalesOrder::find($lead->converted_sales_order_id);
        $this->assertNotNull($salesOrder);
        $this->assertEquals($partner->id, $salesOrder->customer_id);
        $this->assertEquals(SalesOrderStatus::DRAFT, $salesOrder->status);
        $this->assertEquals(350000.00, (float) $salesOrder->total_amount);
        $this->assertStringStartsWith('SO-', $salesOrder->so_number);

        // 4. Activity log of conversion
        $this->assertTrue(
            LeadActivity::where('lead_id', $lead->id)
                ->where('description', 'like', '%converted into Customer%')
                ->exists()
        );

        // 5. Response redirects to the created Sales Order page
        $response->assertRedirect(route('sales.orders.show', $salesOrder->id));
    }

    public function test_can_log_commercial_activity_to_timeline(): void
    {
        $lead = Lead::create([
            'company_name' => 'Metro Real Estate',
            'contact_name' => 'Anita Desai',
            'status' => LeadStatus::NEW,
            'priority' => LeadPriority::MEDIUM,
            'estimated_value' => 45000.00,
            'probability_percent' => 30,
            'created_by_id' => $this->salesRep->id,
            'assigned_to_id' => $this->salesRep->id,
        ]);

        $response = $this->actingAs($this->salesRep)->post(route('crm.leads.activities.store', $lead->id), [
            'activity_type' => 'call',
            'description' => 'Discussed initial site requirements and furnished brochure.',
            'scheduled_at' => now()->addDays(3)->toDateString(),
        ]);

        $response->assertRedirect(route('crm.leads.show', $lead->id));

        $this->assertDatabaseHas('lead_activities', [
            'lead_id' => $lead->id,
            'activity_type' => 'call',
            'description' => 'Discussed initial site requirements and furnished brochure.',
        ]);
    }

    public function test_bento_dashboard_calculates_leaderboard_rankings(): void
    {
        $rep2 = User::factory()->create([
            'name' => 'Dave Achiever',
            'email' => 'dave@erp.test',
            'role' => 'sales_rep',
        ]);

        // Rep 1 wins 100k
        Lead::create([
            'company_name' => 'Client A',
            'contact_name' => 'A',
            'status' => LeadStatus::WON,
            'priority' => LeadPriority::HIGH,
            'estimated_value' => 100000.00,
            'probability_percent' => 100,
            'created_by_id' => $this->salesRep->id,
            'assigned_to_id' => $this->salesRep->id,
        ]);

        // Rep 2 wins 250k
        Lead::create([
            'company_name' => 'Client B',
            'contact_name' => 'B',
            'status' => LeadStatus::WON,
            'priority' => LeadPriority::HIGH,
            'estimated_value' => 250000.00,
            'probability_percent' => 100,
            'created_by_id' => $rep2->id,
            'assigned_to_id' => $rep2->id,
        ]);

        $crmService = app(CrmService::class);
        $metrics = $crmService->getBentoDashboardMetrics();

        // Rep 2 should be Rank #1 (250k revenue > 100k revenue)
        $this->assertNotEmpty($metrics['leaderboard']);
        $this->assertEquals($rep2->id, $metrics['leaderboard'][0]['user']->id);
        $this->assertEquals(1, $metrics['leaderboard'][0]['rank']);
        $this->assertEquals('Top Closer', $metrics['leaderboard'][0]['badge']['label']);

        // Rep 1 should be Rank #2
        $this->assertEquals($this->salesRep->id, $metrics['leaderboard'][1]['user']->id);
        $this->assertEquals(2, $metrics['leaderboard'][1]['rank']);
        $this->assertEquals('Deal Master', $metrics['leaderboard'][1]['badge']['label']);
    }

    public function test_stage_update_without_json_headers_redirects_back_with_flash_message(): void
    {
        $lead = Lead::create([
            'company_name' => 'Flash Redirect Corp',
            'contact_name' => 'Charlie Form',
            'status' => LeadStatus::NEW,
            'priority' => LeadPriority::MEDIUM,
            'estimated_value' => 30000.00,
            'probability_percent' => 20,
            'created_by_id' => $this->salesRep->id,
            'assigned_to_id' => $this->salesRep->id,
        ]);

        $response = $this->actingAs($this->salesRep)
            ->from(route('crm.leads.show', $lead->id))
            ->patch(route('crm.leads.update-stage', $lead->id), [
                'status' => 'contacted',
            ]);

        $response->assertRedirect(route('crm.leads.show', $lead->id));
        $response->assertSessionHas('success');

        $lead->refresh();
        $this->assertEquals(LeadStatus::CONTACTED, $lead->status);
    }

    public function test_converting_lead_with_product_line_items_populates_sales_order_items(): void
    {
        $warehouse = Warehouse::create([
            'code' => 'WH-TEST',
            'name' => 'Test Central Depot',
            'is_active' => true,
        ]);

        $uom = UnitOfMeasure::create([
            'code' => 'PCS',
            'name' => 'Pieces',
            'symbol' => 'PCS',
            'is_active' => true,
        ]);

        $taxRate = TaxRate::create([
            'name' => 'GST 18%',
            'code' => 'GST18',
            'rate' => 18.00,
            'is_active' => true,
            'is_default' => true,
        ]);

        $warranty = WarrantyPlan::create([
            'code' => 'WAR-1Y',
            'name' => '1 Year Comprehensive Warranty',
            'duration_months' => 12,
            'is_active' => true,
        ]);

        $product = Product::create([
            'name' => 'Ergonomic Standing Desk',
            'sku' => 'DESK-ERG-001',
            'type' => \App\Enums\ProductType::FINISHED_GOODS,
            'selling_price' => 25000.00,
            'standard_cost' => 15000.00,
            'unit_of_measure_id' => $uom->id,
            'tax_rate_id' => $taxRate->id,
            'default_warranty_plan_id' => $warranty->id,
            'is_active' => true,
        ]);

        $lead = Lead::create([
            'company_name' => 'Nexus Workspace Design',
            'contact_name' => 'Devon Vance',
            'email' => 'devon@nexuswork.com',
            'phone' => '+91 98888 12345',
            'status' => LeadStatus::PROPOSAL_SENT,
            'priority' => LeadPriority::HIGH,
            'estimated_value' => 50000.00,
            'probability_percent' => 85,
            'created_by_id' => $this->salesRep->id,
            'assigned_to_id' => $this->salesRep->id,
        ]);

        $payload = [
            'warehouse_id' => $warehouse->id,
            'items' => [
                [
                    'product_id' => $product->id,
                    'ordered_quantity' => 2,
                    'unit_price' => 25000.00,
                    'tax_rate_id' => $taxRate->id,
                    'warranty_plan_id' => $warranty->id,
                ],
            ],
        ];

        $response = $this->actingAs($this->salesRep)->post(route('crm.leads.convert', $lead->id), $payload);

        $lead->refresh();
        $this->assertEquals(LeadStatus::WON, $lead->status);
        $this->assertNotNull($lead->converted_sales_order_id);

        $order = SalesOrder::with(['items', 'customer'])->findOrFail($lead->converted_sales_order_id);
        $this->assertCount(1, $order->items);

        $item = $order->items->first();
        $this->assertEquals($product->id, $item->product_id);
        $this->assertEquals(2.0, (float) $item->ordered_quantity);
        $this->assertEquals(25000.00, (float) $item->unit_price);
        $this->assertEquals(50000.00, (float) $item->line_subtotal);
        $this->assertEquals(9000.00, (float) $item->tax_amount); // 18% of 50000
        $this->assertEquals(59000.00, (float) $item->line_total);
        $this->assertEquals($warranty->id, $item->warranty_plan_id);

        $response->assertRedirect(route('sales.orders.show', $order->id));

        // Verify the Sales Order show page displays the line items
        $showResponse = $this->actingAs($this->salesRep)->get(route('sales.orders.show', $order->id));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('DESK-ERG-001');
        $showResponse->assertSee('Ergonomic Standing Desk');
        $showResponse->assertSee('1 Year Comprehensive Warranty');
    }

    public function test_sales_order_detail_screen_allows_adding_items_when_empty(): void
    {
        $uom = UnitOfMeasure::create([
            'code' => 'UNT',
            'name' => 'Units',
            'symbol' => 'UNT',
            'is_active' => true,
        ]);

        $taxRate = TaxRate::create([
            'name' => 'GST 12%',
            'code' => 'GST12',
            'rate' => 12.00,
            'is_active' => true,
        ]);

        $product = Product::create([
            'name' => 'Wireless Keyboard Combo',
            'sku' => 'KB-WLS-99',
            'type' => \App\Enums\ProductType::FINISHED_GOODS,
            'selling_price' => 1500.00,
            'standard_cost' => 800.00,
            'unit_of_measure_id' => $uom->id,
            'tax_rate_id' => $taxRate->id,
            'is_active' => true,
        ]);

        $customer = Partner::create([
            'partner_number' => 'CUST-TEST-009',
            'name' => 'Apex Technologies',
            'type' => PartnerType::CUSTOMER,
            'email' => 'apex@example.com',
            'is_active' => true,
        ]);

        $order = SalesOrder::create([
            'so_number' => 'SO-EMPTY-001',
            'customer_id' => $customer->id,
            'status' => SalesOrderStatus::DRAFT,
            'order_date' => now()->toDateString(),
            'total_amount' => 0.00,
        ]);

        // When order has 0 items, screen renders the empty alert card with the button
        $showEmptyResponse = $this->actingAs($this->salesRep)->get(route('sales.orders.show', $order->id));
        $showEmptyResponse->assertStatus(200);
        $showEmptyResponse->assertSee('No Products Added to this Order Yet');
        $showEmptyResponse->assertSee('Add Products to Order');

        // Post items to the sales order
        $payload = [
            'items' => [
                [
                    'product_id' => $product->id,
                    'ordered_quantity' => 5,
                    'unit_price' => 1500.00,
                    'tax_rate_id' => $taxRate->id,
                ],
            ],
        ];

        $postResponse = $this->actingAs($this->salesRep)
            ->post(route('sales.orders.items.store', $order->id), $payload);

        $postResponse->assertRedirect(route('sales.orders.show', $order->id));
        $postResponse->assertSessionHas('success');

        $order->refresh();
        $this->assertCount(1, $order->items);
        $this->assertEquals(7500.00, (float) $order->total_amount); // 5 * 1500

        $item = $order->items->first();
        $this->assertEquals(7500.00, (float) $item->line_subtotal);
        $this->assertEquals(900.00, (float) $item->tax_amount); // 12% of 7500
        $this->assertEquals(8400.00, (float) $item->line_total);

        // Verify the Sales Order detail screen now displays the newly added products
        $showFilledResponse = $this->actingAs($this->salesRep)->get(route('sales.orders.show', $order->id));
        $showFilledResponse->assertStatus(200);
        $showFilledResponse->assertDontSee('No Products Added to this Order Yet');
        $showFilledResponse->assertSee('KB-WLS-99');
        $showFilledResponse->assertSee('Wireless Keyboard Combo');
    }

    public function test_can_create_lead_linked_to_existing_partner_with_gstin_and_address(): void
    {
        $partner = Partner::create([
            'partner_number' => 'CUST-EXIST-01',
            'name' => 'Bharat Heavy Engineering Ltd',
            'tax_id' => '27AAACB2212E1Z2',
            'type' => PartnerType::CUSTOMER,
            'email' => 'procure@bhel-corp.in',
            'phone' => '+91 22 2456 7890',
            'address' => 'Plot 88, Powai Industrial Corridor, Mumbai',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->salesRep)->post(route('crm.leads.store'), [
            'partner_id' => $partner->id,
            'company_name' => 'Bharat Heavy Engineering Ltd',
            'gstin' => '27AAACB2212E1Z2',
            'contact_name' => 'Rajesh Sharma',
            'email' => 'rajesh.s@bhel-corp.in',
            'phone' => '+91 98111 22334',
            'address' => 'Plant 4, Powai Complex',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'source' => 'direct',
            'status' => 'new',
            'priority' => 'high',
            'estimated_value' => 500000.00,
            'probability_percent' => 60,
        ]);

        $lead = Lead::where('company_name', 'Bharat Heavy Engineering Ltd')->first();
        $this->assertNotNull($lead);
        $this->assertEquals($partner->id, $lead->partner_id);
        $this->assertEquals('27AAACB2212E1Z2', $lead->gstin);
        $this->assertEquals('Plant 4, Powai Complex', $lead->address);
        $this->assertEquals($partner->id, $lead->partner->id);

        $response->assertRedirect(route('crm.leads.show', $lead->id));

        // Inquiries relationship on Partner
        $this->assertTrue($partner->inquiries->contains($lead));
        $this->assertTrue($partner->crm_deals->contains($lead));

        // Lead show page displays linked partner badge
        $showResponse = $this->actingAs($this->salesRep)->get(route('crm.leads.show', $lead->id));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Bharat Heavy Engineering Ltd');
        $showResponse->assertSee('CUST-EXIST-01');
        $showResponse->assertSee('27AAACB2212E1Z2');
    }

    public function test_converted_lead_is_locked_to_won_preventing_accidental_lost_transition(): void
    {
        $customer = Partner::create([
            'partner_number' => 'CUST-WON-01',
            'name' => 'Zenith Aerospace Systems',
            'type' => PartnerType::CUSTOMER,
            'is_active' => true,
        ]);

        $order = SalesOrder::create([
            'so_number' => 'SO-WON-2026',
            'customer_id' => $customer->id,
            'status' => SalesOrderStatus::DRAFT,
            'order_date' => now()->toDateString(),
            'total_amount' => 120000.00,
        ]);

        $lead = Lead::create([
            'company_name' => 'Zenith Aerospace Systems',
            'contact_name' => 'Anil Mehta',
            'status' => LeadStatus::WON,
            'priority' => LeadPriority::URGENT,
            'estimated_value' => 120000.00,
            'probability_percent' => 100,
            'converted_sales_order_id' => $order->id,
            'converted_partner_id' => $customer->id,
            'converted_at' => now(),
            'created_by_id' => $this->salesRep->id,
            'assigned_to_id' => $this->salesRep->id,
        ]);

        // 1. Service throws InvalidArgumentException when attempting to set status to lost
        $crmService = app(CrmService::class);
        $this->expectException(\InvalidArgumentException::class);
        $crmService->updateStage($lead, LeadStatus::LOST, 'Accidental drag');

        // 2. Controller endpoint returns 422 JSON
        $jsonResponse = $this->actingAs($this->salesRep)->patchJson(route('crm.leads.update-stage', $lead->id), [
            'status' => 'lost',
            'lost_reason' => 'Tried to drop into lost',
        ]);
        $jsonResponse->assertStatus(422);
        $jsonResponse->assertJsonFragment(['success' => false]);

        $lead->refresh();
        $this->assertEquals(LeadStatus::WON, $lead->status);
    }

    public function test_conversion_modal_updates_customer_gstin_legal_name_and_adds_products(): void
    {
        $uom = UnitOfMeasure::create([
            'code' => 'PCS',
            'name' => 'Pieces',
            'symbol' => 'PCS',
            'is_active' => true,
        ]);

        $taxRate = TaxRate::create([
            'name' => 'GST 18%',
            'code' => 'GST18',
            'rate' => 18.00,
            'is_active' => true,
        ]);

        $product = Product::create([
            'name' => 'Industrial Router 5G',
            'sku' => 'NET-RTR-5G',
            'type' => \App\Enums\ProductType::FINISHED_GOODS,
            'selling_price' => 35000.00,
            'standard_cost' => 20000.00,
            'unit_of_measure_id' => $uom->id,
            'tax_rate_id' => $taxRate->id,
            'is_active' => true,
        ]);

        $warehouse = Warehouse::create([
            'name' => 'Main Fulfillment Hub',
            'code' => 'WH-MAIN',
            'is_active' => true,
        ]);

        $lead = Lead::create([
            'company_name' => 'Prospective Client LLC',
            'contact_name' => 'Meera Patel',
            'email' => 'meera@proclient.com',
            'phone' => '+91 97777 88888',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'status' => LeadStatus::QUALIFIED,
            'priority' => LeadPriority::HIGH,
            'estimated_value' => 70000.00,
            'probability_percent' => 80,
            'created_by_id' => $this->salesRep->id,
            'assigned_to_id' => $this->salesRep->id,
        ]);

        $conversionPayload = [
            'customer_name' => 'Verified Client Enterprises Pvt Ltd',
            'gstin' => '27AABCV1234F1Z9',
            'state' => 'Maharashtra',
            'city' => 'Pune',
            'address' => 'Sector 7, Hinjewadi Phase 1',
            'warehouse_id' => $warehouse->id,
            'delivery_due_date' => now()->addDays(14)->toDateString(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'ordered_quantity' => 2,
                    'unit_price' => 35000.00,
                    'tax_rate_id' => $taxRate->id,
                ],
            ],
        ];

        $response = $this->actingAs($this->salesRep)->post(route('crm.leads.convert', $lead->id), $conversionPayload);

        $lead->refresh();
        $this->assertEquals(LeadStatus::WON, $lead->status);
        $this->assertEquals('27AABCV1234F1Z9', $lead->gstin);
        $this->assertEquals('Sector 7, Hinjewadi Phase 1', $lead->address);
        $this->assertEquals('Verified Client Enterprises Pvt Ltd', $lead->company_name);

        $customer = Partner::findOrFail($lead->converted_partner_id);
        $this->assertEquals('Verified Client Enterprises Pvt Ltd', $customer->name);
        $this->assertEquals('27AABCV1234F1Z9', $customer->tax_id);
        $this->assertEquals('Sector 7, Hinjewadi Phase 1', $customer->address);

        $order = SalesOrder::with('items')->findOrFail($lead->converted_sales_order_id);
        $this->assertCount(1, $order->items);
        $this->assertEquals(70000.00, (float) $order->items->first()->line_subtotal);
        $this->assertEquals(12600.00, (float) $order->items->first()->tax_amount); // 18% of 70000
    }

    public function test_partner_detail_screen_displays_crm_inquiries_and_deals_tab_with_metrics(): void
    {
        $partner = Partner::create([
            'partner_number' => 'CUST-DEAL-100',
            'name' => 'Omega Industrial Corp',
            'tax_id' => '29AAACH1234M1Z5',
            'type' => PartnerType::CUSTOMER,
            'is_active' => true,
        ]);

        $lead1 = Lead::create([
            'partner_id' => $partner->id,
            'company_name' => 'Omega Industrial Corp',
            'contact_name' => 'Karan Singhania',
            'status' => LeadStatus::QUALIFIED,
            'priority' => LeadPriority::HIGH,
            'estimated_value' => 80000.00,
            'probability_percent' => 70,
            'created_by_id' => $this->salesRep->id,
            'assigned_to_id' => $this->salesRep->id,
        ]);

        $lead2 = Lead::create([
            'partner_id' => $partner->id,
            'company_name' => 'Omega Industrial Corp',
            'contact_name' => 'Karan Singhania',
            'status' => LeadStatus::WON,
            'priority' => LeadPriority::URGENT,
            'estimated_value' => 150000.00,
            'probability_percent' => 100,
            'converted_at' => now(),
            'created_by_id' => $this->salesRep->id,
            'assigned_to_id' => $this->salesRep->id,
        ]);

        $response = $this->actingAs($this->admin)->get(route('master-data.partners.show', $partner->id));
        $response->assertStatus(200);

        // Asserts page title and partner info
        $response->assertSee('Omega Industrial Corp');
        $response->assertSee('CUST-DEAL-100');
        $response->assertSee('29AAACH1234M1Z5');

        // Asserts CRM Inquiries & Deals Tab
        $response->assertSee('CRM Inquiries &amp; Deals', false);
        $response->assertSee($lead1->lead_number);
        $response->assertSee($lead2->lead_number);
        $response->assertSee('Qualified Opportunity');
        $response->assertSee('Closed Won');

        // Asserts Bento summary metrics
        $response->assertSee('Total CRM Inquiries');
        $response->assertSee('Open Pipeline Value');
        $response->assertSee('Won Deal Value');
        $response->assertSee('Win Conversion Rate');
    }
}
