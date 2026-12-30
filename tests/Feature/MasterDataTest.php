<?php

namespace Tests\Feature;

use App\Enums\PartnerType;
use App\Enums\ProductType;
use App\Models\Partner;
use App\Models\Product;
use App\Models\UnitOfMeasure;
use App\Models\Warehouse;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_uom_can_be_created_and_referenced_by_product(): void
    {
        $uom = UnitOfMeasure::create([
            'code' => 'KG',
            'name' => 'Kilogram',
            'symbol' => 'kg',
            'is_active' => true,
        ]);

        $product = Product::create([
            'sku' => 'STEEL-001',
            'name' => 'Raw Steel 5mm',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uom->id,
            'standard_cost' => 25.5000,
            'selling_price' => 30.0000,
        ]);

        $this->assertDatabaseHas('products', ['sku' => 'STEEL-001']);
        $this->assertInstanceOf(UnitOfMeasure::class, $product->unitOfMeasure);
        $this->assertEquals('KG', $product->unitOfMeasure->code);
        $this->assertEquals(ProductType::RAW_MATERIAL, $product->type);
    }

    public function test_deleting_uom_with_assigned_products_is_restricted(): void
    {
        $uom = UnitOfMeasure::create([
            'code' => 'PCS',
            'name' => 'Pieces',
            'symbol' => 'pcs',
        ]);

        Product::create([
            'sku' => 'BOLT-001',
            'name' => 'Steel Bolt M8',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uom->id,
        ]);

        $this->expectException(QueryException::class);
        $uom->delete();
    }

    public function test_partner_model_enforces_enums_and_scopes(): void
    {
        Partner::create([
            'partner_number' => 'SUP-001',
            'name' => 'Fastener Corp',
            'type' => PartnerType::SUPPLIER,
        ]);

        Partner::create([
            'partner_number' => 'CUS-001',
            'name' => 'Global Retailers',
            'type' => PartnerType::CUSTOMER,
        ]);

        $this->assertCount(1, Partner::suppliers()->get());
        $this->assertCount(1, Partner::customers()->get());
    }

    public function test_warehouse_unique_code_constraint(): void
    {
        Warehouse::create([
            'code' => 'WH-NORTH',
            'name' => 'North Distribution Center',
        ]);

        $this->expectException(QueryException::class);

        Warehouse::create([
            'code' => 'WH-NORTH',
            'name' => 'Duplicate Warehouse Code',
        ]);
    }
}
