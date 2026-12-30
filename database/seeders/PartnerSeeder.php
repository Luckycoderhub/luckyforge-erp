<?php

namespace Database\Seeders;

use App\Enums\PartnerType;
use App\Models\Partner;
use Illuminate\Database\Seeder;

class PartnerSeeder extends Seeder
{
    public function run(): void
    {
        $partners = [
            [
                'partner_number' => 'CUST-0001',
                'name' => 'Suryakamal Fabrications Pvt Ltd',
                'type' => PartnerType::CUSTOMER,
                'tax_id' => '23AABCS1234F1Z5',
                'email' => 'procurement@suryakamal.local',
                'phone' => '+91 755 400 1001',
                'address' => 'Plot 14, Govindpura Industrial Area, Bhopal, Madhya Pradesh 462023',
            ],
            [
                'partner_number' => 'CUST-0002',
                'name' => 'Bhopal Engineering & Machine Tools Corp',
                'type' => PartnerType::CUSTOMER,
                'tax_id' => '23AAACB5678P1Z2',
                'email' => 'purchase@bhopalengineering.local',
                'phone' => '+91 755 400 1002',
                'address' => 'Plot 26, Govindpura Industrial Area, Bhopal, Madhya Pradesh 462023',
            ],
            [
                'partner_number' => 'CUST-0003',
                'name' => 'Madhya Bharat Fiber Laser Tech',
                'type' => PartnerType::CUSTOMER,
                'tax_id' => '23AAACD9012Q1Z9',
                'email' => 'accounts@mbfiberlaser.local',
                'phone' => '+91 755 400 1003',
                'address' => 'Zone II, MP Nagar, Bhopal, Madhya Pradesh 462011',
            ],
            [
                'partner_number' => 'CUST-0004',
                'name' => 'Narmada Heavy Automations Ltd',
                'type' => PartnerType::CUSTOMER,
                'tax_id' => '23AAACE3456R1Z4',
                'email' => 'procurement@narmadaautomations.local',
                'phone' => '+91 7480 400 1004',
                'address' => 'Sector D, Industrial Area, Mandideep, Madhya Pradesh 462046',
            ],
            [
                'partner_number' => 'SUPP-0001',
                'name' => 'BHEL Ancillary Machining Works',
                'type' => PartnerType::SUPPLIER,
                'tax_id' => '23AAACF7890S1Z6',
                'email' => 'orders@bhelancillary.local',
                'phone' => '+91 755 400 1005',
                'address' => 'BHEL Ancillary Estate, Govindpura, Bhopal, Madhya Pradesh 462023',
            ],
        ];

        foreach ($partners as $partner) {
            Partner::updateOrCreate(
                ['partner_number' => $partner['partner_number']],
                [...$partner, 'is_active' => true]
            );
        }
    }
}
