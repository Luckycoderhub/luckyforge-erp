<?php

namespace Tests\Feature;

use App\Enums\Role as UserRole;
use App\Models\User;
use App\Services\SystemGuideService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemGuideRoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_system_guide_is_available_at_the_system_guide_url(): void
    {
        $user = User::factory()->create(['role' => UserRole::PRODUCTION_MANAGER]);

        $this->actingAs($user)
            ->get('/system-guide')
            ->assertOk()
            ->assertSee('Understand each workflow at a glance');
    }

    public function test_modules_are_filtered_using_the_users_permissions(): void
    {
        $salesUser = User::factory()->create(['role' => UserRole::SALES_REP]);
        $salesModuleIds = collect(app(SystemGuideService::class)->getGuideModulesForUser($salesUser))
            ->pluck('id')
            ->all();

        $this->assertContains('crm_leads', $salesModuleIds);
        $this->assertContains('hrms_workspace', $salesModuleIds);
        $this->assertNotContains('manufacturing_bom', $salesModuleIds);

        $productionUser = User::factory()->create(['role' => UserRole::PRODUCTION_MANAGER]);
        $productionModuleIds = collect(app(SystemGuideService::class)->getGuideModulesForUser($productionUser))
            ->pluck('id')
            ->all();

        $this->assertContains('manufacturing_bom', $productionModuleIds);
        $this->assertNotContains('crm_leads', $productionModuleIds);
    }

    public function test_admin_can_view_all_guide_modules(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);

        $modules = app(SystemGuideService::class)->getGuideModulesForUser($admin);

        $this->assertCount(count(app(SystemGuideService::class)->getAllGuideModules()), $modules);
        $this->assertContains('finance_expenses', collect($modules)->pluck('id')->all());
        $this->assertContains('sidebar_customizer', collect($modules)->pluck('id')->all());
    }

    public function test_legacy_guide_url_redirects_to_the_system_guide(): void
    {
        $user = User::factory()->create(['role' => UserRole::SALES_REP]);

        $this->actingAs($user)
            ->get('/guide')
            ->assertRedirect('/system-guide');
    }
}
