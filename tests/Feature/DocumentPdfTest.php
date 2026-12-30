<?php

namespace Tests\Feature;

use App\Enums\PartnerType;
use App\Enums\ProductType;
use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Models\Partner;
use App\Models\Product;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Services\PurchasingService;
use App\Services\SalesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentPdfTest extends TestCase
{
    use RefreshDatabase;

    private Partner $customer;

    private Partner $supplier;

    private Product $cabinet;

    private Warehouse $warehouse;

    protected function setUp(): void
    {
        parent::setUp();

        $uomPcs = UnitOfMeasure::create(['code' => 'PCS', 'name' => 'Pieces', 'symbol' => 'pcs']);
        $this->warehouse = Warehouse::create(['code' => 'WH-01', 'name' => 'Central Storage']);

        $this->customer = Partner::create([
            'partner_number' => 'CUST-METRO',
            'name' => 'Metro Logistics Corp',
            'type' => PartnerType::CUSTOMER,
        ]);

        $this->supplier = Partner::create([
            'partner_number' => 'SUP-APEX',
            'name' => 'Apex Industrial Supplies',
            'type' => PartnerType::SUPPLIER,
        ]);

        $this->cabinet = Product::create([
            'sku' => 'CAB-IND-01',
            'name' => 'Industrial Metal Cabinet',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $uomPcs->id,
            'standard_cost' => 120.0000,
            'selling_price' => 250.0000,
        ]);
    }

    public function test_can_generate_and_stream_invoice_pdf(): void
    {
        $salesService = app(SalesService::class);
        $order = $salesService->createSalesOrder($this->customer, [
            'so_number' => 'SO-PDF-001',
            'order_date' => '2026-10-21',
        ], [
            ['product_id' => $this->cabinet->id, 'ordered_quantity' => 10.0000, 'unit_price' => 250.0000],
        ]);

        $invoice = $salesService->createInvoice($order, 'INV-PDF-001', '2026-10-21');

        $response = $this->get(route('documents.invoice.pdf', $invoice->id));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertNotEmpty($response->getContent());
    }

    public function test_can_generate_and_stream_delivery_note_pdf(): void
    {
        // 1. Preload finished goods stock in warehouse to allow dispatch
        app(InventoryService::class)->recordMovement(
            product: $this->cabinet,
            warehouse: $this->warehouse,
            type: StockMovementType::INITIAL_STOCK,
            direction: 'in',
            quantity: 10.0000,
            unitCost: 120.0000,
            notes: 'Initial opening stock for delivery test'
        );

        $salesService = app(SalesService::class);
        $order = $salesService->createSalesOrder($this->customer, [
            'so_number' => 'SO-PDF-002',
            'order_date' => '2026-10-21',
        ], [
            ['product_id' => $this->cabinet->id, 'ordered_quantity' => 5.0000, 'unit_price' => 250.0000],
        ]);

        // 2. Confirm order to transition status from draft to confirmed (canDeliver() becomes true)
        $salesService->confirmOrder($order, $this->warehouse);

        // 3. Dispatch delivery note
        $item = $order->items->first();
        $delivery = $salesService->createDeliveryNote($order, $this->warehouse, [
            'delivery_number' => 'DN-PDF-001',
            'delivery_date' => '2026-10-21',
        ], [
            ['sales_order_item_id' => $item->id, 'quantity' => 5.0000],
        ]);

        $response = $this->get(route('documents.delivery.pdf', $delivery->id));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertNotEmpty($response->getContent());
    }

    public function test_can_generate_and_stream_purchase_order_pdf(): void
    {
        $purchasingService = app(PurchasingService::class);
        $order = $purchasingService->createPurchaseOrder($this->supplier, [
            'po_number' => 'PO-PDF-001',
            'order_date' => '2026-10-21',
        ], [
            ['product_id' => $this->cabinet->id, 'ordered_quantity' => 20.0000, 'unit_price' => 120.0000],
        ]);

        $response = $this->get(route('documents.purchase-order.pdf', $order->id));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertNotEmpty($response->getContent());
    }

    public function test_role_enforcement_blocks_unauthorized_pdf_access(): void
    {
        $purchasingService = app(PurchasingService::class);
        $order = $purchasingService->createPurchaseOrder($this->supplier, [
            'po_number' => 'PO-PDF-SECURE',
            'order_date' => '2026-10-21',
        ], [
            ['product_id' => $this->cabinet->id, 'ordered_quantity' => 5.0000, 'unit_price' => 120.0000],
        ]);

        // Sales representative role is restricted from vendor purchase orders
        $salesUser = User::factory()->create(['role' => Role::SALES_REP]);
        $this->actingAs($salesUser);

        $response = $this->get(route('documents.purchase-order.pdf', $order->id));
        $response->assertStatus(403);
    }
}
