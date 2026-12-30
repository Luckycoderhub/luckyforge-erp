<?php

namespace Tests\Feature;

use App\Enums\PartnerType;
use App\Models\CustomerEquipment;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Partner;
use App\Models\Role;
use App\Models\ServiceTicket;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerEquipmentAndSignatureTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Employee $technician;
    private Partner $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);

        $this->admin = User::factory()->create([
            'name' => 'Service Ops Admin',
            'email' => 'service.admin@erp.test',
            'role' => 'admin',
        ]);
        $adminRole = Role::where('slug', 'admin')->first();
        if ($adminRole) {
            $this->admin->roles()->sync([$adminRole->id]);
        }

        $dept = Department::create(['name' => 'Field Services', 'code' => 'FS', 'is_active' => true]);
        $desig = Designation::create([
            'department_id' => $dept->id,
            'name' => 'Field Engineer',
            'code' => 'FE',
            'is_active' => true,
        ]);

        $techUser = User::factory()->create([
            'name' => 'Kunal Sharma',
            'email' => 'kunal.tech@erp.test',
            'role' => 'inventory_clerk',
        ]);
        $this->technician = Employee::create([
            'user_id' => $techUser->id,
            'department_id' => $dept->id,
            'designation_id' => $desig->id,
            'employee_code' => 'EMP-TECH-88',
            'first_name' => 'Kunal',
            'last_name' => 'Sharma',
            'email' => 'kunal.tech@erp.test',
            'status' => 'active',
            'date_of_joining' => now()->subYear(),
        ]);

        $this->customer = Partner::create([
            'partner_number' => 'CUST-2026-0001',
            'name' => 'Mahindra Precision Tools Pvt Ltd',
            'type' => PartnerType::CUSTOMER->value,
            'email' => 'procurement@mahindra-tools.test',
            'phone' => '+91 98230 45678',
            'is_active' => true,
        ]);
    }

    public function test_can_view_customer_equipment_registry(): void
    {
        CustomerEquipment::create([
            'customer_id' => $this->customer->id,
            'equipment_code' => 'EQP-2026-TEST01',
            'model_name' => 'Fiber Laser Cutter 4kW',
            'serial_number' => 'FL-4000-XYZ-99',
            'plant_location' => 'Bay 4, Chakan Plant',
            'installation_date' => now()->subMonths(6),
            'warranty_expiry_date' => now()->addMonths(6),
            'amc_status' => 'under_warranty',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('services.equipment.index'));

        $response->assertOk();
        $response->assertSee('Customer Installed Equipment');
        $response->assertSee('Fiber Laser Cutter 4kW');
        $response->assertSee('FL-4000-XYZ-99');
        $response->assertSee('Mahindra Precision Tools');
    }

    public function test_can_create_customer_equipment_via_controller(): void
    {
        $payload = [
            'customer_id' => $this->customer->id,
            'equipment_code' => 'EQP-CNC-0042',
            'model_name' => '5-Axis CNC Milling Center V5',
            'serial_number' => 'SN-CNC-5AX-883',
            'plant_location' => 'Line 2, Bhosari Facility',
            'installation_date' => now()->toDateString(),
            'warranty_expiry_date' => now()->addYear()->toDateString(),
            'amc_status' => 'under_warranty',
            'amc_expiry_date' => now()->addYears(2)->toDateString(),
            'technical_specs' => 'Spindle Speed: 24,000 RPM, Controller: Siemens Sinumerik ONE',
            'is_active' => '1',
        ];

        $response = $this->actingAs($this->admin)
            ->from(route('services.equipment.index'))
            ->post(route('services.equipment.store'), $payload);

        $response->assertRedirect(route('services.equipment.index'));
        $this->assertDatabaseHas('customer_equipment', [
            'customer_id' => $this->customer->id,
            'equipment_code' => 'EQP-CNC-0042',
            'model_name' => '5-Axis CNC Milling Center V5',
            'serial_number' => 'SN-CNC-5AX-883',
        ]);
    }

    public function test_can_update_and_delete_customer_equipment(): void
    {
        $equipment = CustomerEquipment::create([
            'customer_id' => $this->customer->id,
            'equipment_code' => 'EQP-2026-UPD01',
            'model_name' => 'Hydraulic Press 100T',
            'serial_number' => 'HP-100T-001',
            'amc_status' => 'active_amc',
            'is_active' => true,
        ]);

        // Update
        $response = $this->actingAs($this->admin)
            ->from(route('services.equipment.index'))
            ->put(route('services.equipment.update', $equipment->id), [
                'customer_id' => $this->customer->id,
                'equipment_code' => 'EQP-2026-UPD01',
                'model_name' => 'Hydraulic Press 120T Upgraded',
                'serial_number' => 'HP-100T-001',
                'plant_location' => 'Main Press Shop',
                'amc_status' => 'expired',
                'is_active' => '1',
            ]);

        $response->assertRedirect(route('services.equipment.index'));
        $this->assertDatabaseHas('customer_equipment', [
            'id' => $equipment->id,
            'model_name' => 'Hydraulic Press 120T Upgraded',
            'amc_status' => 'expired',
        ]);

        // Delete
        $delResponse = $this->actingAs($this->admin)
            ->from(route('services.equipment.index'))
            ->delete(route('services.equipment.destroy', $equipment->id));
        $delResponse->assertRedirect(route('services.equipment.index'));
        $this->assertDatabaseMissing('customer_equipment', ['id' => $equipment->id]);
    }

    public function test_by_customer_api_returns_active_equipment_with_warranty_meta(): void
    {
        $equipment = CustomerEquipment::create([
            'customer_id' => $this->customer->id,
            'equipment_code' => 'EQP-API-TEST',
            'model_name' => 'Robotic Welding Arm R6',
            'serial_number' => 'RWA-R6-9921',
            'plant_location' => 'Welding Bay 1',
            'installation_date' => now()->subMonths(3),
            'warranty_expiry_date' => now()->addMonths(9),
            'amc_status' => 'under_warranty',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->getJson(route('services.equipment.by-customer', $this->customer->id));

        $response->assertOk();
        $response->assertJsonFragment([
            'id' => $equipment->id,
            'equipment_code' => 'EQP-API-TEST',
            'model_name' => 'Robotic Welding Arm R6',
            'serial_number' => 'RWA-R6-9921',
            'plant_location' => 'Welding Bay 1',
            'has_active_coverage' => true,
        ]);
    }

    public function test_service_ticket_can_be_created_with_customer_equipment_and_warranty_detected(): void
    {
        $equipment = CustomerEquipment::create([
            'customer_id' => $this->customer->id,
            'equipment_code' => 'EQP-WARRANTY-OK',
            'model_name' => 'Industrial Air Compressor 50HP',
            'serial_number' => 'IAC-50HP-1234',
            'plant_location' => 'Utility Room 3',
            'installation_date' => now()->subMonths(2),
            'warranty_expiry_date' => now()->addMonths(10),
            'amc_status' => 'under_warranty',
            'is_active' => true,
        ]);

        $ticketData = [
            'customer_id' => $this->customer->id,
            'customer_equipment_id' => $equipment->id,
            'machine_name' => $equipment->model_name,
            'machine_serial_no' => $equipment->serial_number,
            'site_location' => $equipment->plant_location,
            'priority' => 'urgent_line_down',
            'fault_description' => 'Pressure valve leakage and abnormal vibration during compression cycle',
            'assigned_technician_id' => $this->technician->id,
            'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ];

        $response = $this->actingAs($this->admin)->post(route('services.tickets.store'), $ticketData);

        $response->assertRedirect();
        $ticket = ServiceTicket::where('customer_equipment_id', $equipment->id)->first();
        $this->assertNotNull($ticket);
        $this->assertEquals($this->customer->id, $ticket->customer_id);
        $this->assertEquals('Industrial Air Compressor 50HP', $ticket->machine_name);
        $this->assertEquals('IAC-50HP-1234', $ticket->machine_serial_no);
        $this->assertEquals('Utility Room 3', $ticket->site_location);
        $this->assertTrue((bool)$ticket->is_warranty_covered);
    }

    public function test_can_digitally_sign_service_ticket(): void
    {
        $ticket = ServiceTicket::create([
            'ticket_number' => 'SRV-TEST-SIGN-01',
            'customer_id' => $this->customer->id,
            'assigned_technician_id' => $this->technician->id,
            'machine_name' => 'Laser Cutter',
            'machine_serial_no' => 'LC-01',
            'site_location' => 'Bhosari Plant Bay 2',
            'status' => 'in_progress',
            'priority' => 'normal',
            'fault_description' => 'Focus lens dirty',
            'created_by_id' => $this->admin->id,
        ]);

        $signatureBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        $response = $this->actingAs($this->admin)->post(route('services.tickets.sign', $ticket->id), [
            'signed_by_name' => 'Anil Deshmukh (Plant Manager)',
            'customer_signature' => $signatureBase64,
        ]);

        $response->assertRedirect();
        $ticket->refresh();
        $this->assertEquals('Anil Deshmukh (Plant Manager)', $ticket->signed_by_name);
        $this->assertEquals($signatureBase64, $ticket->customer_signature);
        $this->assertNotNull($ticket->signed_at);
    }

    public function test_service_job_card_pdf_renders_with_embedded_signature_and_equipment(): void
    {
        $equipment = CustomerEquipment::create([
            'customer_id' => $this->customer->id,
            'equipment_code' => 'EQP-PDF-SPEC',
            'model_name' => 'Vertical Machining Center',
            'serial_number' => 'VMC-850-PUNE',
            'amc_status' => 'active_amc',
            'is_active' => true,
        ]);

        $ticket = ServiceTicket::create([
            'ticket_number' => 'SRV-TEST-PDF-01',
            'customer_id' => $this->customer->id,
            'customer_equipment_id' => $equipment->id,
            'assigned_technician_id' => $this->technician->id,
            'machine_name' => $equipment->model_name,
            'machine_serial_no' => $equipment->serial_number,
            'site_location' => 'Main Workshop, Chakan',
            'status' => 'completed',
            'priority' => 'urgent_line_down',
            'fault_description' => 'Z-axis servomotor overload alarm',
            'resolution_summary' => 'Recalibrated encoder and replaced ball screw bearings.',
            'signed_by_name' => 'Sunil Joshi (QC Head)',
            'customer_signature' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
            'signed_at' => now(),
            'created_by_id' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->get(route('services.tickets.pdf', $ticket->id));

        $response->assertOk();
        $this->assertEquals('application/pdf', $response->headers->get('Content-Type'));
    }

    public function test_technician_on_site_stepper_action_workflow(): void
    {
        $ticket = ServiceTicket::create([
            'ticket_number' => 'SRV-STEP-TEST-01',
            'customer_id' => $this->customer->id,
            'assigned_technician_id' => $this->technician->id,
            'machine_name' => 'Generator 125kVA',
            'machine_serial_no' => 'GEN-125-01',
            'site_location' => 'Generator Room 1',
            'status' => 'logged',
            'priority' => 'high',
            'fault_description' => 'Coolant leaking',
            'created_by_id' => $this->admin->id,
        ]);

        // Step 1: Start Travel
        $res1 = $this->actingAs($this->admin)->post(route('services.tickets.step', $ticket->id), [
            'action' => 'start_travel',
        ]);
        $res1->assertRedirect();
        $ticket->refresh();
        $this->assertEquals('technician_dispatched', $ticket->status);
        $this->assertNotNull($ticket->travel_started_at);

        // Step 2: Mark Arrived
        $res2 = $this->actingAs($this->admin)->post(route('services.tickets.step', $ticket->id), [
            'action' => 'arrived',
        ]);
        $res2->assertRedirect();
        $ticket->refresh();
        $this->assertNotNull($ticket->arrived_at);

        // Step 3: Start Work
        $res3 = $this->actingAs($this->admin)->post(route('services.tickets.step', $ticket->id), [
            'action' => 'start_work',
        ]);
        $res3->assertRedirect();
        $ticket->refresh();
        $this->assertEquals('in_progress', $ticket->status);
        $this->assertNotNull($ticket->work_started_at);

        // Step 4: Complete Repair
        $res4 = $this->actingAs($this->admin)->post(route('services.tickets.step', $ticket->id), [
            'action' => 'complete',
            'resolution_summary' => 'Replaced radiator hose clamp and topped up 5L ethylene glycol coolant.',
        ]);
        $res4->assertRedirect();
        $ticket->refresh();
        $this->assertEquals('completed', $ticket->status);
        $this->assertNotNull($ticket->completed_at);
        $this->assertStringContainsString('Replaced radiator hose clamp', $ticket->resolution_summary);
    }
}
