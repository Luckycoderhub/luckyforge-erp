<?php

namespace Tests\Feature;

use App\Models\CompanySetting;
use App\Models\User;
use App\Services\DemoCatalog;
use App\Services\DemoWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PreviewTest extends TestCase
{
    use RefreshDatabase;

    protected function shouldAuthenticateDefaultUser(): bool
    {
        return false;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'lf-preview-'.bin2hex(random_bytes(8));
        mkdir($path.'/framework', 0700, true);
        $this->app->useStoragePath($path);
        config(['demo.mode' => true, 'demo.login' => true, 'demo.read_only' => true]);
    }

    public function test_isolated_setup_and_all_profiles(): void
    {
        $this->get('/login')->assertDontSee('Interactive Demo');
        $this->artisan('luckyforge:demo-setup')->assertSuccessful();
        $this->artisan('luckyforge:demo-setup')->assertSuccessful();
        $db = app(DemoWorkspace::class)->open();
        $this->assertSame(11, $db->query('SELECT count(*) FROM demo_users')->fetchColumn());
        $this->assertSame(1, $db->query('PRAGMA query_only')->fetchColumn());
        $this->assertDatabaseCount('users', 0);
        $this->get('/login')->assertSee('Interactive Demo');
        foreach (DemoCatalog::profiles() as $handle => $profile) {
            $this->travel(2)->minutes();
            $this->post('/preview/enter', ['role' => $handle])->assertRedirect('/preview/workspace');
            $this->assertGuest();
            $this->get('/preview/workspace')->assertOk()->assertSee($profile['name'].' dashboard')
                ->assertSee(reset($profile['modules'])['label']);
            foreach ($profile['modules'] as $module => $entry) {
                $this->get('/preview/workspace/'.$module)->assertOk()->assertSee($entry['metric']);
            }
            $this->post('/preview/exit')->assertRedirect('/login')->assertSessionMissing('preview_handle');
            $this->post('/login', ['email' => $profile['email'], 'password' => DemoCatalog::PASSWORD])
                ->assertRedirect('/preview/workspace')->assertSessionHas('preview_handle', $handle);
            $this->post('/logout')->assertSessionMissing('preview_handle');
        }
    }

    public function test_public_landing_shares_restricted_login_without_staff_verification(): void
    {
        $this->get('/demo')->assertOk()->assertDontSee('Explore Live Demo');
        app(DemoWorkspace::class)->setup();
        CompanySetting::getSettings()->update(['demo_gate_enabled' => true]);
        foreach (['/demo', '/login'] as $page) {
            $this->get($page)->assertOk()->assertSee('Explore Live Demo')
                ->assertSee(route('preview.enter'))->assertSee('name="role" value="admin"', false);
        }
        $this->post('/preview/enter', ['role' => 'admin'])->assertRedirect('/preview/workspace');
        $this->assertGuest();
        $this->get('/demo')->assertRedirect('/preview/workspace');
        $this->get('/preview/workspace')->assertOk()->assertSee('Status mix')->assertSee('Switch Role');
        $this->get('/admin/users')->assertForbidden();
        $this->post('/preview/exit')->assertSessionMissing('preview_handle');
        config(['demo.login' => false]);
        $this->get('/demo')->assertDontSee('Explore Live Demo');
        $this->get('/login')->assertRedirect(route('demo.register'));
    }

    public function test_demo_never_authorizes_staff_actions_or_real_data(): void
    {
        app(DemoWorkspace::class)->setup();
        $staff = User::factory()->create(['name' => 'Private operator']);
        $this->post('/preview/enter', ['role' => $staff->email])->assertForbidden();
        $this->post('/preview/enter', ['id' => $staff->id])->assertForbidden();
        $this->post('/preview/switch', ['role' => 'admin'])->assertForbidden();
        $this->post('/login', ['email' => 'admin@demo.example', 'password' => 'incorrect'])->assertSessionHasErrors();
        $this->post('/preview/enter', ['role' => 'admin'])->assertRedirect('/preview/workspace');
        $this->get('/preview/workspace')->assertDontSee('Private operator');
        foreach (['/profile', '/sales/orders', '/admin/users', '/admin/settings', '/documents/invoices/1/pdf'] as $path) {
            $this->getJson($path)->assertForbidden();
        }
        foreach (['/admin/roles', '/admin/users', '/debug-live-mail', '/demo/register', '/admin/users/1/impersonate'] as $path) {
            $this->postJson($path)->assertForbidden();
        }
        $this->putJson('/admin/users/1/password')->assertForbidden();
        $this->putJson('/admin/settings')->assertForbidden();
        $this->deleteJson('/admin/users/1')->assertForbidden();
        $this->getJson('/api/users')->assertNotFound();
        $this->assertDatabaseCount('users', 1);
        $this->post('/preview/switch', ['role' => 'invalid'])->assertForbidden();
        $this->post('/preview/switch', ['role' => 'hr'])->assertSessionHas('preview_handle', 'hr');
        $this->get('/preview/workspace/finance')->assertForbidden();
        $this->assertGuest();
        config(['demo.login' => false]);
        $this->get('/preview/workspace')->assertForbidden()->assertSessionMissing('preview_handle');
        $this->post('/preview/enter', ['role' => 'admin'])->assertSessionMissing('preview_handle');
        $this->post('/login', ['email' => 'admin@demo.example', 'password' => DemoCatalog::PASSWORD])->assertSessionHasErrors();
    }

    public function test_staff_gate_and_demo_are_independent(): void
    {
        app(DemoWorkspace::class)->setup();
        $user = User::factory()->create(['password' => Hash::make('test-staff-password'), 'is_active' => true]);
        CompanySetting::getSettings()->update(['demo_gate_enabled' => true]);
        $login = ['email' => $user->email, 'password' => 'test-staff-password'];
        $this->post('/login', $login)->assertRedirect(route('demo.register'));
        $this->post('/login', ['email' => 'security@demo.example', 'password' => DemoCatalog::PASSWORD])->assertRedirect('/preview/workspace');
        $this->post('/preview/exit')->assertRedirect(route('login'));
        $this->post('/login', $login)->assertRedirect(route('demo.register'));
        $this->withSession(['demo_gate_verified_at' => now()->timestamp, 'demo_gate_lead_id' => 12])
            ->post('/login', $login)->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->post('/preview/enter', ['role' => 'admin'])->assertForbidden();
    }

    public function test_invalid_configuration_and_unrecognized_database_fail_closed(): void
    {
        config(['demo.mode' => false]);
        $this->artisan('luckyforge:demo-setup')->assertFailed();
        config(['demo.mode' => true, 'demo.read_only' => false]);
        $this->artisan('luckyforge:demo-setup')->assertFailed();
        config(['demo.read_only' => true]);
        $file = storage_path('framework/luckyforge-preview-v1.sqlite');
        file_put_contents($file, 'unrelated data');
        $this->artisan('luckyforge:demo-setup')->assertFailed();
        $this->assertNull(app(DemoWorkspace::class)->open());
        $this->assertSame('unrelated data', file_get_contents($file));
    }
}
