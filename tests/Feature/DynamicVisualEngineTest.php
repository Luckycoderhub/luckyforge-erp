<?php

namespace Tests\Feature;

use App\Enums\Role as RoleEnum;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Database\Seeders\TaxRateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DynamicVisualEngineTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        $this->seed(TaxRateSeeder::class);

        $this->user = User::factory()->create([
            'name' => 'Design Tester',
            'email' => 'designer@erp.local',
            'role' => RoleEnum::ADMIN,
        ]);
        $this->user->assignRole('admin');
    }

    public function test_authenticated_app_renders_with_visual_style_engine_contract(): void
    {
        $response = $this->actingAs($this->user)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('VALID_STYLES', false);
        $response->assertSee('classic', false);
        $response->assertSee('glass', false);
        $response->assertSee('clay', false);
        $response->assertSee('bento', false);
        $response->assertSee('swiss', false);
        $response->assertSee('style-picker-modal', false);
        $response->assertSee('Visual Design Engine', false);
    }

    public function test_user_can_persist_style_preference_via_api(): void
    {
        $styles = ['classic', 'glass', 'clay', 'bento', 'swiss'];

        foreach ($styles as $style) {
            $response = $this->actingAs($this->user)
                ->postJson(route('profile.style'), ['style' => $style]);

            $response->assertStatus(200)
                ->assertJson([
                    'status' => 'success',
                    'style' => $style,
                ]);

            $this->assertEquals($style, session('erp_style'));
        }
    }

    public function test_api_rejects_invalid_design_style(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson(route('profile.style'), ['style' => 'unauthorized_neon_style']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['style']);
    }

    public function test_config_erp_provides_the_five_canonical_styles(): void
    {
        $styles = config('erp.styles');

        $this->assertIsArray($styles);
        $this->assertArrayHasKey('classic', $styles);
        $this->assertArrayHasKey('glass', $styles);
        $this->assertArrayHasKey('clay', $styles);
        $this->assertArrayHasKey('bento', $styles);
        $this->assertArrayHasKey('swiss', $styles);
        $this->assertEquals('classic', config('erp.default_style'));
    }
}
