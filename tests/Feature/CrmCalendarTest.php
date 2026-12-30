<?php

namespace Tests\Feature;

use App\Enums\LeadActivityType;
use App\Enums\LeadPriority;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrmCalendarTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $salesManager;
    private User $repA;
    private User $repB;
    private User $warehouseStaff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);

        $this->admin = User::factory()->create([
            'name' => 'Admin Boss',
            'email' => 'admin@erp.test',
            'role' => 'admin',
        ]);

        $this->salesManager = User::factory()->create([
            'name' => 'Manager Mike',
            'email' => 'mike@erp.test',
            'role' => 'sales_manager',
        ]);

        $this->repA = User::factory()->create([
            'name' => 'Alice Rep',
            'email' => 'alice@erp.test',
            'role' => 'sales_rep',
        ]);

        $this->repB = User::factory()->create([
            'name' => 'Bob Rep',
            'email' => 'bob@erp.test',
            'role' => 'sales_rep',
        ]);

        $this->warehouseStaff = User::factory()->create([
            'name' => 'Will Warehouse',
            'email' => 'will@erp.test',
            'role' => 'inventory_clerk',
        ]);

        // Attach roles from database
        $adminRole = Role::where('slug', 'admin')->first();
        if ($adminRole) {
            $this->admin->roles()->sync([$adminRole->id]);
        }
        $managerRole = Role::where('slug', 'sales_manager')->first();
        if ($managerRole) {
            $this->salesManager->roles()->sync([$managerRole->id]);
        }
        $repRole = Role::where('slug', 'sales_rep')->first();
        if ($repRole) {
            $this->repA->roles()->sync([$repRole->id]);
            $this->repB->roles()->sync([$repRole->id]);
        }
    }

    public function test_composer_and_provider_storage_link_configuration(): void
    {
        // 1. Verify composer.json has storage:link in post-autoload-dump
        $composerJsonPath = base_path('composer.json');
        $this->assertFileExists($composerJsonPath);
        $composerContent = file_get_contents($composerJsonPath);
        $this->assertStringContainsString('@php artisan storage:link --quiet || true', $composerContent);

        // 2. Verify AppServiceProvider checks file_exists(public_path('storage'))
        $providerPath = app_path('Providers/AppServiceProvider.php');
        $providerContent = file_get_contents($providerPath);
        $this->assertStringContainsString("public_path('storage')", $providerContent);
        $this->assertStringContainsString("Artisan::call('storage:link')", $providerContent);
    }

    public function test_calendar_route_access_and_sidebar_visibility(): void
    {
        // 1. Unauthenticated users are redirected
        auth()->logout();
        $guestRes = $this->get(route('crm.calendar.index'));
        $guestRes->assertRedirect(route('login'));

        // 2. Non-sales role (inventory_clerk) is forbidden
        $forbiddenRes = $this->actingAs($this->warehouseStaff)->get(route('crm.calendar.index'));
        $forbiddenRes->assertStatus(403);

        // 3. Authorized sales rep can access calendar view
        $repRes = $this->actingAs($this->repA)->get(route('crm.calendar.index'));
        $repRes->assertStatus(200);
        $repRes->assertSee('Commercial Activity & Deal Velocity Calendar', false);
        $repRes->assertSee('Scheduled Demos This Month');
        $repRes->assertSee('Meetings Due This Week');
        $repRes->assertSee('Expected Pipeline Value Closing');
        $repRes->assertDontSee('Commercial Activity &amp; Deal Velocity Calendar', false);
        $repRes->assertDontSee('index.global.min.css', false);
        $repRes->assertSee('vendor/fullcalendar/index.global.min.js', false);
        $repRes->assertSee('id="calendar"', false);

        // Rep A (cannot view all reps) sees only self scope
        $repRes->assertDontSee('All Staff');

        // 4. Sales Manager can view all staff filter pills
        $managerRes = $this->actingAs($this->salesManager)->get(route('crm.calendar.index'));
        $managerRes->assertStatus(200);
        $managerRes->assertSee('All Staff');
        $managerRes->assertSee('Alice Rep');
        $managerRes->assertSee('Bob Rep');

        // 5. Sidebar contains Activity Calendar link for sales roles
        $dashRes = $this->actingAs($this->salesManager)->get(route('dashboard'));
        $dashRes->assertStatus(200);
        $dashRes->assertSee('Activity Calendar');
        $dashRes->assertSee(route('crm.calendar.index'));
    }

    public function test_calendar_event_feed_scoping_and_formatting(): void
    {
        // Create Lead for Rep A
        $leadA = Lead::create([
            'lead_number' => 'LEAD-CAL-001',
            'company_name' => 'Acme Corporation',
            'contact_name' => 'John Doe',
            'email' => 'john@acme.test',
            'phone' => '+91 98765 43210',
            'status' => LeadStatus::QUALIFIED,
            'priority' => LeadPriority::HIGH,
            'source' => LeadSource::DIRECT,
            'estimated_value' => 750000.00,
            'probability_percent' => 60,
            'expected_close_date' => now()->addDays(5)->toDateString(),
            'created_by_id' => $this->repA->id,
            'assigned_to_id' => $this->repA->id,
        ]);

        // Scheduled demo activity for Rep A
        $actA = LeadActivity::create([
            'lead_id' => $leadA->id,
            'user_id' => $this->repA->id,
            'activity_type' => 'demo',
            'description' => 'Detailed ERP Manufacturing and Inventory walkthrough',
            'scheduled_at' => now()->addDays(2)->setHour(14)->setMinute(0),
        ]);

        // Create Lead for Rep B
        $leadB = Lead::create([
            'lead_number' => 'LEAD-CAL-002',
            'company_name' => 'Beta Global Industries',
            'contact_name' => 'Jane Smith',
            'email' => 'jane@betaglobal.test',
            'phone' => '+91 91234 56789',
            'status' => LeadStatus::PROPOSAL_SENT,
            'priority' => LeadPriority::URGENT,
            'source' => LeadSource::REFERRAL,
            'estimated_value' => 1200000.00,
            'probability_percent' => 80,
            'expected_close_date' => now()->addDays(10)->toDateString(),
            'created_by_id' => $this->repB->id,
            'assigned_to_id' => $this->repB->id,
        ]);

        // Scheduled meeting activity for Rep B
        $actB = LeadActivity::create([
            'lead_id' => $leadB->id,
            'user_id' => $this->repB->id,
            'activity_type' => 'meeting',
            'description' => 'Commercial pricing negotiation meeting with procurement board',
            'scheduled_at' => now()->addDays(3)->setHour(11)->setMinute(0),
        ]);

        // 1. Rep A fetches events feed -> scoped strictly to Rep A
        $repAEvents = $this->actingAs($this->repA)->getJson(route('crm.calendar.events', [
            'start' => now()->subDay()->toIso8601String(),
            'end' => now()->addMonth()->toIso8601String(),
        ]));
        $repAEvents->assertStatus(200);

        $jsonA = $repAEvents->json();
        $this->assertNotEmpty($jsonA);

        $idsA = collect($jsonA)->pluck('id')->all();
        $this->assertContains('activity_' . $actA->id, $idsA);
        $this->assertContains('deal_' . $leadA->id, $idsA);
        $this->assertNotContains('activity_' . $actB->id, $idsA);
        $this->assertNotContains('deal_' . $leadB->id, $idsA);

        // Check activity formatting for Demo (#9333ea Purple)
        $demoEvent = collect($jsonA)->firstWhere('id', 'activity_' . $actA->id);
        $this->assertNotNull($demoEvent);
        $this->assertEquals('#9333ea', $demoEvent['backgroundColor']);
        $this->assertStringContainsString('Acme Corporation', $demoEvent['title']);
        $this->assertEquals('John Doe', $demoEvent['extendedProps']['contactName']);
        $this->assertEquals('+91 98765 43210', $demoEvent['extendedProps']['phone']);

        // Check deal formatting for Deal close target (#b45309 Gold/Bronze)
        $dealEvent = collect($jsonA)->firstWhere('id', 'deal_' . $leadA->id);
        $this->assertNotNull($dealEvent);
        $this->assertEquals('#b45309', $dealEvent['backgroundColor']);
        $this->assertTrue($dealEvent['allDay']);
        $this->assertEquals(750000.00, $dealEvent['extendedProps']['dealValue']);

        // 2. Sales Manager fetches events feed -> sees both Rep A and Rep B
        $mgrEvents = $this->actingAs($this->salesManager)->getJson(route('crm.calendar.events', [
            'start' => now()->subDay()->toIso8601String(),
            'end' => now()->addMonth()->toIso8601String(),
        ]));
        $mgrEvents->assertStatus(200);

        $jsonMgr = $mgrEvents->json();
        $idsMgr = collect($jsonMgr)->pluck('id')->all();
        $this->assertContains('activity_' . $actA->id, $idsMgr);
        $this->assertContains('deal_' . $leadA->id, $idsMgr);
        $this->assertContains('activity_' . $actB->id, $idsMgr);
        $this->assertContains('deal_' . $leadB->id, $idsMgr);

        // 3. Sales Manager filters by ?rep_id=Rep B
        $filterEvents = $this->actingAs($this->salesManager)->getJson(route('crm.calendar.events', [
            'start' => now()->subDay()->toIso8601String(),
            'end' => now()->addMonth()->toIso8601String(),
            'rep_id' => $this->repB->id,
        ]));
        $filterEvents->assertStatus(200);

        $jsonFilter = $filterEvents->json();
        $idsFilter = collect($jsonFilter)->pluck('id')->all();
        $this->assertNotContains('activity_' . $actA->id, $idsFilter);
        $this->assertNotContains('deal_' . $leadA->id, $idsFilter);
        $this->assertContains('activity_' . $actB->id, $idsFilter);
        $this->assertContains('deal_' . $leadB->id, $idsFilter);

        // 4. Filter by activity type (?type=demo) -> returns only demo activities, no deals
        $demoTypeEvents = $this->actingAs($this->salesManager)->getJson(route('crm.calendar.events', [
            'start' => now()->subDay()->toIso8601String(),
            'end' => now()->addMonth()->toIso8601String(),
            'type' => 'demo',
        ]));
        $demoTypeEvents->assertStatus(200);
        $jsonDemo = $demoTypeEvents->json();
        $idsDemo = collect($jsonDemo)->pluck('id')->all();
        $this->assertContains('activity_' . $actA->id, $idsDemo);
        $this->assertNotContains('deal_' . $leadA->id, $idsDemo);
        $this->assertNotContains('deal_' . $leadB->id, $idsDemo);

        // 5. Filter by type=deal -> returns only deals, no activities
        $dealTypeEvents = $this->actingAs($this->salesManager)->getJson(route('crm.calendar.events', [
            'start' => now()->subDay()->toIso8601String(),
            'end' => now()->addMonth()->toIso8601String(),
            'type' => 'deal',
        ]));
        $dealTypeEvents->assertStatus(200);
        $jsonDeal = $dealTypeEvents->json();
        $idsDeal = collect($jsonDeal)->pluck('id')->all();
        $this->assertNotContains('activity_' . $actA->id, $idsDeal);
        $this->assertNotContains('activity_' . $actB->id, $idsDeal);
        $this->assertContains('deal_' . $leadA->id, $idsDeal);
        $this->assertContains('deal_' . $leadB->id, $idsDeal);
    }

    public function test_reschedule_and_complete_endpoints(): void
    {
        $lead = Lead::create([
            'lead_number' => 'LEAD-RESCHED-01',
            'company_name' => 'Zenith Tech',
            'contact_name' => 'Mark Zenith',
            'status' => LeadStatus::QUALIFIED,
            'estimated_value' => 500000.00,
            'expected_close_date' => now()->addDays(7)->toDateString(),
            'created_by_id' => $this->repA->id,
            'assigned_to_id' => $this->repA->id,
        ]);

        $activity = LeadActivity::create([
            'lead_id' => $lead->id,
            'user_id' => $this->repA->id,
            'activity_type' => 'call',
            'description' => 'Follow up on technical requirements sheet',
            'scheduled_at' => now()->addDays(1)->setHour(10)->setMinute(0),
        ]);

        // 1. Rep B cannot reschedule Rep A's activity
        $unauthRes = $this->actingAs($this->repB)->patchJson(route('crm.calendar.reschedule', 'activity_' . $activity->id), [
            'scheduled_at' => now()->addDays(3)->toIso8601String(),
        ]);
        $unauthRes->assertStatus(404);

        // 2. Rep A reschedules their own activity
        $newTime = now()->addDays(4)->setHour(15)->setMinute(30);
        $authRes = $this->actingAs($this->repA)->patchJson(route('crm.calendar.reschedule', 'activity_' . $activity->id), [
            'scheduled_at' => $newTime->toIso8601String(),
        ]);
        $authRes->assertStatus(200);
        $authRes->assertJson(['success' => true]);

        $activity->refresh();
        $this->assertEquals($newTime->format('Y-m-d H:i'), $activity->scheduled_at->format('Y-m-d H:i'));

        // An audit note was logged for the reschedule
        $this->assertDatabaseHas('lead_activities', [
            'lead_id' => $lead->id,
            'user_id' => $this->repA->id,
            'activity_type' => LeadActivityType::NOTE->value,
        ]);

        // 3. Reschedule Deal close milestone
        $newCloseDate = now()->addDays(20)->toDateString();
        $dealRes = $this->actingAs($this->repA)->patchJson(route('crm.calendar.reschedule', 'deal_' . $lead->id), [
            'scheduled_at' => $newCloseDate,
        ]);
        $dealRes->assertStatus(200);
        $dealRes->assertJson(['success' => true]);

        $lead->refresh();
        $this->assertEquals($newCloseDate, $lead->expected_close_date->toDateString());

        // 4. Mark activity as completed
        $completeRes = $this->actingAs($this->repA)->postJson(route('crm.calendar.complete', 'activity_' . $activity->id), [
            'note' => 'Customer confirmed budget allocated. Proceeding to legal review.',
        ]);
        $completeRes->assertStatus(200);
        $completeRes->assertJson(['success' => true]);

        $activity->refresh();
        $this->assertNotNull($activity->completed_at);
        $this->assertDatabaseHas('lead_activities', [
            'lead_id' => $lead->id,
            'description' => 'Completed activity note: Customer confirmed budget allocated. Proceeding to legal review.',
        ]);
    }
}
