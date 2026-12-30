<?php

namespace Tests\Feature;

use App\Enums\BomStatus;
use App\Enums\InvoiceStatus;
use App\Enums\ManufacturingOrderStatus;
use App\Enums\OperationStatus;
use App\Enums\PartnerType;
use App\Enums\ProductType;
use App\Enums\PurchaseOrderStatus;
use App\Enums\SalesOrderStatus;
use App\Enums\StockMovementType;
use App\Enums\TaskStatus;
use App\Models\Partner;
use App\Models\Product;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\BomService;
use App\Services\InventoryService;
use App\Services\ManufacturingService;
use App\Services\ProductionPlanningService;
use App\Services\ProjectService;
use App\Services\PurchasingService;
use App\Services\SalesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EndToEndErpScenarioTest extends TestCase
{
    use RefreshDatabase;

    private InventoryService $inventory;

    private BomService $bomService;

    private ProductionPlanningService $planningService;

    private PurchasingService $purchasingService;

    private ManufacturingService $manufacturingService;

    private SalesService $salesService;

    private ProjectService $projectService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->inventory = app(InventoryService::class);
        $this->bomService = app(BomService::class);
        $this->planningService = app(ProductionPlanningService::class);
        $this->purchasingService = app(PurchasingService::class);
        $this->manufacturingService = app(ManufacturingService::class);
        $this->salesService = app(SalesService::class);
        $this->projectService = app(ProjectService::class);
    }

    public function test_complete_section_16_end_to_end_lifecycle(): void
    {
        // =========================================================================
        // 1. MASTER DATA SETUP
        // =========================================================================
        $uomKg = UnitOfMeasure::create(['code' => 'KG', 'name' => 'Kilogram', 'symbol' => 'kg']);
        $uomPcs = UnitOfMeasure::create(['code' => 'PCS', 'name' => 'Pieces', 'symbol' => 'pcs']);
        $uomLtr = UnitOfMeasure::create(['code' => 'LTR', 'name' => 'Liters', 'symbol' => 'L']);

        $rawWarehouse = Warehouse::create(['code' => 'WH-RAW-01', 'name' => 'Raw Materials Storage']);
        $fgWarehouse = Warehouse::create(['code' => 'WH-FG-01', 'name' => 'Finished Goods Warehouse']);

        $supplier = Partner::create([
            'partner_number' => 'SUP-APEX',
            'name' => 'Apex Industrial Supplies',
            'type' => PartnerType::SUPPLIER,
        ]);

        $customer = Partner::create([
            'partner_number' => 'CUST-METRO',
            'name' => 'Metro Logistics Corp',
            'type' => PartnerType::CUSTOMER,
        ]);

        $user = User::factory()->create(['name' => 'Operations Lead', 'email' => 'ops@erp.local']);

        // Products
        $cabinet = Product::create([
            'sku' => 'CAB-IND-01',
            'name' => 'Industrial Metal Cabinet',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $uomPcs->id,
            'standard_cost' => 120.0000,
            'selling_price' => 250.0000,
        ]);

        $steel = Product::create([
            'sku' => 'RAW-STL-01',
            'name' => 'Steel Sheet 2mm',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uomKg->id,
            'standard_cost' => 4.5000,
        ]);

        $hinges = Product::create([
            'sku' => 'RAW-HNG-01',
            'name' => 'Heavy Duty Steel Hinges',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uomPcs->id,
            'standard_cost' => 1.2500,
        ]);

        $locks = Product::create([
            'sku' => 'RAW-LCK-01',
            'name' => 'Industrial Cam Lock',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uomPcs->id,
            'standard_cost' => 3.7500,
        ]);

        $paint = Product::create([
            'sku' => 'RAW-PNT-01',
            'name' => 'Industrial Powder Coating Paint',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uomLtr->id,
            'standard_cost' => 8.0000,
        ]);

        // =========================================================================
        // 2. APPROVED BILL OF MATERIALS (1 Cabinet = 4kg Steel, 2 Hinges, 1 Lock, 2L Paint)
        // =========================================================================
        $bom = $this->bomService->createBom([
            'bom_number' => 'BOM-CAB-001',
            'product_id' => $cabinet->id,
            'output_quantity' => 1.0000,
        ], [
            ['product_id' => $steel->id, 'quantity' => 4.0000],
            ['product_id' => $hinges->id, 'quantity' => 2.0000],
            ['product_id' => $locks->id, 'quantity' => 1.0000],
            ['product_id' => $paint->id, 'quantity' => 2.0000],
        ]);
        $this->bomService->approveBom($bom);
        $this->assertEquals(BomStatus::APPROVED, $cabinet->activeBom()->status);

        // =========================================================================
        // 3. INITIAL WAREHOUSE STOCK (Section 16 Specification)
        // =========================================================================
        // Finished Goods: 30 units on hand
        $this->inventory->recordMovement($cabinet, $fgWarehouse, StockMovementType::MANUFACTURING_RECEIPT, 'in', 30.0000, 120.0000);

        // Raw Materials: 200 kg steel, 160 hinges, 45 locks, 100 L paint
        $this->inventory->recordMovement($steel, $rawWarehouse, StockMovementType::PURCHASE_RECEIPT, 'in', 200.0000, 4.5000);
        $this->inventory->recordMovement($hinges, $rawWarehouse, StockMovementType::PURCHASE_RECEIPT, 'in', 160.0000, 1.2500);
        $this->inventory->recordMovement($locks, $rawWarehouse, StockMovementType::PURCHASE_RECEIPT, 'in', 45.0000, 3.7500);
        $this->inventory->recordMovement($paint, $rawWarehouse, StockMovementType::PURCHASE_RECEIPT, 'in', 100.0000, 8.0000);

        $this->assertEquals(30.0000, $this->inventory->getOnHandQuantity($cabinet, $fgWarehouse));

        // =========================================================================
        // 4. PROJECT CREATION
        // =========================================================================
        $project = $this->projectService->createProject([
            'project_number' => 'PRJ-2026-METRO',
            'name' => 'Metro Logistics Warehouse Enclosures Contract',
            'customer_id' => $customer->id,
            'manager_id' => $user->id,
            'budget' => 30000.0000,
        ]);
        $milestone = $this->projectService->createMilestone($project, 'Deliver 100 Industrial Cabinets', '2026-11-30');
        $projectTask = $this->projectService->createTask($project, [
            'title' => 'Complete Production Batch of 70 Units',
            'milestone_id' => $milestone->id,
            'assigned_to' => $user->id,
        ]);

        // =========================================================================
        // 5. SALES ORDER INTAKE & ALLOCATION
        // =========================================================================
        $salesOrder = $this->salesService->createSalesOrder($customer, [
            'so_number' => 'SO-2026-METRO-01',
            'order_date' => '2026-10-21',
        ], [
            ['product_id' => $cabinet->id, 'ordered_quantity' => 100.0000, 'unit_price' => 250.0000],
        ]);

        $confirmResult = $this->salesService->confirmOrder($salesOrder, $fgWarehouse);
        $allocation = $confirmResult['allocations']->first();

        // Verifications:
        $this->assertEquals(30.0000, $allocation['reserved_quantity']);
        $this->assertEquals(70.0000, $allocation['production_requirement']);
        $this->assertEquals(0.0000, $this->inventory->getAvailableQuantity($cabinet, $fgWarehouse));

        // =========================================================================
        // 6. PRODUCTION PLANNING & MRP SHORTAGE CALCULATION
        // =========================================================================
        $plan = $this->planningService->createPlan(
            'PLAN-2026-001',
            $cabinet,
            70.0000,
            $salesOrder
        );

        $shortages = $this->planningService->calculateShortages($plan, $rawWarehouse);
        $this->assertEquals(80.0000, $shortages->firstWhere('sku', 'RAW-STL-01')['net_shortage']);
        $this->assertEquals(0.0000, $shortages->firstWhere('sku', 'RAW-HNG-01')['net_shortage']);
        $this->assertEquals(25.0000, $shortages->firstWhere('sku', 'RAW-LCK-01')['net_shortage']);
        $this->assertEquals(40.0000, $shortages->firstWhere('sku', 'RAW-PNT-01')['net_shortage']);

        // Generate Material Request (Hinges excluded automatically)
        $materialRequest = $this->planningService->generateMaterialRequestForShortages($plan, 'MR-2026-001', $rawWarehouse);
        $this->assertCount(3, $materialRequest->items);

        // =========================================================================
        // 7. PROCUREMENT, PURCHASE ORDERS & GOODS RECEIPTS
        // =========================================================================
        $po = $this->purchasingService->createPurchaseOrder($supplier, [
            'po_number' => 'PO-2026-APEX-01',
            'order_date' => '2026-10-22',
        ], [
            ['product_id' => $steel->id, 'ordered_quantity' => 80.0000, 'unit_price' => 4.5000],
            ['product_id' => $locks->id, 'ordered_quantity' => 25.0000, 'unit_price' => 3.7500],
            ['product_id' => $paint->id, 'ordered_quantity' => 40.0000, 'unit_price' => 8.0000],
        ]);
        $this->purchasingService->approvePurchaseOrder($po);

        // Partial Receipt 1: Accept 73 kg of steel (Section 16 requirement)
        $steelPoItem = $po->items->firstWhere('product_id', $steel->id);
        $this->purchasingService->processGoodsReceipt($po, $rawWarehouse, [
            'grn_number' => 'GRN-2026-001',
            'received_date' => '2026-10-23',
        ], [
            [
                'purchase_order_item_id' => $steelPoItem->id,
                'accepted_quantity' => 73.0000,
                'rejected_quantity' => 0.0000,
            ],
        ]);

        $this->assertEquals(PurchaseOrderStatus::PARTIALLY_RECEIVED, $po->fresh()->status);
        $this->assertEquals(273.0000, $this->inventory->getOnHandQuantity($steel, $rawWarehouse));
        $this->assertEquals(7.0000, $steelPoItem->fresh()->outstanding_quantity);

        // Final Receipt 2: Accept remaining 7 kg steel, 25 locks, and 40 L paint
        $locksPoItem = $po->items->firstWhere('product_id', $locks->id);
        $paintPoItem = $po->items->firstWhere('product_id', $paint->id);

        $this->purchasingService->processGoodsReceipt($po->fresh(), $rawWarehouse, [
            'grn_number' => 'GRN-2026-002',
            'received_date' => '2026-10-24',
        ], [
            ['purchase_order_item_id' => $steelPoItem->id, 'accepted_quantity' => 7.0000],
            ['purchase_order_item_id' => $locksPoItem->id, 'accepted_quantity' => 25.0000],
            ['purchase_order_item_id' => $paintPoItem->id, 'accepted_quantity' => 40.0000],
        ]);

        $this->assertEquals(PurchaseOrderStatus::COMPLETED, $po->fresh()->status);
        $this->assertEquals(280.0000, $this->inventory->getOnHandQuantity($steel, $rawWarehouse));
        $this->assertEquals(70.0000, $this->inventory->getOnHandQuantity($locks, $rawWarehouse));
        $this->assertEquals(140.0000, $this->inventory->getOnHandQuantity($paint, $rawWarehouse));

        // =========================================================================
        // 8. MANUFACTURING EXECUTION & FINISHED GOODS INTAKE
        // =========================================================================
        $mo = $this->manufacturingService->createOrder([
            'mo_number' => 'MO-2026-001',
            'product_id' => $cabinet->id,
            'source_warehouse_id' => $rawWarehouse->id,
            'destination_warehouse_id' => $fgWarehouse->id,
            'production_plan_id' => $plan->id,
            'planned_quantity' => 70.0000,
        ]);

        // Issue required raw materials from warehouse into shop floor
        $this->manufacturingService->issueMaterials($mo, [
            ['product_id' => $steel->id, 'quantity' => 280.0000],
            ['product_id' => $hinges->id, 'quantity' => 140.0000],
            ['product_id' => $locks->id, 'quantity' => 70.0000],
            ['product_id' => $paint->id, 'quantity' => 140.0000],
        ]);

        $this->assertEquals(ManufacturingOrderStatus::IN_PROGRESS, $mo->fresh()->status);

        // Advance operations sequence
        foreach ($mo->operations as $operation) {
            $this->manufacturingService->advanceOperation($operation, OperationStatus::COMPLETED);
        }

        // Quality check & intake: 70 units accepted
        $this->manufacturingService->recordProductionOutput(
            mo: $mo,
            acceptedQuantity: 70.0000,
            rejectedQuantity: 0.0000
        );

        $this->assertEquals(ManufacturingOrderStatus::COMPLETED, $mo->fresh()->status);

        // Finished Goods stock is now: 30 (pre-existing) + 70 (newly produced) = 100 units
        $this->assertEquals(100.0000, $this->inventory->getOnHandQuantity($cabinet, $fgWarehouse));

        // =========================================================================
        // 9. ORDER FULFILLMENT & INVOICING
        // =========================================================================
        // Deliver initial 30 units
        $soItem = $salesOrder->items->first();
        $this->salesService->createDeliveryNote($salesOrder, $fgWarehouse, [
            'delivery_number' => 'DN-2026-001',
            'delivery_date' => '2026-10-25',
        ], [
            ['sales_order_item_id' => $soItem->id, 'quantity' => 30.0000],
        ]);

        // Deliver remaining 70 units
        $this->salesService->createDeliveryNote($salesOrder, $fgWarehouse, [
            'delivery_number' => 'DN-2026-002',
            'delivery_date' => '2026-10-26',
        ], [
            ['sales_order_item_id' => $soItem->id, 'quantity' => 70.0000],
        ]);

        $this->assertEquals(SalesOrderStatus::DELIVERED, $salesOrder->fresh()->status);
        $this->assertEquals(0.0000, $this->inventory->getOnHandQuantity($cabinet, $fgWarehouse));

        // Invoice and full payment
        $invoice = $this->salesService->createInvoice($salesOrder, 'INV-2026-METRO-01', '2026-10-26');
        $this->assertEquals(25000.0000, (float) $invoice->total_amount);

        $this->salesService->recordPayment($invoice, 'PAY-METRO-01', 25000.0000, '2026-10-27', 'Wire Transfer');
        $this->assertEquals(InvoiceStatus::PAID, $invoice->fresh()->status);
        $this->assertEquals(0.0000, $invoice->fresh()->balance_due);

        // =========================================================================
        // 10. PROJECT COMPLETION & PROGRESS
        // =========================================================================
        $this->projectService->updateTaskProgress($projectTask, TaskStatus::DONE, 65.0);
        $this->projectService->reachMilestone($milestone);

        $this->assertEquals(100.0, $project->fresh()->progress_percentage);
        $this->assertTrue($milestone->fresh()->is_reached);
    }
}
