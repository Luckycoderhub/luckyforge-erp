<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Permission;
use App\Models\Role as RoleModel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    // Start unauthenticated so auth-specific assertions run clean
    protected function shouldAuthenticateDefaultUser(): bool
    {
        return false;
    }

    public function test_login_screen_renders_successfully(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200);
        $response->assertSee('ERP SECURE GATEWAY');
        $response->assertSee('Sign In to Portal');
    }

    public function test_unauthenticated_guests_are_redirected_to_login(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));

        $response = $this->get(route('manufacturing.orders.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'operator@erp.local',
            'password' => Hash::make('Secret123!'),
            'role' => Role::PRODUCTION_MANAGER,
        ]);

        $response = $this->post(route('login'), [
            'email' => 'operator@erp.local',
            'password' => 'Secret123!',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_cannot_login_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'operator@erp.local',
            'password' => Hash::make('Secret123!'),
        ]);

        $response = $this->post(route('login'), [
            'email' => 'operator@erp.local',
            'password' => 'WrongPassword',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_can_logout_and_session_is_invalidated(): void
    {
        $user = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($user);

        $response = $this->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_has_superuser_access_to_all_modules(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        $this->get(route('dashboard'))->assertStatus(200);
        $this->get(route('manufacturing.orders.index'))->assertStatus(200);
        $this->get(route('purchasing.orders.index'))->assertStatus(200);
        $this->get(route('sales.orders.index'))->assertStatus(200);
        $this->get(route('projects.index'))->assertStatus(200);
        $this->get(route('inventory.warehouses.index'))->assertStatus(200);
        $this->get(route('master-data.products.index'))->assertStatus(200);
    }

    public function test_role_restriction_blocks_unauthorized_users_with_403(): void
    {
        // Sales Representative attempts to access Manufacturing Orders
        $salesRep = User::factory()->create(['role' => Role::SALES_REP]);
        $this->actingAs($salesRep);

        $response = $this->get(route('manufacturing.orders.index'));
        $response->assertStatus(403);

        // Purchasing Officer attempts to access Master Data
        $purchasingUser = User::factory()->create(['role' => Role::PURCHASING_OFFICER]);
        $this->actingAs($purchasingUser);

        $response = $this->get(route('master-data.products.index'));
        $response->assertStatus(403);
    }

    public function test_authorized_role_can_access_their_specific_module(): void
    {
        // Production Manager accessing Manufacturing
        $prodManager = User::factory()->create(['role' => Role::PRODUCTION_MANAGER]);
        $this->actingAs($prodManager);
        $this->get(route('manufacturing.orders.index'))->assertStatus(200);

        // Purchasing Officer accessing Purchasing
        $purchasingUser = User::factory()->create(['role' => Role::PURCHASING_OFFICER]);
        $this->actingAs($purchasingUser);
        $this->get(route('purchasing.orders.index'))->assertStatus(200);

        // Sales Rep accessing Sales Orders
        $salesUser = User::factory()->create(['role' => Role::SALES_REP]);
        $this->actingAs($salesUser);
        $this->get(route('sales.orders.index'))->assertStatus(200);

        // Project Manager accessing Projects
        $pm = User::factory()->create(['role' => Role::PROJECT_MANAGER]);
        $this->actingAs($pm);
        $this->get(route('projects.index'))->assertStatus(200);
    }

    public function test_user_model_has_roles_and_permissions_relation_and_assignment(): void
    {
        $user = User::factory()->create(['role' => Role::INVENTORY_CLERK]);

        $role = RoleModel::create([
            'name' => 'Warehouse Supervisor',
            'slug' => 'warehouse_supervisor',
            'description' => 'Oversees inventory transfers and bin adjustments',
        ]);

        $permission = Permission::create([
            'module' => 'Inventory',
            'name' => 'Relocate Stock Between Bins',
            'slug' => 'inventory.relocate_bins',
        ]);

        $role->permissions()->attach($permission->id);

        // Test assignRole
        $user->assignRole($role);
        $this->assertTrue($user->roles()->where('roles.id', $role->id)->exists());
        $this->assertTrue($user->hasRole('warehouse_supervisor'));
        $this->assertTrue($user->hasPermission('inventory.relocate_bins'));

        // Test removeRole
        $user->removeRole('warehouse_supervisor');
        $this->assertFalse($user->hasRole('warehouse_supervisor'));
        $this->assertFalse($user->hasPermission('inventory.relocate_bins'));
    }

    public function test_user_has_role_matches_both_enum_and_rbac_relationship(): void
    {
        // User with enum role
        $user = User::factory()->create(['role' => Role::PRODUCTION_MANAGER]);
        $this->assertTrue($user->hasRole('production_manager'));
        $this->assertTrue($user->hasRole(Role::PRODUCTION_MANAGER));
        $this->assertTrue($user->hasRole(['production_manager', 'sales_rep']));
        $this->assertFalse($user->hasRole('sales_rep'));

        // User with RBAC role from DB
        $rbacRole = RoleModel::create([
            'name' => 'Quality Inspector',
            'slug' => 'quality_inspector',
        ]);
        $user->assignRole('quality_inspector');

        $this->assertTrue($user->hasRole('quality_inspector'));
        $this->assertTrue($user->hasRole('production_manager', 'quality_inspector'));
    }

    public function test_user_has_permission_checks_matrix_and_respects_admin_bypass(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        // System admin bypasses any permission check, even nonexistent ones
        $this->assertTrue($admin->hasPermission('any.random.permission'));
        $this->assertTrue($admin->isAdmin());

        $clerk = User::factory()->create(['role' => Role::INVENTORY_CLERK]);
        $this->assertFalse($clerk->hasPermission('sales.create_order'));

        $role = RoleModel::create([
            'name' => 'Order Clerk',
            'slug' => 'order_clerk',
        ]);
        $perm = Permission::create([
            'module' => 'Sales',
            'name' => 'Create Sales Order',
            'slug' => 'sales.create_order',
        ]);
        $role->permissions()->attach($perm->id);
        $clerk->assignRole('order_clerk');

        $this->assertTrue($clerk->hasPermission('sales.create_order'));
        $this->assertTrue($clerk->hasAnyPermission('sales.create_order', 'purchasing.approve_order'));
        $this->assertFalse($clerk->hasAnyPermission('purchasing.approve_order', 'finance.export'));
    }

    public function test_middleware_authorizes_user_with_rbac_role_relationship(): void
    {
        // User without direct role enum matching sales_rep
        $user = User::factory()->create(['role' => Role::INVENTORY_CLERK]);

        $role = RoleModel::create([
            'name' => 'Sales Representative Role',
            'slug' => 'sales_rep',
        ]);
        $user->assignRole('sales_rep');

        $this->actingAs($user);

        // Sales routes are guarded with role:admin,sales_rep
        $response = $this->get(route('sales.orders.index'));
        $response->assertStatus(200);
    }

    public function test_admin_can_access_role_matrix_and_user_directory(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        $rolesResponse = $this->get(route('admin.roles.index'));
        $rolesResponse->assertStatus(200);
        $rolesResponse->assertSee('Role-Permission Matrix');
        $rolesResponse->assertSee('2D Interactive Grid');

        $usersResponse = $this->get(route('admin.users.index'));
        $usersResponse->assertStatus(200);
        $usersResponse->assertSee('User Directory');
        $usersResponse->assertSee('Active Roles');
    }

    public function test_admin_can_toggle_role_permission_via_ajax(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        $role = RoleModel::create(['name' => 'Machinist', 'slug' => 'machinist']);
        $perm = Permission::create(['module' => 'Manufacturing', 'name' => 'Run CNC', 'slug' => 'manufacturing.run_cnc']);

        // Toggle ON
        $response = $this->postJson(route('admin.roles.toggle'), [
            'role_id' => $role->id,
            'permission_id' => $perm->id,
            'assigned' => true,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $this->assertTrue($role->fresh()->permissions->contains($perm->id));

        // Toggle OFF
        $response = $this->postJson(route('admin.roles.toggle'), [
            'role_id' => $role->id,
            'permission_id' => $perm->id,
            'assigned' => false,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $this->assertFalse($role->fresh()->permissions->contains($perm->id));

        // Admin role cannot be modified
        $adminRole = RoleModel::create(['name' => 'Admin Super', 'slug' => 'admin']);
        $response = $this->postJson(route('admin.roles.toggle'), [
            'role_id' => $adminRole->id,
            'permission_id' => $perm->id,
            'assigned' => false,
        ]);

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
    }

    public function test_non_admin_cannot_access_rbac_matrix_or_user_directory(): void
    {
        $user = User::factory()->create(['role' => Role::PRODUCTION_MANAGER]);
        $this->actingAs($user);

        $this->get(route('admin.roles.index'))->assertStatus(403);
        $this->get(route('admin.users.index'))->assertStatus(403);
    }

    public function test_admin_can_create_custom_security_role(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        $permission = Permission::create([
            'module' => 'Manufacturing',
            'name' => 'Execute Work Center Operations',
            'slug' => 'manufacturing.execute_operations',
        ]);

        $response = $this->post(route('admin.roles.store'), [
            'name' => 'Machinist Lead',
            'slug' => 'machinist_lead',
            'description' => 'Runs CNC and metal forming stations',
            'badge_color' => 'amber',
            'permissions' => [$permission->id],
        ]);

        $response->assertRedirect(route('admin.roles.index'));
        $this->assertDatabaseHas('roles', [
            'name' => 'Machinist Lead',
            'slug' => 'machinist_lead',
            'badge_color' => 'amber',
            'is_system' => false,
        ]);

        $role = RoleModel::where('slug', 'machinist_lead')->first();
        $this->assertNotNull($role);
        $this->assertTrue($role->permissions->contains($permission->id));
    }

    public function test_admin_can_update_role_permissions_matrix(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        $role = RoleModel::create([
            'name' => 'Expeditor',
            'slug' => 'expeditor',
            'badge_color' => 'emerald',
        ]);

        $perm1 = Permission::create(['module' => 'Inventory', 'name' => 'P1', 'slug' => 'inv.p1']);
        $perm2 = Permission::create(['module' => 'Inventory', 'name' => 'P2', 'slug' => 'inv.p2']);

        $role->permissions()->attach([$perm1->id]);

        $response = $this->put(route('admin.roles.update', $role->id), [
            'name' => 'Expeditor Lead',
            'description' => 'Updated description',
            'badge_color' => 'purple',
            'permissions' => [$perm2->id],
        ]);

        $response->assertRedirect(route('admin.roles.index'));
        $role->refresh();
        $this->assertEquals('Expeditor Lead', $role->name);
        $this->assertEquals('purple', $role->badge_color);
        $this->assertFalse($role->permissions->contains($perm1->id));
        $this->assertTrue($role->permissions->contains($perm2->id));
    }

    public function test_system_core_role_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        $systemRole = RoleModel::create([
            'name' => 'System Core Admin',
            'slug' => 'system_core_admin',
            'is_system' => true,
        ]);

        $response = $this->delete(route('admin.roles.destroy', $systemRole->id));
        $response->assertRedirect(route('admin.roles.index'));
        $this->assertDatabaseHas('roles', ['id' => $systemRole->id]);
    }

    public function test_custom_role_can_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        $customRole = RoleModel::create([
            'name' => 'Temporary Contractor',
            'slug' => 'temp_contractor',
            'is_system' => false,
        ]);

        $response = $this->delete(route('admin.roles.destroy', $customRole->id));
        $response->assertRedirect(route('admin.roles.index'));
        $this->assertDatabaseMissing('roles', ['id' => $customRole->id]);
    }

    public function test_admin_can_assign_roles_to_user(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        $staff = User::factory()->create([
            'name' => 'John Operator',
            'role' => Role::INVENTORY_CLERK,
        ]);

        $role1 = RoleModel::create(['name' => 'Sales Representative', 'slug' => 'sales_rep']);
        $role2 = RoleModel::create(['name' => 'Purchasing Officer', 'slug' => 'purchasing_officer']);

        $response = $this->put(route('admin.users.update', $staff->id), [
            'roles' => [$role1->id, $role2->id],
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $staff->refresh();
        $this->assertTrue($staff->roles->contains($role1->id));
        $this->assertTrue($staff->roles->contains($role2->id));
        $this->assertEquals(Role::SALES_REP, $staff->role);
    }

    public function test_kanban_update_status_enforces_authorization(): void
    {
        $uom = \App\Models\UnitOfMeasure::create(['code' => 'PCS', 'name' => 'Pieces', 'symbol' => 'pcs']);
        $warehouse = \App\Models\Warehouse::create(['code' => 'WH-KBN', 'name' => 'Kanban WH']);
        $product = \App\Models\Product::create([
            'sku' => 'KANBAN-001',
            'name' => 'Kanban Item',
            'type' => \App\Enums\ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $uom->id,
            'standard_cost' => 10.0,
        ]);
        $bom = \App\Models\Bom::create([
            'bom_number' => 'BOM-KBN-001',
            'product_id' => $product->id,
            'output_quantity' => 1.0,
            'status' => \App\Enums\BomStatus::APPROVED,
        ]);
        $mo = \App\Models\ManufacturingOrder::create([
            'mo_number' => 'MO-KBN-001',
            'product_id' => $product->id,
            'bom_id' => $bom->id,
            'planned_quantity' => 5.0,
            'source_warehouse_id' => $warehouse->id,
            'destination_warehouse_id' => $warehouse->id,
            'status' => \App\Enums\ManufacturingOrderStatus::CONFIRMED,
        ]);
        $op = \App\Models\ManufacturingOperation::create([
            'manufacturing_order_id' => $mo->id,
            'sequence' => 1,
            'name' => 'Assembly',
            'status' => \App\Enums\OperationStatus::PENDING,
        ]);

        // User with production_manager role (permitted module) but without kanban update permission
        $user = User::factory()->create(['role' => Role::PRODUCTION_MANAGER]);
        // The default production manager can execute Kanban. Start with explicit view-only access.
        $viewer = RoleModel::create(['name' => 'Shop viewer', 'slug' => 'shop_viewer']);
        $viewer->permissions()->attach(Permission::create(['module' => 'Manufacturing', 'name' => 'View', 'slug' => 'manufacturing.view'])->id);
        $user->assignRole($viewer);
        $this->actingAs($user);

        $response = $this->patchJson(route('manufacturing.kanban.update-status', $op->id), [
            'status' => 'in_progress',
        ]);
        $response->assertStatus(403);

        // Assign permission via role
        $role = RoleModel::create(['name' => 'Kanban Lead', 'slug' => 'kanban_lead']);
        $perm = Permission::create(['module' => 'Manufacturing', 'name' => 'Update Kanban', 'slug' => 'manufacturing.kanban.update']);
        $role->permissions()->attach($perm->id);
        $user->assignRole($role);

        $response = $this->patchJson(route('manufacturing.kanban.update-status', $op->id), [
            'status' => 'in_progress',
        ]);
        $response->assertStatus(200);
        $this->assertEquals(\App\Enums\OperationStatus::IN_PROGRESS, $op->fresh()->status);
    }

    public function test_warehouse_location_controller_enforces_locations_manage_permission(): void
    {
        $warehouse = \App\Models\Warehouse::create(['code' => 'WH-LOC-AUTH', 'name' => 'Auth WH']);
        $user = User::factory()->create(['role' => Role::INVENTORY_CLERK]);
        $this->actingAs($user);

        // Non-privileged user is blocked with 403
        $response = $this->post(route('inventory.warehouses.locations.store', $warehouse->id), [
            'code' => 'TEST-BIN-01',
        ]);
        $response->assertStatus(403);

        // Assign permission via role
        $role = RoleModel::create(['name' => 'Bin Lead', 'slug' => 'bin_lead']);
        $perm = Permission::create(['module' => 'Inventory', 'name' => 'Manage Locations', 'slug' => 'inventory.locations.manage']);
        $role->permissions()->attach($perm->id);
        $user->assignRole($role);

        $response = $this->post(route('inventory.warehouses.locations.store', $warehouse->id), [
            'code' => 'TEST-BIN-01',
        ]);
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('warehouse_locations', ['code' => 'TEST-BIN-01']);
    }

    public function test_login_screen_never_lists_staff_for_quick_access(): void
    {
        $demoStaff = User::factory()->create([
            'name' => 'Demo Testing Persona',
            'email' => 'demo.persona@erp.local',
            'role' => Role::SALES_REP,
        ]);

        $response = $this->get(route('login'));
        $response->assertStatus(200);
        $response->assertDontSee('Quick Sign-In by Role');
        $response->assertDontSee('Demo Testing Persona');
        $response->assertDontSee('demo.persona@erp.local');
    }

    public function test_admin_can_impersonate_staff_user(): void
    {
        $admin = User::factory()->create([
            'name' => 'Super Administrator',
            'email' => 'admin.test@erp.local',
            'role' => Role::ADMIN,
        ]);
        $staff = User::factory()->create([
            'name' => 'Operator Bob',
            'email' => 'operator.bob@erp.local',
            'role' => Role::PRODUCTION_MANAGER,
        ]);

        $this->actingAs($admin);

        $response = $this->post(route('admin.users.impersonate', $staff->id));
        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('impersonator_id', $admin->id);

        // Verify current session identity is now Operator Bob
        $this->assertEquals($staff->id, auth()->id());

        // Verify Impersonation Banner renders on dashboard
        $dashResponse = $this->get(route('dashboard'));
        $dashResponse->assertSee('Impersonation Active');
        $dashResponse->assertSee('Operator Bob');
        $dashResponse->assertSee('Return to Super Admin');
    }

    public function test_impersonated_user_can_leave_and_restore_admin_session(): void
    {
        $admin = User::factory()->create([
            'name' => 'Super Administrator',
            'email' => 'admin.test@erp.local',
            'role' => Role::ADMIN,
        ]);
        $staff = User::factory()->create([
            'name' => 'Sales Lead Alice',
            'email' => 'alice@erp.local',
            'role' => Role::SALES_REP,
        ]);

        // Begin impersonation
        $this->actingAs($admin);
        $this->post(route('admin.users.impersonate', $staff->id));
        $this->assertEquals($staff->id, auth()->id());

        // Leave impersonation as Alice (who is NOT an admin)
        $leaveResponse = $this->post(route('impersonate.leave'));
        $leaveResponse->assertRedirect(route('admin.users.index'));
        $leaveResponse->assertSessionMissing('impersonator_id');

        // Verify session returned to Admin
        $this->assertEquals($admin->id, auth()->id());
    }

    public function test_non_admin_cannot_impersonate_users(): void
    {
        $staff1 = User::factory()->create(['role' => Role::SALES_REP]);
        $staff2 = User::factory()->create(['role' => Role::INVENTORY_CLERK]);

        $this->actingAs($staff1);

        $response = $this->post(route('admin.users.impersonate', $staff2->id));
        $response->assertStatus(403);
        $this->assertEquals($staff1->id, auth()->id());
    }

    public function test_admin_cannot_impersonate_self(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        $response = $this->post(route('admin.users.impersonate', $admin->id));
        $response->assertSessionHas('error');
        $this->assertEquals($admin->id, auth()->id());
    }
}