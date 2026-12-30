<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Enums\Role as UserRole;
use App\Models\Bom;
use App\Models\CustomSvgIcon;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\SidebarItem;
use App\Models\UnitOfMeasure;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GranularManufacturingRbacTest extends TestCase
{
    use RefreshDatabase;

    private User $productionManager;

    private User $inventoryClerk;

    private User $projectManager;

    private User $qualityInspector;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
        SidebarItem::resetToDefaults();

        $this->productionManager = $this->userWithRole(UserRole::PRODUCTION_MANAGER);
        $this->inventoryClerk = $this->userWithRole(UserRole::INVENTORY_CLERK);
        $this->projectManager = $this->userWithRole(UserRole::PROJECT_MANAGER);
        $this->qualityInspector = $this->userWithRole(UserRole::QUALITY_INSPECTOR);
        $this->admin = $this->userWithRole(UserRole::ADMIN);
    }

    public function test_bom_permissions_are_separate_and_assigned_to_the_expected_roles(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.roles.index'))
            ->assertOk()
            ->assertSee('manufacturing.bom.delete')
            ->assertSee('manufacturing.work_orders.complete')
            ->assertDontSee('manufacturing.bom.manage');

        $this->actingAs($this->inventoryClerk)->get(route('manufacturing.boms.index'))->assertOk();
        $this->actingAs($this->inventoryClerk)->get(route('manufacturing.boms.create'))->assertForbidden();

        $this->actingAs($this->projectManager)->get(route('manufacturing.boms.index'))->assertOk();
        $this->assertFalse($this->projectManager->can('manufacturing.bom.create'));
        $this->assertFalse($this->projectManager->can('manufacturing.bom.edit'));
        $this->assertFalse($this->projectManager->can('manufacturing.bom.delete'));

        $this->assertTrue($this->productionManager->can('manufacturing.bom.create'));
        $this->assertTrue($this->productionManager->can('manufacturing.bom.edit'));
        $this->assertTrue($this->productionManager->can('manufacturing.bom.approve'));
        $this->assertFalse($this->productionManager->can('manufacturing.bom.delete'));
        $this->assertTrue($this->productionManager->can('manufacturing.work_orders.view'));
        $this->assertTrue($this->productionManager->can('manufacturing.work_orders.create'));
        $this->assertTrue($this->productionManager->can('manufacturing.work_orders.complete'));
        $this->assertFalse($this->inventoryClerk->can('manufacturing.work_orders.view'));

        $this->assertTrue($this->qualityInspector->can('manufacturing.bom.approve'));
        $this->assertFalse($this->qualityInspector->can('manufacturing.bom.create'));

        $this->assertDatabaseMissing('permissions', ['slug' => 'manufacturing.bom.manage']);
        $this->assertDatabaseMissing('permissions', ['slug' => 'manufacturing.manage_boms']);
        $this->assertDatabaseMissing('permissions', ['slug' => 'admin.sidebar.manage']);
        foreach ([$this->productionManager, $this->inventoryClerk, $this->projectManager, $this->qualityInspector] as $staff) {
            $this->assertTrue($staff->can('sidebar.customize.personal'));
        }

        $this->actingAs($this->admin)->post(route('admin.roles.store'), [
            'name' => 'Factory Operator',
            'badge_color' => 'indigo',
        ])->assertRedirect();
        $factoryOperator = Role::where('slug', 'factory_operator')->firstOrFail();
        $this->assertTrue($factoryOperator->hasPermission('sidebar.customize.personal'));

        $this->actingAs($this->admin)->postJson(route('admin.roles.toggle'), [
            'role_id' => $factoryOperator->id,
            'permission_id' => Permission::where('slug', 'sidebar.customize.personal')->value('id'),
            'assigned' => false,
        ])->assertStatus(422);
    }

    public function test_production_manager_can_edit_a_draft_bom_but_cannot_delete_it(): void
    {
        $uom = UnitOfMeasure::create(['code' => 'PCS', 'name' => 'Pieces', 'symbol' => 'pcs']);
        $output = Product::create([
            'sku' => 'FG-EDIT-01',
            'name' => 'Editable Assembly',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $uom->id,
            'standard_cost' => 10,
        ]);
        $component = Product::create([
            'sku' => 'RM-EDIT-01',
            'name' => 'Steel Component',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uom->id,
            'standard_cost' => 2,
        ]);

        $created = $this->actingAs($this->productionManager)->post(route('manufacturing.boms.store'), [
            'bom_number' => 'BOM-DRAFT-EDIT',
            'product_id' => $output->id,
            'output_quantity' => 1,
            'items' => [['product_id' => $component->id, 'quantity' => 2, 'scrap_percentage' => 0]],
        ]);
        $created->assertRedirect();
        $bom = Bom::where('bom_number', 'BOM-DRAFT-EDIT')->firstOrFail();

        $this->actingAs($this->productionManager)->get(route('manufacturing.boms.edit', $bom->id))->assertOk();
        $this->actingAs($this->projectManager)->put(route('manufacturing.boms.update', $bom->id), [
            'bom_number' => $bom->bom_number,
            'product_id' => $output->id,
            'output_quantity' => 1,
            'items' => [['product_id' => $component->id, 'quantity' => 3]],
        ])->assertForbidden();
        $this->actingAs($this->productionManager)->delete(route('manufacturing.boms.destroy', $bom->id))->assertForbidden();

        $this->actingAs($this->productionManager)->put(route('manufacturing.boms.update', $bom->id), [
            'bom_number' => $bom->bom_number,
            'product_id' => $output->id,
            'output_quantity' => 2,
            'items' => [['product_id' => $component->id, 'quantity' => 3, 'scrap_percentage' => 2]],
        ])->assertRedirect(route('manufacturing.boms.show', $bom->id));
        $this->assertDatabaseHas('boms', ['id' => $bom->id, 'output_quantity' => 2]);
        $this->assertDatabaseHas('bom_items', ['bom_id' => $bom->id, 'quantity' => 3]);

        $this->actingAs($this->qualityInspector)
            ->post(route('manufacturing.boms.approve', $bom->id))
            ->assertRedirect();
        $this->assertDatabaseHas('boms', ['id' => $bom->id, 'status' => 'approved']);

        $this->actingAs($this->projectManager)->get(route('manufacturing.plans.index'))->assertOk();
        $this->actingAs($this->projectManager)->get(route('manufacturing.plans.create'))->assertForbidden();
    }

    public function test_personal_sidebar_preferences_hide_and_reorder_only_the_current_users_items(): void
    {
        $items = SidebarItem::getPersonalizableItems($this->productionManager)->values();
        $this->actingAs($this->productionManager)
            ->get(route('manufacturing.boms.index'))
            ->assertOk()
            ->assertSee('Personal Sidebar')
            ->assertSee('aria-label="Personalize My Sidebar"', false)
            ->assertSee('open-personal-sidebar', false);

        $payload = $items->map(fn (SidebarItem $item, int $index) => [
            'id' => $item->id,
            'is_hidden' => $item->route === 'manufacturing.boms.index',
            'custom_sort_order' => $items->count() - $index,
        ])->all();

        $this->actingAs($this->productionManager)
            ->post(route('sidebar.preferences.update'), ['items' => $payload])
            ->assertRedirect();

        $navLabels = collect(SidebarItem::getStructuredNav($this->productionManager))
            ->flatMap(fn (array $section) => collect($section['items'])->pluck('label'))
            ->all();

        $this->assertNotContains('BOMs (Recipes)', $navLabels);
        $this->assertDatabaseHas('user_sidebar_preferences', [
            'user_id' => $this->productionManager->id,
            'sidebar_item_id' => SidebarItem::where('route', 'manufacturing.boms.index')->value('id'),
            'is_hidden' => true,
        ]);

        $this->assertDatabaseMissing('user_sidebar_preferences', [
            'user_id' => $this->inventoryClerk->id,
            'sidebar_item_id' => SidebarItem::where('route', 'manufacturing.boms.index')->value('id'),
        ]);
    }

    public function test_global_custom_svg_icons_allow_path_data_only(): void
    {
        $this->actingAs($this->admin)->post(route('admin.sidebar.icons.store'), [
            'name' => 'Factory Mark',
            'slug' => 'custom-factory-mark',
            'path_data' => 'M4 4h16v16H4z',
        ])->assertRedirect();

        $icon = CustomSvgIcon::where('slug', 'custom-factory-mark')->firstOrFail();
        $this->assertStringContainsString('d="M4 4h16v16H4z"', $icon->toSvg());
        $this->actingAs($this->admin)
            ->get(route('admin.sidebar.icons.index'))
            ->assertOk()
            ->assertSee('custom-factory-mark');

        $this->actingAs($this->admin)->put(route('admin.sidebar.icons.update', $icon), [
            'name' => 'Updated Factory Mark',
            'slug' => 'custom-factory-mark',
            'path_data' => 'M2 2h20v20H2z',
        ])->assertRedirect();
        $this->assertStringContainsString('d="M2 2h20v20H2z"', $icon->fresh()->toSvg());

        $this->actingAs($this->admin)->from(route('admin.sidebar.icons.index'))
            ->post(route('admin.sidebar.icons.store'), [
                'name' => 'Unsafe',
                'slug' => 'unsafe-icon',
                'path_data' => 'M0 0"></path><script>alert(1)</script>',
            ])
            ->assertSessionHasErrors('path_data');

        $this->assertDatabaseMissing('custom_svg_icons', ['slug' => 'unsafe-icon']);

        $this->actingAs($this->admin)
            ->delete(route('admin.sidebar.icons.destroy', $icon))
            ->assertRedirect();
        $this->assertDatabaseMissing('custom_svg_icons', ['id' => $icon->id]);
    }

    private function userWithRole(UserRole $role): User
    {
        $user = User::factory()->create(['role' => $role]);
        $user->roles()->attach(Role::where('slug', $role->value)->value('id'));

        return $user;
    }
}
