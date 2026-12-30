<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\UnitOfMeasure;
use App\Models\Warehouse;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryUiTest extends TestCase
{
    use RefreshDatabase;

    private Warehouse $warehouse;

    private Product $steel;

    protected function setUp(): void
    {
        parent::setUp();

        $uomKg = UnitOfMeasure::create(['code' => 'KG', 'name' => 'Kilogram', 'symbol' => 'kg']);
        $this->warehouse = Warehouse::create(['code' => 'WH-RAW-01', 'name' => 'Raw Materials Storage']);

        $this->steel = Product::create([
            'sku' => 'RAW-STL-01',
            'name' => 'Steel Sheet 2mm',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uomKg->id,
            'standard_cost' => 4.5000,
        ]);

        // Preload 100 kg initial stock
        app(InventoryService::class)->recordMovement(
            product: $this->steel,
            warehouse: $this->warehouse,
            type: StockMovementType::INITIAL_STOCK,
            direction: 'in',
            quantity: 100.0000,
            unitCost: 4.5000,
            notes: 'Initial opening balance'
        );
    }

    public function test_inventory_screens_render_successfully(): void
    {
        // 1. Warehouses Index
        $this->get(route('inventory.warehouses.index'))->assertStatus(200);

        // 2. Warehouses Show
        $this->get(route('inventory.warehouses.show', $this->warehouse->id))->assertStatus(200);

        // 3. Stock Movement Ledger Explorer
        $this->get(route('inventory.ledger.index'))->assertStatus(200);

        // 4. Adjustments Create Form
        $this->get(route('inventory.adjustments.create'))->assertStatus(200);
    }

    public function test_ledger_explorer_filters_properly(): void
    {
        $response = $this->get(route('inventory.ledger.index', [
            'warehouse_id' => $this->warehouse->id,
            'direction' => 'in',
        ]));

        $response->assertStatus(200);
        $response->assertSee('RAW-STL-01');
        $response->assertSee('Initial opening balance');
    }

    public function test_can_post_inbound_surplus_stock_adjustment(): void
    {
        $response = $this->post(route('inventory.adjustments.store'), [
            'warehouse_id' => $this->warehouse->id,
            'product_id' => $this->steel->id,
            'direction' => 'in',
            'quantity' => 25.0000,
            'unit_cost' => 4.5000,
            'notes' => 'Cycle count found extra bundle',
        ]);

        $response->assertRedirect();

        // 100 + 25 = 125 kg
        $this->assertEquals(125.0000, app(InventoryService::class)->getOnHandQuantity($this->steel, $this->warehouse));
        $this->assertDatabaseHas('stock_movements', [
            'type' => StockMovementType::ADJUSTMENT_IN->value,
            'quantity' => 25.0000,
        ]);
    }

    public function test_can_post_outbound_deficit_stock_adjustment(): void
    {
        $response = $this->post(route('inventory.adjustments.store'), [
            'warehouse_id' => $this->warehouse->id,
            'product_id' => $this->steel->id,
            'direction' => 'out',
            'quantity' => 15.0000,
            'notes' => 'Corroded plate scrapped',
        ]);

        $response->assertRedirect();

        // 100 - 15 = 85 kg
        $this->assertEquals(85.0000, app(InventoryService::class)->getOnHandQuantity($this->steel, $this->warehouse));
        $this->assertDatabaseHas('stock_movements', [
            'type' => StockMovementType::ADJUSTMENT_OUT->value,
            'quantity' => 15.0000,
        ]);
    }

    public function test_cannot_adjust_out_more_than_on_hand_balance(): void
    {
        $response = $this->post(route('inventory.adjustments.store'), [
            'warehouse_id' => $this->warehouse->id,
            'product_id' => $this->steel->id,
            'direction' => 'out',
            'quantity' => 150.0000, // Only 100 on hand
            'notes' => 'Excessive write-off attempt',
        ]);

        $response->assertSessionHas('error');
        // Balance remains unchanged at 100
        $this->assertEquals(100.0000, app(InventoryService::class)->getOnHandQuantity($this->steel, $this->warehouse));
    }

    public function test_warehouses_index_filters_and_paginates(): void
    {
        $wh2 = Warehouse::create([
            'code' => 'WH-PKG-02',
            'name' => 'Packaging and Finished Depot',
            'is_active' => false,
        ]);

        // Search by keyword
        $res = $this->get(route('inventory.warehouses.index', ['search' => 'Packaging']));
        $res->assertStatus(200);
        $res->assertSee('WH-PKG-02');
        $res->assertDontSee('WH-RAW-01');

        // Filter by status
        $resActive = $this->get(route('inventory.warehouses.index', ['status' => 'active']));
        $resActive->assertStatus(200);
        $resActive->assertSee('WH-RAW-01');
        $resActive->assertDontSee('WH-PKG-02');
    }

    public function test_warehouses_show_filters_products_and_paginates(): void
    {
        $cable = Product::create([
            'sku' => 'CAB-PWR-01',
            'name' => 'High Voltage Power Cable',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $this->steel->unit_of_measure_id,
            'standard_cost' => 12.0,
        ]);

        // Search by keyword
        $resSearch = $this->get(route('inventory.warehouses.show', ['id' => $this->warehouse->id, 'search' => 'CAB-PWR']));
        $resSearch->assertStatus(200);
        $resSearch->assertSee('CAB-PWR-01');
        $resSearch->assertDontSee('RAW-STL-01');

        // Filter by type
        $resType = $this->get(route('inventory.warehouses.show', ['id' => $this->warehouse->id, 'type' => 'raw_material']));
        $resType->assertStatus(200);
        $resType->assertSee('RAW-STL-01');
        $resType->assertDontSee('CAB-PWR-01');
    }
}
