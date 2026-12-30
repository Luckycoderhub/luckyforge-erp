<?php

namespace Tests\Feature;

use App\Enums\Role as UserRole;
use App\Models\CompanySetting;
use App\Models\DemoLead;
use App\Models\Role;
use App\Models\User;
use App\Services\CustomPhpMailerService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class DemoGateWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.demo_recipient' => 'sales@example.test']);
    }

    protected function shouldAuthenticateDefaultUser(): bool
    {
        return false;
    }

    public function test_enabled_gate_requires_registration_and_email_verification_before_login(): void
    {
        $sentOtp = null;
        $mailer = \Mockery::mock(CustomPhpMailerService::class);
        $mailer->shouldReceive('send')
            ->twice()
            ->andReturnUsing(function (string $recipient, string $recipientName, string $subject, string $htmlBody) use (&$sentOtp): array {
                if ($recipient === 'taylor@example.test') {
                    preg_match('/Your code.*?<div[^>]*>(\d{6})<\/div>/s', $htmlBody, $matches);
                    $sentOtp = $matches[1] ?? null;

                    return ['success' => $sentOtp !== null, 'error' => null];
                }

                return [
                    'success' => $recipient === 'sales@example.test'
                        && str_contains($htmlBody, 'Taylor Visitor'),
                    'error' => null,
                ];
            });
        $this->app->instance(CustomPhpMailerService::class, $mailer);
        CompanySetting::getSettings()->update(['demo_gate_enabled' => true]);

        $this->get(route('login'))->assertRedirect(route('demo.register'));
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $this->post(route('demo.store'), [
            'name' => 'Taylor Visitor',
            'phone' => '+1 555 0100',
            'email' => 'taylor@example.test',
            'purpose' => 'Evaluate inventory and reporting workflows.',
        ])->assertRedirect(route('demo.verify'));

        $lead = DemoLead::where('email', 'taylor@example.test')->sole();
        $this->assertSame('Taylor Visitor', $lead->name);
        $this->assertSame('+1 555 0100', $lead->phone);
        $this->assertSame('Evaluate inventory and reporting workflows.', $lead->purpose);
        $this->assertNotNull($lead->otp_expires_at);

        $this->assertNotNull($sentOtp);
        $this->assertSame(6, strlen($sentOtp));
        $this->assertTrue(Hash::check($sentOtp, $lead->otp_code));
        $this->assertNotSame($sentOtp, $lead->otp_code);

        $this->post(route('demo.verify.store'), ['otp' => $sentOtp])
            ->assertRedirect(route('login'));

        $this->assertNotNull($lead->fresh()->verified_at);
        $this->assertNull($lead->fresh()->otp_code);
        $this->get(route('login'))->assertOk();
    }

    public function test_invalid_and_expired_codes_do_not_verify_a_lead(): void
    {
        CompanySetting::getSettings()->update(['demo_gate_enabled' => true]);
        $lead = DemoLead::create([
            'name' => 'Expired Visitor',
            'email' => 'expired@example.test',
            'phone' => '555-0101',
            'otp_code' => Hash::make('123456'),
            'otp_expires_at' => now()->subMinute(),
        ]);
        $this->withSession(['demo_gate_lead_id' => $lead->id]);

        $this->post(route('demo.verify.store'), ['otp' => '123456'])
            ->assertSessionHasErrors('otp');
        $this->assertNull($lead->fresh()->verified_at);
        $this->assertSame($lead->otp_code, $lead->fresh()->otp_code);
    }

    public function test_registration_reports_synchronous_otp_delivery_failure(): void
    {
        CompanySetting::getSettings()->update(['demo_gate_enabled' => true]);

        $mailer = \Mockery::mock(CustomPhpMailerService::class);
        $mailer->shouldReceive('send')
            ->twice()
            ->andReturnUsing(function (string $recipient): array {
                return [
                    'success' => $recipient === 'sales@example.test',
                    'error' => $recipient === 'sales@example.test' ? null : 'SMTP unavailable',
                ];
            });
        $this->app->instance(CustomPhpMailerService::class, $mailer);
        Log::shouldReceive('error')->once();

        $this->post(route('demo.store'), [
            'name' => 'Taylor Visitor',
            'phone' => '+1 555 0100',
            'email' => 'taylor@example.test',
        ])
            ->assertRedirect(route('demo.verify'))
            ->assertSessionHas('warning');
    }

    public function test_gate_disabled_allows_guests_to_access_login_without_registration(): void
    {
        CompanySetting::getSettings()->update(['demo_gate_enabled' => false]);

        $this->get(route('login'))->assertOk();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_admin_can_enable_the_gate_from_company_settings(): void
    {
        $this->seed(RbacSeeder::class);
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);
        $admin->roles()->attach(Role::where('slug', 'admin')->firstOrFail());

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), [
                'company_name' => 'Demo ERP',
                'currency_symbol' => '$',
                'default_tax_rate' => 0,
                'demo_gate_enabled' => '1',
            ])
            ->assertRedirect(route('admin.settings.edit'));

        $this->assertTrue(CompanySetting::getSettings()->fresh()->demo_gate_enabled);
    }

    public function test_live_mail_diagnostic_is_admin_only_and_uses_the_admin_email(): void
    {
        $this->seed(RbacSeeder::class);
        $admin = User::factory()->create([
            'role' => UserRole::ADMIN,
            'email' => 'admin@example.test',
        ]);
        $admin->roles()->attach(Role::where('slug', 'admin')->firstOrFail());

        $mailer = \Mockery::mock(CustomPhpMailerService::class);
        $mailer->shouldReceive('send')
            ->once()
            ->with(
                'admin@example.test',
                $admin->name,
                'ERP live mail diagnostic',
                '<p>This message confirms that the ERP direct SMTP mail transport is working.</p>'
            )
            ->andReturn(['success' => true, 'error' => null]);
        $this->app->instance(CustomPhpMailerService::class, $mailer);

        $this->postJson('/debug-live-mail')->assertUnauthorized();

        $this->actingAs($admin)
            ->postJson('/debug-live-mail')
            ->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_direct_mail_service_reports_missing_smtp_configuration(): void
    {
        config([
            'mail.mailers.smtp.host' => '',
            'mail.mailers.smtp.username' => '',
            'mail.mailers.smtp.password' => '',
            'mail.from.address' => '',
        ]);
        Log::shouldReceive('error')->once();

        $result = app(CustomPhpMailerService::class)->send(
            'recipient@example.test',
            'Recipient',
            'Diagnostic',
            '<p>Test</p>'
        );

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('must be configured', $result['error']);
    }
}
