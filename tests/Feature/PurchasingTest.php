<?php

namespace Tests\Feature;

use App\Enums\PartnerType;
use App\Enums\ProductType;
use App\Enums\PurchaseOrderStatus;
use App\Models\Partner;
use App\Models\Product;
use App\Models\UnitOfMeasure;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Services\PurchasingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class PurchasingTest extends TestCase
{
    use RefreshDatabase;

    private PurchasingService $purchasingService;

    private InventoryService $inventory;

    private Partner $supplier;

    private Warehouse $rawWarehouse;

    private Product $steel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->purchasingService = app(PurchasingService::class);
        $this->inventory = app(InventoryService::class);

        $uomKg = UnitOfMeasure::create(['code' => 'KG', 'name' => 'Kilogram', 'symbol' => 'kg']);
        $this->rawWarehouse = Warehouse::create(['code' => 'WH-RAW-01', 'name' => 'Raw Warehouse']);

        $this->supplier = Partner::create([
            'partner_number' => 'SUP-001',
            'name' => 'Apex Steel Supplies',
            'type' => PartnerType::SUPPLIER,
        ]);

        $this->steel = Product::create([
            'sku' => 'RAW-STL-01',
            'name' => 'Steel Sheet 2mm',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uomKg->id,
            'standard_cost' => 4.5000,
        ]);
    }

    public function test_section_16_partial_receipt_of_73kg_against_80kg_po(): void
    {
        // 1. Create and Approve Purchase Order for 80 kg Steel Sheet
        $po = $this->purchasingService->createPurchaseOrder($this->supplier, [
            'po_number' => 'PO-2026-001',
            'order_date' => '2026-10-21',
        ], [
            [
                'product_id' => $this->steel->id,
                'ordered_quantity' => 80.0000,
                'unit_price' => 4.5000,
            ],
        ]);

        $this->assertEquals(360.0000, (float) $po->total_amount);
        $po = $this->purchasingService->approvePurchaseOrder($po);
        $this->assertEquals(PurchaseOrderStatus::APPROVED, $po->status);

        $poItem = $po->items->first();
        $this->assertEquals(80.0000, (float) $poItem->ordered_quantity);
        $this->assertEquals(80.0000, (float) $poItem->outstanding_quantity);

        // 2. Deliver partial shipment: 73 kg accepted, 2 kg damaged/rejected
        $grn = $this->purchasingService->processGoodsReceipt($po, $this->rawWarehouse, [
            'grn_number' => 'GRN-2026-001',
            'received_date' => '2026-10-22',
            'supplier_delivery_note_ref' => 'DN-88412',
        ], [
            [
                'purchase_order_item_id' => $poItem->id,
                'accepted_quantity' => 73.0000,
                'rejected_quantity' => 2.0000,
                'rejection_reason' => 'Edge corrosion on 2kg bundle',
            ],
        ]);

        $this->assertNotNull($grn);

        // 3. Section 16 Verification: Exactly 73 kg must be credited to usable stock ledger
        $onHandStock = $this->inventory->getOnHandQuantity($this->steel, $this->rawWarehouse);
        $this->assertEquals(73.0000, $onHandStock, 'Usable stock must reflect only accepted 73 kg');

        // 4. Verify PO status is PARTIALLY_RECEIVED and retains 7 kg outstanding balance
        $refreshedPo = $po->fresh();
        $refreshedItem = $poItem->fresh();

        $this->assertEquals(PurchaseOrderStatus::PARTIALLY_RECEIVED, $refreshedPo->status);
        $this->assertEquals(73.0000, (float) $refreshedItem->received_quantity);
        $this->assertEquals(7.0000, (float) $refreshedItem->outstanding_quantity, 'PO item must retain 7 kg outstanding balance');

        // 5. Subsequent delivery of the remaining 7 kg
        $secondGrn = $this->purchasingService->processGoodsReceipt($refreshedPo, $this->rawWarehouse, [
            'grn_number' => 'GRN-2026-002',
            'received_date' => '2026-10-25',
        ], [
            [
                'purchase_order_item_id' => $poItem->id,
                'accepted_quantity' => 7.0000,
                'rejected_quantity' => 0.0000,
            ],
        ]);

        $this->assertNotNull($secondGrn);
        $this->assertEquals(80.0000, $this->inventory->getOnHandQuantity($this->steel, $this->rawWarehouse));
        $this->assertEquals(PurchaseOrderStatus::COMPLETED, $refreshedPo->fresh()->status);
        $this->assertEquals(0.0000, (float) $poItem->fresh()->outstanding_quantity);
    }

    public function test_cannot_receive_more_than_outstanding_quantity(): void
    {
        $po = $this->purchasingService->createPurchaseOrder($this->supplier, [
            'po_number' => 'PO-EXCESS',
            'order_date' => '2026-10-21',
        ], [
            ['product_id' => $this->steel->id, 'ordered_quantity' => 50.0000, 'unit_price' => 4.5000],
        ]);
        $po = $this->purchasingService->approvePurchaseOrder($po);

        $this->expectException(InvalidArgumentException::class);

        // Attempting to accept 60 kg against 50 kg order
        $this->purchasingService->processGoodsReceipt($po, $this->rawWarehouse, [
            'grn_number' => 'GRN-EXCESS',
            'received_date' => '2026-10-22',
        ], [
            [
                'purchase_order_item_id' => $po->items->first()->id,
                'accepted_quantity' => 60.0000,
            ],
        ]);
    }

    public function test_cannot_receive_against_unapproved_or_cancelled_po(): void
    {
        $po = $this->purchasingService->createPurchaseOrder($this->supplier, [
            'po_number' => 'PO-DRAFT-TEST',
            'order_date' => '2026-10-21',
        ], [
            ['product_id' => $this->steel->id, 'ordered_quantity' => 10.0000, 'unit_price' => 4.5000],
        ]);

        $this->expectException(RuntimeException::class);

        // Receiving against DRAFT PO
        $this->purchasingService->processGoodsReceipt($po, $this->rawWarehouse, [
            'grn_number' => 'GRN-DRAFT',
            'received_date' => '2026-10-22',
        ], [
            [
                'purchase_order_item_id' => $po->items->first()->id,
                'accepted_quantity' => 10.0000,
            ],
        ]);
    }
}
