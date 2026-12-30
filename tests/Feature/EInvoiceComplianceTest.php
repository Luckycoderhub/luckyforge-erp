<?php

namespace Tests\Feature;

use App\Enums\DeliveryNoteStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PartnerType;
use App\Enums\ProductType;
use App\Enums\Role;
use App\Enums\SalesOrderStatus;
use App\Models\CompanySetting;
use App\Models\DeliveryNote;
use App\Models\EInvoiceSetting;
use App\Models\Invoice;
use App\Models\Partner;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Services\Compliance\EInvoiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EInvoiceComplianceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $salesRep;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'email' => 'admin@enterprise.local',
            'role' => Role::ADMIN,
        ]);

        $this->salesRep = User::factory()->create([
            'email' => 'sales@enterprise.local',
            'role' => Role::SALES_REP,
        ]);

        CompanySetting::updateOrCreate(
            ['id' => 1],
            [
                'company_name' => 'Advait Heavy Fabrication Ltd',
                'tax_id' => '23AAACS1234F1Z5',
                'address' => 'Plot 44, Industrial Area Sector B, Govindpura',
                'default_tax_rate' => 18.00,
            ]
        );

        EInvoiceSetting::updateOrCreate(
            ['id' => 1],
            [
                'provider' => 'nic',
                'environment' => 'sandbox',
                'sandbox_base_url' => 'https://einv-apisandbox.nic.in',
                'production_base_url' => 'https://einvoice1.gst.gov.in',
                'client_id' => 'CLIENT_TEST_ID_123',
                'client_secret' => 'CLIENT_SECRET_KEY_999',
                'username' => 'TEST_GSTN_USER',
                'password' => encrypt('TestSecretPass123'),
                'gstin' => '23AAACS1234F1Z5',
                'is_active' => true,
            ]
        );
    }

    public function test_admin_can_view_einvoice_settings_page(): void
    {
        $this->actingAs($this->admin);

        $response = $this->get(route('admin.settings.einvoice'));
        $response->assertStatus(200);
        $response->assertSee('GSTN / NIC E-Invoice & E-Way Bill Gateway', false);
        $response->assertSee('CLIENT_TEST_ID_123');
        $response->assertSee('23AAACS1234F1Z5');
    }

    public function test_non_admin_cannot_access_einvoice_settings(): void
    {
        $this->actingAs($this->salesRep);

        $response = $this->get(route('admin.settings.einvoice'));
        $response->assertStatus(403);
    }

    public function test_admin_can_update_einvoice_gateway_settings(): void
    {
        $this->actingAs($this->admin);

        $payload = [
            'provider' => 'cleartax',
            'environment' => 'production',
            'sandbox_base_url' => 'https://einv-apisandbox.nic.in',
            'production_base_url' => 'https://api.cleartax.in/einvoice',
            'client_id' => 'NEW_CLEARTAX_CLIENT',
            'client_secret' => 'NEW_CLEARTAX_SECRET',
            'username' => 'CLEARTAX_CORP_USER',
            'password' => 'NewLivePassword888',
            'gstin' => '27AABCT9999K1Z4',
            'auto_generate_on_delivery' => '1',
        ];

        $response = $this->put(route('admin.settings.einvoice.update'), $payload);
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('einvoice_settings', [
            'provider' => 'cleartax',
            'environment' => 'production',
            'client_id' => 'NEW_CLEARTAX_CLIENT',
            'gstin' => '27AABCT9999K1Z4',
            'auto_generate_on_delivery' => 1,
        ]);

        $settings = EInvoiceSetting::first();
        $this->assertEquals('NewLivePassword888', $settings->getDecryptedPassword());
    }

    public function test_admin_can_test_portal_handshake(): void
    {
        $this->actingAs($this->admin);

        Http::fake([
            '*/eivital/v1.04/auth' => Http::response([
                'status' => 1,
                'data' => [
                    'AuthToken' => 'MOCK_BEARER_TOKEN_ABC123456789',
                    'Sek' => 'SESSION_ENC_KEY_XYZ',
                ],
            ], 200),
        ]);

        $response = $this->post(route('admin.settings.einvoice.test'));
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $settings = EInvoiceSetting::first();
        $this->assertEquals('MOCK_BEARER_TOKEN_ABC123456789', $settings->auth_token);
        $this->assertNotNull($settings->token_expires_at);
    }

    public function test_service_generates_einvoice_and_eway_bill_with_irp_response(): void
    {
        $customer = Partner::create([
            'partner_number' => 'CUST-EINV-01',
            'name' => 'Metro Dynamics Corp',
            'type' => PartnerType::CUSTOMER,
            'tax_id' => '27AABCM8899K1Z2',
            'address' => 'Andheri East Industrial Hub, Mumbai',
        ]);

        $uom = UnitOfMeasure::create(['code' => 'PCS', 'name' => 'Piece', 'symbol' => 'pc']);
        $product = Product::create([
            'sku' => 'ENCLOSURE-X1',
            'name' => 'Heavy Automation Enclosure',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $uom->id,
            'standard_cost' => 10000,
            'selling_price' => 25000,
        ]);

        $so = SalesOrder::create([
            'so_number' => 'SO-EINV-001',
            'customer_id' => $customer->id,
            'order_date' => now(),
            'status' => SalesOrderStatus::DELIVERED,
            'total_amount' => 50000,
        ]);

        SalesOrderItem::create([
            'sales_order_id' => $so->id,
            'product_id' => $product->id,
            'ordered_quantity' => 2,
            'unit_price' => 25000,
            'total_price' => 50000,
        ]);

        $wh = \App\Models\Warehouse::create(['code' => 'WH-MUM', 'name' => 'Mumbai WH']);
        $dn = DeliveryNote::create([
            'delivery_number' => 'DN-EINV-001',
            'sales_order_id' => $so->id,
            'warehouse_id' => $wh->id,
            'delivery_date' => now(),
            'status' => DeliveryNoteStatus::DISPATCHED,
            'shipping_carrier' => 'Metro Express Logistics',
            'tracking_number' => 'MEL-884920',
            'transporter_id' => '27AABCT5555D1Z1',
            'transporter_name' => 'Express Logistics Services',
            'vehicle_number' => 'MH04AB9999',
            'distance_km' => 150,
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-EINV-001',
            'sales_order_id' => $so->id,
            'customer_id' => $customer->id,
            'invoice_date' => now(),
            'total_amount' => 59000, // 50,000 + 18% tax
            'paid_amount' => 0,
            'status' => InvoiceStatus::DRAFT,
        ]);

        Http::fake([
            '*/eivital/v1.04/auth' => Http::response([
                'status' => 1,
                'data' => [
                    'AuthToken' => 'TOKEN_VALID_2026',
                ],
            ], 200),
            '*/eivital/v1.04/Invoice' => Http::response([
                'status' => 1,
                'data' => [
                    'Irn' => '3b89fa6e890c42738914b1049281a8c9034f71a80c558b901a8ef83920194821',
                    'AckNo' => '11261023999901',
                    'AckDt' => '2026-10-23 15:30:00',
                    'SignedInvoice' => 'SIGNED_JWT_BASE64_DATA_STRING_FOR_VERIFICATION',
                    'SignedQRCode' => 'SIGNED_QR_CODE_PAYLOAD_FOR_TAX_INSPECTOR_APP',
                    'EwbNo' => '281099238491',
                    'EwbValidTill' => '2026-10-25 23:59:00',
                ],
            ], 200),
        ]);

        $service = app(EInvoiceService::class);
        $result = $service->generateEInvoice($invoice, $dn);

        $this->assertTrue($result['success']);
        $this->assertEquals('3b89fa6e890c42738914b1049281a8c9034f71a80c558b901a8ef83920194821', $result['irn']);
        $this->assertEquals('281099238491', $result['ewb']);

        $freshInv = $invoice->fresh();
        $this->assertEquals('generated', $freshInv->einvoice_status);
        $this->assertEquals('3b89fa6e890c42738914b1049281a8c9034f71a80c558b901a8ef83920194821', $freshInv->irn);
        $this->assertEquals('11261023999901', $freshInv->ack_no);
        $this->assertEquals('281099238491', $freshInv->eway_bill_no);
        $this->assertNotNull($freshInv->eway_bill_valid_until);

        $freshDn = $dn->fresh();
        $this->assertEquals('281099238491', $freshDn->eway_bill_no);
        $this->assertNotNull($freshDn->eway_bill_valid_until);
    }

    public function test_sales_user_can_trigger_einvoice_from_web(): void
    {
        $this->actingAs($this->salesRep);

        $customer = Partner::create([
            'partner_number' => 'CUST-WEB-01',
            'name' => 'Apex Heavy Industries',
            'type' => PartnerType::CUSTOMER,
            'tax_id' => '27AABCM8899K1Z2',
        ]);

        $so = SalesOrder::create([
            'so_number' => 'SO-WEB-001',
            'customer_id' => $customer->id,
            'order_date' => now(),
            'status' => SalesOrderStatus::CONFIRMED,
            'total_amount' => 20000,
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-WEB-001',
            'sales_order_id' => $so->id,
            'customer_id' => $customer->id,
            'invoice_date' => now(),
            'total_amount' => 20000,
            'paid_amount' => 0,
            'status' => InvoiceStatus::DRAFT,
        ]);

        Http::fake([
            '*/eivital/v1.04/auth' => Http::response([
                'status' => 1,
                'data' => ['AuthToken' => 'MOCK_TOKEN_WEB'],
            ], 200),
            '*/eivital/v1.04/Invoice' => Http::response([
                'status' => 1,
                'data' => [
                    'Irn' => '7c42fa6e890c42738914b1049281a8c9034f71a80c558b901a8ef83920194899',
                    'AckNo' => '11261023999902',
                    'AckDt' => '2026-10-23 16:00:00',
                    'SignedInvoice' => 'SIGNED_INVOICE_DATA',
                    'SignedQRCode' => 'SIGNED_QR_DATA',
                ],
            ], 200),
        ]);

        $response = $this->post(route('sales.invoices.einvoice', $invoice->id));
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertEquals('generated', $invoice->fresh()->einvoice_status);
        $this->assertEquals('7c42fa6e890c42738914b1049281a8c9034f71a80c558b901a8ef83920194899', $invoice->fresh()->irn);
    }

    public function test_invoice_show_page_renders_compliance_badges(): void
    {
        $this->actingAs($this->salesRep);

        $customer = Partner::create([
            'partner_number' => 'CUST-CARD-01',
            'name' => 'Zenith Tech Systems',
            'type' => PartnerType::CUSTOMER,
        ]);

        $so = SalesOrder::create([
            'so_number' => 'SO-CARD-001',
            'customer_id' => $customer->id,
            'order_date' => now(),
            'status' => SalesOrderStatus::CONFIRMED,
            'total_amount' => 15000,
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-CARD-001',
            'sales_order_id' => $so->id,
            'customer_id' => $customer->id,
            'invoice_date' => now(),
            'total_amount' => 15000,
            'paid_amount' => 0,
            'status' => InvoiceStatus::DRAFT,
            'irn' => '9a89fa6e890c42738914b1049281a8c9034f71a80c558b901a8ef83920194833',
            'ack_no' => '11261023999903',
            'ack_date' => now(),
            'eway_bill_no' => '281099238499',
            'einvoice_status' => 'generated',
        ]);

        $response = $this->get(route('sales.invoices.show', $invoice->id));
        $response->assertStatus(200);
        $response->assertSee('GST E-Invoice & E-Way Bill Compliance', false);
        $response->assertSee('IRN Active & Signed', false);
        $response->assertSee('281099238499');
        $response->assertSee('11261023999903');
    }

    public function test_payload_uses_product_hsn_code(): void
    {
        $uom = UnitOfMeasure::firstOrCreate(['code' => 'PCS'], ['name' => 'Pieces', 'symbol' => 'pcs']);
        $product = Product::create([
            'sku' => 'STEEL-TEST-01',
            'name' => 'Hot Rolled Steel Sheet',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uom->id,
            'standard_cost' => 50,
            'selling_price' => 80,
            'hsn_code' => '7208',
        ]);

        $customer = Partner::create([
            'partner_number' => 'CUST-HSN-01',
            'name' => 'Steel Fabricator Ltd',
            'type' => PartnerType::CUSTOMER,
            'tax_id' => '27AABCM8899K1Z2',
        ]);

        $so = SalesOrder::create([
            'so_number' => 'SO-HSN-001',
            'customer_id' => $customer->id,
            'order_date' => now(),
            'status' => SalesOrderStatus::CONFIRMED,
            'total_amount' => 800,
        ]);

        SalesOrderItem::create([
            'sales_order_id' => $so->id,
            'product_id' => $product->id,
            'ordered_quantity' => 10,
            'unit_price' => 80,
            'total_price' => 800,
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-HSN-001',
            'sales_order_id' => $so->id,
            'customer_id' => $customer->id,
            'invoice_date' => now(),
            'total_amount' => 800,
            'paid_amount' => 0,
            'status' => InvoiceStatus::DRAFT,
        ]);

        $company = CompanySetting::first();
        $service = app(EInvoiceService::class);
        $payload = $service->buildGovernmentPayload($invoice, $company);

        $this->assertEquals('7208', $payload['ItemList'][0]['HsnCd']);
    }

    public function test_sales_user_can_cancel_einvoice_within_24_hours(): void
    {
        $this->actingAs($this->salesRep);

        $customer = Partner::create([
            'partner_number' => 'CUST-CNL-01',
            'name' => 'Apex Infra Solutions',
            'type' => PartnerType::CUSTOMER,
            'tax_id' => '27AABCM8899K1Z2',
        ]);

        $so = SalesOrder::create([
            'so_number' => 'SO-CNL-001',
            'customer_id' => $customer->id,
            'order_date' => now(),
            'status' => SalesOrderStatus::CONFIRMED,
            'total_amount' => 12000,
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-CNL-001',
            'sales_order_id' => $so->id,
            'customer_id' => $customer->id,
            'invoice_date' => now(),
            'total_amount' => 12000,
            'paid_amount' => 0,
            'status' => InvoiceStatus::DRAFT,
            'irn' => '8b53fa6e890c42738914b1049281a8c9034f71a80c558b901a8ef83920194888',
            'ack_no' => '11261023999908',
            'ack_date' => now()->subHours(3),
            'einvoice_status' => 'generated',
        ]);

        Http::fake([
            '*/eivital/v1.04/auth' => Http::response([
                'status' => 1,
                'data' => ['AuthToken' => 'MOCK_TOKEN_CANCEL'],
            ], 200),
            '*/eivital/v1.04/Invoice/Cancel' => Http::response([
                'status' => 1,
                'data' => [
                    'Irn' => $invoice->irn,
                    'CancelDate' => now()->format('Y-m-d H:i:s'),
                ],
            ], 200),
        ]);

        $response = $this->post(route('sales.invoices.cancel-einvoice', $invoice->id), [
            'reason' => '3',
            'remarks' => 'Order Cancelled by Customer',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertEquals('cancelled', $invoice->fresh()->einvoice_status);
    }

    public function test_einvoice_cancellation_fails_after_24_hours(): void
    {
        $this->actingAs($this->salesRep);

        $customer = Partner::create([
            'partner_number' => 'CUST-EXPIRED-01',
            'name' => 'Expired Logistics Co',
            'type' => PartnerType::CUSTOMER,
            'tax_id' => '27AABCM8899K1Z2',
        ]);

        $so = SalesOrder::create([
            'so_number' => 'SO-EXP-001',
            'customer_id' => $customer->id,
            'order_date' => now(),
            'status' => SalesOrderStatus::CONFIRMED,
            'total_amount' => 12000,
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-EXP-001',
            'sales_order_id' => $so->id,
            'customer_id' => $customer->id,
            'invoice_date' => now()->subDays(2),
            'total_amount' => 12000,
            'paid_amount' => 0,
            'status' => InvoiceStatus::DRAFT,
            'irn' => '5e43fa6e890c42738914b1049281a8c9034f71a80c558b901a8ef83920194777',
            'ack_no' => '11261023999909',
            'ack_date' => now()->subHours(26),
            'einvoice_status' => 'generated',
        ]);

        $response = $this->post(route('sales.invoices.cancel-einvoice', $invoice->id), [
            'reason' => '1',
            'remarks' => 'Duplicate Invoice',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertStringContainsString('Credit Note', session('error'));

        $this->assertEquals('generated', $invoice->fresh()->einvoice_status);
    }

    public function test_invoice_pdf_renders_einvoice_compliance_box_and_qr(): void
    {
        $this->actingAs($this->salesRep);

        $customer = Partner::create([
            'partner_number' => 'CUST-PDF-01',
            'name' => 'Apex Engineering Corp',
            'type' => PartnerType::CUSTOMER,
            'tax_id' => '27AABCM8899K1Z2',
        ]);

        $uom = UnitOfMeasure::firstOrCreate(['code' => 'PCS'], ['name' => 'Pieces', 'symbol' => 'pcs']);
        $product = Product::create([
            'sku' => 'LOCK-IND-01',
            'name' => 'Industrial Safety Lock',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $uom->id,
            'standard_cost' => 45,
            'selling_price' => 95,
            'hsn_code' => '8301',
        ]);

        $so = SalesOrder::create([
            'so_number' => 'SO-PDF-003',
            'customer_id' => $customer->id,
            'order_date' => now(),
            'status' => SalesOrderStatus::CONFIRMED,
            'total_amount' => 950,
        ]);

        SalesOrderItem::create([
            'sales_order_id' => $so->id,
            'product_id' => $product->id,
            'ordered_quantity' => 10,
            'unit_price' => 95,
            'total_price' => 950,
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-PDF-COMPLIANCE',
            'sales_order_id' => $so->id,
            'customer_id' => $customer->id,
            'invoice_date' => now(),
            'total_amount' => 950,
            'paid_amount' => 0,
            'status' => InvoiceStatus::DRAFT,
            'irn' => '6f42fa6e890c42738914b1049281a8c9034f71a80c558b901a8ef83920194855',
            'ack_no' => '11261023999910',
            'ack_date' => now(),
            'eway_bill_no' => '281099238499',
            'einvoice_status' => 'generated',
        ]);

        $response = $this->get(route('documents.invoice.pdf', $invoice->id));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertNotEmpty($response->getContent());
    }

    public function test_mock_mode_intercepts_handshake_without_network_call(): void
    {
        $settings = EInvoiceSetting::first();
        $settings->update(['mock_mode' => true]);

        $service = app(EInvoiceService::class);
        $result = $service->testAuthentication();

        $this->assertTrue($result['success']);
        $this->assertStringContainsString('Sandbox Simulator Active', $result['message']);
    }

    public function test_dummy_client_id_with_mock_keyword_intercepts_handshake(): void
    {
        $settings = EInvoiceSetting::first();
        $settings->update([
            'mock_mode' => false,
            'client_id' => 'MOCK_SANDBOX_KEY_8899',
        ]);

        $service = app(EInvoiceService::class);
        $result = $service->testAuthentication();

        $this->assertTrue($result['success']);
        $this->assertStringContainsString('Sandbox Simulator Active', $result['message']);
    }
}
