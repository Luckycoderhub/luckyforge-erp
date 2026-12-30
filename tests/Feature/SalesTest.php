<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\PartnerType;
use App\Enums\ProductType;
use App\Enums\SalesOrderStatus;
use App\Enums\StockMovementType;
use App\Models\Partner;
use App\Models\Product;
use App\Models\UnitOfMeasure;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Services\SalesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class SalesTest extends TestCase
{
    use RefreshDatabase;

    private SalesService $salesService;

    private InventoryService $inventory;

    private Partner $customer;

    private Product $cabinet;

    private Warehouse $fgWarehouse;

    protected function setUp(): void
    {
        parent::setUp();

        $this->salesService = app(SalesService::class);
        $this->inventory = app(InventoryService::class);

        $uomPcs = UnitOfMeasure::create(['code' => 'PCS', 'name' => 'Pieces', 'symbol' => 'pcs']);
        $this->fgWarehouse = Warehouse::create(['code' => 'WH-FG-01', 'name' => 'Finished Goods Warehouse']);

        $this->customer = Partner::create([
            'partner_number' => 'CUST-0001',
            'name' => 'Metro Logistics Corp',
            'type' => PartnerType::CUSTOMER,
        ]);

        $this->cabinet = Product::create([
            'sku' => 'CAB-IND-01',
            'name' => 'Industrial Metal Cabinet',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $uomPcs->id,
            'standard_cost' => 120.0000,
            'selling_price' => 250.0000,
        ]);

        // Section 16 Scenario: Available finished goods on hand = 30 cabinets
        $this->inventory->recordMovement(
            product: $this->cabinet,
            warehouse: $this->fgWarehouse,
            type: StockMovementType::MANUFACTURING_RECEIPT,
            direction: 'in',
            quantity: 30.0000,
            unitCost: 120.0000
        );
    }

    public function test_section_16_sales_order_intake_allocation_and_partial_delivery(): void
    {
        // 1. Sales Order for 100 cabinets
        $order = $this->salesService->createSalesOrder($this->customer, [
            'so_number' => 'SO-2026-001',
            'order_date' => '2026-10-21',
        ], [
            [
                'product_id' => $this->cabinet->id,
                'ordered_quantity' => 100.0000,
                'unit_price' => 250.0000,
            ],
        ]);

        $this->assertEquals(25000.0000, (float) $order->total_amount);
        $this->assertEquals(SalesOrderStatus::DRAFT, $order->status);

        // 2. Confirm Order: Stock availability check reserves 30 on hand, identifies 70 shortage
        $result = $this->salesService->confirmOrder($order, $this->fgWarehouse);
        $allocation = $result['allocations']->first();

        $this->assertEquals(SalesOrderStatus::CONFIRMED, $result['order']->status);
        $this->assertEquals(30.0000, $allocation['reserved_quantity'], 'Must reserve all 30 available finished units');
        $this->assertEquals(70.0000, $allocation['production_requirement'], 'Expected new production requirement must be 70 cabinets');

        // Verify inventory state: On-hand = 30, Reserved = 30, Available Usable = 0
        $this->assertEquals(30.0000, $this->inventory->getOnHandQuantity($this->cabinet, $this->fgWarehouse));
        $this->assertEquals(30.0000, $this->inventory->getReservedQuantity($this->cabinet, $this->fgWarehouse));
        $this->assertEquals(0.0000, $this->inventory->getAvailableQuantity($this->cabinet, $this->fgWarehouse));

        // 3. Dispatch Partial Delivery of the 30 available cabinets
        $soItem = $order->items->first();
        $delivery = $this->salesService->createDeliveryNote($order, $this->fgWarehouse, [
            'delivery_number' => 'DN-2026-001',
            'delivery_date' => '2026-10-22',
        ], [
            [
                'sales_order_item_id' => $soItem->id,
                'quantity' => 30.0000,
            ],
        ]);

        $this->assertNotNull($delivery);

        // 4. Verify post-delivery state:
        // Physical stock on-hand decreased from 30 to 0 via immutable ledger
        $this->assertEquals(0.0000, $this->inventory->getOnHandQuantity($this->cabinet, $this->fgWarehouse));
        $this->assertEquals(0.0000, $this->inventory->getReservedQuantity($this->cabinet, $this->fgWarehouse));

        // Sales Order status must be PARTIALLY_DELIVERED with 70 outstanding
        $refreshedOrder = $order->fresh(['items']);
        $refreshedItem = $refreshedOrder->items->first();

        $this->assertEquals(SalesOrderStatus::PARTIALLY_DELIVERED, $refreshedOrder->status);
        $this->assertEquals(30.0000, (float) $refreshedItem->delivered_quantity);
        $this->assertEquals(70.0000, (float) $refreshedItem->outstanding_quantity);

        // 5. Invoicing and Payment Flow
        $invoice = $this->salesService->createInvoice($order, 'INV-2026-001', '2026-10-22');
        $this->assertEquals(25000.0000, (float) $invoice->total_amount);
        $this->assertEquals(InvoiceStatus::ISSUED, $invoice->status);

        // Partial payment of $10,000
        $this->salesService->recordPayment($invoice, 'PAY-001', 10000.0000, '2026-10-23', 'Bank Transfer');
        $this->assertEquals(InvoiceStatus::PARTIALLY_PAID, $invoice->fresh()->status);
        $this->assertEquals(15000.0000, $invoice->fresh()->balance_due);
    }

    public function test_cannot_deliver_more_than_ordered(): void
    {
        $order = $this->salesService->createSalesOrder($this->customer, [
            'so_number' => 'SO-EXCESS',
            'order_date' => '2026-10-21',
        ], [
            ['product_id' => $this->cabinet->id, 'ordered_quantity' => 10.0000, 'unit_price' => 250.0000],
        ]);
        $this->salesService->confirmOrder($order, $this->fgWarehouse);

        $this->expectException(InvalidArgumentException::class);

        // Attempting to deliver 15 on a 10 unit order
        $this->salesService->createDeliveryNote($order, $this->fgWarehouse, [
            'delivery_number' => 'DN-EXCESS',
            'delivery_date' => '2026-10-22',
        ], [
            ['sales_order_item_id' => $order->items->first()->id, 'quantity' => 15.0000],
        ]);
    }
}
