<?php

namespace Tests\Feature;

use App\Enums\PartnerType;
use App\Enums\ProductType;
use App\Enums\Role as RoleEnum;
use App\Enums\SalesOrderStatus;
use App\Enums\StockMovementType;
use App\Models\CreditNote;
use App\Models\Invoice;
use App\Models\Partner;
use App\Models\Product;
use App\Models\Role;
use App\Models\SalesOrder;
use App\Models\StockMovement;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreditDebitNoteTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $salesRepUser;
    protected User $unauthorizedUser;
    protected Warehouse $warehouse;
    protected Partner $customer;
    protected Product $product;
    protected SalesOrder $order;
    protected Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RbacSeeder::class);

        $this->warehouse = Warehouse::create([
            'code' => 'WH-TEST',
            'name' => 'Test Central Warehouse',
            'is_active' => true,
        ]);

        $uom = UnitOfMeasure::firstOrCreate(
            ['code' => 'PCS'],
            ['name' => 'Pieces', 'symbol' => 'pcs', 'is_active' => true]
        );

        $this->product = Product::create([
            'sku' => 'SKU-CDN-001',
            'name' => 'High-Precision Industrial Valve',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $uom->id,
            'standard_cost' => 800.00,
            'selling_price' => 1200.00,
            'is_active' => true,
        ]);

        $this->customer = Partner::create([
            'partner_number' => 'CUST-ACME-001',
            'name' => 'Acme Technologies Ltd',
            'email' => 'finance@acme.com',
            'tax_number' => '27AAACA9999A1Z5',
            'type' => PartnerType::CUSTOMER,
            'state' => 'Maharashtra',
            'city' => 'Mumbai',
        ]);

        $this->order = SalesOrder::create([
            'so_number' => 'SO-CDN-1001',
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'status' => SalesOrderStatus::CONFIRMED,
            'order_date' => now(),
            'delivery_due_date' => now()->addDays(7),
            'total_amount' => 14160.00,
        ]);

        $this->order->items()->create([
            'product_id' => $this->product->id,
            'ordered_quantity' => 10,
            'reserved_quantity' => 10,
            'delivered_quantity' => 10,
            'unit_price' => 1200.00,
            'line_subtotal' => 12000.00,
            'tax_percent' => 18.00,
            'tax_amount' => 2160.00,
            'line_total' => 14160.00,
            'total_price' => 14160.00,
        ]);

        $this->invoice = Invoice::create([
            'invoice_number' => 'INV-2026-9901',
            'sales_order_id' => $this->order->id,
            'customer_id' => $this->customer->id,
            'invoice_date' => now(),
            'due_date' => now()->addDays(30),
            'subtotal_amount' => 12000.00,
            'tax_rate' => 18.00,
            'tax_amount' => 2160.00,
            'cgst_amount' => 1080.00,
            'sgst_amount' => 1080.00,
            'total_amount' => 14160.00,
            'paid_amount' => 0.00,
            'status' => \App\Enums\InvoiceStatus::ISSUED,
        ]);

        // Stock initial balance
        app(InventoryService::class)->recordMovement(
            product: $this->product,
            warehouse: $this->warehouse,
            type: StockMovementType::INITIAL_STOCK,
            direction: 'in',
            quantity: 50.0,
            unitCost: 800.0,
            notes: 'Initial seed stock for testing'
        );

        // Admin User
        $this->adminUser = User::factory()->create([
            'role' => RoleEnum::ADMIN,
            'name' => 'Admin Boss',
        ]);

        // Sales Rep User (has create/view permissions)
        $this->salesRepUser = User::factory()->create([
            'role' => RoleEnum::SALES_REP,
            'name' => 'Sales Officer',
        ]);
        $repRole = Role::where('slug', 'sales_rep')->first();
        if ($repRole) {
            $this->salesRepUser->roles()->attach($repRole);
        }

        // Unauthorized User (e.g. Security Guard)
        $this->unauthorizedUser = User::factory()->create([
            'role' => RoleEnum::SECURITY_GUARD,
            'name' => 'Gate Sentinel',
        ]);
    }

    public function test_unauthorized_user_cannot_access_credit_notes_register(): void
    {
        $response = $this->actingAs($this->unauthorizedUser)
            ->get(route('finance.credit-notes.index'));

        $response->assertStatus(403);
    }

    public function test_authorized_user_can_view_register_and_create_form(): void
    {
        $response = $this->actingAs($this->salesRepUser)
            ->get(route('finance.credit-notes.index'));

        $response->assertStatus(200);
        $response->assertSee('Credit &amp; Debit Notes Register', false);

        $createResponse = $this->actingAs($this->salesRepUser)
            ->get(route('finance.credit-notes.create', ['invoice_id' => $this->invoice->id]));

        $createResponse->assertStatus(200);
        $createResponse->assertSee($this->invoice->invoice_number);
    }

    public function test_credit_notes_register_has_collapsible_filters_and_export_actions(): void
    {
        $response = $this->actingAs($this->salesRepUser)
            ->get(route('finance.credit-notes.index'));

        $response->assertOk()
            ->assertSee('id="credit-notes-table"', false)
            ->assertSee('id="credit-note-search"', false)
            ->assertSee('x-collapse', false)
            ->assertSee('data-export-table="credit-notes-table"', false)
            ->assertSee('data-print-table', false)
            ->assertSee('erp-table-min-wide', false)
            ->assertSee('id="main-content-wrapper"', false);
    }

    public function test_credit_note_creation_persists_items_and_tax_calculations(): void
    {
        $payload = [
            'invoice_id' => $this->invoice->id,
            'note_type' => 'credit',
            'reason' => 'Customer rejected 2 defective units upon arrival inspection.',
            'issue_date' => now()->format('Y-m-d'),
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 2,
                    'unit_price' => 1200.00,
                    'tax_rate' => 18.00,
                    'return_to_inventory' => 1,
                    'warehouse_id' => $this->warehouse->id,
                ],
            ],
            'notes' => 'Customer credit approved by QC team.',
        ];

        $response = $this->actingAs($this->salesRepUser)
            ->post(route('finance.credit-notes.store'), $payload);

        $response->assertRedirect();

        $this->assertDatabaseHas('credit_notes', [
            'invoice_id' => $this->invoice->id,
            'customer_id' => $this->customer->id,
            'note_type' => 'credit',
            'reason' => 'Customer rejected 2 defective units upon arrival inspection.',
            'subtotal_amount' => 2400.00,
            'tax_amount' => 432.00,
            'total_amount' => 2832.00,
            'status' => 'draft',
        ]);

        $creditNote = CreditNote::where('invoice_id', $this->invoice->id)->first();
        $this->assertNotNull($creditNote);
        $this->assertCount(1, $creditNote->items);
        $this->assertTrue((bool)$creditNote->items->first()->return_to_inventory);
    }

    public function test_approval_flow_restocks_inventory_and_updates_status(): void
    {
        $creditNote = CreditNote::create([
            'credit_note_number' => 'CN-2026-TEST01',
            'invoice_id' => $this->invoice->id,
            'customer_id' => $this->customer->id,
            'note_type' => 'credit',
            'reason' => 'Warranty return for restock',
            'issue_date' => now(),
            'subtotal_amount' => 2400.00,
            'tax_amount' => 432.00,
            'cgst_amount' => 216.00,
            'sgst_amount' => 216.00,
            'total_amount' => 2832.00,
            'status' => 'draft',
            'created_by' => $this->salesRepUser->id,
        ]);

        $creditNote->items()->create([
            'product_id' => $this->product->id,
            'quantity' => 2,
            'unit_price' => 1200.00,
            'line_subtotal' => 2400.00,
            'tax_rate' => 18.00,
            'tax_amount' => 432.00,
            'cgst_amount' => 216.00,
            'sgst_amount' => 216.00,
            'line_total' => 2832.00,
            'return_to_inventory' => true,
            'warehouse_id' => $this->warehouse->id,
        ]);

        $inventoryService = app(InventoryService::class);
        $stockBefore = $inventoryService->getOnHandQuantity($this->product, $this->warehouse);

        // Sales Rep cannot approve (needs finance.credit_note.approve)
        $unauthApproval = $this->actingAs($this->salesRepUser)
            ->post(route('finance.credit-notes.approve', $creditNote->id));
        $unauthApproval->assertStatus(403);

        // Admin approves
        $authApproval = $this->actingAs($this->adminUser)
            ->post(route('finance.credit-notes.approve', $creditNote->id));
        $authApproval->assertRedirect();

        $creditNote->refresh();
        $this->assertEquals('approved', $creditNote->status);

        $stockAfter = $inventoryService->getOnHandQuantity($this->product, $this->warehouse);

        // Stock was 50, returned 2 -> now 52
        $this->assertEquals($stockBefore + 2, $stockAfter);
    }

    public function test_gst_einvoice_generation_for_approved_credit_note(): void
    {
        $creditNote = CreditNote::create([
            'credit_note_number' => 'CN-2026-TEST02',
            'invoice_id' => $this->invoice->id,
            'customer_id' => $this->customer->id,
            'note_type' => 'credit',
            'reason' => 'Rate difference refund',
            'issue_date' => now(),
            'subtotal_amount' => 2400.00,
            'tax_amount' => 432.00,
            'total_amount' => 2832.00,
            'status' => 'approved',
            'created_by' => $this->adminUser->id,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->post(route('finance.credit-notes.einvoice', $creditNote->id));

        $response->assertRedirect();

        $creditNote->refresh();
        $this->assertEquals('generated', $creditNote->einvoice_status);
        $this->assertNotNull($creditNote->irn);
        $this->assertNotNull($creditNote->signed_qr_code);
    }

    public function test_statutory_credit_note_pdf_generation(): void
    {
        $creditNote = CreditNote::create([
            'credit_note_number' => 'CN-2026-TEST03',
            'invoice_id' => $this->invoice->id,
            'customer_id' => $this->customer->id,
            'note_type' => 'credit',
            'reason' => 'Statutory audit PDF test',
            'issue_date' => now(),
            'subtotal_amount' => 2400.00,
            'tax_amount' => 432.00,
            'total_amount' => 2832.00,
            'status' => 'approved',
            'created_by' => $this->adminUser->id,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get(route('documents.credit-note.pdf', $creditNote->id));

        $response->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));
    }

    public function test_get_invoice_details_endpoint_returns_expected_json(): void
    {
        $response = $this->actingAs($this->salesRepUser)
            ->getJson(route('credit-notes.invoice-details', $this->invoice->id));

        $response->assertStatus(200);
        $response->assertJson([
            'invoice_id' => $this->invoice->id,
            'invoice_number' => $this->invoice->invoice_number,
            'customer_name' => $this->customer->name,
            'customer_gstin' => $this->customer->tax_number,
            'is_interstate' => false,
        ]);

        $data = $response->json();
        $this->assertArrayHasKey('items', $data);
        $this->assertCount(1, $data['items']);

        $item = $data['items'][0];
        $this->assertEquals($this->product->id, $item['product_id']);
        $this->assertEquals('High-Precision Industrial Valve', $item['product_name']);
        $this->assertEquals(10.0, $item['invoiced_qty']);
        $this->assertEquals(0.0, $item['already_credited_qty']);
        $this->assertEquals(10.0, $item['max_qty']);
        $this->assertEquals(1, $item['quantity']);
        $this->assertEquals(1200.00, $item['unit_price']);
        $this->assertEquals(18.00, $item['tax_percent']);
        $this->assertTrue($item['return_to_inventory']);
    }

    public function test_get_invoice_details_calculates_remaining_creditable_quantities(): void
    {
        // Create an existing credit note for 4 units
        $existingCN = CreditNote::create([
            'credit_note_number' => 'CN-2026-PRIOR01',
            'invoice_id' => $this->invoice->id,
            'customer_id' => $this->customer->id,
            'note_type' => 'credit',
            'reason' => 'Prior return',
            'issue_date' => now(),
            'subtotal_amount' => 4800.00,
            'tax_amount' => 864.00,
            'total_amount' => 5664.00,
            'status' => 'approved',
            'created_by' => $this->adminUser->id,
        ]);

        $orderItem = $this->order->items->first();
        $existingCN->items()->create([
            'product_id' => $this->product->id,
            'sales_order_item_id' => $orderItem->id,
            'invoice_item_id' => $orderItem->id,
            'quantity' => 4,
            'unit_price' => 1200.00,
            'line_subtotal' => 4800.00,
            'tax_rate' => 18.00,
            'tax_amount' => 864.00,
            'line_total' => 5664.00,
            'return_to_inventory' => true,
            'warehouse_id' => $this->warehouse->id,
        ]);

        // Query the invoice details endpoint
        $response = $this->actingAs($this->salesRepUser)
            ->getJson(route('credit-notes.invoice-details', $this->invoice->id));

        $response->assertStatus(200);
        $data = $response->json();
        $item = $data['items'][0];

        // Total was 10, already credited 4 -> max remaining should be 6
        $this->assertEquals(10.0, $item['invoiced_qty']);
        $this->assertEquals(4.0, $item['already_credited_qty']);
        $this->assertEquals(6.0, $item['max_qty']);
    }
}
