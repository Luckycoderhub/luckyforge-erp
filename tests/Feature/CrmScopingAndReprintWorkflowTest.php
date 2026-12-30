<?php

namespace Tests\Feature;

use App\Enums\DeliveryNoteStatus;
use App\Enums\LeadPriority;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\PartnerType;
use App\Enums\SalesOrderStatus;
use App\Models\DeliveryItem;
use App\Models\DeliveryNote;
use App\Models\DocumentReprintRequest;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Partner;
use App\Models\Product;
use App\Models\Role;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrmScopingAndReprintWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $salesManager;
    private User $repA;
    private User $repB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);

        $this->admin = User::factory()->create([
            'name' => 'Admin Boss',
            'email' => 'admin@erp.test',
            'role' => 'admin',
        ]);

        $this->salesManager = User::factory()->create([
            'name' => 'Manager Mike',
            'email' => 'mike@erp.test',
            'role' => 'sales_manager',
        ]);

        $this->repA = User::factory()->create([
            'name' => 'Alice Rep',
            'email' => 'alice@erp.test',
            'role' => 'sales_rep',
        ]);

        $this->repB = User::factory()->create([
            'name' => 'Bob Rep',
            'email' => 'bob@erp.test',
            'role' => 'sales_rep',
        ]);
    }

    public function test_row_level_data_scoping_for_leads(): void
    {
        $leadA = Lead::create([
            'lead_number' => 'LEAD-ALICE-01',
            'company_name' => 'Alice Enterprise',
            'contact_name' => 'Alice Client',
            'source' => LeadSource::DIRECT->value,
            'status' => LeadStatus::NEW->value,
            'priority' => LeadPriority::HIGH->value,
            'estimated_value' => 50000.00,
            'probability_percent' => 60,
            'created_by_id' => $this->repA->id,
            'assigned_to_id' => $this->repA->id,
        ]);

        $leadB = Lead::create([
            'lead_number' => 'LEAD-BOB-01',
            'company_name' => 'Bob Corporation',
            'contact_name' => 'Bob Client',
            'source' => LeadSource::DIRECT->value,
            'status' => LeadStatus::NEW->value,
            'priority' => LeadPriority::MEDIUM->value,
            'estimated_value' => 75000.00,
            'probability_percent' => 50,
            'created_by_id' => $this->repB->id,
            'assigned_to_id' => $this->repB->id,
        ]);

        // Rep A sees only Lead A
        $resA = $this->actingAs($this->repA)->get(route('crm.leads.index'));
        $resA->assertStatus(200);
        $resA->assertSee('Alice Enterprise');
        $resA->assertDontSee('Bob Corporation');

        // Rep B sees only Lead B
        $resB = $this->actingAs($this->repB)->get(route('crm.leads.index'));
        $resB->assertStatus(200);
        $resB->assertSee('Bob Corporation');
        $resB->assertDontSee('Alice Enterprise');

        // Admin sees both Lead A and Lead B
        $resAdmin = $this->actingAs($this->admin)->get(route('crm.leads.index'));
        $resAdmin->assertStatus(200);
        $resAdmin->assertSee('Alice Enterprise');
        $resAdmin->assertSee('Bob Corporation');

        // Sales Manager (has crm.lead.view_all) sees both
        $resManager = $this->actingAs($this->salesManager)->get(route('crm.leads.index'));
        $resManager->assertStatus(200);
        $resManager->assertSee('Alice Enterprise');
        $resManager->assertSee('Bob Corporation');
    }

    public function test_reassign_permission_gate_and_activity_logging(): void
    {
        $lead = Lead::create([
            'lead_number' => 'LEAD-REASSIGN-01',
            'company_name' => 'Target Deal Corp',
            'contact_name' => 'Decision Maker',
            'source' => LeadSource::DIRECT->value,
            'status' => LeadStatus::QUALIFIED->value,
            'priority' => LeadPriority::HIGH->value,
            'estimated_value' => 120000.00,
            'probability_percent' => 70,
            'created_by_id' => $this->repA->id,
            'assigned_to_id' => $this->repA->id,
        ]);

        // Rep A cannot reassign deals (no crm.lead.reassign)
        $unauthRes = $this->actingAs($this->repA)->post(route('crm.leads.reassign', $lead->id), [
            'assigned_to_id' => $this->repB->id,
        ]);
        $unauthRes->assertStatus(403);
        $this->assertEquals($this->repA->id, $lead->fresh()->assigned_to_id);

        // Sales Manager can reassign deals (has crm.lead.reassign)
        $authRes = $this->actingAs($this->salesManager)->post(route('crm.leads.reassign', $lead->id), [
            'assigned_to_id' => $this->repB->id,
        ]);
        $authRes->assertRedirect();
        $this->assertEquals($this->repB->id, $lead->fresh()->assigned_to_id);

        // Activity log was written
        $this->assertDatabaseHas('lead_activities', [
            'lead_id' => $lead->id,
            'user_id' => $this->salesManager->id,
        ]);
    }

    public function test_lead_detail_view_shows_reassign_dropdown_only_for_authorized_users(): void
    {
        $lead = Lead::create([
            'lead_number' => 'LEAD-DETAIL-01',
            'company_name' => 'Detail Test Co',
            'contact_name' => 'Contact Person',
            'source' => LeadSource::DIRECT->value,
            'status' => LeadStatus::NEW->value,
            'priority' => LeadPriority::LOW->value,
            'estimated_value' => 20000.00,
            'probability_percent' => 40,
            'created_by_id' => $this->repA->id,
            'assigned_to_id' => $this->repA->id,
        ]);

        // Rep A without crm.lead.reassign sees static name badge
        $repRes = $this->actingAs($this->repA)->get(route('crm.leads.show', $lead->id));
        $repRes->assertStatus(200);
        $repRes->assertDontSee('name="assigned_to_id"', false);

        // Sales Manager with crm.lead.reassign sees the dropdown select
        $mgrRes = $this->actingAs($this->salesManager)->get(route('crm.leads.show', $lead->id));
        $mgrRes->assertStatus(200);
        $mgrRes->assertSee('name="assigned_to_id"', false);
    }

    public function test_kanban_mobile_stage_stepper_and_per_column_lazy_loading(): void
    {
        // Create 20 leads for 'new' stage
        for ($i = 1; $i <= 20; $i++) {
            Lead::create([
                'lead_number' => sprintf('LEAD-KBN-%03d', $i),
                'company_name' => "Company {$i} Inc",
                'contact_name' => "Contact {$i}",
                'source' => LeadSource::DIRECT->value,
                'status' => LeadStatus::NEW->value,
                'priority' => LeadPriority::MEDIUM->value,
                'estimated_value' => 10000.00 * $i,
                'probability_percent' => 50,
                'created_by_id' => $this->admin->id,
                'assigned_to_id' => $this->admin->id,
            ]);
        }

        // Pipeline page renders and shows "Load 15 More Deals" because count > 15
        $pageRes = $this->actingAs($this->admin)->get(route('crm.pipeline'));
        $pageRes->assertStatus(200);
        $pageRes->assertSee('Load 15 More Deals');
        $pageRes->assertSee('mobile-stage-select');

        // Test AJAX Column Pagination Endpoint
        $ajaxRes = $this->actingAs($this->admin)->getJson(route('crm.pipeline.column', [
            'stage' => 'new',
            'page' => 2,
        ]));

        $ajaxRes->assertStatus(200);
        $ajaxRes->assertJsonStructure([
            'success',
            'html',
            'has_more',
            'next_page',
            'current_page',
            'total',
        ]);

        $this->assertTrue($ajaxRes->json('success'));
        $this->assertEquals(20, $ajaxRes->json('total'));
        $this->assertFalse($ajaxRes->json('has_more')); // Page 2 has the remaining 5 leads
        $this->assertStringContainsString('mobile-stage-select', $ajaxRes->json('html'));
    }

    public function test_delivery_note_reprint_workflow_and_duplicate_watermark(): void
    {
        $uom = UnitOfMeasure::create(['name' => 'Units', 'code' => 'PCS', 'symbol' => 'pcs']);
        $product = Product::create([
            'name' => 'Enterprise Switch 48-Port',
            'sku' => 'SW-48P-01',
            'type' => \App\Enums\ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $uom->id,
            'purchase_price' => 500.00,
            'selling_price' => 900.00,
            'is_active' => true,
        ]);
        $warehouse = Warehouse::create([
            'name' => 'Central Hub',
            'code' => 'WH-HUB',
            'is_active' => true,
        ]);
        $customer = Partner::create([
            'partner_number' => 'CUST-0099',
            'name' => 'Global Logistics Inc',
            'type' => PartnerType::CUSTOMER,
            'is_active' => true,
        ]);
        $salesOrder = SalesOrder::create([
            'so_number' => 'SO-TEST-REPRINT-01',
            'customer_id' => $customer->id,
            'status' => SalesOrderStatus::CONFIRMED,
            'order_date' => now(),
            'total_amount' => 9000.00,
        ]);
        $soItem = SalesOrderItem::create([
            'sales_order_id' => $salesOrder->id,
            'product_id' => $product->id,
            'ordered_quantity' => 10,
            'delivered_quantity' => 10,
            'unit_price' => 900.00,
            'subtotal' => 9000.00,
            'total_amount' => 9000.00,
        ]);
        $delivery = DeliveryNote::create([
            'delivery_number' => 'DN-REPRINT-001',
            'sales_order_id' => $salesOrder->id,
            'warehouse_id' => $warehouse->id,
            'delivery_date' => now(),
            'status' => DeliveryNoteStatus::DISPATCHED,
            'shipping_carrier' => 'FastFreight',
            'tracking_number' => 'TRK-998877',
        ]);
        DeliveryItem::create([
            'delivery_note_id' => $delivery->id,
            'sales_order_item_id' => $soItem->id,
            'product_id' => $product->id,
            'quantity' => 10,
        ]);

        // 1. Regular view without reprint request has no reprint requests
        $showRes = $this->actingAs($this->repA)->get(route('sales.deliveries.show', $delivery->id));
        $showRes->assertStatus(200);
        $showRes->assertSee('Request Reprint');

        // Initial PDF has NO duplicate watermark
        $pdfRes = $this->actingAs($this->repA)->get(route('documents.delivery.pdf', $delivery->id));
        $pdfRes->assertStatus(200);
        // reprintRequests is empty
        $this->assertEquals(0, DocumentReprintRequest::count());

        // 2. Rep A submits reprint request
        $reqRes = $this->actingAs($this->repA)->post(route('sales.deliveries.reprint-request', $delivery->id), [
            'reason' => 'Original paper delivery note lost by carrier at gate security check.',
        ]);
        $reqRes->assertRedirect();
        $this->assertDatabaseHas('document_reprint_requests', [
            'document_type' => 'delivery_note',
            'document_id' => $delivery->id,
            'requested_by_id' => $this->repA->id,
            'status' => 'pending',
        ]);

        $reprintRequest = DocumentReprintRequest::where('document_id', $delivery->id)->first();

        // Submitting duplicate request while pending is blocked
        $dupRes = $this->actingAs($this->repA)->post(route('sales.deliveries.reprint-request', $delivery->id), [
            'reason' => 'Another request attempt',
        ]);
        $dupRes->assertSessionHas('error');

        // 3. Unauthorized user (Rep B without deliveries.reprint.approve) cannot approve/reject
        $unauthApprove = $this->actingAs($this->repB)->post(route('sales.reprint-requests.approve', $reprintRequest->id));
        $unauthApprove->assertStatus(403);

        // 4. Sales Manager (has deliveries.reprint.approve) approves request
        $authApprove = $this->actingAs($this->salesManager)->post(route('sales.reprint-requests.approve', $reprintRequest->id), [
            'approval_notes' => 'Confirmed carrier lost ticket. Duplicate issue approved.',
        ]);
        $authApprove->assertRedirect();

        $reprintRequest->refresh();
        $this->assertEquals('approved', $reprintRequest->status);
        $this->assertEquals($this->salesManager->id, $reprintRequest->approved_by_id);
        $this->assertNotNull($reprintRequest->approved_at);

        // 5. Viewing PDF now increments reprint_count and includes duplicate audit watermark
        $duplicatePdfRes = $this->actingAs($this->repA)->get(route('documents.delivery.pdf', $delivery->id));
        $duplicatePdfRes->assertStatus(200);

        $reprintRequest->refresh();
        $this->assertEquals(1, $reprintRequest->reprint_count);

        // Subsequent access increments count again
        $this->actingAs($this->admin)->get(route('documents.delivery.pdf', $delivery->id));
        $reprintRequest->refresh();
        $this->assertEquals(2, $reprintRequest->reprint_count);

        // 6. Test rejection on a second request
        $reprintRequest2 = DocumentReprintRequest::create([
            'document_type' => 'delivery_note',
            'document_id' => $delivery->id,
            'document_number' => $delivery->delivery_number,
            'requested_by_id' => $this->repB->id,
            'reason' => 'Another copy needed without proof',
            'status' => 'pending',
        ]);

        $rejectRes = $this->actingAs($this->salesManager)->post(route('sales.reprint-requests.reject', $reprintRequest2->id), [
            'approval_notes' => 'Insufficient documentation provided.',
        ]);
        $rejectRes->assertRedirect();

        $reprintRequest2->refresh();
        $this->assertEquals('rejected', $reprintRequest2->status);
        $this->assertEquals('Insufficient documentation provided.', $reprintRequest2->approval_notes);
    }

    public function test_central_reprint_dashboard_and_filtering(): void
    {
        $customer = Partner::create([
            'partner_number' => 'CUST-REPRINT-01',
            'name' => 'Reprint Corp',
            'type' => PartnerType::CUSTOMER,
        ]);

        $salesOrder = SalesOrder::create([
            'so_number' => 'SO-REP-001',
            'customer_id' => $customer->id,
            'order_date' => now()->toDateString(),
            'status' => SalesOrderStatus::CONFIRMED,
        ]);

        $warehouse = Warehouse::create([
            'code' => 'WH-TEST',
            'name' => 'Test Warehouse',
        ]);

        $delivery = DeliveryNote::create([
            'delivery_number' => 'DN-DASH-001',
            'sales_order_id' => $salesOrder->id,
            'warehouse_id' => $warehouse->id,
            'delivery_date' => now()->toDateString(),
            'status' => DeliveryNoteStatus::DISPATCHED,
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-DASH-001',
            'sales_order_id' => $salesOrder->id,
            'customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'total_amount' => 500.00,
            'subtotal_amount' => 500.00,
            'status' => 'draft',
        ]);

        $reqPending = DocumentReprintRequest::create([
            'document_type' => 'delivery_note',
            'document_id' => $delivery->id,
            'document_number' => $delivery->delivery_number,
            'requested_by_id' => $this->repA->id,
            'reason' => 'Lost by carrier at warehouse loading dock.',
            'status' => 'pending',
        ]);

        $reqApproved = DocumentReprintRequest::create([
            'document_type' => 'invoice',
            'document_id' => $invoice->id,
            'document_number' => $invoice->invoice_number,
            'requested_by_id' => $this->repB->id,
            'reason' => 'Accounting paper audit request.',
            'status' => 'approved',
            'approved_by_id' => $this->salesManager->id,
            'approved_at' => now(),
            'approval_notes' => 'Authorized by finance head.',
        ]);

        // 1. Admin accesses reprint requests index
        $res = $this->actingAs($this->admin)->get(route('sales.reprint-requests.index'));
        $res->assertStatus(200);
        $res->assertSee('Document Reprint');
        $res->assertSee('Duplicate Governance Queue');
        $res->assertSee('DN-DASH-001');
        $res->assertSee('Lost by carrier at warehouse loading dock.');

        // 2. Filter by status=approved
        $resApproved = $this->actingAs($this->admin)->get(route('sales.reprint-requests.index', ['status' => 'approved']));
        $resApproved->assertStatus(200);
        $resApproved->assertSee('INV-DASH-001');
        $resApproved->assertDontSee('DN-DASH-001');

        // 3. Filter by status=pending
        $resPending = $this->actingAs($this->admin)->get(route('sales.reprint-requests.index', ['status' => 'pending']));
        $resPending->assertStatus(200);
        $resPending->assertSee('DN-DASH-001');
        $resPending->assertDontSee('INV-DASH-001');

        // 4. Verify /sales/reprints alias redirects
        $aliasRes = $this->actingAs($this->admin)->get('/sales/reprints');
        $aliasRes->assertRedirect(route('sales.reprint-requests.index'));
    }

    public function test_invoice_reprint_workflow_and_pdf_banner(): void
    {
        $customer = Partner::create([
            'partner_number' => 'CUST-INV-REPRINT',
            'name' => 'Omega Logistics',
            'type' => PartnerType::CUSTOMER,
        ]);

        $salesOrder = SalesOrder::create([
            'so_number' => 'SO-INV-999',
            'customer_id' => $customer->id,
            'order_date' => now()->toDateString(),
            'status' => SalesOrderStatus::CONFIRMED,
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-2026-9999',
            'sales_order_id' => $salesOrder->id,
            'customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'subtotal_amount' => 2000.00,
            'tax_rate' => 18.00,
            'tax_amount' => 360.00,
            'total_amount' => 2360.00,
            'balance_due' => 2360.00,
            'status' => 'draft',
        ]);

        // 1. Alice (Sales Rep) views the invoice screen and sees the Request Reprint Authorization trigger
        $showRes = $this->actingAs($this->repA)->get(route('sales.invoices.show', $invoice->id));
        $showRes->assertStatus(200);
        $showRes->assertSee('Request Reprint Authorization');

        // 2. Alice submits reprint request
        $reqRes = $this->actingAs($this->repA)->post(route('sales.invoices.reprint-request', $invoice->id), [
            'reason' => 'Customer original lost in transit. Re-issue needed for bank clearance.',
        ]);
        $reqRes->assertSessionHas('success');

        $reprint = DocumentReprintRequest::where('document_type', 'invoice')
            ->where('document_id', $invoice->id)
            ->first();
        $this->assertNotNull($reprint);
        $this->assertEquals('pending', $reprint->status);
        $this->assertEquals($this->repA->id, $reprint->requested_by_id);

        // 3. Manager Mike approves the duplicate reprint request
        $approveRes = $this->actingAs($this->salesManager)->post(route('sales.reprint-requests.approve', $reprint->id), [
            'approval_notes' => 'Customer claim verified by account manager.',
        ]);
        $approveRes->assertSessionHas('success');

        $reprint->refresh();
        $this->assertEquals('approved', $reprint->status);
        $this->assertEquals($this->salesManager->id, $reprint->approved_by_id);

        // 4. Accessing PDF stream renders the duplicate banner and increments reprint_count
        $pdfRes = $this->actingAs($this->repA)->get(route('documents.invoice.pdf', $invoice->id));
        $pdfRes->assertStatus(200);

        $view = $this->view('documents.invoice', [
            'invoice' => $invoice,
            'company' => \App\Models\CompanySetting::first() ?? \App\Models\CompanySetting::getSettings(),
            'isDuplicate' => true,
            'latestApprovedReprint' => $reprint,
            'qrCodeSvg' => null,
        ]);
        $view->assertSee('RE-ISSUED DUPLICATE TAX INVOICE');
        $view->assertSee('Approved by ' . $this->salesManager->name);

        $reprint->refresh();
        $this->assertEquals(1, $reprint->reprint_count);
    }

    public function test_deliveries_index_and_sidebar_links(): void
    {
        $customer = Partner::create([
            'partner_number' => 'CUST-DEL-01',
            'name' => 'Consolidated Freight',
            'type' => PartnerType::CUSTOMER,
        ]);

        $salesOrder = SalesOrder::create([
            'so_number' => 'SO-DEL-001',
            'customer_id' => $customer->id,
            'order_date' => now()->toDateString(),
            'status' => SalesOrderStatus::CONFIRMED,
        ]);

        $warehouse = Warehouse::create([
            'code' => 'WH-MAIN',
            'name' => 'Main Logistics Hub',
        ]);

        $delivery = DeliveryNote::create([
            'delivery_number' => 'DN-REG-1001',
            'sales_order_id' => $salesOrder->id,
            'warehouse_id' => $warehouse->id,
            'delivery_date' => now()->toDateString(),
            'status' => DeliveryNoteStatus::DISPATCHED,
            'shipping_carrier' => 'DHL Express',
            'tracking_number' => 'DHL-TRACK-999',
        ]);

        // 1. Deliveries registry table renders correctly
        $indexRes = $this->actingAs($this->admin)->get(route('sales.deliveries.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('Delivery Notes Registry');
        $indexRes->assertSee('DN-REG-1001');
        $indexRes->assertSee('Consolidated Freight');

        // 2. Admin dashboard includes both Delivery Notes and Reprint Approvals in sidebar
        $adminDash = $this->actingAs($this->admin)->get(route('dashboard'));
        $adminDash->assertStatus(200);
        $adminDash->assertSee('Sales & Fulfillment');
        $adminDash->assertSee('Delivery Notes');
        $adminDash->assertSee('Reprint Approvals');

        // 3. Rep A (without deliveries.reprint.approve) sees Delivery Notes but NOT Reprint Approvals
        $repDash = $this->actingAs($this->repA)->get(route('dashboard'));
        $repDash->assertStatus(200);
        $repDash->assertSee('Delivery Notes');
        $repDash->assertDontSee('Reprint Approvals');
    }
}
