<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditTrailTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_a_project_records_audit_log_automatically(): void
    {
        $project = Project::create([
            'project_number' => 'PRJ-AUDIT-01',
            'name' => 'Automated Gantry Mill Assembly',
            'budget' => 75000.0000,
            'status' => 'planning',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Project::class,
            'auditable_id' => $project->id,
            'action' => 'created',
        ]);

        $log = $project->auditLogs()->first();
        $this->assertNotNull($log);
        $this->assertEquals('Automated Gantry Mill Assembly', $log->new_values['name']);
    }

    public function test_updating_status_records_status_changed_audit_log_with_diff(): void
    {
        $project = Project::create([
            'project_number' => 'PRJ-AUDIT-02',
            'name' => 'Laser Cutter Enclosure',
            'budget' => 30000.0000,
            'status' => 'planning',
        ]);

        $project->update(['status' => 'in_progress', 'budget' => 35000.0000]);

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Project::class,
            'auditable_id' => $project->id,
            'action' => 'status_changed',
        ]);

        $latestLog = $project->auditLogs()->first();
        $this->assertEquals('planning', $latestLog->old_values['status']);
        $this->assertEquals('in_progress', $latestLog->new_values['status']);
        $this->assertEquals(30000.0000, $latestLog->old_values['budget']);
        $this->assertEquals(35000.0000, $latestLog->new_values['budget']);
    }

    public function test_admin_can_access_audit_logs_explorer_while_non_admin_is_blocked(): void
    {
        // 1. Admin Access
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        $response = $this->get(route('admin.audit-logs.index'));
        $response->assertStatus(200);

        // 2. Non-Admin (Sales Rep) Access Blocked
        $salesUser = User::factory()->create(['role' => Role::SALES_REP]);
        $this->actingAs($salesUser);

        $response = $this->get(route('admin.audit-logs.index'));
        $response->assertStatus(403);
    }

    public function test_sales_order_records_audit_trail_and_renders_timeline(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        $customer = \App\Models\Partner::create([
            'partner_number' => 'CUST-AUDIT-01',
            'name' => 'Audit Test Customer',
            'type' => \App\Enums\PartnerType::CUSTOMER,
        ]);

        $order = \App\Models\SalesOrder::create([
            'so_number' => 'SO-AUDIT-01',
            'customer_id' => $customer->id,
            'status' => 'draft',
            'order_date' => now(),
            'total_amount' => 1250.00,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => \App\Models\SalesOrder::class,
            'auditable_id' => $order->id,
            'action' => 'created',
        ]);

        $order->update(['status' => 'confirmed']);

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => \App\Models\SalesOrder::class,
            'auditable_id' => $order->id,
            'action' => 'status_changed',
        ]);

        $response = $this->get(route('sales.orders.show', $order->id));
        $response->assertStatus(200);
        $response->assertSee('Activity &amp; Audit History', false);
    }

    public function test_currency_master_changes_symbol_globally_across_system(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $this->actingAs($admin);

        $settings = \App\Models\CompanySetting::getSettings();
        $settings->update(['currency_symbol' => '₹']);

        $response = $this->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('₹');
    }
}
