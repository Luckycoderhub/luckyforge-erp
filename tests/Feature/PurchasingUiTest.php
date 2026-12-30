<?php

namespace Tests\Feature;

use App\Enums\PartnerType;
use App\Enums\ProductType;
use App\Enums\PurchaseOrderStatus;
use App\Models\Partner;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\UnitOfMeasure;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Services\PurchasingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchasingUiTest extends TestCase
{
    use RefreshDatabase;

    private Partner $supplier;

    private Product $steel;

    private Warehouse $warehouse;

    private PurchaseOrder $po;

    protected function setUp(): void
    {
        parent::setUp();

        $uomKg = UnitOfMeasure::create(['code' => 'KG', 'name' => 'Kilogram', 'symbol' => 'kg']);
        $this->warehouse = Warehouse::create(['code' => 'WH-RAW-01', 'name' => 'Raw Materials Storage']);

        $this->supplier = Partner::create([
            'partner_number' => 'SUP-APEX',
            'name' => 'Apex Industrial Supplies',
            'type' => PartnerType::SUPPLIER,
        ]);

        $this->steel = Product::create([
            'sku' => 'RAW-STL-01',
            'name' => 'Steel Sheet 2mm',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uomKg->id,
            'standard_cost' => 4.5000,
        ]);

        $this->po = app(PurchasingService::class)->createPurchaseOrder($this->supplier, [
            'po_number' => 'PO-TEST-001',
            'order_date' => '2026-10-21',
        ], [
            ['product_id' => $this->steel->id, 'ordered_quantity' => 80.0000, 'unit_price' => 4.5000],
        ]);
    }

    public function test_purchasing_screens_render_successfully(): void
    {
        // 1. Requisitions Index
        $requestsResponse = $this->get(route('purchasing.requests.index'));
        $requestsResponse->assertOk()
            ->assertSee('id="material-requests-table"', false)
            ->assertSee('data-export-table="material-requests-table"', false)
            ->assertSee('data-print-table', false);

        // 2. Orders Index
        $ordersResponse = $this->get(route('purchasing.orders.index', ['search' => 'PO-TEST', 'status' => 'draft']));
        $ordersResponse->assertStatus(200);
        $ordersResponse->assertSee('x-collapse', false);
        $ordersResponse->assertSee('Apply Filters');
        $ordersResponse->assertSee('id="purchase-order-search"', false);
        $ordersResponse->assertSee('name="status" value="draft"', false);
        $ordersResponse->assertSee('id="purchase-orders-table"', false)
            ->assertSee('data-export-table="purchase-orders-table"', false)
            ->assertSee('data-print-table', false);

        // 3. Orders Create Screen
        $this->get(route('purchasing.orders.create'))->assertStatus(200);

        // 4. Orders Detail Screen
        $this->get(route('purchasing.orders.show', $this->po->id))->assertStatus(200);
    }

    public function test_can_create_and_approve_purchase_order_via_web(): void
    {
        $response = $this->post(route('purchasing.orders.store'), [
            'po_number' => 'PO-WEB-NEW',
            'supplier_id' => $this->supplier->id,
            'order_date' => '2026-10-21',
            'items' => [
                ['product_id' => $this->steel->id, 'ordered_quantity' => 100.0000, 'unit_price' => 4.5000],
            ],
        ]);

        $response->assertRedirect();
        $newPo = PurchaseOrder::where('po_number', 'PO-WEB-NEW')->firstOrFail();
        $this->assertEquals(PurchaseOrderStatus::DRAFT, $newPo->status);

        // Approve PO via web post
        $approveResponse = $this->post(route('purchasing.orders.approve', $newPo->id));
        $approveResponse->assertRedirect();
        $this->assertEquals(PurchaseOrderStatus::APPROVED, $newPo->fresh()->status);
    }

    public function test_goods_receipt_web_workflow(): void
    {
        // 1. Approve PO to allow receiving
        app(PurchasingService::class)->approvePurchaseOrder($this->po);

        // 2. Load Goods Receipt form
        $this->get(route('purchasing.receipts.create', $this->po->id))->assertStatus(200);

        // 3. Post Partial Goods Receipt of 73 kg (Section 16 Scenario)
        $poItem = $this->po->items->first();
        $response = $this->post(route('purchasing.receipts.store', $this->po->id), [
            'grn_number' => 'GRN-WEB-001',
            'warehouse_id' => $this->warehouse->id,
            'received_date' => '2026-10-22',
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'accepted_quantity' => 73.0000,
                    'rejected_quantity' => 0.0000,
                ],
            ],
        ]);

        $response->assertRedirect();

        // 4. Verification:
        // Stock ledger has 73 kg
        $this->assertEquals(73.0000, app(InventoryService::class)->getOnHandQuantity($this->steel, $this->warehouse));

        // PO is in PARTIALLY_RECEIVED status with 7 kg remaining
        $this->assertEquals(PurchaseOrderStatus::PARTIALLY_RECEIVED, $this->po->fresh()->status);
        $this->assertEquals(7.0000, (float) $poItem->fresh()->outstanding_quantity);
    }

    public function test_po_create_prefills_shortages_from_material_request(): void
    {
        $mr = \App\Models\MaterialRequest::create([
            'request_number' => 'MR-TEST-SHORTAGE',
            'status' => \App\Enums\MaterialRequestStatus::DRAFT,
            'required_by_date' => now()->addDays(7)->toDateString(),
        ]);

        \App\Models\MaterialRequestItem::create([
            'material_request_id' => $mr->id,
            'product_id' => $this->steel->id,
            'required_quantity' => 50.0000,
            'ordered_quantity' => 15.0000, // 35 shortage
        ]);

        $response = $this->get(route('purchasing.orders.create', ['material_request_id' => $mr->id]));

        $response->assertStatus(200);
        $response->assertSee('Fulfillment for Material Requisition [MR-TEST-SHORTAGE]');
        $response->assertSee('35');
        $response->assertSee((string) $this->steel->standard_cost);
    }

    public function test_material_requests_index_search_filter(): void
    {
        $mr1 = \App\Models\MaterialRequest::create([
            'request_number' => 'MR-SEARCH-01',
            'status' => \App\Enums\MaterialRequestStatus::SUBMITTED,
        ]);
        $mr2 = \App\Models\MaterialRequest::create([
            'request_number' => 'MR-OTHER-99',
            'status' => \App\Enums\MaterialRequestStatus::RECEIVED,
        ]);

        $res = $this->get(route('purchasing.requests.index', ['search' => 'MR-SEARCH']));
        $res->assertStatus(200);
        $res->assertSee('MR-SEARCH-01');
        $res->assertDontSee('MR-OTHER-99');

        $resStatus = $this->get(route('purchasing.requests.index', ['status' => 'received']));
        $resStatus->assertStatus(200);
        $resStatus->assertSee('MR-OTHER-99');
        $resStatus->assertDontSee('MR-SEARCH-01');
    }
}
