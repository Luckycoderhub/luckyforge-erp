<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Enums\StockMovementType;
use App\Models\MaterialRequest;
use App\Models\Product;
use App\Models\ReorderRule;
use App\Models\UnitOfMeasure;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Services\ReorderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReorderPointTest extends TestCase
{
    use RefreshDatabase;

    private Product $steel;
    private Warehouse $warehouse;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = \App\Models\User::factory()->create(['role' => \App\Enums\Role::ADMIN]);
        $this->actingAs($admin);

        $uomKg = UnitOfMeasure::create(['code' => 'KG', 'name' => 'Kilogram', 'symbol' => 'kg']);
        $this->warehouse = Warehouse::create(['code' => 'WH-RAW-01', 'name' => 'Raw Materials Storage']);

        $this->steel = Product::create([
            'sku' => 'RAW-STL-01',
            'name' => 'Steel Sheet 2mm',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uomKg->id,
            'standard_cost' => 4.5000,
        ]);

        // Establish opening balance of 100 kg
        app(InventoryService::class)->recordMovement(
            product: $this->steel,
            warehouse: $this->warehouse,
            type: StockMovementType::INITIAL_STOCK,
            direction: 'in',
            quantity: 100.0000,
            unitCost: 4.5000
        );
    }

    public function test_can_configure_reorder_rule_via_web(): void
    {
        $response =$this->post(route('inventory.reorder-rules.save'), [
            'product_id' => $this->steel->id,
            'warehouse_id' => $this->warehouse->id,
            'reorder_point' => 50.0000,
            'reorder_quantity' => 120.0000,
            'is_auto_reorder_enabled' => '1',
        ]);

        $response->assertRedirect();$this->assertDatabaseHas('reorder_rules', [
            'product_id' => $this->steel->id,
            'warehouse_id' => $this->warehouse->id,
            'reorder_point' => 50.0000,
            'reorder_quantity' => 120.0000,
            'is_auto_reorder_enabled' => true,
        ]);
    }

    public function test_outbound_issue_breaching_threshold_spawns_auto_material_request(): void
    {
        // 1. Configure Rule: Min 50kg, Reorder 100kg
        ReorderRule::create([
            'product_id' => $this->steel->id,
            'warehouse_id' => $this->warehouse->id,
            'reorder_point' => 50.0000,
            'reorder_quantity' => 100.0000,
            'is_auto_reorder_enabled' => true,
        ]);

        // 2. Issue 60kg out (100 - 60 = 40kg remaining, which is < 50kg threshold)
        app(InventoryService::class)->recordMovement(
            product: $this->steel,
            warehouse: $this->warehouse,
            type: StockMovementType::ADJUSTMENT_OUT,
            direction: 'out',
            quantity: 60.0000,
            unitCost: 4.5000
        );

        // 3. Verify an automated material requisition was created
        $this->assertDatabaseHas('material_requests', [
            'status' => 'submitted',
        ]);

        $this->assertDatabaseHas('material_request_items', [
            'product_id' => $this->steel->id,
            'required_quantity' => 100.0000,
        ]);
    }

    public function test_reorder_check_does_not_duplicate_existing_open_requests(): void
    {
        ReorderRule::create([
            'product_id' => $this->steel->id,
            'warehouse_id' => $this->warehouse->id,
            'reorder_point' => 150.0000,
            'reorder_quantity' => 100.0000,
            'is_auto_reorder_enabled' => true,
        ]);

        $reorderService = app(ReorderService::class);

        // First trigger creates the requisition
        $firstReq =$reorderService->evaluateStockLevel($this->steel,$this->warehouse);
        // Second evaluation skips to avoid spamming duplicate POs
        $secondReq =$reorderService->evaluateStockLevel($this->steel,$this->warehouse);

        $this->assertNull($secondReq);
        $this->assertEquals(1, MaterialRequest::count());
    }

    public function test_reorder_rules_index_filters_and_toggle_panel_renders(): void
    {
        ReorderRule::create([
            'product_id' => $this->steel->id,
            'warehouse_id' => $this->warehouse->id,
            'reorder_point' => 50.0000,
            'reorder_quantity' => 100.0000,
            'is_auto_reorder_enabled' => true,
        ]);

        $response = $this->get(route('inventory.reorder-rules.index'));
        $response->assertStatus(200);
        $response->assertSee('Filters');
        $response->assertSee('rules-filter-panel');
        $response->assertSee('RAW-STL-01');

        $filteredResponse = $this->get(route('inventory.reorder-rules.index', [
            'search' => 'NON-EXISTENT',
        ]));
        $filteredResponse->assertStatus(200);
        $filteredResponse->assertSee('No automated reorder thresholds configured');
    }
}