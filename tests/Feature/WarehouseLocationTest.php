<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\UnitOfMeasure;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarehouseLocationTest extends TestCase
{
    use RefreshDatabase;

    private Warehouse $warehouse;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $uom = UnitOfMeasure::create(['code' => 'PCS', 'name' => 'Pieces', 'symbol' => 'pcs']);
        $this->warehouse = Warehouse::create(['code' => 'WH-LOC-TEST', 'name' => 'Location Test Facility']);

        $this->product = Product::create([
            'sku' => 'BIN-PROD-01',
            'name' => 'Machined Roller Bearing',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uom->id,
            'standard_cost' => 12.0000,
        ]);
    }

    public function test_can_create_single_bin_location(): void
    {
        $response = $this->post(route('inventory.warehouses.locations.store', $this->warehouse->id), [
            'code' => 'A01-R01-S1-B01',
            'aisle' => 'A01',
            'rack' => 'R01',
            'shelf' => 'S1',
            'bin' => 'B01',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('warehouse_locations', [
            'warehouse_id' => $this->warehouse->id,
            'code' => 'A01-R01-S1-B01',
        ]);
    }

    public function test_bulk_coordinate_generator_creates_grid(): void
    {
        $response = $this->post(route('inventory.warehouses.locations.bulk', $this->warehouse->id), [
            'aisle_prefix' => 'A02',
            'rack_count' => 2,
            'shelf_count' => 2,
            'bin_count' => 2,
            'default_capacity' => 150.00,
        ]);

        $response->assertRedirect();
        // 2 racks * 2 shelves * 2 bins = 8 locations
        $this->assertEquals(8, WarehouseLocation::where('warehouse_id', $this->warehouse->id)->count());
        $this->assertDatabaseHas('warehouse_locations', [
            'code' => 'A02-R01-S1-B01',
            'max_capacity' => 150.0000,
        ]);
    }

    public function test_stock_movement_ledger_tracks_bin_location(): void
    {
        $bin = WarehouseLocation::create([
            'warehouse_id' => $this->warehouse->id,
            'code' => 'A01-R01-S1-B01',
            'is_active' => true,
        ]);

        $movement = app(InventoryService::class)->recordMovement(
            product: $this->product,
            warehouse: $this->warehouse,
            type: StockMovementType::INITIAL_STOCK,
            direction: 'in',
            quantity: 50.0000,
            unitCost: 12.0000,
            reference: null,
            notes: 'Put-away into Bin A01',
            location: $bin
        );

        $this->assertDatabaseHas('stock_movements', [
            'id' => $movement->id,
            'warehouse_location_id' => $bin->id,
            'quantity' => 50.0000,
        ]);

        $this->assertEquals(50.0000, $bin->getProductStock($this->product));
        $this->assertEquals(50.0000, $bin->getTotalStoredVolume());
    }

    public function test_cannot_delete_bin_with_active_inventory(): void
    {
        $bin = WarehouseLocation::create([
            'warehouse_id' => $this->warehouse->id,
            'code' => 'A01-R01-S1-B01',
            'is_active' => true,
        ]);

        app(InventoryService::class)->recordMovement(
            product: $this->product,
            warehouse: $this->warehouse,
            type: StockMovementType::INITIAL_STOCK,
            direction: 'in',
            quantity: 10.0000,
            unitCost: 12.0000,
            location: $bin
        );

        $response = $this->delete(route('inventory.warehouses.locations.destroy', [$this->warehouse->id, $bin->id]));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('warehouse_locations', ['id' => $bin->id]);
    }

    public function test_can_delete_empty_bin(): void
    {
        $bin = WarehouseLocation::create([
            'warehouse_id' => $this->warehouse->id,
            'code' => 'A01-EMPTY-BIN',
            'is_active' => true,
        ]);

        $response = $this->delete(route('inventory.warehouses.locations.destroy', [$this->warehouse->id, $bin->id]));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('warehouse_locations', ['id' => $bin->id]);
    }

    public function test_cannot_deduct_more_than_bin_stock(): void
    {
        $bin = WarehouseLocation::create([
            'warehouse_id' => $this->warehouse->id,
            'code' => 'A01-R01-S1-B01',
            'is_active' => true,
        ]);

        // Put 10 units into bin
        app(InventoryService::class)->recordMovement(
            product: $this->product,
            warehouse: $this->warehouse,
            type: StockMovementType::INITIAL_STOCK,
            direction: 'in',
            quantity: 10.0000,
            unitCost: 12.0000,
            location: $bin
        );

        // Put another 10 units into warehouse general stock so warehouse total is 20
        app(InventoryService::class)->recordMovement(
            product: $this->product,
            warehouse: $this->warehouse,
            type: StockMovementType::INITIAL_STOCK,
            direction: 'in',
            quantity: 10.0000,
            unitCost: 12.0000
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Insufficient stock for SKU [BIN-PROD-01] in Bin [A01-R01-S1-B01]');

        // Attempt to deduct 15 units from bin
        app(InventoryService::class)->recordMovement(
            product: $this->product,
            warehouse: $this->warehouse,
            type: StockMovementType::ADJUSTMENT_OUT,
            direction: 'out',
            quantity: 15.0000,
            unitCost: 12.0000,
            location: $bin
        );
    }

    public function test_warehouse_locations_screen_renders_successfully(): void
    {
        WarehouseLocation::create([
            'warehouse_id' => $this->warehouse->id,
            'code' => 'A01-R01-S1-B01',
            'aisle' => 'A01',
            'rack' => 'R01',
            'shelf' => 'S1',
            'bin' => 'B01',
            'is_active' => true,
        ]);

        WarehouseLocation::create([
            'warehouse_id' => $this->warehouse->id,
            'code' => 'A02-R01-S1-B01',
            'aisle' => 'A02',
            'rack' => 'R01',
            'shelf' => 'S1',
            'bin' => 'B01',
            'is_active' => true,
        ]);

        $response = $this->get(route('inventory.warehouses.locations.index', $this->warehouse->id));

        $response->assertOk();
        $response->assertSee('Warehouse Storage Coordinates');
        $response->assertSee($this->warehouse->code);
        $response->assertSee('A01-R01-S1-B01');
        $response->assertSee('A02-R01-S1-B01');
        $response->assertSee('Aisle A01');
        $response->assertSee('Aisle A02');
        $response->assertSee('Bulk Coordinate Generator');

        // Test aisle filtering
        $filterResponse = $this->get(route('inventory.warehouses.locations.index', [
            $this->warehouse->id,
            'aisle' => 'A01',
        ]));
        $filterResponse->assertOk();
        $filterResponse->assertSee('A01-R01-S1-B01');
        $filterResponse->assertDontSee('A02-R01-S1-B01');
    }

    public function test_warehouse_show_displays_storage_bin_rack_column_with_product_coordinates(): void
    {
        $bin = WarehouseLocation::create([
            'warehouse_id' => $this->warehouse->id,
            'code' => 'FG01-R01-S1-B01',
            'aisle' => 'FG01',
            'rack' => 'R01',
            'shelf' => 'S1',
            'bin' => 'B01',
            'is_active' => true,
        ]);

        app(InventoryService::class)->recordMovement(
            product: $this->product,
            warehouse: $this->warehouse,
            type: StockMovementType::INITIAL_STOCK,
            direction: 'in',
            quantity: 28.0000,
            unitCost: 12.0000,
            reference: null,
            notes: 'Initial stocking',
            location: $bin
        );

        $response = $this->get(route('inventory.warehouses.show', $this->warehouse->id));

        $response->assertOk();
        $response->assertSee('STORAGE BIN / RACK');
        $response->assertSee('FG01-R01-S1-B01');
        $response->assertSee('(28)');
        $response->assertSee('Adjust Stock in this Facility');
        $response->assertSee('Target Storage Bin / Rack (Optional)');
    }

    public function test_locations_index_displays_product_sku_tag_in_stored_units_column(): void
    {
        $bin = WarehouseLocation::create([
            'warehouse_id' => $this->warehouse->id,
            'code' => 'CAB-R01-S1-B01',
            'aisle' => 'CAB',
            'rack' => 'R01',
            'shelf' => 'S1',
            'bin' => 'B01',
            'is_active' => true,
        ]);

        app(InventoryService::class)->recordMovement(
            product: $this->product,
            warehouse: $this->warehouse,
            type: StockMovementType::INITIAL_STOCK,
            direction: 'in',
            quantity: 35.0000,
            unitCost: 12.0000,
            reference: null,
            notes: 'Rack load',
            location: $bin
        );

        $response = $this->get(route('inventory.warehouses.locations.index', $this->warehouse->id));

        $response->assertOk();
        $response->assertSee($this->product->sku . ': 35 ' . $this->product->unitOfMeasure->symbol);
    }

    public function test_can_adjust_stock_into_specific_target_bin(): void
    {
        $bin = WarehouseLocation::create([
            'warehouse_id' => $this->warehouse->id,
            'code' => 'ADJ-BIN-01',
            'is_active' => true,
        ]);

        $response = $this->post(route('inventory.adjustments.store'), [
            'warehouse_id' => $this->warehouse->id,
            'warehouse_location_id' => $bin->id,
            'product_id' => $this->product->id,
            'direction' => 'in',
            'quantity' => 15.0000,
            'unit_cost' => 12.0000,
            'notes' => 'Cycle count variance adjustment',
        ]);

        $response->assertRedirect(route('inventory.ledger.index', ['warehouse_id' => $this->warehouse->id]));
        $this->assertDatabaseHas('stock_movements', [
            'warehouse_id' => $this->warehouse->id,
            'warehouse_location_id' => $bin->id,
            'product_id' => $this->product->id,
            'type' => StockMovementType::ADJUSTMENT_IN->value,
            'quantity' => 15.0000,
        ]);

        $this->assertEquals(15.0000, $bin->getProductStock($this->product));
    }

    public function test_product_master_can_store_and_update_default_storage_bin(): void
    {
        $bin = WarehouseLocation::create([
            'warehouse_id' => $this->warehouse->id,
            'code' => 'DEF-BIN-01',
            'is_active' => true,
        ]);

        $response = $this->post(route('master-data.products.store'), [
            'sku' => 'NEW-DEF-PROD',
            'name' => 'Default Location Test Product',
            'type' => 'raw_material',
            'unit_of_measure_id' => $this->product->unit_of_measure_id,
            'default_warehouse_location_id' => $bin->id,
            'standard_cost' => 20.0000,
            'selling_price' => 35.0000,
        ]);

        $response->assertRedirect(route('master-data.products.index'));
        $created = Product::where('sku', 'NEW-DEF-PROD')->firstOrFail();
        $this->assertEquals($bin->id, $created->default_warehouse_location_id);
        $this->assertEquals($bin->id, $created->defaultLocation->id);

        // Test update
        $bin2 = WarehouseLocation::create([
            'warehouse_id' => $this->warehouse->id,
            'code' => 'DEF-BIN-02',
            'is_active' => true,
        ]);

        $updateResponse = $this->put(route('master-data.products.update', $created->id), [
            'sku' => 'NEW-DEF-PROD',
            'name' => 'Default Location Test Product Updated',
            'type' => 'raw_material',
            'unit_of_measure_id' => $this->product->unit_of_measure_id,
            'default_warehouse_location_id' => $bin2->id,
            'standard_cost' => 25.0000,
            'selling_price' => 40.0000,
        ]);

        $updateResponse->assertRedirect(route('master-data.products.index'));
        $this->assertEquals($bin2->id, $created->fresh()->default_warehouse_location_id);
    }

    public function test_warehouse_show_displays_clickable_reservation_badge_and_quick_relocate_button(): void
    {
        // Create an active stock reservation
        \App\Models\StockReservation::create([
            'product_id' => $this->product->id,
            'warehouse_id' => $this->warehouse->id,
            'quantity' => 10.0000,
            'status' => \App\Enums\StockReservationStatus::ACTIVE,
            'notes' => 'Sales Allocation Test',
        ]);

        $response = $this->get(route('inventory.warehouses.show', $this->warehouse->id));

        $response->assertOk();
        $response->assertSee('10.00 ℹ️');
        $response->assertSee('openReservationModal');
        $response->assertSee('⇄ Move Bins');
        $response->assertSee('openQuickRelocateModal');
        $response->assertSee('id="reservation-breakdown-modal"', false);
        $response->assertSee('id="quick-relocate-modal"', false);
    }

    public function test_quick_relocate_modal_executes_bin_relocation(): void
    {
        $binA = WarehouseLocation::create([
            'warehouse_id' => $this->warehouse->id,
            'code' => 'BIN-A',
            'is_active' => true,
        ]);

        $binB = WarehouseLocation::create([
            'warehouse_id' => $this->warehouse->id,
            'code' => 'BIN-B',
            'is_active' => true,
        ]);

        // Put 20 units in Bin A
        app(InventoryService::class)->recordMovement(
            product: $this->product,
            warehouse: $this->warehouse,
            type: StockMovementType::INITIAL_STOCK,
            direction: 'in',
            quantity: 20.0000,
            unitCost: 12.0000,
            reference: null,
            notes: 'Initial stock',
            location: $binA
        );

        $response = $this->post(route('inventory.transfers.store'), [
            'warehouse_id' => $this->warehouse->id,
            'product_id' => $this->product->id,
            'source_location_id' => $binA->id,
            'destination_location_id' => $binB->id,
            'quantity' => 8.0000,
        ]);

        $response->assertRedirect();
        $this->assertEquals(12.0000, $binA->getProductStock($this->product));
        $this->assertEquals(8.0000, $binB->getProductStock($this->product));
    }

    public function test_can_update_location_coordinates_and_capacity(): void
    {
        $bin = WarehouseLocation::create([
            'warehouse_id' => $this->warehouse->id,
            'code' => 'OLD-CODE-01',
            'aisle' => 'OLD',
            'rack' => 'R1',
            'shelf' => 'S1',
            'bin' => 'B1',
            'max_capacity' => 100.0000,
            'is_active' => true,
        ]);

        $response = $this->put(route('inventory.warehouses.locations.update', [$this->warehouse->id, $bin->id]), [
            'code' => 'NEW-CODE-01',
            'aisle' => 'NEW',
            'rack' => 'R2',
            'shelf' => 'S2',
            'bin' => 'B2',
            'max_capacity' => 500.00,
            'is_active' => '1',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Storage Bin [NEW-CODE-01] updated successfully.');

        $this->assertDatabaseHas('warehouse_locations', [
            'id' => $bin->id,
            'code' => 'NEW-CODE-01',
            'aisle' => 'NEW',
            'rack' => 'R2',
            'shelf' => 'S2',
            'bin' => 'B2',
            'max_capacity' => 500.0000,
            'is_active' => true,
        ]);
    }

    public function test_inbound_stock_movement_enforces_bin_capacity_overflow(): void
    {
        $bin = WarehouseLocation::create([
            'warehouse_id' => $this->warehouse->id,
            'code' => 'CAP-BIN-100',
            'max_capacity' => 100.0000,
            'is_active' => true,
        ]);

        // Attempting to put 150 units into a 100-capacity bin must throw InvalidArgumentException
        $exceptionThrown = false;
        try {
            app(InventoryService::class)->recordMovement(
                product: $this->product,
                warehouse: $this->warehouse,
                type: StockMovementType::INITIAL_STOCK,
                direction: 'in',
                quantity: 150.0000,
                unitCost: 12.0000,
                location: $bin
            );
        } catch (\InvalidArgumentException $e) {
            $exceptionThrown = true;
            $this->assertStringContainsString('Bin [CAP-BIN-100] capacity limit exceeded', $e->getMessage());
            $this->assertStringContainsString('Maximum Capacity: 100.00', $e->getMessage());
            $this->assertStringContainsString('Available Space: 100.00', $e->getMessage());
            $this->assertStringContainsString('Attempted: 150.00', $e->getMessage());
            $this->assertStringContainsString('Please reduce quantity or allocate overflow units to another bin', $e->getMessage());
        }
        $this->assertTrue($exceptionThrown, 'Expected InvalidArgumentException was not thrown on capacity overflow.');

        // Put 80 units into bin (must succeed)
        app(InventoryService::class)->recordMovement(
            product: $this->product,
            warehouse: $this->warehouse,
            type: StockMovementType::INITIAL_STOCK,
            direction: 'in',
            quantity: 80.0000,
            unitCost: 12.0000,
            location: $bin
        );
        $this->assertEquals(80.0000, $bin->getTotalStoredVolume());

        // Attempting to put 25 more units (available is 20) must fail
        $overflowThrown = false;
        try {
            app(InventoryService::class)->recordMovement(
                product: $this->product,
                warehouse: $this->warehouse,
                type: StockMovementType::INITIAL_STOCK,
                direction: 'in',
                quantity: 25.0000,
                unitCost: 12.0000,
                location: $bin
            );
        } catch (\InvalidArgumentException $e) {
            $overflowThrown = true;
            $this->assertStringContainsString('Available Space: 20.00', $e->getMessage());
            $this->assertStringContainsString('Attempted: 25.00', $e->getMessage());
        }
        $this->assertTrue($overflowThrown, 'Expected capacity overflow exception when space available is 20.');
    }

    public function test_warehouse_locations_screen_renders_capacity_progress_and_edit_modal(): void
    {
        $bin = WarehouseLocation::create([
            'warehouse_id' => $this->warehouse->id,
            'code' => 'METER-BIN-01',
            'aisle' => 'M01',
            'rack' => 'R01',
            'shelf' => 'S1',
            'bin' => 'B01',
            'max_capacity' => 100.0000,
            'is_active' => true,
        ]);

        app(InventoryService::class)->recordMovement(
            product: $this->product,
            warehouse: $this->warehouse,
            type: StockMovementType::INITIAL_STOCK,
            direction: 'in',
            quantity: 85.0000,
            unitCost: 12.0000,
            location: $bin
        );

        $response = $this->get(route('inventory.warehouses.locations.index', $this->warehouse->id));

        $response->assertOk();
        $response->assertSee('How Warehouse Coordinate Grids & Capacities Work', false);
        $response->assertSee('Default Capacity per Bin (Units / Kg) *', false);
        $response->assertSee('Format e.g. A01, AISLE-1, or DOCK');
        $response->assertSee('Total bins created = Racks × Shelves × Bins', false);
        $response->assertSee('85% of 100 cap');
        $response->assertSee('bg-amber-500'); // 85% is amber
        $response->assertSee('openEditLocationModal');
        $response->assertSee('id="edit-location-modal"', false);
    }

    public function test_warehouse_show_renders_with_sales_order_and_mo_allocations(): void
    {
        $customer = \App\Models\Partner::create([
            'partner_number' => 'CUST-001',
            'name' => 'Acme Test Corp',
            'type' => \App\Enums\PartnerType::CUSTOMER,
            'email' => 'acme@example.com',
        ]);

        $so = \App\Models\SalesOrder::create([
            'so_number' => 'SO-TEST-001',
            'customer_id' => $customer->id,
            'status' => \App\Enums\SalesOrderStatus::CONFIRMED,
            'order_date' => now()->toDateString(),
            'total_amount' => 120.0000,
        ]);

        \App\Models\SalesOrderItem::create([
            'sales_order_id' => $so->id,
            'product_id' => $this->product->id,
            'ordered_quantity' => 10.0000,
            'reserved_quantity' => 5.0000,
            'delivered_quantity' => 0.0000,
            'unit_price' => 12.0000,
            'total_price' => 120.0000,
        ]);

        $response = $this->get(route('inventory.warehouses.show', $this->warehouse->id));
        $response->assertOk();
    }
}

