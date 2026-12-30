<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Models\Bom;
use App\Models\Product;
use App\Models\UnitOfMeasure;
use App\Models\Warehouse;
use App\Services\BomService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionPlanUiTest extends TestCase
{
    use RefreshDatabase;

    private Product $cabinet;

    private Product $steel;

    private Bom $bom;

    protected function setUp(): void
    {
        parent::setUp();

        $uomPcs = UnitOfMeasure::create(['code' => 'PCS', 'name' => 'Pieces', 'symbol' => 'pcs']);
        $uomKg = UnitOfMeasure::create(['code' => 'KG', 'name' => 'Kilogram', 'symbol' => 'kg']);

        Warehouse::create(['code' => 'WH-RAW-01', 'name' => 'Raw Warehouse']);
        Warehouse::create(['code' => 'WH-FG-01', 'name' => 'FG Warehouse']);

        $this->cabinet = Product::create([
            'sku' => 'CAB-01',
            'name' => 'Cabinet',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $uomPcs->id,
            'standard_cost' => 120.0,
        ]);

        $this->steel = Product::create([
            'sku' => 'STL-01',
            'name' => 'Steel',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uomKg->id,
            'standard_cost' => 4.5,
        ]);

        $this->bom = app(BomService::class)->createBom([
            'bom_number' => 'BOM-TEST-001',
            'product_id' => $this->cabinet->id,
            'output_quantity' => 1.0,
        ], [
            ['product_id' => $this->steel->id, 'quantity' => 4.0],
        ]);
        app(BomService::class)->approveBom($this->bom);
    }

    public function test_production_planning_screens_render_successfully(): void
    {
        $this->get(route('manufacturing.plans.index'))->assertStatus(200);
        $this->get(route('manufacturing.plans.create'))->assertStatus(200);
    }

    public function test_can_create_production_plan_via_web(): void
    {
        $response = $this->post(route('manufacturing.plans.store'), [
            'plan_number' => 'PLAN-WEB-001',
            'product_id' => $this->cabinet->id,
            'target_quantity' => 50.0,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('production_plans', ['plan_number' => 'PLAN-WEB-001']);
    }

    public function test_can_view_production_plan_details(): void
    {
        $plan = app(\App\Services\ProductionPlanningService::class)->createPlan(
            'PLAN-UI-SHOW-01',
            $this->cabinet,
            10.0
        );

        $response = $this->get(route('manufacturing.plans.show', $plan->id));
        $response->assertStatus(200);
        $response->assertSee('PLAN-UI-SHOW-01');
        $response->assertSee('Cabinet');
    }

    public function test_can_generate_material_requests_via_web(): void
    {
        $plan = app(\App\Services\ProductionPlanningService::class)->createPlan(
            'PLAN-UI-REQ-01',
            $this->cabinet,
            10.0
        );

        $response = $this->post(route('manufacturing.plans.generate-requests', $plan->id));
        $response->assertRedirect();
        $this->assertDatabaseHas('material_requests', ['production_plan_id' => $plan->id]);
    }

    public function test_can_release_orders_via_web(): void
    {
        $plan = app(\App\Services\ProductionPlanningService::class)->createPlan(
            'PLAN-UI-REL-01',
            $this->cabinet,
            10.0
        );

        $rawWh = Warehouse::where('code', 'WH-RAW-01')->first();
        $fgWh = Warehouse::where('code', 'WH-FG-01')->first();

        $response = $this->post(route('manufacturing.plans.release-orders', $plan->id), [
            'source_warehouse_id' => $rawWh->id,
            'destination_warehouse_id' => $fgWh->id,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('manufacturing_orders', ['production_plan_id' => $plan->id]);
    }
}

