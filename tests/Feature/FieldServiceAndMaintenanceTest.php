<?php

namespace Tests\Feature;

use App\Enums\PartnerType;
use App\Enums\StockMovementType;
use App\Models\Employee;
use App\Models\Partner;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\ServiceItem;
use App\Models\ServiceTicket;
use App\Models\ServiceTicketItem;
use App\Models\StockMovement;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FieldServiceAndMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Employee $technician;
    private Partner $customer;
    private Warehouse $warehouse;
    private WarehouseLocation $location;
    private Product $sparePart;
    private ServiceItem $laborService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);

        $this->admin = User::factory()->create([
            'name' => 'Field Service Manager',
            'email' => 'service.manager@erp.test',
            'role' => 'admin',
        ]);
        $adminRole = Role::where('slug', 'admin')->first();
        if ($adminRole) {
            $this->admin->roles()->sync([$adminRole->id]);
        }

        $dept = \App\Models\Department::create(['name' => 'Field Engineering', 'code' => 'ENG', 'is_active' => true]);
        $desig = \App\Models\Designation::create([
            'department_id' => $dept->id,
            'name' => 'Field Service Specialist',
            'code' => 'FSS',
            'is_active' => true,
        ]);

        // Create field technician employee
        $techUser = User::factory()->create([
            'name' => 'Rajesh Sharma',
            'email' => 'tech.rajesh@erp.test',
            'role' => 'inventory_clerk',
        ]);
        $this->technician = Employee::create([
            'user_id' => $techUser->id,
            'department_id' => $dept->id,
            'designation_id' => $desig->id,
            'employee_code' => 'EMP-TECH-01',
            'first_name' => 'Rajesh',
            'last_name' => 'Sharma',
            'email' => 'tech.rajesh@erp.test',
            'status' => 'active',
            'date_of_joining' => now()->subYears(2),
        ]);

        // Create industrial customer
        $this->customer = Partner::create([
            'partner_number' => 'CUST-PMF-01',
            'name' => 'Precision Metal Fab Works Ltd',
            'type' => 'customer',
            'email' => 'procurement@pmf.test',
            'phone' => '+91 98765 43210',
            'address' => 'Plot 42, MIDC Industrial Area, Bhosari, Pune',
        ]);

        // Create warehouse & location
        $this->warehouse = Warehouse::create([
            'name' => 'Central Spares Depot',
            'code' => 'WH-DEPOT',
            'is_active' => true,
        ]);
        $this->location = WarehouseLocation::create([
            'warehouse_id' => $this->warehouse->id,
            'code' => 'LOC-BAY-A1',
            'name' => 'Bay A1 High-Rack',
        ]);

        // Create UOM
        $uom = UnitOfMeasure::firstOrCreate(
            ['code' => 'PCS'],
            ['name' => 'Pieces', 'symbol' => 'pc', 'is_active' => true]
        );

        // Create spare part product with opening stock
        $this->sparePart = Product::create([
            'name' => '750W AC Servo Motor (Delta)',
            'sku' => 'PART-SRV-750',
            'unit_of_measure_id' => $uom->id,
            'type' => 'consumable',
            'status' => 'active',
            'selling_price' => 12500.00,
            'cost_price' => 9000.00,
            'current_stock' => 10.00,
        ]);

        StockMovement::create([
            'product_id' => $this->sparePart->id,
            'warehouse_id' => $this->warehouse->id,
            'warehouse_location_id' => $this->location->id,
            'type' => StockMovementType::ADJUSTMENT_IN,
            'direction' => 'in',
            'quantity' => 10.00,
            'unit_cost' => 9000.00,
            'notes' => 'Opening Stock Balance',
        ]);

        // Create service catalog item
        $this->laborService = ServiceItem::create([
            'service_code' => 'SVC-DIAG-01',
            'name' => 'On-Site Machine Diagnostic & Calibration Visit',
            'sac_code' => '9987',
            'billing_type' => 'fixed_visit',
            'standard_rate' => 3500.00,
            'tax_percent' => 18.00,
            'is_active' => true,
        ]);
    }

    public function test_service_master_catalog_crud(): void
    {
        $response = $this->actingAs($this->admin)->get(route('services.catalog.index'));
        $response->assertOk();
        $response->assertSee('On-Site Machine Diagnostic');

        // Store new service item
        $storeResponse = $this->actingAs($this->admin)->post(route('services.catalog.store'), [
            'service_code' => 'SVC-LASER-ALIGN',
            'name' => 'Optical Fiber Laser Head Alignment & Focal Tuning',
            'sac_code' => '9987',
            'billing_type' => 'hourly',
            'standard_rate' => 2000.00,
            'tax_percent' => 18.00,
            'description' => 'Precision beam alignment and nozzle focal depth calibration',
            'is_active' => 1,
        ]);

        $storeResponse->assertRedirect(route('services.catalog.index'));
        $this->assertDatabaseHas('service_items', [
            'service_code' => 'SVC-LASER-ALIGN',
            'name' => 'Optical Fiber Laser Head Alignment & Focal Tuning',
        ]);
    }

    public function test_service_permissions_gate_catalog_ticket_lifecycle_and_actions(): void
    {
        $role = Role::create([
            'slug' => 'field-service-viewer-test',
            'name' => 'Field Service Viewer',
            'description' => 'Read-only field service access for authorization tests.',
            'badge_color' => 'slate',
            'is_system' => false,
        ]);
        $role->permissions()->sync([
            Permission::where('slug', 'services.view')->value('id'),
        ]);

        $viewer = User::factory()->create([
            'name' => 'Service Viewer',
            'email' => 'service.viewer@erp.test',
            'role' => 'security_guard',
        ]);
        $viewer->roles()->sync([$role->id]);
        $viewer->clearPermissionCache();

        $this->actingAs($viewer)
            ->get(route('services.catalog.index'))
            ->assertOk()
            ->assertDontSee('New Service Item')
            ->assertSee('Filters');

        $this->actingAs($viewer)
            ->get(route('services.tickets.index'))
            ->assertOk()
            ->assertDontSee('Log Breakdown Incident');

        $this->actingAs($viewer)
            ->get(route('services.tickets.create'))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->post(route('services.catalog.store'), [
                'name' => 'Unauthorized Service Item',
                'billing_type' => 'fixed_visit',
                'standard_rate' => 100,
                'tax_percent' => 18,
            ])
            ->assertForbidden();

        $this->actingAs($viewer)
            ->patch(route('services.catalog.toggle', $this->laborService))
            ->assertForbidden();

        $ticket = ServiceTicket::create([
            'ticket_number' => 'JOB-2026-RBAC-01',
            'customer_id' => $this->customer->id,
            'machine_name' => 'Test CNC machine',
            'site_location' => 'Bhopal',
            'priority' => 'normal',
            'fault_description' => 'Test fault',
            'status' => 'logged',
            'created_by_id' => $this->admin->id,
        ]);

        $this->actingAs($viewer)
            ->get(route('services.tickets.show', $ticket))
            ->assertOk()
            ->assertDontSee('Dispatch Technician')
            ->assertDontSee('Complete Repair Job');

        $this->actingAs($viewer)
            ->post(route('services.tickets.dispatch', $ticket), ['technician_id' => $this->technician->id])
            ->assertForbidden();

        $this->actingAs($viewer)
            ->post(route('services.tickets.complete', $ticket), [])
            ->assertForbidden();

        $this->actingAs($viewer)
            ->post(route('services.tickets.convert-invoice', $ticket))
            ->assertForbidden();
    }

    public function test_service_catalog_filter_drawer_preserves_inactive_zero_value(): void
    {
        $response = $this->actingAs($this->admin)->get(route('services.catalog.index', [
            'search' => 'laser',
            'billing_type' => 'hourly',
            'active' => '0',
        ]));

        $response->assertOk()
            ->assertSee('x-collapse', false)
            ->assertSee('activeCount: 2', false)
            ->assertSee('value="laser"', false)
            ->assertSee('value="0" selected', false);
    }

    public function test_service_ticket_filters_are_collapsible_and_preserve_query_values(): void
    {
        $response = $this->actingAs($this->admin)->get(route('services.tickets.index', [
            'search' => 'laser',
            'status' => 'logged',
        ]));

        $response->assertOk();
        $response->assertSee('x-collapse', false);
        $response->assertSee('id="ticket-search"', false);
        $response->assertSee('value="laser"', false);
        $response->assertSee('Apply Filters');
        $response->assertSee('name="status" value="logged"', false);
    }

    public function test_complete_breakdown_ticket_lifecycle_and_invoice_generation(): void
    {
        // 1. Log New Breakdown Incident Ticket
        $createResponse = $this->actingAs($this->admin)->get(route('services.tickets.create'));
        $createResponse->assertOk();

        $storeResponse = $this->actingAs($this->admin)->post(route('services.tickets.store'), [
            'customer_id' => $this->customer->id,
            'machine_name' => '6kW Fiber Laser Cutting Bed (Trumpf)',
            'machine_serial_no' => 'TRU-FLC-2023-8841',
            'site_location' => 'Bhosari Plant 2, Cutting Cell 4',
            'priority' => 'urgent_line_down',
            'fault_description' => 'Y-Axis Servo drive trip alarm AL-041 overcurrent during high speed piercing.',
            'assigned_technician_id' => null,
            'is_warranty_covered' => 0,
        ]);

        $ticket = ServiceTicket::where('machine_serial_no', 'TRU-FLC-2023-8841')->first();
        $this->assertNotNull($ticket);
        $this->assertEquals('logged', $ticket->status);
        $this->assertEquals('urgent_line_down', $ticket->priority);
        $storeResponse->assertRedirect(route('services.tickets.show', $ticket));

        // 2. Dispatch Technician
        $dispatchResponse = $this->actingAs($this->admin)->post(route('services.tickets.dispatch', $ticket), [
            'technician_id' => $this->technician->id,
            'scheduled_at' => now()->addHours(2)->toDateTimeString(),
        ]);

        $ticket->refresh();
        $this->assertEquals('technician_dispatched', $ticket->status);
        $this->assertEquals($this->technician->id, $ticket->assigned_technician_id);
        $this->assertNotNull($ticket->dispatched_at);

        // 3. Technician Starts On-Site Repair Work
        $startResponse = $this->actingAs($this->admin)->post(route('services.tickets.start-work', $ticket));
        $ticket->refresh();
        $this->assertEquals('in_progress', $ticket->status);

        // 4. Add Diagnostic Labor Line
        $this->actingAs($this->admin)->post(route('services.tickets.add-item', $ticket), [
            'item_type' => 'service',
            'service_item_id' => $this->laborService->id,
            'description' => $this->laborService->name,
            'quantity' => 1.00,
            'unit_price' => 3500.00,
            'tax_percent' => 18.00,
            'is_covered_by_warranty' => 0,
        ]);

        // 5. Add Consumed Warehouse Spare Part Line
        $this->actingAs($this->admin)->post(route('services.tickets.add-item', $ticket), [
            'item_type' => 'spare_part',
            'product_id' => $this->sparePart->id,
            'warehouse_location_id' => $this->location->id,
            'description' => 'Replaced burnt Delta 750W Y-Axis Servo Motor',
            'quantity' => 1.00,
            'unit_price' => 12500.00,
            'tax_percent' => 18.00,
            'is_covered_by_warranty' => 0,
        ]);

        $ticket->refresh();
        $this->assertCount(2, $ticket->items);
        $this->assertEquals(3500.00, (float) $ticket->total_labor_amount);
        $this->assertEquals(12500.00, (float) $ticket->total_parts_amount);
        // Tax 18% of 16000 = 2880
        $this->assertEquals(2880.00, (float) $ticket->total_tax_amount);
        $this->assertEquals(18880.00, (float) $ticket->grand_total);

        // 6. Complete Breakdown Repair & Verify Stock Deduction
        $completeResponse = $this->actingAs($this->admin)->post(route('services.tickets.complete', $ticket), [
            'root_cause_analysis' => 'Dust ingress in connector plug caused stator coil short-circuit under high piercing acceleration.',
            'resolution_summary' => 'Installed replacement 750W servo, recalibrated resolver zero-offset, ran 5 test sheet cut cycles with zero tracking errors.',
        ]);

        $ticket->refresh();
        $this->assertEquals('completed', $ticket->status);
        $this->assertNotNull($ticket->completed_at);
        $this->assertStringContainsString('stator coil short-circuit', $ticket->root_cause_analysis);

        // Verify stock movement was recorded
        $movement = StockMovement::where('product_id', $this->sparePart->id)
            ->where('type', StockMovementType::ADJUSTMENT_OUT)
            ->first();
        $this->assertNotNull($movement);
        $this->assertEquals(1.00, (float) $movement->quantity);

        // 7. Convert Completed Ticket to GST Tax Invoice
        $convertResponse = $this->actingAs($this->admin)->post(route('services.tickets.convert-invoice', $ticket));
        
        $ticket->refresh();
        $this->assertEquals('invoiced', $ticket->status);
        $this->assertNotNull($ticket->invoice_id);

        $invoice = $ticket->invoice;
        $this->assertNotNull($invoice);
        $this->assertEquals($this->customer->id, $invoice->partner_id);
        $this->assertEquals(18880.00, (float) $invoice->total_amount);
        $this->assertCount(2, $ticket->items);
    }

    public function test_warranty_covered_job_card_zeros_billable_totals(): void
    {
        $ticket = ServiceTicket::create([
            'ticket_number' => 'JOB-WARRANTY-01',
            'customer_id' => $this->customer->id,
            'machine_name' => 'Hydraulic Press 100T',
            'site_location' => 'Shopfloor 1',
            'priority' => 'normal',
            'fault_description' => 'Oil pressure sensor drift calibration',
            'status' => 'in_progress',
            'is_warranty_covered' => true,
            'created_by_id' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)->post(route('services.tickets.add-item', $ticket), [
            'item_type' => 'service',
            'description' => 'Sensor Recalibration under AMC',
            'quantity' => 1.00,
            'unit_price' => 4000.00,
            'tax_percent' => 18.00,
            'is_covered_by_warranty' => 1,
        ]);

        $ticket->refresh();
        $this->assertEquals(0.00, (float) $ticket->grand_total);
    }

    public function test_services_catalog_toggle_endpoint_patch_and_post(): void
    {
        $service = $this->laborService;
        $this->assertTrue((bool) $service->is_active);

        // 1. Toggle via PATCH
        $patchResponse = $this->actingAs($this->admin)->patch(route('services.catalog.toggle', $service->id));
        $patchResponse->assertRedirect();
        $service->refresh();
        $this->assertFalse((bool) $service->is_active);

        // 2. Toggle via POST
        $postResponse = $this->actingAs($this->admin)->post(route('services.catalog.toggle', $service->id));
        $postResponse->assertRedirect();
        $service->refresh();
        $this->assertTrue((bool) $service->is_active);
    }

    public function test_walkin_unregistered_customer_ticket_and_invoice_workflow(): void
    {
        // 1. Store Ticket with Walk-In Client Data (no registered partner)
        $storeResponse = $this->actingAs($this->admin)->post(route('services.tickets.store'), [
            'is_walkin_customer' => 1,
            'customer_id' => null,
            'walkin_customer_name' => 'Omkar Tooling Works',
            'walkin_customer_phone' => '+91 99887 76655',
            'walkin_customer_email' => 'accounts@omkartool.test',
            'walkin_customer_gstin' => '27ABCDE1234F1Z5',
            'walkin_billing_address' => 'Plot 88, Sector 10, Bhosari MIDC, Pune',
            'machine_name' => 'Heavy Duty Lathe 3m Bed',
            'site_location' => 'Bhosari Workshop Bay 2',
            'priority' => 'high',
            'fault_description' => 'Lead screw backlash calibration',
        ]);

        $ticket = ServiceTicket::where('machine_name', 'Heavy Duty Lathe 3m Bed')->first();
        $this->assertNotNull($ticket);
        $this->assertTrue($ticket->is_walkin_customer);
        $this->assertNull($ticket->customer_id);
        $this->assertEquals('Omkar Tooling Works', $ticket->walkin_customer_name);
        $this->assertEquals('Omkar Tooling Works', $ticket->customer_display_name);

        // 2. Add billable labor item
        $this->actingAs($this->admin)->post(route('services.tickets.add-item', $ticket), [
            'item_type' => 'service',
            'description' => 'Lead Screw Backlash Alignment',
            'quantity' => 1.00,
            'unit_price' => 5000.00,
            'tax_percent' => 18.00,
            'is_covered_by_warranty' => 0,
        ]);

        $ticket->refresh();
        $this->assertEquals(5900.00, (float) $ticket->grand_total);

        // 3. Complete Ticket
        $this->actingAs($this->admin)->post(route('services.tickets.complete', $ticket), [
            'root_cause_analysis' => 'Worn brass half-nut',
            'resolution_summary' => 'Replaced half-nut and reset lead screw preload',
        ]);

        $ticket->refresh();
        $this->assertEquals('completed', $ticket->status);

        // 4. Convert to Invoice
        $invoiceResponse = $this->actingAs($this->admin)->post(route('services.tickets.convert-invoice', $ticket));
        $ticket->refresh();
        $this->assertEquals('invoiced', $ticket->status);
        $this->assertNotNull($ticket->invoice_id);

        $invoice = $ticket->invoice;
        $this->assertNotNull($invoice);
        $this->assertEquals(5900.00, (float) $invoice->total_amount);
        $this->assertStringContainsString('Omkar Tooling Works', $invoice->notes);
    }

    public function test_service_ticket_edit_and_update_lifecycle(): void
    {
        $ticket = ServiceTicket::create([
            'ticket_number' => ServiceTicket::generateTicketNumber(),
            'customer_id' => $this->customer->id,
            'machine_name' => 'CNC Milling Center 5-Axis',
            'machine_serial_no' => 'SN-CNC-5X-001',
            'site_location' => 'Sector 42 Tech Bay',
            'priority' => 'normal',
            'status' => 'logged',
            'fault_description' => 'Spindle vibration at 12000 RPM',
            'created_by_id' => $this->admin->id,
        ]);

        // 1. Visit Edit View
        $editResponse = $this->actingAs($this->admin)->get(route('services.tickets.edit', $ticket));
        $editResponse->assertOk();
        $editResponse->assertSee($ticket->ticket_number);
        $editResponse->assertSee('CNC Milling Center 5-Axis');

        // 2. Update Ticket (reassign technician, update machine metadata & RCA)
        $updateResponse = $this->actingAs($this->admin)->put(route('services.tickets.update', $ticket), [
            'machine_name' => 'CNC Milling Center 5-Axis (Upgraded Spindle)',
            'machine_serial_no' => 'SN-CNC-5X-001-MOD',
            'site_location' => 'Sector 42 Tech Bay (Cleanroom 3)',
            'priority' => 'urgent_line_down',
            'assigned_technician_id' => $this->technician->id,
            'fault_description' => 'Spindle harmonic resonance causing tool chatter',
            'root_cause_analysis' => 'Dynamic counterbalance weight misaligned',
            'resolution_summary' => 'Recalibrated dynamic balance and replaced damping ring',
            'is_warranty_covered' => 1,
            'customer_id' => $this->customer->id,
            'is_walkin_customer' => 0,
        ]);

        $updateResponse->assertRedirect(route('services.tickets.show', $ticket->id));
        $ticket->refresh();

        $this->assertEquals('CNC Milling Center 5-Axis (Upgraded Spindle)', $ticket->machine_name);
        $this->assertEquals('SN-CNC-5X-001-MOD', $ticket->machine_serial_no);
        $this->assertEquals('urgent_line_down', $ticket->priority);
        $this->assertEquals($this->technician->id, $ticket->assigned_technician_id);
        $this->assertEquals('technician_dispatched', $ticket->status);
        $this->assertTrue($ticket->is_warranty_covered);
        $this->assertEquals('Dynamic counterbalance weight misaligned', $ticket->root_cause_analysis);
    }

    public function test_invoiced_job_card_cannot_be_edited(): void
    {
        $ticket = ServiceTicket::create([
            'ticket_number' => ServiceTicket::generateTicketNumber(),
            'customer_id' => $this->customer->id,
            'machine_name' => 'Injection Molding Press 250T',
            'site_location' => 'Factory Line 4',
            'priority' => 'normal',
            'status' => 'invoiced',
            'fault_description' => 'Hydraulic seal replacement',
            'created_by_id' => $this->admin->id,
        ]);

        // Attempt to edit invoiced ticket
        $editResponse = $this->actingAs($this->admin)->get(route('services.tickets.edit', $ticket));
        $editResponse->assertStatus(403);

        // Attempt to update invoiced ticket
        $updateResponse = $this->actingAs($this->admin)->put(route('services.tickets.update', $ticket), [
            'machine_name' => 'Hacked Machine Name',
            'site_location' => 'Hacked Site',
            'priority' => 'high',
            'fault_description' => 'Hacked Fault',
        ]);
        $updateResponse->assertStatus(403);

        $ticket->refresh();
        $this->assertEquals('Injection Molding Press 250T', $ticket->machine_name);
    }

    public function test_service_ticket_pdf_job_card_generation(): void
    {
        $ticket = ServiceTicket::create([
            'ticket_number' => ServiceTicket::generateTicketNumber(),
            'customer_id' => $this->customer->id,
            'machine_name' => 'Laser Cladding System',
            'machine_serial_no' => 'SN-LCS-9901',
            'site_location' => 'R&D Cell 2',
            'priority' => 'high',
            'status' => 'completed',
            'assigned_technician_id' => $this->technician->id,
            'fault_description' => 'Nozzle optic beam degradation',
            'root_cause_analysis' => 'Thermal lens blooming due to dirty protective window',
            'resolution_summary' => 'Replaced quartz protective window and recalibrated focus',
            'created_by_id' => $this->admin->id,
        ]);

        $pdfResponse = $this->actingAs($this->admin)->get(route('services.tickets.pdf', $ticket->id));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', $pdfResponse->headers->get('content-type'));
    }
}
