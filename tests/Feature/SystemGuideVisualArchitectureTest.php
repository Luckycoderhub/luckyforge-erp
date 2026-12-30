<?php

namespace Tests\Feature;

use App\Enums\Role as UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemGuideVisualArchitectureTest extends TestCase
{
    use RefreshDatabase;

    public function test_system_guide_renders_the_three_visual_modes_and_step_controls(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);

        $this->actingAs($admin)
            ->get('/system-guide')
            ->assertOk()
            ->assertSee('Interactive operations guide')
            ->assertSee('Workflow')
            ->assertSee('Walkthrough')
            ->assertSee('Decision tree')
            ->assertSee('guide-flow-arrow', false)
            ->assertSee('Decision point')
            ->assertSee('What to click')
            ->assertSee('Required fields')
            ->assertSee('Action result')
            ->assertSee('Previous')
            ->assertSee('Next')
            ->assertSee('aria-pressed', false);
    }
}
