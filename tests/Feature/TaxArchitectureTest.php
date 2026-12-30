<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\PartnerType;
use App\Enums\ProductType;
use App\Enums\Role as RoleEnum;
use App\Models\CompanySetting;
use App\Models\Invoice;
use App\Models\Partner;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\TaxRate;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Services\SalesService;
use Database\Seeders\RbacSeeder;
use Database\Seeders\TaxRateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class TaxArchitectureTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $salesUser;
    private Partner $intraStateCustomer;
    private Partner $interStateCustomer;
    private UnitOfMeasure $uom;
    private SalesService $salesService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        $this->seed(TaxRateSeeder::class);

        $this->admin = User::factory()->create([
            'email' => 'admin_tax@enterprise.local',
            'role' => RoleEnum::ADMIN,
        ]);
        $this->admin->assignRole('admin');

        $this->salesUser = User::factory()->create([
            'email' => 'sales_tax@enterprise.local',
            'role' => RoleEnum::SALES_REP,
        ]);
        $this->salesUser->assignRole('sales_rep');

        CompanySetting::updateOrCreate(
            ['id' => 1],
            [
                'company_name' => 'Advait Fabrication Ltd',
                'tax_id' => '23AAACS1234F1Z5', // Madhya Pradesh (State 23)
                'currency_symbol' => '₹',
                'default_tax_rate' => 18.00,
            ]
        );

        $this->intraStateCustomer = Partner::create([
            'partner_number' => 'CUST-MP-01',
            'name' => 'Bhopal Engineering Corp',
            'type' => PartnerType::CUSTOMER,
            'tax_id' => '23AABCM9900K1Z1', // Same state (23) -> Intra-state
            'email' => 'bhopal@engineering.local',
        ]);

        $this->interStateCustomer = Partner::create([
            'partner_number' => 'CUST-MH-02',
            'name' => 'Mumbai Industrial Systems',
            'type' => PartnerType::CUSTOMER,
            'tax_id' => '27AABCM8899K1Z2', // Maharashtra (27) -> Inter-state
            'email' => 'mumbai@industrial.local',
        ]);

        $this->uom = UnitOfMeasure::create(['code' => 'PCS', 'name' => 'Pieces', 'symbol' => 'pcs']);
        $this->salesService = app(SalesService::class);
    }

    public function test_gst_tax_rates_seeder_creates_standard_statutory_rates(): void
    {
        $this->assertDatabaseHas('tax_rates', ['code' => 'GST_0', 'rate' => 0.00]);
        $this->assertDatabaseHas('tax_rates', ['code' => 'GST_5', 'rate' => 5.00]);
        $this->assertDatabaseHas('tax_rates', ['code' => 'GST_12', 'rate' => 12.00]);
        $this->assertDatabaseHas('tax_rates', ['code' => 'GST_18', 'rate' => 18.00, 'is_default' => true]);
        $this->assertDatabaseHas('tax_rates', ['code' => 'GST_28', 'rate' => 28.00]);

        $defaultRate = TaxRate::getDefault();
        $this->assertNotNull($defaultRate);
        $this->assertEquals('GST_18', $defaultRate->code);
    }

    public function test_tax_rate_foreign_key_deletion_protection_blocks_deleting_in_use_rate(): void
    {
        $gst18 = TaxRate::where('code', 'GST_18')->firstOrFail();

        $product = Product::create([
            'sku' => 'PROD-TAX-01',
            'name' => 'Fabricated Steel Console',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $this->uom->id,
            'standard_cost' => 100,
            'selling_price' => 200,
            'tax_rate_id' => $gst18->id,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/Cannot delete Tax Rate/i');

        $gst18->delete();
    }

    public function test_unreferenced_tax_rate_can_be_deleted(): void
    {
        $customRate = TaxRate::create([
            'code' => 'GST_CUSTOM_3',
            'name' => 'Special GST 3% (Gold/Bullion)',
            'rate' => 3.00,
            'cgst_rate' => 1.50,
            'sgst_rate' => 1.50,
            'igst_rate' => 3.00,
            'is_default' => false,
            'is_active' => true,
        ]);

        $id = $customRate->id;
        $this->assertTrue($customRate->delete());
        $this->assertDatabaseMissing('tax_rates', ['id' => $id]);
    }

    public function test_create_invoice_snapshots_intra_state_tax_breakdown_into_database(): void
    {
        $gst18 = TaxRate::where('code', 'GST_18')->firstOrFail();

        $product = Product::create([
            'sku' => 'PROD-INTRA-01',
            'name' => 'CNC Machined Baseplate',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $this->uom->id,
            'standard_cost' => 1000,
            'selling_price' => 2000,
            'tax_rate_id' => $gst18->id,
        ]);

        $order = $this->salesService->createSalesOrder($this->intraStateCustomer, [
            'so_number' => 'SO-INTRA-100',
            'order_date' => now()->toDateString(),
        ], [
            ['product_id' => $product->id, 'ordered_quantity' => 5.0000, 'unit_price' => 2000.0000],
        ]);

        // Subtotal = 5 * 2000 = 10,000.00
        // Intra-state GST 18%: CGST 9% (900.00) + SGST 9% (900.00), IGST 0.00
        // Total = 11,800.00
        $invoice = $this->salesService->createInvoice($order, 'INV-INTRA-100', now()->toDateString());

        $this->assertEquals(10000.0000, (float) $invoice->subtotal_amount);
        $this->assertEquals($gst18->id, $invoice->tax_rate_id);
        $this->assertEquals(18.00, (float) $invoice->tax_rate);
        $this->assertEquals(9.00, (float) $invoice->cgst_rate);
        $this->assertEquals(900.0000, (float) $invoice->cgst_amount);
        $this->assertEquals(9.00, (float) $invoice->sgst_rate);
        $this->assertEquals(900.0000, (float) $invoice->sgst_amount);
        $this->assertEquals(0.00, (float) $invoice->igst_rate);
        $this->assertEquals(0.0000, (float) $invoice->igst_amount);
        $this->assertEquals(1800.0000, (float) $invoice->tax_amount);
        $this->assertEquals(11800.0000, (float) $invoice->total_amount);
        $this->assertEquals(11800.0000, (float) $invoice->balance_due);

        // Verification of immutability: Update company setting and product price later
        CompanySetting::first()->update(['default_tax_rate' => 28.00]);
        $product->update(['selling_price' => 3000.0000]);

        $freshInvoice = $invoice->fresh();
        $this->assertEquals(10000.0000, (float) $freshInvoice->subtotal_amount);
        $this->assertEquals(18.00, (float) $freshInvoice->tax_rate);
        $this->assertEquals(1800.0000, (float) $freshInvoice->tax_amount);
        $this->assertEquals(11800.0000, (float) $freshInvoice->total_amount);
    }

    public function test_create_invoice_with_inter_state_buyer_allocates_igst(): void
    {
        $gst18 = TaxRate::where('code', 'GST_18')->firstOrFail();

        $product = Product::create([
            'sku' => 'PROD-INTER-01',
            'name' => 'High-Precision Linear Rail',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $this->uom->id,
            'standard_cost' => 5000,
            'selling_price' => 10000,
            'tax_rate_id' => $gst18->id,
        ]);

        $order = $this->salesService->createSalesOrder($this->interStateCustomer, [
            'so_number' => 'SO-INTER-200',
            'order_date' => now()->toDateString(),
        ], [
            ['product_id' => $product->id, 'ordered_quantity' => 2.0000, 'unit_price' => 10000.0000],
        ]);

        // Subtotal = 2 * 10,000 = 20,000.00
        // Inter-state supply to Maharashtra (27) from MP (23) -> IGST 18% = 3,600.00
        // Total = 23,600.00
        $invoice = $this->salesService->createInvoice($order, 'INV-INTER-200', now()->toDateString());

        $this->assertEquals(20000.0000, (float) $invoice->subtotal_amount);
        $this->assertEquals(18.00, (float) $invoice->tax_rate);
        $this->assertEquals(0.00, (float) $invoice->cgst_rate);
        $this->assertEquals(0.0000, (float) $invoice->cgst_amount);
        $this->assertEquals(0.00, (float) $invoice->sgst_rate);
        $this->assertEquals(0.0000, (float) $invoice->sgst_amount);
        $this->assertEquals(18.00, (float) $invoice->igst_rate);
        $this->assertEquals(3600.0000, (float) $invoice->igst_amount);
        $this->assertEquals(3600.0000, (float) $invoice->tax_amount);
        $this->assertEquals(23600.0000, (float) $invoice->total_amount);
    }

    public function test_invoice_balance_settlement_payment_zeros_balance_due_and_marks_paid(): void
    {
        $gst18 = TaxRate::where('code', 'GST_18')->firstOrFail();

        $product = Product::create([
            'sku' => 'PROD-PAY-01',
            'name' => 'Hydraulic Pressure Valve',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $this->uom->id,
            'standard_cost' => 500,
            'selling_price' => 1000,
            'tax_rate_id' => $gst18->id,
        ]);

        $order = $this->salesService->createSalesOrder($this->intraStateCustomer, [
            'so_number' => 'SO-PAY-300',
            'order_date' => now()->toDateString(),
        ], [
            ['product_id' => $product->id, 'ordered_quantity' => 1.0000, 'unit_price' => 1000.0000],
        ]);

        // Total = 1,180.00
        $invoice = $this->salesService->createInvoice($order, 'INV-PAY-300', now()->toDateString());
        $this->assertEquals(1180.0000, (float) $invoice->total_amount);
        $this->assertEquals(InvoiceStatus::ISSUED, $invoice->status);

        // 1. Partial payment: $500.00
        $this->salesService->recordPayment($invoice, 'PAY-300-1', 500.0000, now()->toDateString(), 'Wire Transfer');
        $this->assertEquals(InvoiceStatus::PARTIALLY_PAID, $invoice->fresh()->status);
        $this->assertEquals(680.0000, (float) $invoice->fresh()->balance_due);

        // 2. Full balance settlement: exact remaining $680.00
        $this->actingAs($this->salesUser);
        $response = $this->post(route('sales.invoices.pay', $invoice->id), [
            'payment_number' => 'PAY-300-FINAL',
            'amount' => 680.0000,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'ACH / Bank',
            'reference_number' => 'SETTLE-680',
        ]);
        $response->assertRedirect();

        $fresh = $invoice->fresh();
        $this->assertEquals(InvoiceStatus::PAID, $fresh->status);
        $this->assertEquals(1180.0000, (float) $fresh->paid_amount);
        $this->assertEquals(0.0000, (float) $fresh->balance_due);
    }

    public function test_cannot_record_payment_against_cancelled_invoice(): void
    {
        $product = Product::create([
            'sku' => 'PROD-CANCEL-01',
            'name' => 'Control Panel Assembly',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $this->uom->id,
            'standard_cost' => 200,
            'selling_price' => 500,
        ]);

        $order = $this->salesService->createSalesOrder($this->intraStateCustomer, [
            'so_number' => 'SO-CANCEL-400',
            'order_date' => now()->toDateString(),
        ], [
            ['product_id' => $product->id, 'ordered_quantity' => 1.0000, 'unit_price' => 500.0000],
        ]);

        $invoice = $this->salesService->createInvoice($order, 'INV-CANCEL-400', now()->toDateString());
        $invoice->update(['status' => InvoiceStatus::CANCELLED]);

        // Attempt via service
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/cancelled/i');
        $this->salesService->recordPayment($invoice, 'PAY-FAIL', 100.0000, now()->toDateString(), 'Cash');
    }

    public function test_web_route_blocks_payment_on_cancelled_invoice(): void
    {
        $product = Product::create([
            'sku' => 'PROD-CANCEL-02',
            'name' => 'Safety Light Curtain',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $this->uom->id,
            'standard_cost' => 300,
            'selling_price' => 600,
        ]);

        $order = $this->salesService->createSalesOrder($this->intraStateCustomer, [
            'so_number' => 'SO-CANCEL-500',
            'order_date' => now()->toDateString(),
        ], [
            ['product_id' => $product->id, 'ordered_quantity' => 1.0000, 'unit_price' => 600.0000],
        ]);

        $invoice = $this->salesService->createInvoice($order, 'INV-CANCEL-500', now()->toDateString());
        $invoice->update(['status' => InvoiceStatus::CANCELLED]);

        $this->actingAs($this->salesUser);
        $response = $this->post(route('sales.invoices.pay', $invoice->id), [
            'payment_number' => 'PAY-BLOCKED',
            'amount' => 100.0000,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'Wire Transfer',
        ]);

        $response->assertSessionHas('error');
        $this->assertEquals(0, $invoice->fresh()->payments()->count());
    }

    public function test_invoice_pdf_renders_cancelled_watermark_when_cancelled(): void
    {
        $product = Product::create([
            'sku' => 'PROD-PDF-01',
            'name' => 'Industrial Transformer Core',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $this->uom->id,
            'standard_cost' => 1500,
            'selling_price' => 3000,
        ]);

        $order = $this->salesService->createSalesOrder($this->intraStateCustomer, [
            'so_number' => 'SO-PDF-600',
            'order_date' => now()->toDateString(),
        ], [
            ['product_id' => $product->id, 'ordered_quantity' => 1.0000, 'unit_price' => 3000.0000],
        ]);

        $invoice = $this->salesService->createInvoice($order, 'INV-PDF-600', now()->toDateString());
        $invoice->update(['status' => InvoiceStatus::CANCELLED]);

        $this->actingAs($this->salesUser);
        $response = $this->get(route('documents.invoice.pdf', $invoice->id));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');

        // Render blade view directly to inspect HTML content for watermark elements
        $view = view('documents.invoice', [
            'invoice' => $invoice->load(['customer', 'salesOrder.items.product', 'salesOrder.services', 'payments']),
            'company' => CompanySetting::first(),
            'qrCodeSvg' => null,
        ])->render();

        $this->assertStringContainsString('watermark-cancelled', $view);
        $this->assertStringContainsString('CANCELLED', $view);
        $this->assertStringContainsString('VOID', $view);
    }
}
