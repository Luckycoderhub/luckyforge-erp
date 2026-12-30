<?php

namespace Tests\Feature;

use App\Enums\ManufacturingOrderStatus;
use App\Enums\OperationStatus;
use App\Enums\ProductType;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\UnitOfMeasure;
use App\Models\Warehouse;
use App\Services\BomService;
use App\Services\InventoryService;
use App\Services\ManufacturingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ManufacturingTest extends TestCase
{
    use RefreshDatabase;

    private ManufacturingService $manufacturingService;
    private InventoryService $inventory;
    private Product $cabinet;
    private Product $steel;
    private Product $hinges;
    private Product $locks;
    private Product $paint;
    private Warehouse $rawWarehouse;
    private Warehouse $fgWarehouse;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manufacturingService = app(ManufacturingService::class);
        $this->inventory = app(InventoryService::class);
        $bomService = app(BomService::class);

        $uomKg = UnitOfMeasure::create(['code' => 'KG', 'name' => 'Kilogram', 'symbol' => 'kg']);
        $uomPcs = UnitOfMeasure::create(['code' => 'PCS', 'name' => 'Pieces', 'symbol' => 'pcs']);
        $uomLtr = UnitOfMeasure::create(['code' => 'LTR', 'name' => 'Liters', 'symbol' => 'L']);

        $this->rawWarehouse = Warehouse::create(['code' => 'WH-RAW-01', 'name' => 'Raw Materials Storage']);
        $this->fgWarehouse = Warehouse::create(['code' => 'WH-FG-01', 'name' => 'Finished Goods Warehouse']);

        $this->cabinet = Product::create([
            'sku' => 'CAB-IND-01',
            'name' => 'Industrial Metal Cabinet',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $uomPcs->id,
            'standard_cost' => 120.0000,
        ]);

        $this->steel = Product::create([
            'sku' => 'RAW-STL-01',
            'name' => 'Steel Sheet 2mm',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uomKg->id,
            'standard_cost' => 4.5000,
        ]);

        $this->hinges = Product::create([
            'sku' => 'RAW-HNG-01',
            'name' => 'Heavy Duty Steel Hinges',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uomPcs->id,
            'standard_cost' => 1.2500,
        ]);

        $this->locks = Product::create([
            'sku' => 'RAW-LCK-01',
            'name' => 'Industrial Cam Lock',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uomPcs->id,
            'standard_cost' => 3.7500,
        ]);

        $this->paint = Product::create([
            'sku' => 'RAW-PNT-01',
            'name' => 'Industrial Powder Coating Paint',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uomLtr->id,
            'standard_cost' => 8.0000,
        ]);

        // Approved BOM for 1 Cabinet (4kg steel, 2 hinges, 1 lock, 2L paint)
        $bom = $bomService->createBom([
            'bom_number' => 'BOM-CAB-001',
            'product_id' => $this->cabinet->id,
            'output_quantity' => 1.0000,
        ], [
            ['product_id' => $this->steel->id, 'quantity' => 4.0000],
            ['product_id' => $this->hinges->id, 'quantity' => 2.0000],
            ['product_id' => $this->locks->id, 'quantity' => 1.0000],
            ['product_id' => $this->paint->id, 'quantity' => 2.0000],
        ]);
        $bomService->approveBom($bom);

        // Pre-load warehouse with raw materials
        $this->inventory->recordMovement($this->steel, $this->rawWarehouse, StockMovementType::PURCHASE_RECEIPT, 'in', 300.0000);
        $this->inventory->recordMovement($this->hinges, $this->rawWarehouse, StockMovementType::PURCHASE_RECEIPT, 'in', 200.0000);
        $this->inventory->recordMovement($this->locks, $this->rawWarehouse, StockMovementType::PURCHASE_RECEIPT, 'in', 100.0000);
        $this->inventory->recordMovement($this->paint, $this->rawWarehouse, StockMovementType::PURCHASE_RECEIPT, 'in', 200.0000);
    }

    public function test_complete_manufacturing_order_workflow_with_quality_quarantine(): void
    {
        // 1. Create MO for 70 Industrial Metal Cabinets
        $mo = $this->manufacturingService->createOrder([
            'mo_number' => 'MO-2026-001',
            'product_id' => $this->cabinet->id,
            'source_warehouse_id' => $this->rawWarehouse->id,
            'destination_warehouse_id' => $this->fgWarehouse->id,
            'planned_quantity' => 70.0000,
        ]);

        $this->assertEquals(ManufacturingOrderStatus::CONFIRMED, $mo->status);
        $this->assertCount(4, $mo->items);
        $this->assertCount(6, $mo->operations); // Default 6 shop-floor operations

        // Verify component requirement snapshot
        $steelItem = $mo->items->firstWhere('product_id', $this->steel->id);
        $this->assertEquals(280.0000, (float) $steelItem->planned_quantity); // 70 * 4kg

        // 2. Issue Raw Materials (Full consumption for steel: 280 kg)
        $this->manufacturingService->issueMaterials($mo, [
            ['product_id' => $this->steel->id, 'quantity' => 280.0000],
        ]);

        $this->assertEquals(ManufacturingOrderStatus::IN_PROGRESS, $mo->fresh()->status);
        $this->assertEquals(280.0000, (float) $steelItem->fresh()->consumed_quantity);

        // Raw warehouse steel balance: 300 - 280 = 20 kg remaining
        $this->assertEquals(20.0000, $this->inventory->getOnHandQuantity($this->steel, $this->rawWarehouse));

        // 3. Advance Operations (Complete Cutting step)
        $cuttingOp = $mo->operations->first();
        $this->assertEquals('Cutting', $cuttingOp->name);
        $this->manufacturingService->advanceOperation($cuttingOp, OperationStatus::COMPLETED);
        $this->assertEquals(OperationStatus::COMPLETED, $cuttingOp->fresh()->status);
        $this->assertNotNull($cuttingOp->fresh()->completed_at);

        // 4. Record Quality Output: 68 Accepted, 2 Rejected (e.g. Paint finish defect)
        $this->manufacturingService->recordProductionOutput(
            mo: $mo,
            acceptedQuantity: 68.0000,
            rejectedQuantity: 2.0000,
            rejectionReason: 'Surface paint blistering on 2 enclosures'
        );

        $refreshedMo = $mo->fresh();

        // 5. Verifications:
        // Completed quantity = 68, Rejected = 2, Status = COMPLETED
        $this->assertEquals(68.0000, (float) $refreshedMo->completed_quantity);
        $this->assertEquals(2.0000, (float) $refreshedMo->rejected_quantity);
        $this->assertEquals(ManufacturingOrderStatus::COMPLETED, $refreshedMo->status);
        $this->assertNotNull($refreshedMo->actual_end_date);

        // Usable finished-goods stock in Destination Warehouse must be EXACTLY 68 (Rejected 2 are excluded)
        $fgStock = $this->inventory->getOnHandQuantity($this->cabinet, $this->fgWarehouse);
        $this->assertEquals(68.0000, $fgStock, 'Only accepted 68 units must enter usable inventory');
    }

    public function test_recording_output_exceeding_planned_quantity_is_rejected(): void
    {
        $mo = $this->manufacturingService->createOrder([
            'mo_number' => 'MO-OVERRUN',
            'product_id' => $this->cabinet->id,
            'source_warehouse_id' => $this->rawWarehouse->id,
            'destination_warehouse_id' => $this->fgWarehouse->id,
            'planned_quantity' => 10.0000,
        ]);

        $this->expectException(InvalidArgumentException::class);

        // Attempting to complete 15 units on a 10 unit order
        $this->manufacturingService->recordProductionOutput($mo, 15.0000);
    }
}