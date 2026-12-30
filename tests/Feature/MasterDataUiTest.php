<?php

namespace Tests\Feature;

use App\Enums\PartnerType;
use App\Enums\ProductType;
use App\Models\Partner;
use App\Models\Product;
use App\Models\UnitOfMeasure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataUiTest extends TestCase
{
    use RefreshDatabase;

    private UnitOfMeasure $uomKg;

    private Product $product;

    private Partner $partner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->uomKg = UnitOfMeasure::create(['code' => 'KG', 'name' => 'Kilogram', 'symbol' => 'kg']);

        $this->product = Product::create([
            'sku' => 'RAW-STL-01',
            'name' => 'Steel Sheet 2mm',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $this->uomKg->id,
            'standard_cost' => 4.5000,
        ]);

        $this->partner = Partner::create([
            'partner_number' => 'SUP-001',
            'name' => 'Apex Steel Supplies',
            'type' => PartnerType::SUPPLIER,
            'email' => 'contact@apexsteel.com',
        ]);
    }

    public function test_master_data_screens_render_successfully(): void
    {
        // 1. Products
        $this->get(route('master-data.products.index'))->assertStatus(200);
        $this->get(route('master-data.products.create'))->assertStatus(200);
        $this->get(route('master-data.products.edit', $this->product->id))->assertStatus(200);

        // 2. Units of Measure
        $this->get(route('master-data.uoms.index'))->assertStatus(200);

        // 3. Partners
        $this->get(route('master-data.partners.index'))->assertStatus(200);
        $this->get(route('master-data.partners.create'))->assertStatus(200);
        $this->get(route('master-data.partners.edit', $this->partner->id))->assertStatus(200);
    }

    public function test_can_create_and_update_product_via_web(): void
    {
        $response = $this->post(route('master-data.products.store'), [
            'sku' => 'CAB-IND-99',
            'name' => 'New Modular Enclosure',
            'type' => 'finished_goods',
            'unit_of_measure_id' => $this->uomKg->id,
            'standard_cost' => 150.0000,
            'selling_price' => 320.0000,
            'is_active' => '1',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('products', ['sku' => 'CAB-IND-99']);

        $newProduct = Product::where('sku', 'CAB-IND-99')->firstOrFail();

        // Update
        $updateResponse = $this->put(route('master-data.products.update', $newProduct->id), [
            'sku' => 'CAB-IND-99-UPDATED',
            'name' => 'Updated Modular Enclosure',
            'type' => 'finished_goods',
            'unit_of_measure_id' => $this->uomKg->id,
            'standard_cost' => 165.0000,
            'selling_price' => 350.0000,
        ]);

        $updateResponse->assertRedirect();
        $this->assertEquals('CAB-IND-99-UPDATED', $newProduct->fresh()->sku);
    }

    public function test_uom_registration_and_deletion_guard(): void
    {
        // Register new UOM
        $this->post(route('master-data.uoms.store'), [
            'code' => 'MTR',
            'name' => 'Meter',
            'symbol' => 'm',
        ])->assertRedirect();

        $this->assertDatabaseHas('units_of_measure', ['code' => 'MTR']);
        $newUom = UnitOfMeasure::where('code', 'MTR')->firstOrFail();

        // Safe delete when no products attached
        $this->delete(route('master-data.uoms.destroy', $newUom->id))->assertRedirect();
        $this->assertDatabaseMissing('units_of_measure', ['code' => 'MTR']);

        // Prevent deletion when products are bound
        $this->delete(route('master-data.uoms.destroy', $this->uomKg->id))->assertRedirect();
        $this->assertDatabaseHas('units_of_measure', ['code' => 'KG']);
    }

    public function test_can_create_and_update_partner_via_web(): void
    {
        $response = $this->post(route('master-data.partners.store'), [
            'partner_number' => 'CUST-NEW-01',
            'name' => 'Metro Global Logistics',
            'type' => 'customer',
            'email' => 'ops@metroglobal.com',
            'is_active' => '1',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('partners', ['partner_number' => 'CUST-NEW-01']);

        $newPartner = Partner::where('partner_number', 'CUST-NEW-01')->firstOrFail();

        $updateResponse = $this->put(route('master-data.partners.update', $newPartner->id), [
            'partner_number' => 'CUST-NEW-01',
            'name' => 'Metro Global Logistics International',
            'type' => 'both',
        ]);

        $updateResponse->assertRedirect();
        $this->assertEquals('Metro Global Logistics International', $newPartner->fresh()->name);
        $this->assertEquals(PartnerType::BOTH, $newPartner->fresh()->type);
    }
}
