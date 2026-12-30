<?php

namespace Tests\Feature;

use App\Enums\MaterialRequestStatus;
use App\Enums\ProductType;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\ProductionPlan;
use App\Models\UnitOfMeasure;
use App\Models\Warehouse;
use App\Services\BomService;
use App\Services\InventoryService;
use App\Services\ProductionPlanningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class ProductionPlanningTest extends TestCase
{
    use RefreshDatabase;

    private ProductionPlanningService $planningService;
    private InventoryService $inventory;
    private Product $cabinet;
    private Product $steel;
    private Product $hinges;
    private Product $locks;
    private Product $paint;
    private Warehouse $rawWarehouse;

    protected function setUp(): void
    {
        parent::setUp();

        $this->planningService = app(ProductionPlanningService::class);
        $this->inventory = app(InventoryService::class);
        $bomService = app(BomService::class);

        $uomKg = UnitOfMeasure::create(['code' => 'KG', 'name' => 'Kilogram', 'symbol' => 'kg']);
        $uomPcs = UnitOfMeasure::create(['code' => 'PCS', 'name' => 'Pieces', 'symbol' => 'pcs']);
        $uomLtr = UnitOfMeasure::create(['code' => 'LTR', 'name' => 'Liters', 'symbol' => 'L']);

        $this->rawWarehouse = Warehouse::create(['code' => 'WH-RAW-01', 'name' => 'Raw Materials Storage']);

        // 1. Master Items
        $this->cabinet = Product::create([
            'sku' => 'CAB-IND-01',
            'name' => 'Industrial Metal Cabinet',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $uomPcs->id,
        ]);

        $this->steel = Product::create([
            'sku' => 'RAW-STL-01',
            'name' => 'Steel Sheet 2mm',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uomKg->id,
        ]);

        $this->hinges = Product::create([
            'sku' => 'RAW-HNG-01',
            'name' => 'Heavy Duty Steel Hinges',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uomPcs->id,
        ]);

        $this->locks = Product::create([
            'sku' => 'RAW-LCK-01',
            'name' => 'Industrial Cam Lock',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uomPcs->id,
        ]);

        $this->paint = Product::create([
            'sku' => 'RAW-PNT-01',
            'name' => 'Industrial Powder Coating Paint',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uomLtr->id,
        ]);

        // 2. Approved BOM for 1 Cabinet (4kg steel, 2 hinges, 1 lock, 2L paint)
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

        // 3. Section 16 Acceptance Scenario: Ingest Usable Raw Material Stock
        // Steel: 200 kg, Hinges: 160 pcs, Locks: 45 pcs, Paint: 100 L
        $this->inventory->recordMovement($this->steel, $this->rawWarehouse, StockMovementType::PURCHASE_RECEIPT, 'in', 200.0000);
        $this->inventory->recordMovement($this->hinges, $this->rawWarehouse, StockMovementType::PURCHASE_RECEIPT, 'in', 160.0000);
        $this->inventory->recordMovement($this->locks, $this->rawWarehouse, StockMovementType::PURCHASE_RECEIPT, 'in', 45.0000);
        $this->inventory->recordMovement($this->paint, $this->rawWarehouse, StockMovementType::PURCHASE_RECEIPT, 'in', 100.0000);
    }

    public function test_mrp_calculates_exact_shortages_for_section_16_scenario(): void
    {
        // Target: 70 Industrial Metal Cabinets
        $plan = $this->planningService->createPlan(
            'PLAN-2026-001',
            $this->cabinet,
            70.0000
        );

        $shortages = $this->planningService->calculateShortages($plan, $this->rawWarehouse);

        $steel = $shortages->firstWhere('sku', 'RAW-STL-01');
        $hinges = $shortages->firstWhere('sku', 'RAW-HNG-01');
        $locks = $shortages->firstWhere('sku', 'RAW-LCK-01');
        $paint = $shortages->firstWhere('sku', 'RAW-PNT-01');

        // Section 16 Verification:
        // Steel: 280 required - 200 on hand = 80 shortage
        $this->assertEquals(280.0000, $steel['gross_required']);
        $this->assertEquals(200.0000, $steel['usable_stock']);
        $this->assertEquals(80.0000, $steel['net_shortage'], 'Steel net shortage must be exactly 80 kg');

        // Hinges: 140 required - 160 on hand = 0 shortage
        $this->assertEquals(140.0000, $hinges['gross_required']);
        $this->assertEquals(160.0000, $hinges['usable_stock']);
        $this->assertEquals(0.0000, $hinges['net_shortage'], 'Hinges net shortage must be 0 pcs');

        // Locks: 70 required - 45 on hand = 25 shortage
        $this->assertEquals(70.0000, $locks['gross_required']);
        $this->assertEquals(45.0000, $locks['usable_stock']);
        $this->assertEquals(25.0000, $locks['net_shortage'], 'Locks net shortage must be exactly 25 pcs');

        // Paint: 140 required - 100 on hand = 40 shortage
        $this->assertEquals(140.0000, $paint['gross_required']);
        $this->assertEquals(100.0000, $paint['usable_stock']);
        $this->assertEquals(40.0000, $paint['net_shortage'], 'Paint net shortage must be exactly 40 L');
    }

    public function test_material_request_generation_creates_items_only_for_shortages(): void
    {
        $plan = $this->planningService->createPlan('PLAN-2026-002', $this->cabinet, 70.0000);

        $request = $this->planningService->generateMaterialRequestForShortages(
            $plan,
            'MR-2026-001',
            $this->rawWarehouse
        );

        $this->assertNotNull($request);
        $this->assertEquals(MaterialRequestStatus::SUBMITTED, $request->status);
        $this->assertEquals($plan->id, $request->production_plan_id);

        // Hinges had 0 shortage, so only 3 items must be requested (Steel, Locks, Paint)
        $this->assertCount(3, $request->items);

        $steelItem = $request->items->firstWhere('product_id', $this->steel->id);
        $locksItem = $request->items->firstWhere('product_id', $this->locks->id);
        $paintItem = $request->items->firstWhere('product_id', $this->paint->id);
        $hingesItem = $request->items->firstWhere('product_id', $this->hinges->id);

        $this->assertNotNull($steelItem);
        $this->assertEquals(80.0000, $steelItem->required_quantity);

        $this->assertNotNull($locksItem);
        $this->assertEquals(25.0000, $locksItem->required_quantity);

        $this->assertNotNull($paintItem);
        $this->assertEquals(40.0000, $paintItem->required_quantity);

        $this->assertNull($hingesItem, 'Hinges should not be requested since net shortage is 0');
    }

    public function test_prevent_duplicate_material_requests_for_same_production_plan(): void
    {
        $plan = $this->planningService->createPlan('PLAN-2026-003', $this->cabinet, 70.0000);

        $this->planningService->generateMaterialRequestForShortages(
            $plan,
            'MR-2026-ORIGINAL',
            $this->rawWarehouse
        );

        $this->expectException(RuntimeException::class);

        // Attempt second generation for the same plan
        $this->planningService->generateMaterialRequestForShortages(
            $plan,
            'MR-2026-DUPLICATE',
            $this->rawWarehouse
        );
    }
}