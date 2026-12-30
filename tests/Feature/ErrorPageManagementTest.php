<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\ErrorPageSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ErrorPageManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_custom_404_page_renders_with_rich_layout_and_status(): void
    {
        $response = $this->get('/non-existent-route-endpoint-xyz-999');

        $response->assertStatus(404);
        $response->assertSee('404');
        $response->assertSee('Resource Relocated or Missing in Pipeline');
        $response->assertSee('Return to Dashboard');
        $response->assertSee('404: RESOURCE_NOT_FOUND');
    }

    public function test_custom_403_page_renders_when_forbidden(): void
    {
        $rep = User::factory()->create(['role' => Role::SALES_REP]);
        $this->actingAs($rep);

        // Sales Rep attempting to access admin audit logs
        $response = $this->get('/admin/audit-logs');

        $response->assertStatus(403);
        $response->assertSee('403');
        $response->assertSee('Security Perimeter Access Denied');
        $response->assertSee('Back to Safe Zone');
    }

    public function test_guest_or_non_admin_cannot_access_error_page_admin_console(): void
    {
        // Guest redirected to login
        auth()->logout();
        $response = $this->get(route('admin.settings.error-pages.index'));
        $response->assertRedirect(route('login'));

        // Non-admin gets 403 forbidden
        $rep = User::factory()->create(['role' => Role::SALES_REP]);
        $this->actingAs($rep);

        $response = $this->get(route('admin.settings.error-pages.index'));
        $response->assertStatus(403);
    }

    public function test_admin_can_access_error_page_admin_index(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        $response = $this->get(route('admin.settings.error-pages.index'));

        $response->assertStatus(200);
        $response->assertSee('HTTP Error Pages');
        $response->assertSee('Media Customizer');
        $response->assertSee('400');
        $response->assertSee('401');
        $response->assertSee('403');
        $response->assertSee('404');
        $response->assertSee('419');
        $response->assertSee('429');
        $response->assertSee('500');
        $response->assertSee('503');
    }

    public function test_admin_can_view_edit_page_for_error_code(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        $response = $this->get(route('admin.settings.error-pages.edit', 404));

        $response->assertStatus(200);
        $response->assertSee('HTTP 404');
        $response->assertSee('Resource Relocated or Missing in Pipeline');
        $response->assertSee('Visual Media Elements');
        $response->assertSee('Live Visual Preview');
    }

    public function test_admin_can_update_error_page_text_and_configuration(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        // Ensure 404 setting exists
        $setting = ErrorPageSetting::where('status_code', 404)->first();
        if (!$setting) {
            $setting = ErrorPageSetting::makeDefault(404);
            $setting->save();
        }

        $payload = [
            'title' => 'Custom Missing Page Headline',
            'subtitle' => 'Custom Subtitle Notice',
            'badge_text' => 'ERR-404-CUSTOM',
            'message' => 'We could not find the enterprise asset you requested. Please verify your URL.',
            'theme_color' => '#06b6d4',
            'media_type' => 'none',
            'primary_button_text' => 'Go to Sales Portal',
            'primary_button_url' => '/crm/leads',
            'secondary_button_text' => 'Check Guide',
            'secondary_button_url' => '/guide',
            'show_quick_links' => 1,
            'show_support_contact' => 1,
            'support_email' => 'ops@custom-erp.com',
            'is_active' => 1,
        ];

        $response = $this->put(route('admin.settings.error-pages.update', 404), $payload);

        $response->assertRedirect(route('admin.settings.error-pages.edit', 404));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('error_page_settings', [
            'status_code' => 404,
            'title' => 'Custom Missing Page Headline',
            'badge_text' => 'ERR-404-CUSTOM',
            'primary_button_text' => 'Go to Sales Portal',
            'primary_button_url' => '/crm/leads',
            'support_email' => 'ops@custom-erp.com',
        ]);

        // Verify direct 404 rendering reflects updated configuration
        $response404 = $this->get('/some-nonexistent-url-testing-update');
        $response404->assertStatus(404);
        $response404->assertSee('Custom Missing Page Headline');
        $response404->assertSee('ERR-404-CUSTOM');
        $response404->assertSee('Go to Sales Portal');
    }

    public function test_admin_can_upload_custom_image_and_remove_media(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        $setting = ErrorPageSetting::where('status_code', 500)->first();
        if (!$setting) {
            $setting = ErrorPageSetting::makeDefault(500);
            $setting->save();
        }

        $fakeImage = UploadedFile::fake()->image('custom_server_error.jpg', 800, 600);

        $payload = [
            'title' => 'Server Core Overheated',
            'subtitle' => 'Cluster Warning',
            'badge_text' => '500 FATAL',
            'message' => 'Internal server error encountered while querying data clusters.',
            'theme_color' => '#ef4444',
            'media_type' => 'image',
            'image' => $fakeImage,
            'primary_button_text' => 'Back to Dashboard',
            'primary_button_url' => '/dashboard',
            'show_quick_links' => 1,
            'show_support_contact' => 1,
            'is_active' => 1,
        ];

        $response = $this->put(route('admin.settings.error-pages.update', 500), $payload);
        $response->assertRedirect(route('admin.settings.error-pages.edit', 500));

        $setting->refresh();
        $this->assertNotNull($setting->image_path);
        Storage::disk('public')->assertExists($setting->image_path);

        // Now test removing the uploaded image
        $removePayload = array_merge($payload, [
            'image' => null,
            'remove_image' => 1,
        ]);

        $removeResponse = $this->put(route('admin.settings.error-pages.update', 500), $removePayload);
        $removeResponse->assertRedirect(route('admin.settings.error-pages.edit', 500));

        $setting->refresh();
        $this->assertNull($setting->image_path);
    }

    public function test_admin_can_reset_error_page_to_enterprise_defaults(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        // First modify 404
        $setting = ErrorPageSetting::where('status_code', 404)->first();
        if (!$setting) {
            $setting = ErrorPageSetting::makeDefault(404);
            $setting->save();
        }

        $setting->update(['title' => 'Temporarily Altered Title']);

        // Call reset endpoint
        $response = $this->post(route('admin.settings.error-pages.reset', 404));

        $response->assertRedirect(route('admin.settings.error-pages.edit', 404));
        $response->assertSessionHas('success');

        $setting->refresh();
        $this->assertEquals('Resource Relocated or Missing in Pipeline', $setting->title);
    }

    public function test_admin_can_view_live_preview(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        $response = $this->get(route('admin.settings.error-pages.preview', 403));

        $response->assertStatus(200);
        $response->assertSee('403');
        $response->assertSee('Security Perimeter Access Denied');
    }

    public function test_error_page_model_gracefully_falls_back_when_not_in_db(): void
    {
        ErrorPageSetting::where('status_code', 503)->delete();
        Cache::flush();

        $fallback = ErrorPageSetting::getForCode(503);

        $this->assertNotNull($fallback);
        $this->assertEquals(503, $fallback->status_code);
        $this->assertEquals('Scheduled System Optimization in Progress', $fallback->title);
        $this->assertStringContainsString('503', $fallback->display_image_url);
    }
}
