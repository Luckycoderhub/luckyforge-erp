<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\PartnerType;
use App\Enums\ProductType;
use App\Enums\SalesOrderStatus;
use App\Enums\StockMovementType;
use App\Models\Partner;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\UnitOfMeasure;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Services\SalesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesUiTest extends TestCase
{
    use RefreshDatabase;

    private Partner $customer;

    private Product $cabinet;

    private Warehouse $warehouse;

    private SalesOrder $order;

    protected function setUp(): void
    {
        parent::setUp();

        $uomPcs = UnitOfMeasure::create(['code' => 'PCS', 'name' => 'Pieces', 'symbol' => 'pcs']);
        $this->warehouse = Warehouse::create(['code' => 'WH-FG-01', 'name' => 'Finished Goods Warehouse']);

        $this->customer = Partner::create([
            'partner_number' => 'CUST-METRO',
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

        // Preload 30 cabinets in warehouse (Section 16 scenario)
        app(InventoryService::class)->recordMovement(
            $this->cabinet,
            $this->warehouse,
            StockMovementType::MANUFACTURING_RECEIPT,
            'in',
            30.0000,
            120.0000
        );

        $this->order = app(SalesService::class)->createSalesOrder($this->customer, [
            'so_number' => 'SO-TEST-001',
            'order_date' => '2026-10-21',
        ], [
            ['product_id' => $this->cabinet->id, 'ordered_quantity' => 100.0000, 'unit_price' => 250.0000],
        ]);
    }

    public function test_sales_screens_render_successfully(): void
    {
        // 1. Orders Index
        $ordersResponse = $this->get(route('sales.orders.index', ['search' => 'SO-TEST', 'status' => 'draft']));
        $ordersResponse->assertStatus(200);
        $ordersResponse->assertSee('x-collapse', false);
        $ordersResponse->assertSee('Apply Filters');
        $ordersResponse->assertSee('id="sales-order-search"', false);
        $ordersResponse->assertSee('name="status" value="draft"', false);

        // 2. Orders Create
        $this->get(route('sales.orders.create'))->assertStatus(200);

        // 3. Orders Show
        $showResponse = $this->get(route('sales.orders.show', $this->order->id));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Available in WH');
        $showResponse->assertSee('warehouse-selector');
        $showResponse->assertSee('avail-stock-' . $this->cabinet->id);
        $showResponse->assertSee('updateStockAvailability');
    }

    public function test_can_create_and_confirm_sales_order_via_web(): void
    {
        $response = $this->post(route('sales.orders.store'), [
            'so_number' => 'SO-WEB-NEW',
            'customer_id' => $this->customer->id,
            'order_date' => '2026-10-21',
            'items' => [
                ['product_id' => $this->cabinet->id, 'ordered_quantity' => 50.0000, 'unit_price' => 250.0000],
            ],
        ]);

        $response->assertRedirect();
        $newOrder = SalesOrder::where('so_number', 'SO-WEB-NEW')->firstOrFail();
        $this->assertEquals(SalesOrderStatus::DRAFT, $newOrder->status);

        // Confirm order & allocate available stock via web
        $confirmResponse = $this->post(route('sales.orders.confirm', $newOrder->id), [
            'warehouse_id' => $this->warehouse->id,
        ]);

        $confirmResponse->assertRedirect();
        $this->assertEquals(SalesOrderStatus::CONFIRMED, $newOrder->fresh()->status);
    }

    public function test_delivery_dispatch_and_invoicing_workflow(): void
    {
        // 1. Confirm the 100-cabinet order (allocates 30 on hand, 70 shortage)
        $this->post(route('sales.orders.confirm', $this->order->id), [
            'warehouse_id' => $this->warehouse->id,
        ]);

        // 2. Load Dispatch Screen
        $this->get(route('sales.orders.deliveries.create', $this->order->id))->assertStatus(200);

        // 3. Dispatch partial delivery of 30 units
        $soItem = $this->order->items->first();
        $deliveryResponse = $this->post(route('sales.orders.deliveries.store', $this->order->id), [
            'delivery_number' => 'DN-WEB-001',
            'warehouse_id' => $this->warehouse->id,
            'delivery_date' => '2026-10-22',
            'items' => [
                ['sales_order_item_id' => $soItem->id, 'quantity' => 30.0000],
            ],
        ]);

        $deliveryResponse->assertRedirect();

        // Stock decreased from 30 to 0 on hand
        $this->assertEquals(0.0000, app(InventoryService::class)->getOnHandQuantity($this->cabinet, $this->warehouse));
        $this->assertEquals(SalesOrderStatus::PARTIALLY_DELIVERED, $this->order->fresh()->status);

        // 4. Issue Invoice for the order
        $invoiceResponse = $this->post(route('sales.orders.invoices.create', $this->order->id), [
            'invoice_number' => 'INV-WEB-001',
            'invoice_date' => '2026-10-22',
        ]);
        $invoiceResponse->assertRedirect();

        $invoice = $this->order->fresh()->invoices->first();
        $this->assertNotNull($invoice);
        $this->assertEquals(25000.0000, (float) $invoice->total_amount);

        // 5. Pay $10,000 against Invoice
        $payResponse = $this->post(route('sales.invoices.pay', $invoice->id), [
            'payment_number' => 'PAY-WEB-001',
            'amount' => 10000.0000,
            'payment_date' => '2026-10-23',
            'payment_method' => 'Wire Transfer',
        ]);
        $payResponse->assertRedirect();

        $this->assertEquals(InvoiceStatus::PARTIALLY_PAID, $invoice->fresh()->status);
        $this->assertEquals(15000.0000, (float) $invoice->fresh()->balance_due);
    }
}
