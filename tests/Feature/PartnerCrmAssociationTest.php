<?php

namespace Tests\Feature;

use App\Enums\LeadPriority;
use App\Enums\LeadStatus;
use App\Enums\PartnerType;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Partner;
use App\Models\User;
use App\Services\CrmService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerCrmAssociationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $salesRep;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Admin Boss',
            'email' => 'admin@erp.test',
            'role' => 'admin',
        ]);

        $this->salesRep = User::factory()->create([
            'name' => 'Sarah Closer',
            'email' => 'sarah@erp.test',
            'role' => 'sales_rep',
        ]);
    }

    public function test_partner_crm_deals_query_and_metrics_attributes(): void
    {
        $partner = Partner::create([
            'partner_number' => 'CUST-METRIC-01',
            'name' => 'Quantum Dynamics Ltd',
            'tax_id' => '27AAACQ1111E1Z5',
            'type' => PartnerType::CUSTOMER,
            'is_active' => true,
        ]);

        // 1. Direct inquiry lead (partner_id)
        $inquiryLead = Lead::create([
            'partner_id' => $partner->id,
            'company_name' => 'Quantum Dynamics Ltd',
            'contact_name' => 'Rohan Sen',
            'status' => LeadStatus::QUALIFIED,
            'priority' => LeadPriority::HIGH,
            'estimated_value' => 50000.00,
            'probability_percent' => 60,
            'created_by_id' => $this->salesRep->id,
            'assigned_to_id' => $this->salesRep->id,
        ]);

        // 2. Won converted lead (converted_partner_id)
        $convertedLead = Lead::create([
            'company_name' => 'Quantum Dynamics Subsidiary',
            'contact_name' => 'Alok Verma',
            'status' => LeadStatus::WON,
            'priority' => LeadPriority::URGENT,
            'estimated_value' => 100000.00,
            'probability_percent' => 100,
            'converted_partner_id' => $partner->id,
            'converted_at' => now(),
            'created_by_id' => $this->salesRep->id,
            'assigned_to_id' => $this->salesRep->id,
        ]);

        // 3. Unrelated lead
        $unrelatedLead = Lead::create([
            'company_name' => 'Unrelated Corp',
            'contact_name' => 'Stranger',
            'status' => LeadStatus::NEW,
            'priority' => LeadPriority::LOW,
            'estimated_value' => 20000.00,
            'probability_percent' => 20,
            'created_by_id' => $this->salesRep->id,
            'assigned_to_id' => $this->salesRep->id,
        ]);

        // Relationships & Query Builder
        $this->assertEquals(2, $partner->crmDealsQuery()->count());
        $this->assertEquals(2, $partner->total_crm_deals_count);
        $this->assertTrue($partner->crm_deals->contains($inquiryLead));
        $this->assertTrue($partner->crm_deals->contains($convertedLead));
        $this->assertFalse($partner->crm_deals->contains($unrelatedLead));

        // Open & Won deals collections
        $this->assertEquals(1, $partner->open_crm_deals->count());
        $this->assertTrue($partner->open_crm_deals->contains($inquiryLead));
        $this->assertEquals(1, $partner->won_crm_deals->count());
        $this->assertTrue($partner->won_crm_deals->contains($convertedLead));

        // Metrics calculations
        $this->assertEquals(50000.00, $partner->open_pipeline_value);
        $this->assertEquals(100000.00, $partner->won_revenue);
        $this->assertEquals(50.0, $partner->crm_conversion_rate); // 1 won / 2 total = 50%
    }

    public function test_lead_scope_for_partner_and_associated_partner_accessor(): void
    {
        $partnerA = Partner::create([
            'partner_number' => 'CUST-A-01',
            'name' => 'Alpha Industries',
            'type' => PartnerType::CUSTOMER,
            'is_active' => true,
        ]);

        $leadDirect = Lead::create([
            'partner_id' => $partnerA->id,
            'company_name' => 'Alpha Industries',
            'contact_name' => 'Amitabh',
            'status' => LeadStatus::CONTACTED,
            'priority' => LeadPriority::MEDIUM,
            'estimated_value' => 30000.00,
            'probability_percent' => 40,
            'created_by_id' => $this->salesRep->id,
            'assigned_to_id' => $this->salesRep->id,
        ]);

        $leadConverted = Lead::create([
            'company_name' => 'Alpha Operations',
            'contact_name' => 'Sunil',
            'status' => LeadStatus::WON,
            'priority' => LeadPriority::HIGH,
            'estimated_value' => 45000.00,
            'probability_percent' => 100,
            'converted_partner_id' => $partnerA->id,
            'converted_at' => now(),
            'created_by_id' => $this->salesRep->id,
            'assigned_to_id' => $this->salesRep->id,
        ]);

        $leadsForA = Lead::forPartner($partnerA)->get();
        $this->assertCount(2, $leadsForA);
        $this->assertTrue($leadsForA->contains($leadDirect));
        $this->assertTrue($leadsForA->contains($leadConverted));

        // Test associated_partner accessor
        $this->assertEquals($partnerA->id, $leadDirect->associated_partner->id);
        $this->assertEquals($partnerA->id, $leadConverted->associated_partner->id);
    }

    public function test_crm_leads_index_filters_by_partner_and_displays_partner_badge(): void
    {
        $partner = Partner::create([
            'partner_number' => 'CUST-FILTER-99',
            'name' => 'Solaris Global Tech',
            'type' => PartnerType::CUSTOMER,
            'is_active' => true,
        ]);

        $leadWithPartner = Lead::create([
            'partner_id' => $partner->id,
            'company_name' => 'Solaris Global Tech',
            'contact_name' => 'Deepak Chopra',
            'status' => LeadStatus::NEW,
            'priority' => LeadPriority::URGENT,
            'estimated_value' => 90000.00,
            'probability_percent' => 50,
            'created_by_id' => $this->salesRep->id,
            'assigned_to_id' => $this->salesRep->id,
        ]);

        $leadOther = Lead::create([
            'company_name' => 'Other Random Firm',
            'contact_name' => 'Someone Else',
            'status' => LeadStatus::NEW,
            'priority' => LeadPriority::LOW,
            'estimated_value' => 10000.00,
            'probability_percent' => 20,
            'created_by_id' => $this->salesRep->id,
            'assigned_to_id' => $this->salesRep->id,
        ]);

        // Unfiltered index shows both
        $response = $this->actingAs($this->salesRep)->get(route('crm.leads.index'));
        $response->assertStatus(200);
        $response->assertSee('Solaris Global Tech');
        $response->assertSee('Other Random Firm');

        // Filtered index by partner_id
        $filteredResponse = $this->actingAs($this->salesRep)->get(route('crm.leads.index', ['partner_id' => $partner->id]));
        $filteredResponse->assertStatus(200);
        $filteredResponse->assertSee($leadWithPartner->lead_number);
        $filteredResponse->assertSee('Solaris Global Tech');
        $filteredResponse->assertDontSee($leadOther->lead_number);
        $filteredResponse->assertSee('Filtered by Partner:');
        $filteredResponse->assertSee('CUST-FILTER-99');
    }

    public function test_lead_show_displays_linked_partner_and_link_to_partner_profile(): void
    {
        $partner = Partner::create([
            'partner_number' => 'CUST-SHOW-12',
            'name' => 'Nexus Automation Corp',
            'type' => PartnerType::CUSTOMER,
            'is_active' => true,
        ]);

        $lead = Lead::create([
            'partner_id' => $partner->id,
            'company_name' => 'Nexus Automation Corp',
            'contact_name' => 'Tanvi Ray',
            'status' => LeadStatus::QUALIFIED,
            'priority' => LeadPriority::HIGH,
            'estimated_value' => 60000.00,
            'probability_percent' => 70,
            'created_by_id' => $this->salesRep->id,
            'assigned_to_id' => $this->salesRep->id,
        ]);

        $response = $this->actingAs($this->salesRep)->get(route('crm.leads.show', $lead->id));
        $response->assertStatus(200);
        $response->assertSee('Linked Partner:');
        $response->assertSee('Nexus Automation Corp');
        $response->assertSee('CUST-SHOW-12');
        $response->assertSee(route('master-data.partners.show', $partner->id));
    }

    public function test_updating_lead_partner_logs_activity_audit(): void
    {
        $partner1 = Partner::create([
            'partner_number' => 'CUST-AUD-01',
            'name' => 'First Tech Ltd',
            'type' => PartnerType::CUSTOMER,
            'is_active' => true,
        ]);

        $lead = Lead::create([
            'company_name' => 'Initial Prospect Name',
            'contact_name' => 'Ananya Sengupta',
            'status' => LeadStatus::NEW,
            'priority' => LeadPriority::MEDIUM,
            'estimated_value' => 25000.00,
            'probability_percent' => 30,
            'source' => 'direct',
            'created_by_id' => $this->salesRep->id,
            'assigned_to_id' => $this->salesRep->id,
        ]);

        // Link partner1
        $response = $this->actingAs($this->salesRep)->put(route('crm.leads.update', $lead->id), [
            'partner_id' => $partner1->id,
            'company_name' => 'First Tech Ltd',
            'contact_name' => 'Ananya Sengupta',
            'status' => 'new',
            'priority' => 'medium',
            'estimated_value' => 25000.00,
            'probability_percent' => 30,
            'source' => 'direct',
        ]);
        $response->assertRedirect(route('crm.leads.show', $lead->id));

        $lead->refresh();
        $this->assertEquals($partner1->id, $lead->partner_id);

        $activity = LeadActivity::where('lead_id', $lead->id)
            ->where('description', 'like', '%Associated partner linked: First Tech Ltd%')
            ->first();
        $this->assertNotNull($activity);
    }

    public function test_partner_show_page_displays_crm_tab_and_directory_button(): void
    {
        $partner = Partner::create([
            'partner_number' => 'CUST-SHOW-TAB',
            'name' => 'Apex Aerospace Ltd',
            'type' => PartnerType::CUSTOMER,
            'is_active' => true,
        ]);

        $lead = Lead::create([
            'partner_id' => $partner->id,
            'company_name' => 'Apex Aerospace Ltd',
            'contact_name' => 'Manoj Joshi',
            'status' => LeadStatus::PROPOSAL_SENT,
            'priority' => LeadPriority::URGENT,
            'estimated_value' => 120000.00,
            'probability_percent' => 85,
            'created_by_id' => $this->salesRep->id,
            'assigned_to_id' => $this->salesRep->id,
        ]);

        $response = $this->actingAs($this->admin)->get(route('master-data.partners.show', $partner->id));
        $response->assertStatus(200);
        $response->assertSee('View in CRM Directory &rarr;', false);
        $response->assertSee(route('crm.leads.index', ['partner_id' => $partner->id]));
        $response->assertSee($lead->lead_number);
        $response->assertSee('Proposal Sent');
    }
}
