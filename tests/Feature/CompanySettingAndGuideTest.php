<?php

namespace Tests\Feature;

use App\Enums\BomStatus;
use App\Enums\ProductType;
use App\Enums\Role;
use App\Models\Bom;
use App\Models\CompanySetting;
use App\Models\ManufacturingOrder;
use App\Models\Product;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\BomService;
use App\Services\ManufacturingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanySettingAndGuideTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_and_update_company_settings(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        $response = $this->get(route('admin.settings.edit'));
        $response->assertStatus(200);
        $response->assertSee('Company & Document Settings', false);

        $updateResponse = $this->put(route('admin.settings.update'), [
            'company_name' => 'Titan Global Fabrications Ltd',
            'company_tagline' => 'Heavy Engineering & Turnkey Systems',
            'tax_id' => 'TAX-TITAN-2026',
            'email' => 'finance@titan.local',
            'phone' => '+1 (800) 999-7700',
            'address' => 'Plot 99, Heavy Fab Sector, Industrial Zone',
            'currency_symbol' => '€',
            'default_tax_rate' => 18.00,
            'bank_name' => 'Titan Commercial Bank',
            'bank_account_name' => 'Titan Global Holding',
            'bank_account_number' => 'DE89 3704 0044 0532 0130 99',
            'bank_swift_bic' => 'TITANDE44XXX',
            'invoice_terms' => 'Net 45 payment terms apply.',
            'delivery_terms' => 'Endorse all shipping documents upon unloading.',
            'po_terms' => 'Dimensional inspection required prior to acceptance.',
            'default_routing_operations_csv' => 'Laser Cutting, CNC Bending, Robotic Welding, Powder Coating',
        ]);

        $updateResponse->assertRedirect(route('admin.settings.edit'));
        $updateResponse->assertSessionHas('success');

        $settings = CompanySetting::getSettings();
        $this->assertEquals('Titan Global Fabrications Ltd', $settings->company_name);
        $this->assertEquals('€', $settings->currency_symbol);
        $this->assertEquals('18.00', (string)$settings->default_tax_rate);
        $this->assertEquals(['Laser Cutting', 'CNC Bending', 'Robotic Welding', 'Powder Coating'], $settings->default_routing_operations);
    }

    public function test_non_admin_is_blocked_from_company_settings(): void
    {
        $salesUser = User::factory()->create(['role' => Role::SALES_REP]);
        $this->actingAs($salesUser);

        $response = $this->get(route('admin.settings.edit'));
        $response->assertStatus(403);
    }

    public function test_authenticated_user_can_access_system_guide(): void
    {
        $user = User::factory()->create(['role' => Role::PRODUCTION_MANAGER]);
        $this->actingAs($user);

        $response = $this->get(route('system.guide'));
        $response->assertStatus(200);
        $response->assertSee('Interactive operations guide');
        $response->assertSee('Understand each workflow at a glance');
        $response->assertSee('Shift Attendance &amp; Workplace Check-In', false);
    }

    public function test_can_add_and_remove_custom_operation_on_manufacturing_order(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        $uom = UnitOfMeasure::create(['code' => 'PCS', 'name' => 'Pieces', 'symbol' => 'pcs']);
        $wh1 = Warehouse::create(['code' => 'WH-R', 'name' => 'Raw Storage']);
        $wh2 = Warehouse::create(['code' => 'WH-F', 'name' => 'FG Storage']);

        $product = Product::create([
            'sku' => 'CAB-TEST-01',
            'name' => 'Test Cabinet',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $uom->id,
            'standard_cost' => 100,
        ]);

        $rawPart = Product::create([
            'sku' => 'RAW-PART-01',
            'name' => 'Raw Part',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uom->id,
            'standard_cost' => 20,
        ]);

        $bom = app(BomService::class)->createBom([
            'bom_number' => 'BOM-TEST-01',
            'product_id' => $product->id,
            'output_quantity' => 1.0,
        ], [
            ['product_id' => $rawPart->id, 'quantity' => 2.0],
        ]);
        app(BomService::class)->approveBom($bom);

        $mo = app(ManufacturingService::class)->createOrder([
            'mo_number' => 'MO-TEST-OPS',
            'product_id' => $product->id,
            'source_warehouse_id' => $wh1->id,
            'destination_warehouse_id' => $wh2->id,
            'planned_quantity' => 5.0,
        ]);

        $initialOpCount = $mo->operations()->count();

        // 1. Add custom operation step
        $addResponse = $this->post(route('manufacturing.orders.operations.store', $mo->id), [
            'name' => 'Laser Etching Serial #',
        ]);
        $addResponse->assertRedirect();
        $this->assertDatabaseHas('manufacturing_operations', [
            'manufacturing_order_id' => $mo->id,
            'name' => 'Laser Etching Serial #',
        ]);
        $this->assertEquals($initialOpCount + 1, $mo->fresh()->operations()->count());

        $newOp = $mo->operations()->where('name', 'Laser Etching Serial #')->first();

        // 2. Remove custom operation step
        $delResponse = $this->delete(route('manufacturing.orders.operations.destroy', ['id' => $mo->id, 'operationId' => $newOp->id]));
        $delResponse->assertRedirect();
        $this->assertDatabaseMissing('manufacturing_operations', [
            'id' => $newOp->id,
        ]);
        $this->assertEquals($initialOpCount, $mo->fresh()->operations()->count());
    }

    public function test_authenticated_user_can_access_calendar_and_feed(): void
    {
        $user = User::factory()->create(['role' => Role::SALES_REP]);
        $this->actingAs($user);

        $response = $this->get(route('calendar.index'));
        $response->assertStatus(200);
        $response->assertSee('Master Operational Schedule');

        $eventsResponse = $this->getJson(route('calendar.events'));
        $eventsResponse->assertStatus(200);
        $eventsResponse->assertJsonIsArray();
    }
}
