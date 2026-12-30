<?php

namespace Tests\Feature;

use App\Enums\PartnerType;
use App\Enums\ProductType;
use App\Enums\Role;
use App\Enums\SalesOrderStatus;
use App\Enums\StockMovementType;
use App\Models\Partner;
use App\Models\Product;
use App\Models\ProductWarranty;
use App\Models\SalesOrder;
use App\Models\SalesOrderService;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarrantyClaim;
use App\Models\WarrantyPlan;
use App\Services\InventoryService;
use App\Services\SalesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarrantyManagementTest extends TestCase
{
    use RefreshDatabase;

    private Partner $customer;
    private Warehouse $warehouse;
    private UnitOfMeasure $uom;
    private WarrantyPlan $warrantyPlan;
    private Product $hardwareProduct;

    protected function setUp(): void
    {
        parent::setUp();

        $this->uom = UnitOfMeasure::create(['code' => 'PCS', 'name' => 'Pieces', 'symbol' => 'pcs']);
        $this->warehouse = Warehouse::create(['code' => 'WH-TEST-01', 'name' => 'Main Test Facility']);

        $this->customer = Partner::create([
            'partner_number' => 'CUST-TEST-01',
            'name' => 'Acme Heavy Industries',
            'type' => PartnerType::CUSTOMER,
            'is_active' => true,
        ]);

        $this->warrantyPlan = WarrantyPlan::create([
            'code' => 'WAR-STD-12M',
            'name' => 'Standard 12-Month Factory Warranty',
            'duration_months' => 12,
            'coverage_type' => 'comprehensive',
            'is_active' => true,
        ]);

        $this->hardwareProduct = Product::create([
            'sku' => 'HW-MACH-01',
            'name' => 'Industrial Hydraulic Press Machine',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $this->uom->id,
            'standard_cost' => 5000.00,
            'selling_price' => 8500.00,
        ]);

        // Baseline physical stock for hardware product
        app(InventoryService::class)->recordMovement(
            $this->hardwareProduct,
            $this->warehouse,
            StockMovementType::INITIAL_STOCK,
            'in',
            5.0,
            5000.00,
            null,
            'Factory baseline stock'
        );
    }

    public function test_product_catalog_contains_only_physical_goods_classifications(): void
    {
        $cases = ProductType::cases();

        $this->assertCount(5, $cases);
        $this->assertEquals([
            ProductType::FINISHED_GOODS,
            ProductType::RAW_MATERIAL,
            ProductType::SUBASSEMBLY,
            ProductType::CONSUMABLE,
            ProductType::SERVICES,
        ], $cases);

        // Verify all product types are stockable physical items
        foreach ($cases as $type) {
            $this->assertTrue($type->isStockable());
        }
    }

    public function test_sales_order_line_item_can_select_warranty_plan(): void
    {
        /** @var SalesService $salesService */
        $salesService = app(SalesService::class);

        $so = $salesService->createSalesOrder(
            $this->customer,
            ['so_number' => 'SO-TEST-WAR-01', 'order_date' => now()->toDateString()],
            [
                [
                    'product_id' => $this->hardwareProduct->id,
                    'warranty_plan_id' => $this->warrantyPlan->id,
                    'ordered_quantity' => 2.0,
                    'unit_price' => 8500.00,
                ],
            ]
        );

        $item = $so->items->first();
        $this->assertNotNull($item->warranty_plan_id);
        $this->assertEquals($this->warrantyPlan->id, $item->warrantyPlan->id);
    }

    public function test_direct_order_level_services_can_be_added_to_sales_order(): void
    {
        /** @var SalesService $salesService */
        $salesService = app(SalesService::class);

        $so = $salesService->createSalesOrder(
            $this->customer,
            ['so_number' => 'SO-TEST-SRV-01', 'order_date' => now()->toDateString()],
            [
                [
                    'product_id' => $this->hardwareProduct->id,
                    'ordered_quantity' => 1.0,
                    'unit_price' => 8500.00,
                ],
            ],
            [
                [
                    'service_name' => 'On-Site Machine Calibration & Commissioning',
                    'charge_amount' => 650.00,
                    'notes' => 'Perform initial calibration and load testing',
                ],
            ]
        );

        $this->assertEquals(9150.00, (float) $so->total_amount);
        $this->assertCount(1, $so->services);
        $service = $so->services->first();
        $this->assertEquals('On-Site Machine Calibration & Commissioning', $service->service_name);
        $this->assertEquals(650.00, (float) $service->charge_amount);
    }

    public function test_delivery_dispatch_auto_generates_active_warranty_from_line_item_plan(): void
    {
        /** @var SalesService $salesService */
        $salesService = app(SalesService::class);

        $so = $salesService->createSalesOrder(
            $this->customer,
            ['so_number' => 'SO-TEST-HW-01', 'order_date' => now()->toDateString()],
            [
                [
                    'product_id' => $this->hardwareProduct->id,
                    'warranty_plan_id' => $this->warrantyPlan->id,
                    'ordered_quantity' => 1.0,
                    'unit_price' => 8500.00,
                ],
            ]
        );

        $salesService->confirmOrder($so, $this->warehouse);

        $dn = $salesService->createDeliveryNote(
            $so,
            $this->warehouse,
            ['delivery_number' => 'DN-TEST-001', 'delivery_date' => now()->toDateString()],
            [
                ['sales_order_item_id' => $so->items->first()->id, 'quantity' => 1.0],
            ]
        );

        $this->assertDatabaseHas('product_warranties', [
            'customer_id' => $this->customer->id,
            'product_id' => $this->hardwareProduct->id,
            'warranty_plan_id' => $this->warrantyPlan->id,
            'delivery_note_id' => $dn->id,
            'status' => 'active',
        ]);

        $warranty = ProductWarranty::where('delivery_note_id', $dn->id)->first();
        $this->assertNotNull($warranty);
        $this->assertStringStartsWith('WAR-', $warranty->warranty_number);
        $this->assertStringStartsWith('SN-', $warranty->serial_number);
        $this->assertEquals(now()->addMonths(12)->toDateString(), $warranty->end_date->toDateString());
    }

    public function test_warranties_screens_render_and_can_log_service_claim(): void
    {
        $warranty = ProductWarranty::create([
            'warranty_number' => 'WAR-20261022-TEST1',
            'serial_number' => 'SN-HYDR-88992',
            'customer_id' => $this->customer->id,
            'product_id' => $this->hardwareProduct->id,
            'warranty_plan_id' => $this->warrantyPlan->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonths(12)->toDateString(),
            'status' => 'active',
        ]);

        // 1. Index Screen
        $response = $this->get(route('sales.warranties.index'));
        $response->assertStatus(200);
        $response->assertSee('Customer Warranty Registry & Installed Base');
        $response->assertSee('WAR-20261022-TEST1');
        $response->assertSee('Acme Heavy Industries');

        // 2. Show Cockpit Screen
        $response = $this->get(route('sales.warranties.show', $warranty->id));
        $response->assertStatus(200);
        $response->assertSee('WAR-20261022-TEST1');
        $response->assertSee('SN-HYDR-88992');
        $response->assertSee('Log RMA / Service Ticket');

        // 3. Store Claim Ticket
        $claimResponse = $this->post(route('sales.warranties.claims.store', $warranty->id), [
            'reported_defect' => 'Hydraulic pressure drop during continuous compression cycle',
            'priority' => 'high',
            'diagnostic_notes' => 'Pressure valve seal suspected leaking oil',
        ]);

        $claimResponse->assertRedirect();
        $this->assertDatabaseHas('warranty_claims', [
            'product_warranty_id' => $warranty->id,
            'customer_id' => $this->customer->id,
            'reported_defect' => 'Hydraulic pressure drop during continuous compression cycle',
            'priority' => 'high',
            'status' => 'submitted',
        ]);
    }

    public function test_warranty_master_plans_web_crud(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        // 1. Index Screen
        $response = $this->get(route('master-data.warranty-plans.index'));
        $response->assertStatus(200);
        $response->assertSee('Warranty Master Policies');
        $response->assertSee('WAR-STD-12M');

        // 2. Register New Plan
        $storeResponse = $this->post(route('master-data.warranty-plans.store'), [
            'code' => 'WAR-EXT-24M',
            'name' => 'Extended 24-Month Comprehensive Cover',
            'duration_months' => 24,
            'coverage_type' => 'comprehensive',
            'terms_and_conditions' => 'Full replacement of hydraulic and electronic assemblies',
            'is_active' => '1',
        ]);

        $storeResponse->assertRedirect();
        $this->assertDatabaseHas('warranty_plans', [
            'code' => 'WAR-EXT-24M',
            'duration_months' => 24,
            'coverage_type' => 'comprehensive',
            'is_active' => true,
        ]);

        $newPlan = WarrantyPlan::where('code', 'WAR-EXT-24M')->first();

        // 3. Update Plan
        $updateResponse = $this->put(route('master-data.warranty-plans.update', $newPlan->id), [
            'code' => 'WAR-EXT-24M',
            'name' => 'Extended 24-Month Comprehensive & On-Site SLA',
            'duration_months' => 24,
            'coverage_type' => 'comprehensive',
            'terms_and_conditions' => 'Includes 24/7 on-site response within 4 hours',
            'is_active' => '1',
        ]);

        $updateResponse->assertRedirect();
        $this->assertDatabaseHas('warranty_plans', [
            'id' => $newPlan->id,
            'name' => 'Extended 24-Month Comprehensive & On-Site SLA',
        ]);
    }

    public function test_sales_order_web_store_with_warranty_plan_and_direct_services(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        // 1. Create page renders with warranty plans
        $createPage = $this->get(route('sales.orders.create'));
        $createPage->assertStatus(200);
        $createPage->assertSee('WAR-STD-12M');
        $createPage->assertSee('Commercial Services &amp; Direct Add-Ons', false);

        // 2. Submit Sales Order via Web Form
        $response = $this->post(route('sales.orders.store'), [
            'so_number' => 'SO-WEB-WAR-001',
            'customer_id' => $this->customer->id,
            'order_date' => now()->toDateString(),
            'items' => [
                [
                    'product_id' => $this->hardwareProduct->id,
                    'warranty_plan_id' => $this->warrantyPlan->id,
                    'ordered_quantity' => 2.0,
                    'unit_price' => 8500.00,
                ],
            ],
            'services' => [
                [
                    'service_name' => 'On-Site Mechanical Installation & Commissioning',
                    'charge_amount' => 1200.00,
                    'notes' => 'Technician dispatch for 3-day onsite calibration',
                ],
            ],
        ]);

        $response->assertRedirect();

        $order = SalesOrder::where('so_number', 'SO-WEB-WAR-001')->first();
        $this->assertNotNull($order);
        // Total should be (2 * 8500) + 1200 = 18200
        $this->assertEquals(18200.00, (float) $order->total_amount);

        $item = $order->items->first();
        $this->assertEquals($this->warrantyPlan->id, $item->warranty_plan_id);

        $service = $order->services->first();
        $this->assertNotNull($service);
        $this->assertEquals('On-Site Mechanical Installation & Commissioning', $service->service_name);
        $this->assertEquals(1200.00, (float) $service->charge_amount);

        // 3. Show page renders item warranty policy and commercial services card
        $showPage = $this->get(route('sales.orders.show', $order->id));
        $showPage->assertStatus(200);
        $showPage->assertSee('Standard 12-Month Factory Warranty (12m)');
        $showPage->assertSee('On-Site Mechanical Installation & Commissioning');
        $showPage->assertSee('Commercial Services &amp; Direct Add-Ons', false);
    }

    public function test_invoice_pdf_itemizes_commercial_services_and_warranty_badges(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        /** @var SalesService $salesService */
        $salesService = app(SalesService::class);

        $so = $salesService->createSalesOrder(
            $this->customer,
            ['so_number' => 'SO-INV-TEST-01', 'order_date' => now()->toDateString()],
            [
                [
                    'product_id' => $this->hardwareProduct->id,
                    'warranty_plan_id' => $this->warrantyPlan->id,
                    'ordered_quantity' => 1.0,
                    'unit_price' => 100000.00,
                ],
            ],
            [
                [
                    'service_name' => 'Extended Engineering Installation',
                    'charge_amount' => 10000.00,
                    'notes' => 'Complete commissioning on site',
                ],
            ]
        );

        $invoice = $salesService->createInvoice($so, 'INV-TEST-2026-001', now()->toDateString());
        $invoice->load([
            'customer',
            'salesOrder.items.product.unitOfMeasure',
            'salesOrder.items.warrantyPlan',
            'salesOrder.services',
            'payments',
        ]);

        $company = \App\Models\CompanySetting::getSettings();
        $view = $this->view('documents.invoice', compact('invoice', 'company'));
        $view->assertSee('Coverage: Standard 12-Month Factory Warranty (12 Months) [Complimentary]');
        $view->assertSee('Commercial Services & Labor Charges', false);
        $view->assertSee('Extended Engineering Installation');
        $view->assertSee('1.00 job');
        $view->assertSee('Products Subtotal:');
        $view->assertSee('Services Subtotal:');
        $view->assertSee('100,000.00');
        $view->assertSee('10,000.00');
        $view->assertSee('110,000.00');

        $response = $this->get(route('documents.invoice.pdf', $invoice->id));
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_warranty_show_cockpit_displays_originating_agreement_and_free_coverage(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        /** @var SalesService $salesService */
        $salesService = app(SalesService::class);
        $inventoryService = app(InventoryService::class);

        // Receive stock first using recordMovement
        $inventoryService->recordMovement(
            product: $this->hardwareProduct,
            warehouse: $this->warehouse,
            type: StockMovementType::INITIAL_STOCK,
            direction: 'in',
            quantity: 5.0,
            unitCost: 8500.00,
            notes: 'Initial Stock'
        );

        $so = $salesService->createSalesOrder(
            $this->customer,
            ['so_number' => 'SO-ORIGIN-001', 'order_date' => now()->toDateString()],
            [
                [
                    'product_id' => $this->hardwareProduct->id,
                    'warranty_plan_id' => $this->warrantyPlan->id,
                    'ordered_quantity' => 1.0,
                    'unit_price' => 8500.00,
                ],
            ]
        );

        $salesService->confirmOrder($so, $this->warehouse);
        $so->refresh();
        $dn = $salesService->createDeliveryNote(
            $so,
            $this->warehouse,
            ['delivery_number' => 'DN-ORIGIN-001', 'delivery_date' => now()->toDateString()],
            [
                ['sales_order_item_id' => $so->items->first()->id, 'quantity' => 1.0],
            ]
        );

        $warranty = ProductWarranty::where('delivery_note_id', $dn->id)->first();
        $this->assertNotNull($warranty);

        WarrantyClaim::create([
            'claim_number' => 'CLM-TEST-FREE-01',
            'product_warranty_id' => $warranty->id,
            'customer_id' => $this->customer->id,
            'claim_date' => now()->toDateString(),
            'reported_defect' => 'Filter alignment issue',
            'priority' => 'low',
            'status' => 'closed',
            'resolution_type' => 'component_replaced',
            'service_charge' => 0.00,
        ]);

        $response = $this->get(route('sales.warranties.show', $warranty->id));
        $response->assertStatus(200);
        $response->assertSee('Originating Sales Agreement');
        $response->assertSee('SO-ORIGIN-001');
        $response->assertSee('DN-ORIGIN-001');
        $response->assertSee('Free Warranty Coverage Active (₹0 Service Fee)');
        $response->assertSee('₹0.00 (Free / In-Warranty)');
    }

    public function test_can_update_claim_status_resolution_and_service_charge(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        $warranty = ProductWarranty::create([
            'warranty_number' => 'WAR-TEST-CLAIM-01',
            'customer_id' => $this->customer->id,
            'product_id' => $this->hardwareProduct->id,
            'warranty_plan_id' => $this->warrantyPlan->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
            'status' => 'active',
        ]);

        $claim = WarrantyClaim::create([
            'claim_number' => 'CLM-TEST-ACT-01',
            'product_warranty_id' => $warranty->id,
            'customer_id' => $this->customer->id,
            'claim_date' => now()->toDateString(),
            'reported_defect' => 'Motor overheating during cycle',
            'priority' => 'high',
            'status' => 'submitted',
            'service_charge' => 0.00,
        ]);

        $response = $this->put(route('sales.warranties.claims.update', $claim->id), [
            'status' => 'approved_repair',
            'resolution_type' => 'paid_service',
            'service_charge' => 1250.50,
            'diagnostic_notes' => 'Internal stator coil rewound and brushes replaced.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $claim->refresh();
        $this->assertEquals('approved_repair', $claim->status);
        $this->assertEquals('paid_service', $claim->resolution_type);
        $this->assertEquals(1250.50, (float)$claim->service_charge);
        $this->assertEquals('Internal stator coil rewound and brushes replaced.', $claim->diagnostic_notes);
    }

    public function test_updating_claim_with_free_repair_forces_zero_service_charge(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        $warranty = ProductWarranty::create([
            'warranty_number' => 'WAR-TEST-CLAIM-02',
            'customer_id' => $this->customer->id,
            'product_id' => $this->hardwareProduct->id,
            'warranty_plan_id' => $this->warrantyPlan->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
            'status' => 'active',
        ]);

        $claim = WarrantyClaim::create([
            'claim_number' => 'CLM-TEST-ACT-02',
            'product_warranty_id' => $warranty->id,
            'customer_id' => $this->customer->id,
            'claim_date' => now()->toDateString(),
            'reported_defect' => 'Loose mounting bolt',
            'priority' => 'low',
            'status' => 'submitted',
            'service_charge' => 500.00,
        ]);

        $response = $this->put(route('sales.warranties.claims.update', $claim->id), [
            'status' => 'closed',
            'resolution_type' => 'free_repair',
            'service_charge' => 500.00, // Should be overridden to 0
            'diagnostic_notes' => 'Tightened to factory torque spec under warranty.',
        ]);

        $response->assertRedirect();
        $claim->refresh();
        $this->assertEquals('closed', $claim->status);
        $this->assertEquals('free_repair', $claim->resolution_type);
        $this->assertEquals(0.00, (float)$claim->service_charge);
        $this->assertNotNull($claim->resolved_at);
    }

    public function test_cannot_generate_invoice_for_complimentary_claim(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        $warranty = ProductWarranty::create([
            'warranty_number' => 'WAR-TEST-CLAIM-03',
            'customer_id' => $this->customer->id,
            'product_id' => $this->hardwareProduct->id,
            'warranty_plan_id' => $this->warrantyPlan->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
            'status' => 'active',
        ]);

        $claim = WarrantyClaim::create([
            'claim_number' => 'CLM-TEST-ACT-03',
            'product_warranty_id' => $warranty->id,
            'customer_id' => $this->customer->id,
            'claim_date' => now()->toDateString(),
            'reported_defect' => 'Sensor cleaning',
            'priority' => 'low',
            'status' => 'closed',
            'resolution_type' => 'free_repair',
            'service_charge' => 0.00,
        ]);

        $response = $this->post(route('sales.warranties.claims.generate-invoice', $claim->id));

        $response->assertRedirect();
        $response->assertSessionHas('error', 'Cannot generate invoice for a complimentary (₹0.00) warranty claim.');
        $this->assertNull($claim->fresh()->invoice_id);
    }

    public function test_can_generate_repair_invoice_for_billable_claim_and_redirects_to_pdf(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        /** @var SalesService $salesService */
        $salesService = app(SalesService::class);
        $so = $salesService->createSalesOrder(
            $this->customer,
            ['so_number' => 'SO-INV-CLAIM-01', 'order_date' => now()->toDateString()],
            [
                ['product_id' => $this->hardwareProduct->id, 'ordered_quantity' => 1.0, 'unit_price' => 8500.00],
            ]
        );

        $warranty = ProductWarranty::create([
            'warranty_number' => 'WAR-TEST-CLAIM-04',
            'customer_id' => $this->customer->id,
            'product_id' => $this->hardwareProduct->id,
            'warranty_plan_id' => $this->warrantyPlan->id,
            'sales_order_id' => $so->id,
            'start_date' => now()->subYear()->toDateString(),
            'end_date' => now()->subDay()->toDateString(), // Expired
            'status' => 'active',
        ]);

        $claim = WarrantyClaim::create([
            'claim_number' => 'CLM-TEST-BILL-01',
            'product_warranty_id' => $warranty->id,
            'customer_id' => $this->customer->id,
            'claim_date' => now()->toDateString(),
            'reported_defect' => 'Customer dropped hydraulic assembly (out of scope)',
            'priority' => 'high',
            'status' => 'approved_repair',
            'resolution_type' => 'paid_service',
            'service_charge' => 2400.00,
        ]);

        $response = $this->post(route('sales.warranties.claims.generate-invoice', $claim->id));

        $claim->refresh();
        $this->assertNotNull($claim->invoice_id);
        $this->assertNotNull($claim->invoice);
        $this->assertEquals(2400.00, (float)$claim->invoice->total_amount);
        $this->assertStringContainsString('CLM-TEST-BILL-01', $claim->invoice->notes);
        $this->assertEquals($this->customer->id, $claim->invoice->customer_id);

        $response->assertRedirect(route('documents.invoice.pdf', $claim->invoice_id));
        $response->assertSessionHas('success');

        // Attempting to generate again should be rejected
        $dupResponse = $this->post(route('sales.warranties.claims.generate-invoice', $claim->id));
        $dupResponse->assertRedirect();
        $dupResponse->assertSessionHas('error', 'An invoice has already been issued for this service ticket.');
    }

    public function test_warranty_show_renders_action_drawer_and_invoice_button(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        $warranty = ProductWarranty::create([
            'warranty_number' => 'WAR-TEST-CLAIM-05',
            'customer_id' => $this->customer->id,
            'product_id' => $this->hardwareProduct->id,
            'warranty_plan_id' => $this->warrantyPlan->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
            'status' => 'active',
        ]);

        $claim = WarrantyClaim::create([
            'claim_number' => 'CLM-TEST-UI-01',
            'product_warranty_id' => $warranty->id,
            'customer_id' => $this->customer->id,
            'claim_date' => now()->toDateString(),
            'reported_defect' => 'Pressure valve leak',
            'priority' => 'medium',
            'status' => 'approved_repair',
            'resolution_type' => 'paid_service',
            'service_charge' => 750.00,
        ]);

        $response = $this->get(route('sales.warranties.show', $warranty->id));

        $response->assertStatus(200);
        $response->assertSee('Triage / Manage');
        $response->assertSee('Generate Invoice');
        $response->assertSee('claim-action-drawer');
        $response->assertSee('RMA Claim Triage & Action Drawer', false);
    }

    public function test_warranty_plan_allowance_labels_and_helpers(): void
    {
        $unlimited = WarrantyPlan::create([
            'code' => 'WAR-UNLIM',
            'name' => 'Unlimited Plan',
            'duration_months' => 24,
            'coverage_type' => 'comprehensive',
            'max_claims' => null,
            'is_active' => true,
        ]);
        $this->assertTrue($unlimited->isUnlimited());
        $this->assertFalse($unlimited->isOneTime());
        $this->assertEquals('Unlimited Claims', $unlimited->allowanceLabel());

        $oneTime = WarrantyPlan::create([
            'code' => 'WAR-1TIME',
            'name' => 'One-Time Swap Plan',
            'duration_months' => 12,
            'coverage_type' => 'replacement',
            'max_claims' => 1,
            'is_active' => true,
        ]);
        $this->assertFalse($oneTime->isUnlimited());
        $this->assertTrue($oneTime->isOneTime());
        $this->assertEquals('1 Claim (One-Time Warranty)', $oneTime->allowanceLabel());

        $multi = WarrantyPlan::create([
            'code' => 'WAR-3CLAIMS',
            'name' => 'Three Claims Plan',
            'duration_months' => 36,
            'coverage_type' => 'parts_only',
            'max_claims' => 3,
            'is_active' => true,
        ]);
        $this->assertFalse($multi->isUnlimited());
        $this->assertFalse($multi->isOneTime());
        $this->assertEquals('3 Claims Max', $multi->allowanceLabel());
    }

    public function test_one_time_warranty_plan_allows_one_free_claim_then_enforces_paid_service(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        $oneTimePlan = WarrantyPlan::create([
            'code' => 'WAR-TEST-1TIME',
            'name' => 'One Time Factory Coverage',
            'duration_months' => 12,
            'coverage_type' => 'comprehensive',
            'max_claims' => 1,
            'is_active' => true,
        ]);

        $warranty = ProductWarranty::create([
            'warranty_number' => 'WAR-TEST-ASSET-01',
            'customer_id' => $this->customer->id,
            'product_id' => $this->hardwareProduct->id,
            'warranty_plan_id' => $oneTimePlan->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
            'status' => 'active',
        ]);

        $this->assertTrue($warranty->isEligibleForFreeService());
        $this->assertFalse($warranty->hasReachedClaimLimit());

        // First claim: should be free_repair
        $this->post(route('sales.warranties.claims.store', $warranty->id), [
            'reported_defect' => 'First incident - cylinder leak',
            'priority' => 'high',
            'diagnostic_notes' => 'Seals worn out',
        ])->assertRedirect();

        $warranty->refresh();
        $this->assertEquals(1, $warranty->usedClaimsCount());
        $this->assertTrue($warranty->hasReachedClaimLimit());
        $this->assertEquals('claimed', $warranty->status);
        $this->assertFalse($warranty->isEligibleForFreeService());

        $firstClaim = $warranty->claims()->first();
        $this->assertEquals('free_repair', $firstClaim->resolution_type);
        $this->assertEquals(0.00, (float)$firstClaim->service_charge);

        // Second claim: limit exhausted, so must default to paid_service
        $this->post(route('sales.warranties.claims.store', $warranty->id), [
            'reported_defect' => 'Second incident - cracked valve casing',
            'priority' => 'medium',
            'diagnostic_notes' => 'Excessive pressure spike',
        ])->assertRedirect();

        $secondClaim = $warranty->claims()->latest('id')->first();
        $this->assertEquals('paid_service', $secondClaim->resolution_type);
        $this->assertEquals(2, $warranty->claims()->count());
    }

    public function test_rejecting_claim_restores_warranty_active_status_if_under_limit(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        $oneTimePlan = WarrantyPlan::create([
            'code' => 'WAR-TEST-REJECT',
            'name' => 'One Time Plan',
            'duration_months' => 12,
            'coverage_type' => 'comprehensive',
            'max_claims' => 1,
            'is_active' => true,
        ]);

        $warranty = ProductWarranty::create([
            'warranty_number' => 'WAR-TEST-ASSET-02',
            'customer_id' => $this->customer->id,
            'product_id' => $this->hardwareProduct->id,
            'warranty_plan_id' => $oneTimePlan->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
            'status' => 'claimed', // Currently flagged as claimed
        ]);

        $claim = WarrantyClaim::create([
            'claim_number' => 'CLM-TEST-REJ-01',
            'product_warranty_id' => $warranty->id,
            'customer_id' => $this->customer->id,
            'claim_date' => now()->toDateString(),
            'reported_defect' => 'Customer dropped into water tank',
            'priority' => 'high',
            'status' => 'submitted',
            'resolution_type' => 'free_repair',
            'service_charge' => 0.00,
        ]);

        // Rejecting this claim
        $this->put(route('sales.warranties.claims.update', $claim->id), [
            'status' => 'rejected',
            'resolution_type' => 'rejected',
            'diagnostic_notes' => 'Water immersion is excluded under warranty terms.',
        ])->assertRedirect();

        $warranty->refresh();
        // Since the only claim was rejected, usedClaimsCount is 0, so status returns to active
        $this->assertEquals(0, $warranty->usedClaimsCount());
        $this->assertEquals('active', $warranty->status);
        $this->assertTrue($warranty->isEligibleForFreeService());
    }

    public function test_master_data_warranty_plan_crud_with_max_claims(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        $response = $this->post(route('master-data.warranty-plans.store'), [
            'code' => 'WAR-NEW-ONE-TIME',
            'name' => 'New One Time Policy',
            'duration_months' => 18,
            'coverage_type' => 'comprehensive',
            'max_claims' => 1,
            'is_active' => '1',
        ]);

        $response->assertRedirect();
        $plan = WarrantyPlan::where('code', 'WAR-NEW-ONE-TIME')->first();
        $this->assertNotNull($plan);
        $this->assertEquals(1, $plan->max_claims);

        // Update to 2 claims
        $this->put(route('master-data.warranty-plans.update', $plan->id), [
            'code' => 'WAR-NEW-ONE-TIME',
            'name' => 'Updated Policy',
            'duration_months' => 24,
            'coverage_type' => 'parts_only',
            'max_claims' => 2,
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertEquals(2, $plan->fresh()->max_claims);
    }

    public function test_product_master_can_store_and_update_default_warranty_plan(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        $plan = WarrantyPlan::create([
            'code' => 'WAR-DEFAULT-1YR',
            'name' => '1 Year Standard Policy',
            'duration_months' => 12,
            'coverage_type' => 'comprehensive',
            'is_active' => true,
        ]);

        $uom = UnitOfMeasure::firstOrCreate(
            ['code' => 'PCS'],
            ['name' => 'Pieces', 'symbol' => 'pcs', 'is_active' => true]
        );

        // Test create product with default warranty
        $response = $this->post(route('master-data.products.store'), [
            'sku' => 'PROD-WARRANTY-01',
            'name' => 'Server Chassis with 1Yr Warranty',
            'type' => 'finished_goods',
            'unit_of_measure_id' => $uom->id,
            'warranty_plan_id' => $plan->id,
            'standard_cost' => 150.00,
            'selling_price' => 250.00,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('master-data.products.index'));
        $product = Product::where('sku', 'PROD-WARRANTY-01')->first();
        $this->assertNotNull($product);
        $this->assertEquals($plan->id, $product->warranty_plan_id);
        $this->assertInstanceOf(WarrantyPlan::class, $product->defaultWarrantyPlan);
        $this->assertEquals('WAR-DEFAULT-1YR', $product->defaultWarrantyPlan->code);

        // Test update product warranty to null / clear
        $updateResponse = $this->put(route('master-data.products.update', $product->id), [
            'sku' => 'PROD-WARRANTY-01',
            'name' => 'Server Chassis Updated',
            'type' => 'finished_goods',
            'unit_of_measure_id' => $uom->id,
            'warranty_plan_id' => null,
            'standard_cost' => 150.00,
            'selling_price' => 250.00,
            'is_active' => '1',
        ]);

        $updateResponse->assertRedirect(route('master-data.products.index'));
        $this->assertNull($product->fresh()->warranty_plan_id);
        $this->assertNull($product->fresh()->defaultWarrantyPlan);
    }

    public function test_sales_order_create_view_renders_data_default_warranty_attribute(): void
    {
        $salesRep = User::factory()->create(['role' => Role::SALES_REP]);
        $this->actingAs($salesRep);

        $plan = WarrantyPlan::create([
            'code' => 'WAR-ROUTER-2YR',
            'name' => '2 Year Router Guarantee',
            'duration_months' => 24,
            'coverage_type' => 'replacement',
            'is_active' => true,
        ]);

        $uom = UnitOfMeasure::firstOrCreate(
            ['code' => 'PCS'],
            ['name' => 'Pieces', 'symbol' => 'pcs', 'is_active' => true]
        );

        $productWithWarranty = Product::create([
            'sku' => 'RTR-ENTERPRISE-01',
            'name' => 'Enterprise Core Router',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $uom->id,
            'warranty_plan_id' => $plan->id,
            'standard_cost' => 500.00,
            'selling_price' => 850.00,
            'is_active' => true,
        ]);

        $response = $this->get(route('sales.orders.create'));
        $response->assertOk();
        $response->assertSee('data-default-warranty="' . $plan->id . '"', false);
    }

    public function test_sales_order_line_item_warranty_default_and_override_workflow(): void
    {
        $salesRep = User::factory()->create(['role' => Role::SALES_REP]);
        $this->actingAs($salesRep);

        $planA = WarrantyPlan::create([
            'code' => 'WAR-1YR-DEF',
            'name' => '1 Year Default Plan',
            'duration_months' => 12,
            'coverage_type' => 'comprehensive',
            'is_active' => true,
        ]);

        $planB = WarrantyPlan::create([
            'code' => 'WAR-3YR-OVR',
            'name' => '3 Year Extended Override',
            'duration_months' => 36,
            'coverage_type' => 'comprehensive',
            'is_active' => true,
        ]);

        $uom = UnitOfMeasure::firstOrCreate(
            ['code' => 'PCS'],
            ['name' => 'Pieces', 'symbol' => 'pcs', 'is_active' => true]
        );

        $product = Product::create([
            'sku' => 'SRV-DL380-01',
            'name' => 'Rackmount Compute Node',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $uom->id,
            'warranty_plan_id' => $planA->id,
            'standard_cost' => 1200.00,
            'selling_price' => 1800.00,
            'is_active' => true,
        ]);

        // Scenario 1: Sales order placed with default warranty
        $resDefault = $this->post(route('sales.orders.store'), [
            'so_number' => 'SO-TEST-DEFAULT-001',
            'customer_id' => $this->customer->id,
            'order_date' => now()->toDateString(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'warranty_plan_id' => $product->warranty_plan_id, // Auto-selected from default
                    'ordered_quantity' => 2,
                    'unit_price' => 1800.00,
                ],
            ],
        ]);

        $resDefault->assertRedirect();
        $this->assertDatabaseHas('sales_order_items', [
            'product_id' => $product->id,
            'warranty_plan_id' => $planA->id,
        ]);

        // Scenario 2: Sales order placed overriding with Plan B
        $resOverride = $this->post(route('sales.orders.store'), [
            'so_number' => 'SO-TEST-OVERRIDE-002',
            'customer_id' => $this->customer->id,
            'order_date' => now()->toDateString(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'warranty_plan_id' => $planB->id, // Overridden by sales rep
                    'ordered_quantity' => 1,
                    'unit_price' => 1950.00,
                ],
            ],
        ]);

        $resOverride->assertRedirect();
        $this->assertDatabaseHas('sales_order_items', [
            'product_id' => $product->id,
            'warranty_plan_id' => $planB->id,
        ]);

        // Scenario 3: Sales order placed overriding with cleared warranty (null)
        $resCleared = $this->post(route('sales.orders.store'), [
            'so_number' => 'SO-TEST-CLEARED-003',
            'customer_id' => $this->customer->id,
            'order_date' => now()->toDateString(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'warranty_plan_id' => null, // Cleared to No Warranty Coverage
                    'ordered_quantity' => 3,
                    'unit_price' => 1700.00,
                ],
            ],
        ]);

        $resCleared->assertRedirect();
        $this->assertDatabaseHas('sales_order_items', [
            'product_id' => $product->id,
            'warranty_plan_id' => null,
            'ordered_quantity' => 3,
        ]);
    }
}
