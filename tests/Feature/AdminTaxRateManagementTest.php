<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\PartnerType;
use App\Enums\ProductType;
use App\Enums\SalesOrderStatus;
use App\Models\DeliveryNote;
use App\Models\EInvoiceSetting;
use App\Models\Invoice;
use App\Models\Partner;
use App\Models\Product;
use App\Models\Role;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\TaxRate;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use App\Services\SalesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTaxRateManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(
            ['slug' => 'admin'],
            ['name' => 'Administrator', 'badge_color' => 'indigo', 'is_system' => true]
        );

        $salesRole = Role::firstOrCreate(
            ['slug' => 'sales'],
            ['name' => 'Sales', 'badge_color' => 'blue', 'is_system' => false]
        );

        $this->adminUser = User::factory()->create();
        $this->adminUser->roles()->attach($adminRole->id);

        $this->regularUser = User::factory()->create();
        $this->regularUser->roles()->attach($salesRole->id);
    }

    public function test_guest_and_non_admin_cannot_access_tax_rates_index(): void
    {
        auth()->logout();
        $response = $this->get(route('admin.settings.tax-rates.index'));
        $response->assertRedirect(route('login'));

        $response = $this->actingAs($this->regularUser)->get(route('admin.settings.tax-rates.index'));
        $response->assertForbidden();
    }

    public function test_admin_can_view_tax_rates_index_with_usage_counts(): void
    {
        $tax18 = TaxRate::create([
            'name' => 'GST 18%',
            'code' => 'GST_18',
            'rate' => 18.00,
            'cgst_rate' => 9.00,
            'sgst_rate' => 9.00,
            'igst_rate' => 18.00,
            'is_default' => true,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->adminUser)->get(route('admin.settings.tax-rates.index'));

        $response->assertOk();
        $response->assertViewIs('admin.settings.tax_rates.index');
        $response->assertSee('GST 18%');
        $response->assertSee('GST_18');
        $response->assertSee('18.00%');
        $response->assertSee('CGST 9.00%');
    }

    public function test_admin_can_store_new_tax_rate_with_auto_split(): void
    {
        $existingDefault = TaxRate::create([
            'name' => 'GST 18%',
            'code' => 'GST_18',
            'rate' => 18.00,
            'cgst_rate' => 9.00,
            'sgst_rate' => 9.00,
            'igst_rate' => 18.00,
            'is_default' => true,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->adminUser)->post(route('admin.settings.tax-rates.store'), [
            'name' => 'GST 12%',
            'code' => 'gst_12',
            'rate' => '12.00',
            'description' => 'Applies to IT hardware',
            'is_default' => 1,
            'is_active' => 1,
        ]);

        $response->assertRedirect(route('admin.settings.tax-rates.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('tax_rates', [
            'name' => 'GST 12%',
            'code' => 'GST_12',
            'rate' => '12.00',
            'cgst_rate' => '6.00',
            'sgst_rate' => '6.00',
            'igst_rate' => '12.00',
            'is_default' => 1,
            'is_active' => 1,
        ]);

        // Prior default must have been cleared
        $this->assertFalse((bool) $existingDefault->fresh()->is_default);
    }

    public function test_admin_can_update_tax_rate_when_no_invoices_linked(): void
    {
        $taxRate = TaxRate::create([
            'name' => 'GST 5%',
            'code' => 'GST_5',
            'rate' => 5.00,
            'cgst_rate' => 2.50,
            'sgst_rate' => 2.50,
            'igst_rate' => 5.00,
            'is_default' => false,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->adminUser)->put(route('admin.settings.tax-rates.update', $taxRate->id), [
            'name' => 'GST 6% Revised',
            'code' => 'GST_6',
            'rate' => 6.00,
            'description' => 'Revised slab',
            'is_default' => 0,
            'is_active' => 1,
        ]);

        $response->assertRedirect(route('admin.settings.tax-rates.index'));
        $response->assertSessionHas('success');

        $taxRate->refresh();
        $this->assertEquals('GST 6% Revised', $taxRate->name);
        $this->assertEquals('GST_6', $taxRate->code);
        $this->assertEquals('6.00', $taxRate->rate);
        $this->assertEquals('3.00', $taxRate->cgst_rate);
        $this->assertEquals('3.00', $taxRate->sgst_rate);
        $this->assertEquals('6.00', $taxRate->igst_rate);
    }

    public function test_admin_cannot_change_numeric_rate_if_linked_to_invoices(): void
    {
        $taxRate = TaxRate::create([
            'name' => 'GST 18%',
            'code' => 'GST_18',
            'rate' => 18.00,
            'cgst_rate' => 9.00,
            'sgst_rate' => 9.00,
            'igst_rate' => 18.00,
            'is_default' => true,
            'is_active' => true,
        ]);

        $customer = Partner::create([
            'partner_number' => 'CUST-TEST-001',
            'name' => 'Acme Corporation',
            'type' => PartnerType::CUSTOMER,
            'email' => 'acme@test.com',
            'tax_id' => '27ABCDE1234F1Z5',
        ]);

        $salesOrder = SalesOrder::create([
            'so_number' => 'SO-TEST-001',
            'customer_id' => $customer->id,
            'order_date' => now()->toDateString(),
            'status' => SalesOrderStatus::CONFIRMED,
            'total_amount' => 1180.00,
        ]);

        Invoice::create([
            'invoice_number' => 'INV-TEST-001',
            'sales_order_id' => $salesOrder->id,
            'customer_id' => $customer->id,
            'tax_rate_id' => $taxRate->id,
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'subtotal' => 1000.00,
            'tax_amount' => 180.00,
            'total_amount' => 1180.00,
            'amount_paid' => 0.00,
            'balance_due' => 1180.00,
            'status' => InvoiceStatus::ISSUED,
            'tax_snapshot' => [
                'code' => 'GST_18',
                'rate' => 18.00,
                'cgst_rate' => 9.00,
                'sgst_rate' => 9.00,
                'igst_rate' => 18.00,
                'is_interstate' => false,
            ],
        ]);

        // Attempt to alter rate from 18% to 20%
        $response = $this->actingAs($this->adminUser)->from(route('admin.settings.tax-rates.index'))->put(
            route('admin.settings.tax-rates.update', $taxRate->id),
            [
                'name' => 'GST 20%',
                'code' => 'GST_18',
                'rate' => 20.00,
                'is_active' => 1,
            ]
        );

        $response->assertRedirect(route('admin.settings.tax-rates.index'));
        $response->assertSessionHas('error');

        // Numeric rate must remain 18.00
        $this->assertEquals('18.00', $taxRate->fresh()->rate);
    }

    public function test_admin_cannot_delete_tax_rate_if_bound_to_products_or_invoices(): void
    {
        $taxRate = TaxRate::create([
            'name' => 'GST 18%',
            'code' => 'GST_18',
            'rate' => 18.00,
            'cgst_rate' => 9.00,
            'sgst_rate' => 9.00,
            'igst_rate' => 18.00,
            'is_default' => true,
            'is_active' => true,
        ]);

        $uom = UnitOfMeasure::create(['name' => 'Piece', 'code' => 'PCS', 'symbol' => 'pc']);

        $product = Product::create([
            'sku' => 'PROD-GST-01',
            'name' => 'Industrial Valve',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $uom->id,
            'tax_rate_id' => $taxRate->id,
            'standard_cost' => 500.00,
            'selling_price' => 750.00,
        ]);

        $response = $this->actingAs($this->adminUser)->from(route('admin.settings.tax-rates.index'))->delete(
            route('admin.settings.tax-rates.destroy', $taxRate->id)
        );

        $response->assertRedirect(route('admin.settings.tax-rates.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('tax_rates', ['id' => $taxRate->id]);

        // Unlink product
        $product->update(['tax_rate_id' => null]);

        // Now delete should succeed
        $response = $this->actingAs($this->adminUser)->delete(route('admin.settings.tax-rates.destroy', $taxRate->id));
        $response->assertRedirect(route('admin.settings.tax-rates.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('tax_rates', ['id' => $taxRate->id]);
    }

    public function test_product_master_persists_hsn_code_and_tax_rate_id(): void
    {
        $taxRate = TaxRate::create([
            'name' => 'GST 18%',
            'code' => 'GST_18',
            'rate' => 18.00,
            'cgst_rate' => 9.00,
            'sgst_rate' => 9.00,
            'igst_rate' => 18.00,
            'is_default' => true,
            'is_active' => true,
        ]);

        $uom = UnitOfMeasure::create(['name' => 'Piece', 'code' => 'PCS', 'symbol' => 'pc']);

        $response = $this->actingAs($this->adminUser)->post(route('master-data.products.store'), [
            'sku' => 'CAB-RACK-01',
            'name' => 'Server Rack Cabinet',
            'type' => ProductType::FINISHED_GOODS->value,
            'unit_of_measure_id' => $uom->id,
            'hsn_code' => '9403',
            'tax_rate_id' => $taxRate->id,
            'standard_cost' => 1200.00,
            'selling_price' => 2000.00,
            'is_active' => 1,
        ]);

        $response->assertRedirect(route('master-data.products.index'));

        $this->assertDatabaseHas('products', [
            'sku' => 'CAB-RACK-01',
            'hsn_code' => '9403',
            'tax_rate_id' => $taxRate->id,
        ]);

        $product = Product::where('sku', 'CAB-RACK-01')->first();
        $this->assertEquals($taxRate->id, $product->taxRate->id);

        // Edit/update
        $response = $this->actingAs($this->adminUser)->put(route('master-data.products.update', $product->id), [
            'sku' => 'CAB-RACK-01',
            'name' => 'Server Rack Cabinet Updated',
            'type' => ProductType::FINISHED_GOODS->value,
            'unit_of_measure_id' => $uom->id,
            'hsn_code' => '8418',
            'tax_rate_id' => null,
            'standard_cost' => 1300.00,
            'selling_price' => 2100.00,
            'is_active' => 1,
        ]);

        $response->assertRedirect(route('master-data.products.index'));
        $product->refresh();
        $this->assertEquals('8418', $product->hsn_code);
        $this->assertNull($product->tax_rate_id);
    }

    public function test_delivery_note_creation_triggers_auto_eway_bill_when_configured(): void
    {
        // 1. Enable mock mode and auto_generate_on_delivery
        $settings = EInvoiceSetting::firstOrCreate(['id' => 1]);
        $settings->update([
            'mock_mode' => true,
            'auto_generate_on_delivery' => true,
            'is_active' => true,
        ]);

        $warehouse = Warehouse::create([
            'name' => 'Central Hub',
            'code' => 'WH-MAIN',
            'address' => 'Industrial Area 1',
        ]);

        $location = WarehouseLocation::create([
            'warehouse_id' => $warehouse->id,
            'code' => 'BIN-A1',
            'name' => 'Aisle 1 Bin',
            'is_active' => true,
        ]);

        $uom = UnitOfMeasure::create(['name' => 'Units', 'code' => 'UNT', 'symbol' => 'u']);

        $product = Product::create([
            'sku' => 'BOX-HEAVY-01',
            'name' => 'Heavy Steel Box',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $uom->id,
            'hsn_code' => '7208',
            'standard_cost' => 100.00,
            'selling_price' => 250.00,
        ]);

        $customer = Partner::create([
            'partner_number' => 'PART-LOG-001',
            'name' => 'Global Logistics Ltd',
            'type' => PartnerType::CUSTOMER,
            'email' => 'logistics@global.com',
            'tax_id' => '27ABCDE1234F1Z5',
            'address' => 'Mumbai, Maharashtra',
        ]);

        $salesOrder = SalesOrder::create([
            'so_number' => 'SO-EWB-001',
            'customer_id' => $customer->id,
            'order_date' => now()->toDateString(),
            'status' => SalesOrderStatus::CONFIRMED,
            'total_amount' => 2950.00,
        ]);

        $soItem = SalesOrderItem::create([
            'sales_order_id' => $salesOrder->id,
            'product_id' => $product->id,
            'ordered_quantity' => 10,
            'unit_price' => 250.00,
            'total_price' => 2500.00,
            'delivered_quantity' => 0,
        ]);

        // Add physical stock to warehouse
        app(\App\Services\InventoryService::class)->recordMovement(
            product: $product,
            warehouse: $warehouse,
            type: \App\Enums\StockMovementType::PURCHASE_RECEIPT,
            direction: 'in',
            quantity: 50,
            unitCost: 100.00,
            reference: null,
            notes: 'Initial opening stock',
            location: $location
        );

        // Pre-create commercial invoice for order
        $salesService = app(SalesService::class);
        $invoice = $salesService->createInvoice($salesOrder, 'INV-EWB-001', now()->toDateString());

        // Now dispatch goods via Delivery Note
        $delivery = $salesService->createDeliveryNote(
            $salesOrder,
            $warehouse,
            [
                'delivery_number' => 'DN-EWB-001',
                'delivery_date' => now()->toDateString(),
                'shipping_carrier' => 'VRL Logistics',
                'tracking_number' => 'TRK-987654',
            ],
            [
                [
                    'sales_order_item_id' => $soItem->id,
                    'quantity' => 10,
                ],
            ]
        );

        // Verify that DeliveryNote received eway_bill_no automatically
        $this->assertNotNull($delivery->eway_bill_no);
        $this->assertNotNull($delivery->eway_bill_valid_until);

        // Verify invoice also received eway_bill_no
        $invoice->refresh();
        $this->assertEquals($delivery->eway_bill_no, $invoice->eway_bill_no);
        $this->assertEquals('generated', $invoice->einvoice_status);
    }
}
