<?php

namespace Tests\Feature;

use App\Enums\DeliveryNoteStatus;
use App\Enums\PartnerType;
use App\Enums\ProductType;
use App\Enums\Role;
use App\Enums\SalesOrderStatus;
use App\Models\DeliveryItem;
use App\Models\DeliveryNote;
use App\Models\Partner;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DeliveryGatePassTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function createDelivery(array $attributes = []): DeliveryNote
    {
        $customer = Partner::firstOrCreate(
            ['partner_number' => 'CUST-GATE-01'],
            [
                'name' => 'Apex Logistics Ltd',
                'type' => PartnerType::CUSTOMER,
                'email' => 'dispatch@apexlogistics.test',
                'phone' => '+91 98765 00000',
                'address' => 'Plot 45, Industrial Corridor, Pune',
            ]
        );

        $salesOrder = SalesOrder::create([
            'so_number' => 'SO-' . uniqid(),
            'customer_id' => $customer->id,
            'order_date' => now()->toDateString(),
            'status' => SalesOrderStatus::CONFIRMED,
        ]);

        $uom = UnitOfMeasure::firstOrCreate(
            ['code' => 'PCS'],
            ['name' => 'Pieces', 'symbol' => 'pcs']
        );

        $product = Product::firstOrCreate(
            ['sku' => 'IND-CAB-01'],
            [
                'name' => 'Industrial Metal Cabinet',
                'type' => ProductType::FINISHED_GOODS,
                'unit_of_measure_id' => $uom->id,
                'standard_cost' => 150.00,
            ]
        );

        $orderItem = SalesOrderItem::create([
            'sales_order_id' => $salesOrder->id,
            'product_id' => $product->id,
            'ordered_quantity' => 10,
            'reserved_quantity' => 10,
            'delivered_quantity' => 10,
            'unit_price' => 200.00,
            'line_subtotal' => 2000.00,
            'line_total' => 2000.00,
            'total_price' => 2000.00,
        ]);

        $warehouse = Warehouse::firstOrCreate(
            ['code' => 'WH-GATE'],
            ['name' => 'Factory Outward Bay']
        );

        $delivery = DeliveryNote::create(array_merge([
            'delivery_number' => 'DN-' . uniqid(),
            'sales_order_id' => $salesOrder->id,
            'warehouse_id' => $warehouse->id,
            'delivery_date' => now()->toDateString(),
            'status' => DeliveryNoteStatus::DISPATCHED,
            'shipping_carrier' => 'VRL Logistics',
            'tracking_number' => 'TRK-990112',
            'vehicle_number' => 'MH-12-AB-9988',
        ], $attributes));

        DeliveryItem::create([
            'delivery_note_id' => $delivery->id,
            'sales_order_item_id' => $orderItem->id,
            'product_id' => $product->id,
            'quantity' => 10,
        ]);

        return $delivery->load(['salesOrder.customer', 'warehouse', 'items.product.unitOfMeasure']);
    }

    public function test_delivery_notes_table_has_gate_pass_columns(): void
    {
        $this->assertTrue(Schema::hasColumn('delivery_notes', 'gate_pass_number'));
        $this->assertTrue(Schema::hasColumn('delivery_notes', 'gate_exited_at'));
        $this->assertTrue(Schema::hasColumn('delivery_notes', 'gate_guard_id'));
        $this->assertTrue(Schema::hasColumn('delivery_notes', 'driver_name'));
        $this->assertTrue(Schema::hasColumn('delivery_notes', 'driver_phone'));
        $this->assertTrue(Schema::hasColumn('delivery_notes', 'container_seal_number'));
        $this->assertTrue(Schema::hasColumn('delivery_notes', 'gate_security_notes'));
    }

    public function test_delivery_note_model_gate_pass_attributes_and_relationships(): void
    {
        $guard = User::factory()->create([
            'name' => 'Security Guard Bob',
            'email' => 'guard@factory.test',
        ]);

        $delivery = $this->createDelivery([
            'gate_pass_number' => 'GP-202610-0001',
            'gate_exited_at' => now(),
            'gate_guard_id' => $guard->id,
            'driver_name' => 'Ramesh Kumar',
            'driver_phone' => '+91 98888 77777',
            'container_seal_number' => 'SEAL-XYZ-888',
            'gate_security_notes' => 'Physical outward goods verified against delivery manifest.',
        ]);

        $delivery->refresh();

        $this->assertEquals('GP-202610-0001', $delivery->gate_pass_number);
        $this->assertNotNull($delivery->gate_exited_at);
        $this->assertTrue($delivery->hasExitedGate());
        $this->assertEquals($guard->id, $delivery->gate_guard_id);
        $this->assertEquals('Security Guard Bob', $delivery->gateGuard->name);
        $this->assertEquals('Ramesh Kumar', $delivery->driver_name);
        $this->assertEquals('+91 98888 77777', $delivery->driver_phone);
        $this->assertEquals('SEAL-XYZ-888', $delivery->container_seal_number);
        $this->assertEquals('Physical outward goods verified against delivery manifest.', $delivery->gate_security_notes);
    }

    public function test_unauthorized_user_cannot_verify_gate_pass(): void
    {
        $delivery = $this->createDelivery();

        // User without gate pass verify permission (e.g. purchasing officer)
        $unauthorized = User::factory()->create(['role' => Role::PURCHASING_OFFICER]);
        $unauthorized->assignRole('purchasing_officer');

        $response = $this->actingAs($unauthorized)->post(
            route('sales.deliveries.gate-pass.verify', $delivery->id),
            [
                'driver_name' => 'Unauthorized Driver',
                'vehicle_number' => 'MH-12-XX-0000',
            ]
        );

        $response->assertStatus(403);
        $this->assertNull($delivery->fresh()->gate_pass_number);
    }

    public function test_security_guard_can_verify_gate_pass_and_generates_sequential_number(): void
    {
        $delivery = $this->createDelivery([
            'vehicle_number' => 'KA-04-MB-1234',
        ]);

        $guard = User::factory()->create([
            'name' => 'Officer Ram Singh',
            'email' => 'ram.singh@security.test',
            'role' => Role::SECURITY_GUARD,
        ]);
        $guard->assignRole('security_guard');

        $response = $this->actingAs($guard)->post(
            route('sales.deliveries.gate-pass.verify', $delivery->id),
            [
                'driver_name' => 'Suresh Patel',
                'driver_phone' => '+91 91234 56789',
                'vehicle_number' => 'KA-04-MB-1234',
                'container_seal_number' => 'SEAL-BLR-9012',
                'gate_security_notes' => 'Driver verified with driving license. Goods checked & seal secured.',
            ]
        );

        $response->assertRedirect(route('sales.deliveries.show', $delivery->id));
        $response->assertSessionHas('success');

        $delivery->refresh();
        $this->assertTrue($delivery->hasExitedGate());
        $this->assertNotNull($delivery->gate_pass_number);
        $this->assertStringStartsWith('GP-' . date('Ym') . '-', $delivery->gate_pass_number);
        $this->assertEquals($guard->id, $delivery->gate_guard_id);
        $this->assertEquals('Suresh Patel', $delivery->driver_name);
        $this->assertEquals('+91 91234 56789', $delivery->driver_phone);
        $this->assertEquals('KA-04-MB-1234', $delivery->vehicle_number);
        $this->assertEquals('SEAL-BLR-9012', $delivery->container_seal_number);
        $this->assertEquals('Driver verified with driving license. Goods checked & seal secured.', $delivery->gate_security_notes);
        $this->assertNotNull($delivery->gate_exited_at);
    }

    public function test_subsequent_gate_pass_increments_sequential_number(): void
    {
        $guard = User::factory()->create(['role' => Role::SECURITY_GUARD]);
        $guard->assignRole('security_guard');

        $delivery1 = $this->createDelivery();
        $delivery2 = $this->createDelivery();

        $this->actingAs($guard)->post(
            route('sales.deliveries.gate-pass.verify', $delivery1->id),
            ['driver_name' => 'Driver 1']
        );

        $this->actingAs($guard)->post(
            route('sales.deliveries.gate-pass.verify', $delivery2->id),
            ['driver_name' => 'Driver 2']
        );

        $delivery1->refresh();
        $delivery2->refresh();

        $prefix = 'GP-' . date('Ym') . '-';
        $this->assertEquals($prefix . '0001', $delivery1->gate_pass_number);
        $this->assertEquals($prefix . '0002', $delivery2->gate_pass_number);
    }

    public function test_delivery_gate_pass_pdf_generation_streams_successfully(): void
    {
        $guard = User::factory()->create(['role' => Role::SECURITY_GUARD]);
        $guard->assignRole('security_guard');

        $delivery = $this->createDelivery([
            'gate_pass_number' => 'GP-202610-0088',
            'gate_exited_at' => now(),
            'gate_guard_id' => $guard->id,
            'driver_name' => 'Vikram Sharma',
            'driver_phone' => '+91 98111 22233',
            'vehicle_number' => 'DL-01-AB-1234',
            'container_seal_number' => 'SEAL-DEL-5544',
            'gate_security_notes' => 'Dispatched through north exit gate.',
        ]);

        $response = $this->actingAs($guard)->get(route('documents.delivery.gate-pass.pdf', $delivery->id));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_delivery_show_screen_renders_pending_and_verified_clearance_states(): void
    {
        $guard = User::factory()->create(['role' => Role::SECURITY_GUARD]);
        $guard->assignRole('security_guard');

        $delivery = $this->createDelivery([
            'vehicle_number' => 'MH-04-XY-7766',
        ]);

        // 1. Pending Gate Clearance state
        $pendingResponse = $this->actingAs($guard)->get(route('sales.deliveries.show', $delivery->id));
        $pendingResponse->assertStatus(200);
        $pendingResponse->assertSee('Pending Gate Clearance');
        $pendingResponse->assertSee('Perimeter Gate Clearance Required');
        $pendingResponse->assertSee('Verify Gate Exit');
        $pendingResponse->assertSee('id="gate-pass-modal"', false);

        // 2. Authorize Gate Exit
        $this->actingAs($guard)->post(
            route('sales.deliveries.gate-pass.verify', $delivery->id),
            [
                'driver_name' => 'Mahesh G',
                'driver_phone' => '+91 99000 11223',
                'vehicle_number' => 'MH-04-XY-7766',
                'container_seal_number' => 'SEAL-PUN-3321',
                'gate_security_notes' => 'Loaded cargo verified intact at gate.',
            ]
        );

        $delivery->refresh();

        // 3. Verified Gate Clearance state
        $verifiedResponse = $this->actingAs($guard)->get(route('sales.deliveries.show', $delivery->id));
        $verifiedResponse->assertStatus(200);
        $verifiedResponse->assertSee($delivery->gate_pass_number);
        $verifiedResponse->assertSee('Factory Exit Verified');
        $verifiedResponse->assertSee('Print Gate Pass');
        $verifiedResponse->assertSee('Loaded cargo verified intact at gate.');
        $verifiedResponse->assertSee('SEAL-PUN-3321');
    }
}
