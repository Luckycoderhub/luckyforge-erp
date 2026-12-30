<?php

namespace Tests\Feature;

use App\Enums\BomStatus;
use App\Enums\ManufacturingOrderStatus;
use App\Enums\ProductType;
use App\Enums\StockMovementType;
use App\Models\Bom;
use App\Models\ManufacturingOrder;
use App\Models\Product;
use App\Models\UnitOfMeasure;
use App\Models\Warehouse;
use App\Services\BomService;
use App\Services\InventoryService;
use App\Services\ManufacturingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManufacturingUiTest extends TestCase
{
    use RefreshDatabase;

    private Product $cabinet;
    private Product $steel;
    private Warehouse $rawWarehouse;
    private Warehouse $fgWarehouse;
    private Bom $approvedBom;

    protected function setUp(): void
    {
        parent::setUp();

        $uomKg = UnitOfMeasure::create(['code' => 'KG', 'name' => 'Kilogram', 'symbol' => 'kg']);
        $uomPcs = UnitOfMeasure::create(['code' => 'PCS', 'name' => 'Pieces', 'symbol' => 'pcs']);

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

        $bomService = app(BomService::class);
        $this->approvedBom = $bomService->createBom([
            'bom_number' => 'BOM-CAB-001',
            'product_id' => $this->cabinet->id,
            'output_quantity' => 1.0000,
        ], [
            ['product_id' => $this->steel->id, 'quantity' => 4.0000],
        ]);
        $bomService->approveBom($this->approvedBom);
    }

    public function test_bom_screens_render_successfully(): void
    {
        // 1. Index
        $response = $this->get(route('manufacturing.boms.index'));
        $response->assertStatus(200);
        $response->assertSee('BOM-CAB-001');

        // 2. Create Screen
        $response = $this->get(route('manufacturing.boms.create'));
        $response->assertStatus(200);
        $response->assertSee('Create Bill of Materials');

        // 3. Detail Screen
        $response = $this->get(route('manufacturing.boms.show', $this->approvedBom->id));
        $response->assertStatus(200);
        $response->assertSee('BOM-CAB-001');
    }

    public function test_can_create_bom_via_web_form(): void
    {
        $response = $this->post(route('manufacturing.boms.store'), [
            'bom_number' => 'BOM-NEW-WEB',
            'product_id' => $this->cabinet->id,
            'output_quantity' => 1.0000,
            'items' => [
                ['product_id' => $this->steel->id, 'quantity' => 5.0000, 'scrap_percentage' => 0.00],
            ],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('boms', ['bom_number' => 'BOM-NEW-WEB']);
    }

    public function test_manufacturing_order_web_workflow(): void
    {
        // 1. Preload 500kg raw steel in warehouse
        app(InventoryService::class)->recordMovement(
            $this->steel,
            $this->rawWarehouse,
            StockMovementType::PURCHASE_RECEIPT,
            'in',
            500.0000
        );

        // 2. Schedule MO for 10 Cabinets via web post
        $response = $this->post(route('manufacturing.orders.store'), [
            'mo_number' => 'MO-WEB-001',
            'product_id' => $this->cabinet->id,
            'source_warehouse_id' => $this->rawWarehouse->id,
            'destination_warehouse_id' => $this->fgWarehouse->id,
            'planned_quantity' => 10.0000,
        ]);

        $response->assertRedirect();
        $mo = ManufacturingOrder::where('mo_number', 'MO-WEB-001')->firstOrFail();
        $this->assertEquals(ManufacturingOrderStatus::CONFIRMED, $mo->status);

        // 3. Detail & Execution Screen
        $this->get(route('manufacturing.orders.show', $mo->id))->assertStatus(200);

        // 4. Issue 40 kg Steel via web form
        $issueResponse = $this->post(route('manufacturing.orders.issue', $mo->id), [
            'issues' => [
                ['product_id' => $this->steel->id, 'quantity' => 40.0000],
            ],
        ]);
        $issueResponse->assertRedirect();
        $this->assertEquals(ManufacturingOrderStatus::IN_PROGRESS, $mo->fresh()->status);

        // 5. Complete operation step
        $op = $mo->operations->first();
        $opResponse = $this->post(route('manufacturing.orders.advance-op', ['id' => $mo->id, 'operationId' => $op->id]), [
            'status' => 'completed',
        ]);
        $opResponse->assertRedirect();

        // 6. Record 10 units finished goods output
        $outputResponse = $this->post(route('manufacturing.orders.record-output', $mo->id), [
            'accepted_quantity' => 10.0000,
            'rejected_quantity' => 0.0000,
        ]);
        $outputResponse->assertRedirect();

        $this->assertEquals(ManufacturingOrderStatus::COMPLETED, $mo->fresh()->status);
        $this->assertEquals(10.0000, app(InventoryService::class)->getOnHandQuantity($this->cabinet, $this->fgWarehouse));
    }
}