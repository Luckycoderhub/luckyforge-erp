<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\SidebarItem;
use App\Models\User;
use App\Models\UserSidebarPreference;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DynamicSidebarStudioTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $salesRep;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
        SidebarItem::resetToDefaults();

        $this->admin = User::factory()->create([
            'email' => 'studio_admin@erp.local',
            'role' => \App\Enums\Role::ADMIN,
        ]);
        $this->admin->roles()->attach(Role::where('slug', 'admin')->first());

        $this->salesRep = User::factory()->create([
            'email' => 'studio_rep@erp.local',
            'role' => \App\Enums\Role::SALES_REP,
        ]);
        $this->salesRep->roles()->attach(Role::where('slug', 'sales_rep')->first());
    }

    public function test_sidebar_studio_access_and_security(): void
    {
        // 1. Unauthenticated user redirected to login
        auth()->logout();
        $this->get(route('admin.sidebar.index'))->assertRedirect(route('login'));

        // 2. Non-admin forbidden
        $this->actingAs($this->salesRep)->get(route('admin.sidebar.index'))->assertStatus(403);

        // 3. Admin can view studio
        $res = $this->actingAs($this->admin)->get(route('admin.sidebar.index'));
        $res->assertStatus(200);
        $res->assertSee('Dynamic Navigation & Sidebar Studio');
        $res->assertSee('Reset to Factory Defaults');
        $res->assertSee('id="erp-nav-data"', false);
        $res->assertSee('x-data="erpCommandPalette"', false);
        $res->assertSee('x-data="erpSidebarCustomizerModal"', false);
        $res->assertSee('@open-sidebar-studio.window="isOpen = true"', false);
        $res->assertSee('@open-modal.window="if ($event.detail === \'sidebar-customizer\') isOpen = true"', false);
        $res->assertSee("window.dispatchEvent(new CustomEvent('open-sidebar-studio'))", false);
        $res->assertSee('data-reorder-url=', false);
        $res->assertSee('x-data="erpAppShell"', false);
        $res->assertSee('@toggle-sidebar-collapse.window="toggleSidebarCollapse()"', false);
        $res->assertSee(":class=\"sidebarExpanded ? 'lg:pl-64' : 'lg:pl-18'\"", false);
        $res->assertSee("'translate-x-0': mobileOpen", false);
        $res->assertSee('w-72 -translate-x-full', false);
        $res->assertSee('lg:w-64', false);
        $res->assertSee('lg:w-18', false);
        $res->assertSee("window.dispatchEvent(new CustomEvent('toggle-mobile-sidebar'))", false);
        $res->assertSee("window.dispatchEvent(new CustomEvent('close-mobile-sidebar'))", false);
        $res->assertSee('id="sidebar-pin-btn"', false);
        $res->assertDontSee('$store.sidebar', false);
        $res->assertDontSee('Filter menu...', false);
        $res->assertDontSee('erpSidebarCustomizerModal()', false);

        preg_match('/<button\b(?=[^>]*id="sidebar-pin-btn")[^>]*>/s', $res->getContent(), $pinButton);
        $this->assertCount(1, $pinButton);
        $this->assertStringNotContainsString('x-show=', $pinButton[0]);

        preg_match('/<script type="application\/json" id="erp-nav-data">(.*?)<\/script>/s', $res->getContent(), $navData);
        $this->assertCount(2, $navData);
        $this->assertIsArray(json_decode($navData[1], true, 512, JSON_THROW_ON_ERROR));
    }

    public function test_sidebar_crud_and_reorder(): void
    {
        // 1. Create custom nav item
        $res = $this->actingAs($this->admin)->post(route('admin.sidebar.store'), [
            'label' => 'Special Reports',
            'route' => 'dashboard',
            'section_label' => 'Executive Analytics',
            'icon' => 'trendup',
            'permission' => 'crm.view',
        ]);
        $res->assertRedirect(route('admin.sidebar.index'));
        $this->assertDatabaseHas('sidebar_items', [
            'label' => 'Special Reports',
            'section_label' => 'Executive Analytics',
        ]);

        $item = SidebarItem::where('label', 'Special Reports')->first();

        // 2. Toggle active
        $this->actingAs($this->admin)->patch(route('admin.sidebar.toggle', $item->id))->assertRedirect();
        $item->refresh();
        $this->assertFalse($item->is_active);

        // 3. Update item
        $this->actingAs($this->admin)->put(route('admin.sidebar.update', $item->id), [
            'label' => 'Executive Special Reports',
            'route' => 'dashboard',
            'icon' => 'bag',
            'is_active' => true,
        ])->assertRedirect();
        $item->refresh();
        $this->assertEquals('Executive Special Reports', $item->label);

        // 4. Reset to factory defaults
        UserSidebarPreference::create([
            'user_id' => $this->salesRep->id,
            'sidebar_item_id' => $item->id,
            'is_hidden' => true,
        ]);
        $this->actingAs($this->admin)->get('/admin/sidebar/reset')->assertRedirect(route('admin.sidebar.index'));
        $this->actingAs($this->admin)->post(route('admin.sidebar.reset'))->assertRedirect();
        $this->assertDatabaseMissing('sidebar_items', [
            'label' => 'Executive Special Reports',
        ]);
        $this->assertDatabaseMissing('user_sidebar_preferences', [
            'sidebar_item_id' => $item->id,
        ]);
        $this->assertGreaterThan(20, SidebarItem::count());
    }

    public function test_sidebar_dynamic_filtering_by_role_and_permission(): void
    {
        // Sales Rep should see CRM and Sales items, but NOT Admin Studio or Manufacturing items
        $salesNav = SidebarItem::getStructuredNav($this->salesRep);
        $salesNavLabels = collect($salesNav)->pluck('label')->all();

        $this->assertContains('CRM & Pipeline', $salesNavLabels);
        $this->assertContains('Sales & Fulfillment', $salesNavLabels);
        $this->assertNotContains('Administration', $salesNavLabels);
        $this->assertNotContains('Manufacturing & Production', $salesNavLabels);

        // Admin sees everything
        $adminNav = SidebarItem::getStructuredNav($this->admin);
        $adminNavLabels = collect($adminNav)->pluck('label')->all();
        $this->assertContains('Administration', $adminNavLabels);
        $this->assertContains('Manufacturing & Production', $adminNavLabels);
        $this->assertContains('Purchasing', $adminNavLabels);
    }

    public function test_favicon_present_and_footer_watermark_absent(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.sidebar.index'));
        $response->assertStatus(200);
        $response->assertSee('favicon.svg');
        $response->assertDontSee('Enterprise Manufacturing © 2026');
    }

    public function test_calendar_uses_registered_alpine_component_without_inline_factory(): void
    {
        $response = $this->actingAs($this->admin)->get(route('crm.calendar.index'));

        $response->assertOk();
        $response->assertSee('x-data="crmCalendarComponent"', false);
        $response->assertSee('data-events-url=', false);
        $response->assertDontSee('function crmCalendarComponent()', false);
    }

    public function test_batch_reorder_updates_sort_order_successfully(): void
    {
        $first = SidebarItem::first();
        $last = SidebarItem::orderByDesc('id')->first();
        $this->assertNotNull($first);
        $this->assertNotNull($last);

        $response = $this->actingAs($this->admin)->postJson(route('admin.sidebar.reorder'), [
            'items' => [
                ['id' => $first->id, 'sort_order' => 999],
                ['id' => $last->id, 'sort_order' => 1],
            ],
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        $this->assertEquals(999, $first->fresh()->sort_order);
        $this->assertEquals(1, $last->fresh()->sort_order);
    }

    public function test_section_reorder_updates_sort_order_for_all_section_items(): void
    {
        $sections = SidebarItem::pluck('section_label')->filter()->unique()->values()->all();
        $this->assertNotEmpty($sections);

        // Reverse section order
        $reversedSections = array_reverse($sections);

        $response = $this->actingAs($this->admin)->postJson(route('admin.sidebar.reorder-sections'), [
            'sections' => $reversedSections,
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        // First item in first reversed section should have lower sort_order than item in second reversed section
        $firstSecItem = SidebarItem::where('section_label', $reversedSections[0])->orderBy('sort_order')->first();
        $secondSecItem = SidebarItem::where('section_label', $reversedSections[1])->orderBy('sort_order')->first();

        $this->assertNotNull($firstSecItem);
        $this->assertNotNull($secondSecItem);
        $this->assertLessThan($secondSecItem->sort_order, $firstSecItem->sort_order);
    }
}
