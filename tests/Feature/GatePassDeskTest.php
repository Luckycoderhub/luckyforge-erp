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
use Tests\TestCase;

class GatePassDeskTest extends TestCase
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
            ['partner_number' => 'CUST-DESK-01'],
            [
                'name' => 'Tata Steel Logistics',
                'type' => PartnerType::CUSTOMER,
                'email' => 'dispatch@tatasteel.test',
                'phone' => '+91 98765 11111',
                'address' => 'Plant Bay 4, Jamshedpur',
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
            ['sku' => 'STEEL-ROD-01'],
            [
                'name' => 'Reinforced Steel Rods',
                'type' => ProductType::FINISHED_GOODS,
                'unit_of_measure_id' => $uom->id,
                'standard_cost' => 500.00,
            ]
        );

        $orderItem = SalesOrderItem::create([
            'sales_order_id' => $salesOrder->id,
            'product_id' => $product->id,
            'ordered_quantity' => 20,
            'reserved_quantity' => 20,
            'delivered_quantity' => 20,
            'unit_price' => 750.00,
            'line_subtotal' => 15000.00,
            'line_total' => 15000.00,
            'total_price' => 15000.00,
        ]);

        $warehouse = Warehouse::firstOrCreate(
            ['code' => 'WH-MAIN-BAY'],
            ['name' => 'Primary Factory Gate Outward']
        );

        $delivery = DeliveryNote::create(array_merge([
            'delivery_number' => 'DN-' . uniqid(),
            'sales_order_id' => $salesOrder->id,
            'warehouse_id' => $warehouse->id,
            'delivery_date' => now()->toDateString(),
            'status' => DeliveryNoteStatus::DISPATCHED,
            'shipping_carrier' => 'BlueDart Express',
            'tracking_number' => 'BD-880011',
            'vehicle_number' => 'MH-14-GH-1234',
            'driver_name' => 'Ravi Shankar',
            'driver_phone' => '+91 98765 43210',
        ], $attributes));

        DeliveryItem::create([
            'delivery_note_id' => $delivery->id,
            'sales_order_item_id' => $orderItem->id,
            'product_id' => $product->id,
            'quantity' => 20,
        ]);

        return $delivery->load(['salesOrder.customer', 'warehouse']);
    }

    public function test_unauthenticated_user_redirected_to_login(): void
    {
        auth()->logout();
        $response = $this->get(route('logistics.gate-pass.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_unauthorized_role_forbidden_from_gate_pass_desk(): void
    {
        $purchasing = User::factory()->create(['role' => Role::PURCHASING_OFFICER]);
        $purchasing->assignRole('purchasing_officer');

        $response = $this->actingAs($purchasing)->get(route('logistics.gate-pass.index'));
        $response->assertStatus(403);
    }

    public function test_security_guard_and_warehouse_manager_can_access_desk(): void
    {
        $guard = User::factory()->create(['role' => Role::SECURITY_GUARD]);
        $guard->assignRole('security_guard');

        $response = $this->actingAs($guard)->get(route('logistics.gate-pass.index'));
        $response->assertStatus(200);
        $response->assertSee('Security Guard Desk');
        $response->assertSee('Vehicle Exit Clearance');
        $response->assertSee('Awaiting Factory Exit');
        $response->assertSee('Gate Clearance Log');

        $warehouseManager = User::factory()->create(['role' => Role::WAREHOUSE_MANAGER]);
        $warehouseManager->assignRole('warehouse_manager');

        $mgrResponse = $this->actingAs($warehouseManager)->get(route('logistics.gate-pass.index'));
        $mgrResponse->assertStatus(200);
    }

    public function test_search_filters_pending_vehicles_by_license_plate(): void
    {
        $guard = User::factory()->create(['role' => Role::SECURITY_GUARD]);
        $guard->assignRole('security_guard');

        $truck1 = $this->createDelivery([
            'vehicle_number' => 'KA-01-MJ-5500',
            'delivery_number' => 'DN-TRUCK-5500',
            'driver_name' => 'Driver Alpha',
        ]);

        $truck2 = $this->createDelivery([
            'vehicle_number' => 'DL-03-CC-9900',
            'delivery_number' => 'DN-TRUCK-9900',
            'driver_name' => 'Driver Beta',
        ]);

        // Search for KA-01-MJ-5500
        $searchResponse = $this->actingAs($guard)->get(route('logistics.gate-pass.index', ['search' => 'KA-01-MJ']));
        $searchResponse->assertStatus(200);
        $searchResponse->assertSee('KA-01-MJ-5500');
        $searchResponse->assertSee('DN-TRUCK-5500');
        $searchResponse->assertDontSee('DL-03-CC-9900');
        $searchResponse->assertDontSee('DN-TRUCK-9900');
    }

    public function test_security_guard_can_clear_vehicle_directly_from_desk(): void
    {
        $guard = User::factory()->create([
            'name' => 'Officer Vikram',
            'role' => Role::SECURITY_GUARD,
        ]);
        $guard->assignRole('security_guard');

        $delivery = $this->createDelivery([
            'vehicle_number' => 'MH-12-PQ-7788',
            'driver_name' => 'Sanjay Dutt',
        ]);

        $deskUrl = route('logistics.gate-pass.index');

        $verifyResponse = $this->actingAs($guard)->post(
            route('sales.deliveries.gate-pass.verify', $delivery->id),
            [
                'driver_name' => 'Sanjay Dutt',
                'driver_phone' => '+91 98220 33445',
                'vehicle_number' => 'MH-12-PQ-7788',
                'container_seal_number' => 'SEAL-PUNE-999',
                'gate_security_notes' => 'Cleared outward through gate #2. Seal intact.',
                'redirect_to' => $deskUrl,
            ]
        );

        $verifyResponse->assertRedirect($deskUrl);
        $verifyResponse->assertSessionHas('success');

        $delivery->refresh();
        $this->assertTrue($delivery->hasExitedGate());
        $this->assertNotNull($delivery->gate_pass_number);
        $this->assertStringStartsWith('GP-', $delivery->gate_pass_number);
        $this->assertEquals($guard->id, $delivery->gate_guard_id);
        $this->assertEquals('SEAL-PUNE-999', $delivery->container_seal_number);

        // Check that it now appears in the cleared log
        $deskResponse = $this->actingAs($guard)->get($deskUrl);
        $deskResponse->assertStatus(200);
        $deskResponse->assertSee($delivery->gate_pass_number);
        $deskResponse->assertSee('Print Pass');
        $deskResponse->assertSee(route('documents.delivery.gate-pass.pdf', $delivery->id));
    }
}
