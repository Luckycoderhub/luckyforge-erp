<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Partner;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\TaxRate;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarrantyPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModalResponsivenessTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Partner $partner;
    protected Warehouse $warehouse;
    protected Product $product;
    protected TaxRate $taxRate;
    protected WarrantyPlan $warranty;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);

        $uom = UnitOfMeasure::create([
            'name' => 'Piece',
            'code' => 'PCS',
            'symbol' => 'pcs',
            'category' => 'count',
            'is_base' => true,
            'conversion_factor' => 1.0,
        ]);

        $this->taxRate = TaxRate::create([
            'name' => 'GST 18%',
            'code' => 'GST18',
            'rate' => 18.0,
            'is_active' => true,
        ]);

        $this->warranty = WarrantyPlan::create([
            'name' => '1 Year Standard',
            'code' => 'WAR-1Y',
            'duration_months' => 12,
            'terms' => 'Covers defects',
        ]);

        $this->partner = Partner::create([
            'partner_number' => 'PTN-001',
            'name' => 'Apex Industrial Solutions',
            'type' => 'customer',
            'tax_id' => '27AAACA1234A1Z5',
            'address' => 'Plot 101, MIDC',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'phone' => '+91 98765 43210',
            'email' => 'sales@apex.local',
        ]);

        $this->warehouse = Warehouse::create([
            'code' => 'WH-MUM-01',
            'name' => 'Mumbai Central WH',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'sku' => 'PROD-MOD-01',
            'name' => 'Modular Assembly Unit',
            'type' => 'finished_goods',
            'unit_of_measure_id' => $uom->id,
            'tax_rate_id' => $this->taxRate->id,
            'default_warranty_plan_id' => $this->warranty->id,
            'selling_price' => 25000.00,
            'cost_price' => 18000.00,
            'is_active' => true,
        ]);
    }

    public function test_sales_order_add_items_modal_is_centered_responsive_and_not_native_dialog()
    {
        $order = SalesOrder::create([
            'so_number' => 'SO-20261024-TEST',
            'customer_id' => $this->partner->id,
            'warehouse_id' => $this->warehouse->id,
            'order_date' => now()->toDateString(),
            'status' => 'draft',
            'total_amount' => 0.00,
            'created_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->get(route('sales.orders.show', $order->id));
        $response->assertStatus(200);

        $content = $response->getContent();

        // Must not be a native <dialog> tag which causes Chromium top-layer dropdown detachment
        $this->assertStringNotContainsString('<dialog id="modal-add-order-items"', $content);

        // Must be centered fixed overlay with responsive classes
        $this->assertStringContainsString('id="modal-add-order-items"', $content);
        $this->assertStringContainsString('fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center', $content);
        $this->assertStringContainsString('max-w-4xl theme-modal', $content);
        $this->assertStringContainsString('max-h-[92vh]', $content);
        $this->assertStringContainsString('overflow-x-auto', $content);

        // Functions for controlling modal
        $this->assertStringContainsString('openOrderItemsModal()', $content);
        $this->assertStringContainsString('closeOrderItemsModal()', $content);
    }

    public function test_crm_lead_convert_modal_is_centered_responsive_and_not_native_dialog()
    {
        $lead = Lead::create([
            'lead_number' => 'LD-20261024-TEST',
            'contact_name' => 'Rajesh Sharma',
            'company_name' => 'Apex Industrial Solutions',
            'partner_id' => $this->partner->id,
            'gstin' => '27AAACA1234A1Z5',
            'email' => 'rajesh@apex.local',
            'phone' => '+91 98765 43210',
            'status' => 'qualified',
            'source' => 'website',
            'estimated_value' => 50000.00,
            'assigned_to_id' => $this->admin->id,
            'created_by_id' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->get(route('crm.leads.show', $lead->id));
        $response->assertStatus(200);

        $content = $response->getContent();

        // Must not be a native <dialog> tag
        $this->assertStringNotContainsString('<dialog id="modal-convert-lead"', $content);

        // Must be centered fixed overlay with responsive classes
        $this->assertStringContainsString('id="modal-convert-lead"', $content);
        $this->assertStringContainsString('fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center', $content);
        $this->assertStringContainsString('max-w-4xl theme-modal', $content);
        $this->assertStringContainsString('max-h-[92vh]', $content);
        $this->assertStringContainsString('overflow-x-auto', $content);

        // Functions for controlling modal
        $this->assertStringContainsString('openConvertLeadModal()', $content);
        $this->assertStringContainsString('closeConvertLeadModal()', $content);
    }

    public function test_shared_styles_clamp_modal_viewports_and_table_overflow(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertNotFalse($css);
        $this->assertStringContainsString('.fixed.inset-0.z-50:not([class*="overflow-hidden"])', $css);
        $this->assertStringContainsString('max-height: 90vh;', $css);
        $this->assertStringContainsString('max-height: 90dvh;', $css);
        $this->assertStringContainsString('position: sticky;', $css);
        $this->assertStringContainsString('.erp-table-scroll > table', $css);
        $this->assertStringContainsString('form .grid.grid-cols-4', $css);

        $tableViews = [
            'views/finance/credit-notes/index.blade.php',
            'views/finance/expenses/index.blade.php',
            'views/services/tickets/index.blade.php',
            'views/crm/leads/index.blade.php',
            'views/hrms/attendance/index.blade.php',
            'views/hrms/employees/index.blade.php',
            'views/hrms/payroll/index.blade.php',
            'views/manufacturing/boms/index.blade.php',
        ];

        foreach ($tableViews as $viewPath) {
            $view = file_get_contents(resource_path($viewPath));

            $this->assertNotFalse($view, "Unable to read {$viewPath}");
            $this->assertStringContainsString('erp-table-scroll', $view, "{$viewPath} must use the shared scroll container.");
        }
    }
}
