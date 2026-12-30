<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionSetupTest extends TestCase
{
    use RefreshDatabase;

    protected function shouldAuthenticateDefaultUser(): bool
    {
        return false;
    }

    public function test_first_admin_and_production_sign_in(): void
    {
        $this->app['env'] = 'production';
        $password = bin2hex(random_bytes(12));
        $email = 'operator@example.test';
        $this->artisan('luckyforge:admin')
            ->expectsQuestion('Full name', 'Test Operator')
            ->expectsQuestion('Email', $email)
            ->expectsQuestion('Password (12 or more characters)', $password)
            ->assertSuccessful();
        $this->artisan('luckyforge:admin')->assertFailed();
        $this->get('/login')->assertOk()->assertDontSee($email)->assertDontSee('quickLogin');
        $this->post('/login', compact('email', 'password') + ['_token' => csrf_token()])->assertRedirect('/');
        $this->assertTrue(User::sole()->isAdmin());
        $this->get('/')->assertOk();
    }
}
