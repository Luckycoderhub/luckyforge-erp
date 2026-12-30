<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that the ERP starter dashboard renders successfully with live telemetry.
     */
    public function test_erp_dashboard_screen_can_be_rendered(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Manufacturing & Trading Operations Hub', false);
        $response->assertSee('Project Management');
        $response->assertSee('Manufacturing');
        $response->assertSee('Purchasing');
        $response->assertSee('Sales');
        $response->assertSee('Recent Stock Movement Ledger');
    }
}