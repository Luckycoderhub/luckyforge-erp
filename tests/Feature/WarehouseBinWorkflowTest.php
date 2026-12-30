<?php

namespace Tests\Feature;

use App\Enums\PartnerType;
use App\Enums\ProductType;
use App\Enums\PurchaseOrderStatus;
use App\Enums\StockMovementType;
use App\Models\DeliveryNote;
use App\Models\Partner;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\UnitOfMeasure;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use App\Services\InventoryService;
use App\Services\SalesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarehouseBinWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Warehouse $warehouse;
    private Product $rawProduct;
    private Product $finishedProduct;
    private Partner $supplier;
    private Partner $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $uom = UnitOfMeasure::create(['code' => 'PCS', 'name' => 'Pieces', 'symbol' => 'pcs']);

        $this->warehouse = Warehouse::create([
            'code' => 'WH-TEST-01',
            'name' => 'Automated Testing Hub',
            'location' => 'Sector 7 Logistics Bay',
            'is_active' => true,
        ]);

        $this->rawProduct = Product::create([
            'sku' => 'RAW-BRG-01',
            'name' => 'Precision Steel Bearing',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uom->id,
            'standard_cost' => 15.0000,
            'selling_price' => 0.0000,
            'is_active' => true,
        ]);

        $this->finishedProduct = Product::create([
            'sku' => 'FG-ENC-01',
            'name' => 'Industrial Rack Enclosure',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $uom->id,
            'standard_cost' => 120.0000,
            'selling_price' => 280.0000,
            'is_active' => true,
        ]);

        $this->supplier = Partner::create([
            'partner_number' => 'SUP-TEST-01',
            'name' => 'Precision Bearing Corp',
            'type' => PartnerType::SUPPLIER,
            'is_active' => true,
        ]);

        $this->customer = Partner::create([
            'partner_number' => 'CUST-TEST-01',
            'name' => 'Enterprise Data Systems',
            'type' => PartnerType::CUSTOMER,
            'is_active' => true,
        ]);
    }

    public function test_receiving_raw_material_into_specific_bin_on_grn_records_bin_id(): void
    {
        $bin = WarehouseLocation::create([
            'warehouse_id' => $this->warehouse->id,
            'code' => 'A01-R01-S1-B01',
            'aisle' => 'A01',
            'rack' => 'R01',
            'shelf' => 'S1',
            'bin' => 'B01',
            'is_active' => true,
        ]);

        $po = PurchaseOrder::create([
            'po_number' => 'PO-TEST-1001',
            'supplier_id' => $this->supplier->id,
            'order_date' => now()->toDateString(),
            'status' => PurchaseOrderStatus::APPROVED,
        ]);

        $poItem = PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'product_id' => $this->rawProduct->id,
            'ordered_quantity' => 100.0000,
            'received_quantity' => 0.0000,
            'unit_price' => 15.0000,
        ]);

        $response = $this->post(route('purchasing.receipts.store', $po->id), [
            'grn_number' => 'GRN-TEST-1001',
            'warehouse_id' => $this->warehouse->id,
            'received_date' => now()->toDateString(),
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'warehouse_location_id' => $bin->id,
                    'accepted_quantity' => 80.0000,
                    'rejected_quantity' => 0.0000,
                ],
            ],
        ]);

        $response->assertRedirect();

        // 1. Assert GRN Item recorded the target bin
        $this->assertDatabaseHas('goods_receipt_items', [
            'purchase_order_item_id' => $poItem->id,
            'warehouse_location_id' => $bin->id,
            'accepted_quantity' => 80.0000,
        ]);

        // 2. Assert stock movement ledger recorded the target bin
        $this->assertDatabaseHas('stock_movements', [
            'warehouse_id' => $this->warehouse->id,
            'product_id' => $this->rawProduct->id,
            'warehouse_location_id' => $bin->id,
            'type' => StockMovementType::PURCHASE_RECEIPT->value,
            'direction' => 'in',
            'quantity' => 80.0000,
        ]);

        // 3. Verify bin stock calculation
        $this->assertEquals(80.0000, $bin->getProductStock($this->rawProduct));
        $this->assertEquals(80.0000, $bin->getTotalStoredVolume());
    }

    public function test_sales_delivery_dispatch_assigns_bin_and_deducts_from_that_bin(): void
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

        // Intake 25 units directly into the bin
        app(InventoryService::class)->recordMovement(
            product: $this->finishedProduct,
            warehouse: $this->warehouse,
            type: StockMovementType::INITIAL_STOCK,
            direction: 'in',
            quantity: 25.0000,
            unitCost: 120.0000,
            location: $bin
        );

        $so = SalesOrder::create([
            'so_number' => 'SO-TEST-2001',
            'customer_id' => $this->customer->id,
            'order_date' => now()->toDateString(),
        ]);

        $soItem = SalesOrderItem::create([
            'sales_order_id' => $so->id,
            'product_id' => $this->finishedProduct->id,
            'ordered_quantity' => 10.0000,
            'delivered_quantity' => 0.0000,
            'unit_price' => 280.0000,
        ]);

        // Confirm order to allow delivery
        app(SalesService::class)->confirmOrder($so, $this->warehouse);

        $response = $this->post(route('sales.orders.deliveries.store', $so->id), [
            'delivery_number' => 'DN-TEST-2001',
            'warehouse_id' => $this->warehouse->id,
            'delivery_date' => now()->toDateString(),
            'items' => [
                [
                    'sales_order_item_id' => $soItem->id,
                    'quantity' => 10.0000,
                ],
            ],
        ]);

        $response->assertRedirect();

        // 1. Assert delivery item automatically assigned the bin location
        $this->assertDatabaseHas('delivery_items', [
            'sales_order_item_id' => $soItem->id,
            'warehouse_location_id' => $bin->id,
            'quantity' => 10.0000,
        ]);

        // 2. Assert stock movement ledger recorded outbound deduction against the bin
        $this->assertDatabaseHas('stock_movements', [
            'warehouse_id' => $this->warehouse->id,
            'product_id' => $this->finishedProduct->id,
            'warehouse_location_id' => $bin->id,
            'type' => StockMovementType::SALES_DELIVERY->value,
            'direction' => 'out',
            'quantity' => 10.0000,
        ]);

        // 3. Bin stock is reduced to 15
        $this->assertEquals(15.0000, $bin->getProductStock($this->finishedProduct));

        // 4. Test printable pick-list route
        $delivery = DeliveryNote::where('delivery_number', 'DN-TEST-2001')->firstOrFail();
        $pickListResponse = $this->get(route('sales.deliveries.pick-list', $delivery->id));
        $pickListResponse->assertOk();
        $pickListResponse->assertSee('Warehouse Order Pick-List');
        $pickListResponse->assertSee('FG01-R01-S1-B01');
        $pickListResponse->assertSee($this->finishedProduct->sku);
    }

    public function test_internal_bin_transfer_moves_stock_between_bins_without_altering_warehouse_balance(): void
    {
        $binA = WarehouseLocation::create([
            'warehouse_id' => $this->warehouse->id,
            'code' => 'STAGE-IN-01',
            'aisle' => 'STAGE',
            'is_active' => true,
        ]);

        $binB = WarehouseLocation::create([
            'warehouse_id' => $this->warehouse->id,
            'code' => 'A01-R01-S1-B01',
            'aisle' => 'A01',
            'is_active' => true,
        ]);

        // Put 50 units into Bin A
        app(InventoryService::class)->recordMovement(
            product: $this->rawProduct,
            warehouse: $this->warehouse,
            type: StockMovementType::INITIAL_STOCK,
            direction: 'in',
            quantity: 50.0000,
            unitCost: 15.0000,
            location: $binA
        );

        $initialWarehouseStock = app(InventoryService::class)->getOnHandQuantity($this->rawProduct, $this->warehouse);
        $this->assertEquals(50.0000, $initialWarehouseStock);
        $this->assertEquals(50.0000, $binA->getProductStock($this->rawProduct));
        $this->assertEquals(0.0000, $binB->getProductStock($this->rawProduct));

        // Transfer 20 units from Bin A to Bin B
        $response = $this->post(route('inventory.transfers.store'), [
            'warehouse_id' => $this->warehouse->id,
            'product_id' => $this->rawProduct->id,
            'source_location_id' => $binA->id,
            'destination_location_id' => $binB->id,
            'quantity' => 20.0000,
            'notes' => 'Put-away from receiving staging to rack',
        ]);

        $response->assertRedirect(route('inventory.transfers.index'));
        $response->assertSessionHas('success');

        // Verify Bin A is decremented by 20 -> 30 units
        $this->assertEquals(30.0000, $binA->getProductStock($this->rawProduct));

        // Verify Bin B is incremented by 20 -> 20 units
        $this->assertEquals(20.0000, $binB->getProductStock($this->rawProduct));

        // Verify total warehouse balance is UNCHANGED (still 50.0000)
        $finalWarehouseStock = app(InventoryService::class)->getOnHandQuantity($this->rawProduct, $this->warehouse);
        $this->assertEquals(50.0000, $finalWarehouseStock);

        // Verify double-entry ledger entries
        $this->assertDatabaseHas('stock_movements', [
            'warehouse_id' => $this->warehouse->id,
            'product_id' => $this->rawProduct->id,
            'warehouse_location_id' => $binA->id,
            'type' => StockMovementType::ADJUSTMENT_OUT->value,
            'direction' => 'out',
            'quantity' => 20.0000,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'warehouse_id' => $this->warehouse->id,
            'product_id' => $this->rawProduct->id,
            'warehouse_location_id' => $binB->id,
            'type' => StockMovementType::ADJUSTMENT_IN->value,
            'direction' => 'in',
            'quantity' => 20.0000,
        ]);
    }

    public function test_internal_bin_transfer_rejects_transfer_when_insufficient_stock_in_source_bin(): void
    {
        $binA = WarehouseLocation::create([
            'warehouse_id' => $this->warehouse->id,
            'code' => 'STAGE-IN-01',
            'is_active' => true,
        ]);

        $binB = WarehouseLocation::create([
            'warehouse_id' => $this->warehouse->id,
            'code' => 'A01-R01-S1-B01',
            'is_active' => true,
        ]);

        // Place only 5 units in Bin A
        app(InventoryService::class)->recordMovement(
            product: $this->rawProduct,
            warehouse: $this->warehouse,
            type: StockMovementType::INITIAL_STOCK,
            direction: 'in',
            quantity: 5.0000,
            unitCost: 15.0000,
            location: $binA
        );

        // Attempt to transfer 15 units
        $response = $this->post(route('inventory.transfers.store'), [
            'warehouse_id' => $this->warehouse->id,
            'product_id' => $this->rawProduct->id,
            'source_location_id' => $binA->id,
            'destination_location_id' => $binB->id,
            'quantity' => 15.0000,
        ]);

        $response->assertSessionHas('error');
        $this->assertEquals(5.0000, $binA->getProductStock($this->rawProduct));
        $this->assertEquals(0.0000, $binB->getProductStock($this->rawProduct));
    }

    public function test_internal_bin_transfer_cockpit_screen_renders_successfully(): void
    {
        $response = $this->get(route('inventory.transfers.index'));
        $response->assertOk();
        $response->assertSee('Internal Stock Relocation Cockpit');
        $response->assertSee('Execute Bin-to-Bin Move');
        $response->assertSee('Internal Relocation Audit Trail');
    }
}
