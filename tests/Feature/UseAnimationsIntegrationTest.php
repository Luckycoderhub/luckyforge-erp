<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UseAnimationsIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);

        $this->adminUser = User::factory()->create([
            'email' => 'admin_anim@erp.local',
            'role' => \App\Enums\Role::ADMIN,
        ]);
    }

    public function test_all_downloaded_animation_assets_exist_and_are_valid_json(): void
    {
        $animDir = resource_path('js/animations');
        $this->assertDirectoryExists($animDir);

        $requiredIcons = [
            'activity', 'alert-circle', 'archive', 'calendar', 'check-circle',
            'checkmark', 'download', 'edit', 'filter', 'loading', 'log-out',
            'menu', 'package', 'plus-circle', 'refresh', 'search-to-x',
            'settings', 'shield', 'sidebar', 'trash', 'trending-up', 'truck',
            'user', 'users'
        ];

        foreach ($requiredIcons as $icon) {
            $path = $animDir . '/' . $icon . '.json';
            $this->assertFileExists($path, "Expected animation file {$icon}.json to exist locally.");
            
            $content = file_get_contents($path);
            $json = json_decode($content, true);
            $this->assertIsArray($json, "Expected {$icon}.json to contain valid Lottie JSON data.");
            $this->assertArrayHasKey('v', $json, "{$icon}.json should contain Lottie version field 'v'.");
            $this->assertArrayHasKey('layers', $json, "{$icon}.json should contain Lottie 'layers' array.");
        }
    }

    public function test_animated_icon_blade_component_renders_accessible_markup(): void
    {
        $rendered = (string) $this->blade('<x-animated-icon name="menu" size="18" interaction="click-toggle" class="custom-class" />');

        $this->assertStringContainsString('data-useanimation="menu"', $rendered);
        $this->assertStringContainsString('data-size="18"', $rendered);
        $this->assertStringContainsString('data-interaction="click-toggle"', $rendered);
        $this->assertStringContainsString('aria-hidden="true"', $rendered);
        $this->assertStringContainsString('width: 18px;', $rendered);
        $this->assertStringContainsString('height: 18px;', $rendered);
        $this->assertStringContainsString('custom-class', $rendered);
    }

    public function test_header_and_sidebar_contain_useanimations_elements(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('dashboard'));
        $response->assertStatus(200);

        // Header elements
        $response->assertSee('data-useanimation="menu"', false);
        $response->assertSee('data-useanimation="settings"', false);
        $response->assertSee('data-useanimation="log-out"', false);

        // Sidebar elements
        $response->assertSee('data-useanimation="sidebar"', false);
        $response->assertSee('data-useanimation="activity"', false);
        $response->assertSee('data-useanimation="calendar"', false);
    }

    public function test_filter_button_component_renders_animated_filter_icon(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('sales.orders.index'));
        $response->assertStatus(200);

        $response->assertSee('data-useanimation="filter"', false);
        $response->assertSee('data-useanimation="plus-circle"', false);
    }

    public function test_admin_sidebar_studio_renders_animated_action_icons(): void
    {
        \App\Models\SidebarItem::resetToDefaults();

        $response = $this->actingAs($this->adminUser)->get(route('admin.sidebar.index'));
        $response->assertStatus(200);

        $response->assertSee('data-useanimation="refresh"', false);
        $response->assertSee('data-useanimation="plus-circle"', false);
        $response->assertSee('data-useanimation="edit"', false);
        $response->assertSee('data-useanimation="trash"', false);
    }

    public function test_dashboard_renders_animated_kpi_icons(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('dashboard'));
        $response->assertStatus(200);

        $response->assertSee('data-useanimation="activity"', false);
        $response->assertSee('data-useanimation="package"', false);
        $response->assertSee('data-useanimation="truck"', false);
        $response->assertSee('data-useanimation="trending-up"', false);
    }

    public function test_crm_and_pipeline_views_render_animated_action_icons(): void
    {
        $responseLeads = $this->actingAs($this->adminUser)->get(route('crm.leads.index'));
        $responseLeads->assertStatus(200);
        $responseLeads->assertSee('data-useanimation="plus-circle"', false);
        $responseLeads->assertSee('data-useanimation="activity"', false);

        $responsePipeline = $this->actingAs($this->adminUser)->get(route('crm.pipeline'));
        $responsePipeline->assertStatus(200);
        $responsePipeline->assertSee('data-useanimation="plus-circle"', false);
        $responsePipeline->assertSee('data-useanimation="trending-up"', false);

        $responseDashboard = $this->actingAs($this->adminUser)->get(route('crm.dashboard'));
        $responseDashboard->assertStatus(200);
        $responseDashboard->assertSee('data-useanimation="trending-up"', false);
        $responseDashboard->assertSee('data-useanimation="activity"', false);
        $responseDashboard->assertSee('data-useanimation="plus-circle"', false);
    }

    public function test_logistics_purchasing_and_manufacturing_views_render_animated_icons(): void
    {
        $responseGate = $this->actingAs($this->adminUser)->get(route('logistics.gate-pass.index'));
        $responseGate->assertStatus(200);
        $responseGate->assertSee('data-useanimation="truck"', false);
        $responseGate->assertSee('data-useanimation="refresh"', false);

        $responsePO = $this->actingAs($this->adminUser)->get(route('purchasing.orders.index'));
        $responsePO->assertStatus(200);
        $responsePO->assertSee('data-useanimation="plus-circle"', false);

        $responseBOM = $this->actingAs($this->adminUser)->get(route('manufacturing.boms.index'));
        $responseBOM->assertStatus(200);
        $responseBOM->assertSee('data-useanimation="plus-circle"', false);

        $responseMO = $this->actingAs($this->adminUser)->get(route('manufacturing.orders.index'));
        $responseMO->assertStatus(200);
        $responseMO->assertSee('data-useanimation="plus-circle"', false);
    }

    public function test_inventory_master_data_and_admin_views_render_animated_icons(): void
    {
        $responseWH = $this->actingAs($this->adminUser)->get(route('inventory.warehouses.index'));
        $responseWH->assertStatus(200);
        $responseWH->assertSee('data-useanimation="activity"', false);
        $responseWH->assertSee('data-useanimation="plus-circle"', false);

        $responseTransfer = $this->actingAs($this->adminUser)->get(route('inventory.transfers.index'));
        $responseTransfer->assertStatus(200);
        $responseTransfer->assertSee('data-useanimation="archive"', false);

        $responseProd = $this->actingAs($this->adminUser)->get(route('master-data.products.index'));
        $responseProd->assertStatus(200);
        $responseProd->assertSee('data-useanimation="plus-circle"', false);

        $responseUsers = $this->actingAs($this->adminUser)->get(route('admin.users.index'));
        $responseUsers->assertStatus(200);
        $responseUsers->assertSee('data-useanimation="users"', false);
        $responseUsers->assertSee('data-useanimation="user"', false);
        $responseUsers->assertSee('data-useanimation="shield"', false);

        $responseRoles = $this->actingAs($this->adminUser)->get(route('admin.roles.index'));
        $responseRoles->assertStatus(200);
        $responseRoles->assertSee('data-useanimation="shield"', false);
        $responseRoles->assertSee('data-useanimation="plus-circle"', false);
        $responseRoles->assertSee('data-useanimation="users"', false);
    }
}

