<?php

namespace Tests\Feature;

use App\Enums\BomStatus;
use App\Enums\ProductType;
use App\Exceptions\CircularBomException;
use App\Models\Bom;
use App\Models\Product;
use App\Models\UnitOfMeasure;
use App\Services\BomService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BomTest extends TestCase
{
    use RefreshDatabase;

    private BomService $bomService;

    private Product $cabinet;

    private Product $steel;

    private Product $hinges;

    private Product $locks;

    private Product $paint;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bomService = app(BomService::class);

        $uomKg = UnitOfMeasure::create(['code' => 'KG', 'name' => 'Kilogram', 'symbol' => 'kg']);
        $uomPcs = UnitOfMeasure::create(['code' => 'PCS', 'name' => 'Pieces', 'symbol' => 'pcs']);
        $uomLtr = UnitOfMeasure::create(['code' => 'LTR', 'name' => 'Liters', 'symbol' => 'L']);

        // Section 16 Acceptance Scenario Master Items
        $this->cabinet = Product::create([
            'sku' => 'CAB-IND-01',
            'name' => 'Industrial Metal Cabinet',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $uomPcs->id,
            'standard_cost' => 120.0000,
        ]);

        $this->steel = Product::create([
            'sku' => 'RAW-STL-01',
            'name' => 'Steel Sheet 2mm',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uomKg->id,
            'standard_cost' => 4.5000,
        ]);

        $this->hinges = Product::create([
            'sku' => 'RAW-HNG-01',
            'name' => 'Heavy Duty Steel Hinges',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uomPcs->id,
            'standard_cost' => 1.2500,
        ]);

        $this->locks = Product::create([
            'sku' => 'RAW-LCK-01',
            'name' => 'Industrial Cam Lock',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uomPcs->id,
            'standard_cost' => 3.7500,
        ]);

        $this->paint = Product::create([
            'sku' => 'RAW-PNT-01',
            'name' => 'Industrial Powder Coating Paint',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uomLtr->id,
            'standard_cost' => 8.0000,
        ]);
    }

    public function test_can_create_bom_and_calculate_requirements_for_section_16_scenario(): void
    {
        // 1. Create BOM for 1 Industrial Metal Cabinet
        $bom = $this->bomService->createBom([
            'bom_number' => 'BOM-CAB-001',
            'product_id' => $this->cabinet->id,
            'output_quantity' => 1.0000,
            'notes' => 'Standard dual-door enclosure specification',
        ], [
            ['product_id' => $this->steel->id, 'quantity' => 4.0000],   // 4 kg Steel
            ['product_id' => $this->hinges->id, 'quantity' => 2.0000],  // 2 pcs Hinges
            ['product_id' => $this->locks->id, 'quantity' => 1.0000],   // 1 pc Lock
            ['product_id' => $this->paint->id, 'quantity' => 2.0000],   // 2 L Paint
        ]);

        $this->assertDatabaseHas('boms', ['bom_number' => 'BOM-CAB-001', 'revision' => 1]);
        $this->assertCount(4, $bom->items);

        // 2. Approve BOM
        $approvedBom = $this->bomService->approveBom($bom);
        $this->assertEquals(BomStatus::APPROVED, $approvedBom->status);
        $this->assertTrue($approvedBom->is_active);

        // 3. Section 16 Acceptance Scenario: Calculate Gross Requirements for 70 Cabinets
        $requirements = $this->bomService->calculateMaterialRequirements($approvedBom, 70.0000);

        $steelReq = $requirements->firstWhere('sku', 'RAW-STL-01');
        $hingesReq = $requirements->firstWhere('sku', 'RAW-HNG-01');
        $locksReq = $requirements->firstWhere('sku', 'RAW-LCK-01');
        $paintReq = $requirements->firstWhere('sku', 'RAW-PNT-01');

        // Verify exact values match Section 16 specifications
        $this->assertEquals(280.0000, $steelReq['required_quantity'], 'Steel gross requirement must equal 280 kg');
        $this->assertEquals(140.0000, $hingesReq['required_quantity'], 'Hinges gross requirement must equal 140 pcs');
        $this->assertEquals(70.0000, $locksReq['required_quantity'], 'Locks gross requirement must equal 70 pcs');
        $this->assertEquals(140.0000, $paintReq['required_quantity'], 'Paint gross requirement must equal 140 L');
    }

    public function test_rejects_direct_self_referencing_bom(): void
    {
        $this->expectException(CircularBomException::class);

        $this->bomService->createBom([
            'bom_number' => 'BOM-SELF-REF',
            'product_id' => $this->cabinet->id,
            'output_quantity' => 1.0000,
        ], [
            ['product_id' => $this->cabinet->id, 'quantity' => 1.0000],
        ]);
    }

    public function test_rejects_multi_level_circular_bom(): void
    {
        $uomPcs = UnitOfMeasure::where('code', 'PCS')->first();

        // Subassembly: Door Panel
        $doorPanel = Product::create([
            'sku' => 'SUB-DOOR-01',
            'name' => 'Cabinet Door Subassembly',
            'type' => ProductType::SUBASSEMBLY,
            'unit_of_measure_id' => $uomPcs->id,
        ]);

        // 1. Create Door Panel BOM that consumes Steel
        $doorBom = $this->bomService->createBom([
            'bom_number' => 'BOM-DOOR-01',
            'product_id' => $doorPanel->id,
            'output_quantity' => 1.0000,
        ], [
            ['product_id' => $this->steel->id, 'quantity' => 2.0000],
        ]);
        $this->bomService->approveBom($doorBom);

        // 2. Create Cabinet BOM that consumes Door Panel
        $cabinetBom = $this->bomService->createBom([
            'bom_number' => 'BOM-CAB-002',
            'product_id' => $this->cabinet->id,
            'output_quantity' => 1.0000,
        ], [
            ['product_id' => $doorPanel->id, 'quantity' => 2.0000],
        ]);
        $this->bomService->approveBom($cabinetBom);

        // 3. Attempt to create a revision on Door Panel BOM that consumes the Cabinet (Circular loop: Cabinet -> Door -> Cabinet)
        $this->expectException(CircularBomException::class);

        $this->bomService->createBom([
            'bom_number' => 'BOM-DOOR-REV2',
            'product_id' => $doorPanel->id,
            'output_quantity' => 1.0000,
        ], [
            ['product_id' => $this->cabinet->id, 'quantity' => 1.0000],
        ]);
    }
}
