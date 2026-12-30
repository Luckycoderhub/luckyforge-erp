<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Partner;
use App\Models\ServiceItem;
use App\Models\ServiceTicket;
use App\Models\ServiceTicketItem;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $customer = Partner::where('partner_number', 'CUST-0001')->firstOrFail();
        $technician = Employee::where('email', 'vikram.malhotra@luckyforge.local')->firstOrFail();
        $admin = User::where('email', 'admin@luckyforge.local')->firstOrFail();

        $service = ServiceItem::updateOrCreate(
            ['service_code' => 'SVC-BPL-LASER-01'],
            [
                'name' => 'CNC Fiber Laser Calibration and Optics Alignment',
                'sac_code' => '9987',
                'billing_type' => 'hourly',
                'standard_rate' => 8500.00,
                'tax_percent' => 18.00,
                'description' => 'Laser calibration, optics alignment and production test cut.',
                'is_active' => true,
            ]
        );

        $ticket = ServiceTicket::updateOrCreate(
            ['ticket_number' => 'JOB-2026-BPL-0001'],
            [
                'customer_id' => $customer->id,
                'assigned_technician_id' => $technician->id,
                'machine_name' => 'CNC Fiber Laser 3kW (Suryakamal Shopfloor Bay-3, Govindpura)',
                'machine_serial_no' => 'SUR-CNCFL-3KW-001',
                'site_location' => 'Plot 14, Govindpura Industrial Area, Bhopal, Madhya Pradesh 462023',
                'priority' => 'high',
                'fault_description' => 'Laser cutting optics lost focal alignment during an extended steel plate production shift.',
                'root_cause_analysis' => 'Laser cutting optics focal lens misalignment caused by thermal expansion during 12-hour steel plate shift.',
                'resolution_summary' => 'Recalibrated collimator sensor, replaced high-pressure nitrogen nozzle, and performed test cut on 16mm MS plate.',
                'status' => 'completed',
                'is_warranty_covered' => false,
                'scheduled_at' => now()->subDays(2),
                'dispatched_at' => now()->subDays(2),
                'completed_at' => now()->subDay(),
                'created_by_id' => $admin->id,
            ]
        );

        $line = ServiceTicketItem::updateOrCreate(
            [
                'service_ticket_id' => $ticket->id,
                'description' => 'Laser optics calibration and production test cut',
            ],
            [
                'item_type' => 'service',
                'service_item_id' => $service->id,
                'hsn_sac_code' => $service->sac_code,
                'quantity' => 1,
                'unit_price' => $service->standard_rate,
                'tax_percent' => $service->tax_percent,
                'is_covered_by_warranty' => false,
            ]
        );

        $line->calculateLineTotal();
        $line->save();
        $ticket->load('items');
        $ticket->recalculateTotals();
    }
}
