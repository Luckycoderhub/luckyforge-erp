<?php

namespace Tests\Feature;

use App\Enums\PartnerType;
use App\Enums\ProductType;
use App\Enums\Role as RoleEnum;
use App\Models\CompanySetting;
use App\Models\Partner;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\TaxRate;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Services\PurchasingService;
use App\Services\SalesService;
use Database\Seeders\RbacSeeder;
use Database\Seeders\TaxRateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LineLevelTaxSnapshotTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Partner $customer;
    private Partner $supplier;
    private UnitOfMeasure $uom;
    private Product $prodA;
    private Product $prodB;
    private TaxRate $tax5;
    private TaxRate $tax18;
    private TaxRate $tax28;
    private SalesService $salesService;
    private PurchasingService $purchasingService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        $this->seed(TaxRateSeeder::class);

        $this->admin = User::factory()->create([
            'email' => 'admin_test@erp.local',
            'role' => RoleEnum::ADMIN,
        ]);
        $this->admin->assignRole('admin');

        CompanySetting::updateOrCreate(
            ['id' => 1],
            [
                'company_name' => 'Advaith Engineering Works',
                'tax_id' => '23AAACS1234F1Z5',
                'currency_symbol' => '₹',
                'default_tax_rate' => 18.00,
            ]
        );

        $this->uom = UnitOfMeasure::create([
            'code' => 'PCS',
            'name' => 'Pieces',
            'symbol' => 'pcs',
            'is_active' => true,
        ]);

        $this->tax5 = TaxRate::where('code', 'GST_5')->first() ?? TaxRate::create([
            'name' => 'GST 5%',
            'code' => 'GST_5',
            'rate' => 5.00,
            'cgst_rate' => 2.50,
            'sgst_rate' => 2.50,
            'igst_rate' => 5.00,
            'is_active' => true,
        ]);

        $this->tax18 = TaxRate::where('code', 'GST_18')->first() ?? TaxRate::create([
            'name' => 'GST 18%',
            'code' => 'GST_18',
            'rate' => 18.00,
            'cgst_rate' => 9.00,
            'sgst_rate' => 9.00,
            'igst_rate' => 18.00,
            'is_default' => true,
            'is_active' => true,
        ]);

        $this->tax28 = TaxRate::where('code', 'GST_28')->first() ?? TaxRate::create([
            'name' => 'GST 28%',
            'code' => 'GST_28',
            'rate' => 28.00,
            'cgst_rate' => 14.00,
            'sgst_rate' => 14.00,
            'igst_rate' => 28.00,
            'is_active' => true,
        ]);

        $this->customer = Partner::create([
            'partner_number' => 'CUST-0099',
            'name' => 'Apex Infra Solutions',
            'type' => PartnerType::CUSTOMER,
            'tax_id' => '23BBBCS9876F1Z2',
            'is_active' => true,
        ]);

        $this->supplier = Partner::create([
            'partner_number' => 'VEND-0088',
            'name' => 'Apex Raw Materials Co',
            'type' => PartnerType::SUPPLIER,
            'tax_id' => '23CCCCS5555F1Z1',
            'is_active' => true,
        ]);

        $this->prodA = Product::create([
            'sku' => 'PROD-A',
            'name' => 'Precision Lathe Chuck 200mm',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $this->uom->id,
            'standard_cost' => 1000.00,
            'selling_price' => 2000.00,
            'tax_rate_id' => $this->tax18->id,
            'is_active' => true,
        ]);

        $this->prodB = Product::create([
            'sku' => 'PROD-B',
            'name' => 'High-Speed CNC Spindle Assembly',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $this->uom->id,
            'standard_cost' => 5000.00,
            'selling_price' => 10000.00,
            'tax_rate_id' => $this->tax28->id,
            'is_active' => true,
        ]);

        $this->salesService = app(SalesService::class);
        $this->purchasingService = app(PurchasingService::class);
    }

    public function test_sales_order_item_persists_line_level_tax_slab_and_immutable_snapshots(): void
    {
        $so = $this->salesService->createSalesOrder(
            $this->customer,
            ['so_number' => 'SO-TAX-SNAP-01', 'order_date' => now()->toDateString()],
            [
                [
                    'product_id' => $this->prodA->id,
                    'ordered_quantity' => 2.0000,
                    'unit_price' => 2000.0000,
                    'tax_rate_id' => $this->tax18->id,
                ],
                [
                    'product_id' => $this->prodB->id,
                    'ordered_quantity' => 1.0000,
                    'unit_price' => 10000.0000,
                    'tax_rate_id' => $this->tax28->id,
                ],
            ]
        );

        $itemA = $so->items()->where('product_id', $this->prodA->id)->first();
        $this->assertNotNull($itemA);
        $this->assertEquals($this->tax18->id, $itemA->tax_rate_id);
        $this->assertEquals(18.00, (float)$itemA->tax_percent);
        $this->assertEquals(4000.0000, (float)$itemA->line_subtotal);
        $this->assertEquals(720.0000, (float)$itemA->tax_amount);
        $this->assertEquals(4720.0000, (float)$itemA->line_total);

        $itemB = $so->items()->where('product_id', $this->prodB->id)->first();
        $this->assertNotNull($itemB);
        $this->assertEquals($this->tax28->id, $itemB->tax_rate_id);
        $this->assertEquals(28.00, (float)$itemB->tax_percent);
        $this->assertEquals(10000.0000, (float)$itemB->line_subtotal);
        $this->assertEquals(2800.0000, (float)$itemB->tax_amount);
        $this->assertEquals(12800.0000, (float)$itemB->line_total);

        // Mutating the tax master does NOT affect already created order item snapshot
        $this->tax18->update(['rate' => 20.00]);

        $itemAFresh = SalesOrderItem::find($itemA->id);
        $this->assertEquals(18.00, (float)$itemAFresh->tax_percent);
        $this->assertEquals(720.0000, (float)$itemAFresh->tax_amount);
        $this->assertEquals(4720.0000, (float)$itemAFresh->line_total);
    }

    public function test_purchase_order_item_persists_line_level_tax_slab_and_immutable_snapshots(): void
    {
        $po = $this->purchasingService->createPurchaseOrder(
            $this->supplier,
            ['po_number' => 'PO-TAX-SNAP-01', 'order_date' => now()->toDateString()],
            [
                [
                    'product_id' => $this->prodA->id,
                    'ordered_quantity' => 10.0000,
                    'unit_price' => 1000.0000,
                    'tax_rate_id' => $this->tax5->id,
                ],
            ]
        );

        $item = $po->items()->first();
        $this->assertNotNull($item);
        $this->assertEquals($this->tax5->id, $item->tax_rate_id);
        $this->assertEquals(5.00, (float)$item->tax_percent);
        $this->assertEquals(10000.0000, (float)$item->line_subtotal);
        $this->assertEquals(500.0000, (float)$item->tax_amount);
        $this->assertEquals(10500.0000, (float)$item->line_total);
    }

    public function test_web_sales_order_store_and_show_page_renders_tax_slabs(): void
    {
        $response = $this->actingAs($this->admin)->post(route('sales.orders.store'), [
            'so_number' => 'SO-WEB-TAX-01',
            'customer_id' => $this->customer->id,
            'order_date' => now()->toDateString(),
            'items' => [
                [
                    'product_id' => $this->prodA->id,
                    'tax_rate_id' => $this->tax18->id,
                    'ordered_quantity' => 3.0000,
                    'unit_price' => 2000.0000,
                ],
            ],
        ]);

        $response->assertRedirect();
        $so = SalesOrder::where('so_number', 'SO-WEB-TAX-01')->firstOrFail();
        $item = $so->items->first();
        $this->assertEquals(18.00, (float)$item->tax_percent);
        $this->assertEquals(1080.0000, (float)$item->tax_amount);
        $this->assertEquals(7080.0000, (float)$item->line_total);

        // Check show page renders the GST Slab and formatted Line Total
        $showResponse = $this->actingAs($this->admin)->get(route('sales.orders.show', $so->id));
        $showResponse->assertOk();
        $showResponse->assertSee('GST_18');
        $showResponse->assertSee('7,080.00');
    }

    public function test_web_purchase_order_store_and_show_page_renders_tax_slabs(): void
    {
        $response = $this->actingAs($this->admin)->post(route('purchasing.orders.store'), [
            'po_number' => 'PO-WEB-TAX-01',
            'supplier_id' => $this->supplier->id,
            'order_date' => now()->toDateString(),
            'items' => [
                [
                    'product_id' => $this->prodB->id,
                    'tax_rate_id' => $this->tax28->id,
                    'ordered_quantity' => 2.0000,
                    'unit_price' => 5000.0000,
                ],
            ],
        ]);

        $response->assertRedirect();
        $po = PurchaseOrder::where('po_number', 'PO-WEB-TAX-01')->firstOrFail();
        $item = $po->items->first();
        $this->assertEquals(28.00, (float)$item->tax_percent);
        $this->assertEquals(2800.0000, (float)$item->tax_amount);
        $this->assertEquals(12800.0000, (float)$item->line_total);

        // Check show page renders the GST Slab and formatted Line Total
        $showResponse = $this->actingAs($this->admin)->get(route('purchasing.orders.show', $po->id));
        $showResponse->assertOk();
        $showResponse->assertSee('GST_28');
        $showResponse->assertSee('12,800.00');
    }
}
