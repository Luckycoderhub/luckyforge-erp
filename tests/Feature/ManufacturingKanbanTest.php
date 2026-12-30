<?php

namespace Tests\Feature;

use App\Enums\BomStatus;
use App\Enums\ManufacturingOrderStatus;
use App\Enums\OperationStatus;
use App\Enums\ProductType;
use App\Models\Bom;
use App\Models\ManufacturingOperation;
use App\Models\ManufacturingOrder;
use App\Models\Product;
use App\Models\UnitOfMeasure;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManufacturingKanbanTest extends TestCase
{
    use RefreshDatabase;

    private ManufacturingOrder $order;

    private ManufacturingOperation $operation;

    protected function setUp(): void
    {
        parent::setUp();

        $uom = UnitOfMeasure::create(['code' => 'PCS', 'name' => 'Pieces', 'symbol' => 'pcs']);
        $whRaw = Warehouse::create(['code' => 'WH-RAW-TEST', 'name' => 'Raw Warehouse']);
        $whFg = Warehouse::create(['code' => 'WH-FG-TEST', 'name' => 'Finished Warehouse']);

        $product = Product::create([
            'sku' => 'KANBAN-PROD-01',
            'name' => 'Heavy Duty Fixture',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $uom->id,
            'standard_cost' => 150.0000,
        ]);

        $bom = Bom::create([
            'bom_number' => 'BOM-KANBAN-01',
            'product_id' => $product->id,
            'output_quantity' => 1.0000,
            'status' => BomStatus::APPROVED,
            'is_active' => true,
        ]);

        $this->order = ManufacturingOrder::create([
            'mo_number' => 'MO-KANBAN-001',
            'bom_id' => $bom->id,
            'product_id' => $product->id,
            'source_warehouse_id' => $whRaw->id,
            'destination_warehouse_id' => $whFg->id,
            'planned_quantity' => 10.0000,
            'completed_quantity' => 0.0000,
            'status' => ManufacturingOrderStatus::CONFIRMED,
        ]);

        $this->operation = ManufacturingOperation::create([
            'manufacturing_order_id' => $this->order->id,
            'sequence' => 1,
            'name' => 'CNC Milling',
            'status' => OperationStatus::PENDING,
        ]);
    }

    public function test_kanban_screen_renders_successfully(): void
    {
        $response = $this->get(route('manufacturing.kanban.index'));

        $response->assertStatus(200);
        $response->assertSee('Shop-Floor Work Center Kanban');
        $response->assertSee('CNC Milling');
        $response->assertSee('MO-KANBAN-001');
    }

    public function test_dragging_operation_updates_status_and_parent_order(): void
    {
        $response = $this->patchJson(route('manufacturing.kanban.update-status', $this->operation->id), [
            'status' => 'in_progress',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertEquals(OperationStatus::IN_PROGRESS, $this->operation->fresh()->status);
        // Parent MO should advance to in_progress
        $this->assertEquals(ManufacturingOrderStatus::IN_PROGRESS, $this->order->fresh()->status);
    }

    public function test_completing_operation_sets_completed_at_timestamp(): void
    {
        $response = $this->patchJson(route('manufacturing.kanban.update-status', $this->operation->id), [
            'status' => 'completed',
        ]);

        $response->assertStatus(200);
        $this->assertNotNull($this->operation->fresh()->completed_at);
        $this->assertEquals(OperationStatus::COMPLETED, $this->operation->fresh()->status);

        // Moving back to pending should reset completed_at to null
        $resetResponse = $this->patchJson(route('manufacturing.kanban.update-status', $this->operation->id), [
            'status' => 'pending',
        ]);

        $resetResponse->assertStatus(200);
        $this->assertNull($this->operation->fresh()->completed_at);
        $this->assertEquals(OperationStatus::PENDING, $this->operation->fresh()->status);
    }

    public function test_kanban_filters_by_station_and_search(): void
    {
        // Add second operation on a different station
        $op2 = ManufacturingOperation::create([
            'manufacturing_order_id' => $this->order->id,
            'sequence' => 2,
            'name' => 'Assembly Bench',
            'status' => OperationStatus::PENDING,
        ]);

        // Station filter for CNC Milling should show CNC Milling Seq #1 and exclude Assembly Bench Seq #2
        $responseStation = $this->get(route('manufacturing.kanban.index', ['station' => 'CNC Milling']));
        $responseStation->assertOk();
        $responseStation->assertSee('CNC Milling');
        $responseStation->assertSee('Seq #1');
        $responseStation->assertDontSee('Seq #2');

        // Search filter matching SKU
        $responseSearch = $this->get(route('manufacturing.kanban.index', ['search' => 'KANBAN-PROD-01']));
        $responseSearch->assertOk();
        $responseSearch->assertSee('MO-KANBAN-001');

        // Search filter with non-matching query
        $responseNoMatch = $this->get(route('manufacturing.kanban.index', ['search' => 'NON-EXISTENT-SKU-999']));
        $responseNoMatch->assertOk();
        $responseNoMatch->assertDontSee('MO-KANBAN-001');
    }

    public function test_invalid_status_is_rejected(): void
    {
        $response = $this->patchJson(route('manufacturing.kanban.update-status', $this->operation->id), [
            'status' => 'invalid_status',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['status']);
    }
}
