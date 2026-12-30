<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Models\Product;
use App\Models\UnitOfMeasure;
use App\Models\Warehouse;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BarcodeScanTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;
    private Warehouse $warehouse;

    protected function setUp(): void
    {
        parent::setUp();

        $uom = UnitOfMeasure::create(['code' => 'PCS', 'name' => 'Pieces', 'symbol' => 'pcs']);$this->warehouse = Warehouse::create(['code' => 'WH-TEST-01', 'name' => 'Testing Facility']);

        $this->product = Product::create([
            'sku' => 'TEST-SKU-99',
            'name' => 'High-Precision Laser Nozzle',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uom->id,
            'standard_cost' => 15.5000,
        ]);
    }

    public function test_scanner_screen_renders_successfully(): void
    {
        $response =$this->get(route('inventory.barcode.scanner'));
        $response->assertStatus(200);$response->assertSee('Optical & Hardware Barcode Terminal');
    }

    public function test_lookup_resolves_product_sku_with_live_inventory(): void
    {
        $response =$this->get(route('inventory.barcode.lookup', ['code' => 'TEST-SKU-99']));

        $response->assertStatus(200);$response->assertJson([
            'found' => true,
            'type' => 'product',
            'title' => 'High-Precision Laser Nozzle',
        ]);
    }

    public function test_lookup_returns_404_for_unknown_barcode(): void
    {
        $response =$this->get(route('inventory.barcode.lookup', ['code' => 'UNKNOWN-BARCODE-000']));

        $response->assertStatus(404);$response->assertJson(['found' => false]);
    }

    public function test_printable_product_label_renders_pure_svg_barcode(): void
    {
        $response = $this->get(route('inventory.barcode.print-product',$this->product->id));

        $response->assertStatus(200);
        $response->assertSee('<svg', false);$response->assertSee('TEST-SKU-99');
    }
}