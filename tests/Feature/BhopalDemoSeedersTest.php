<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\EmployeeSeeder;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\PartnerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BhopalDemoSeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_bhopal_partner_seeder_is_localized_and_idempotent(): void
    {
        $this->seed(PartnerSeeder::class);
        $this->assertDatabaseCount('partners', 5);
        $this->assertDatabaseHas('partners', [
            'partner_number' => 'CUST-0001',
            'name' => 'Suryakamal Fabrications Pvt Ltd',
            'tax_id' => '23AABCS1234F1Z5',
        ]);
        $this->assertDatabaseHas('partners', [
            'partner_number' => 'SUPP-0001',
            'name' => 'BHEL Ancillary Machining Works',
            'tax_id' => '23AAACF7890S1Z6',
        ]);

        $this->seed(PartnerSeeder::class);
        $this->assertDatabaseCount('partners', 5);
    }

    public function test_canonical_demo_employees_are_created_idempotently(): void
    {
        $emails = [
            'admin@luckyforge.local',
            'rohan.verma@luckyforge.local',
            'pooja.patel@luckyforge.local',
            'vikram.malhotra@luckyforge.local',
            'sneha.kulkarni@luckyforge.local',
            'amit.tiwari@luckyforge.local',
            'rajesh.deshmukh@luckyforge.local',
        ];

        foreach ($emails as $email) {
            User::factory()->create(['email' => $email]);
        }

        $this->seed(EmployeeSeeder::class);
        $this->assertDatabaseCount('employees', 7);
        $this->assertDatabaseHas('employees', [
            'email' => 'vikram.malhotra@luckyforge.local',
            'first_name' => 'Vikram',
            'last_name' => 'Malhotra',
        ]);

        $this->seed(EmployeeSeeder::class);
        $this->assertDatabaseCount('employees', 7);

        $this->seed(PartnerSeeder::class);
        $this->seed(DemoDataSeeder::class);
        $this->assertDatabaseHas('service_tickets', [
            'ticket_number' => 'JOB-2026-BPL-0001',
            'machine_name' => 'CNC Fiber Laser 3kW (Suryakamal Shopfloor Bay-3, Govindpura)',
            'root_cause_analysis' => 'Laser cutting optics focal lens misalignment caused by thermal expansion during 12-hour steel plate shift.',
            'resolution_summary' => 'Recalibrated collimator sensor, replaced high-pressure nitrogen nozzle, and performed test cut on 16mm MS plate.',
        ]);

        $this->seed(DemoDataSeeder::class);
        $this->assertDatabaseCount('service_tickets', 1);
        $this->assertDatabaseCount('service_ticket_items', 1);
    }
}
