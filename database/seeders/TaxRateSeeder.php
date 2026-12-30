<?php

namespace Database\Seeders;

use App\Models\TaxRate;
use Illuminate\Database\Seeder;

class TaxRateSeeder extends Seeder
{
    public function run(): void
    {
        $rates = [
            [
                'code' => 'GST_0',
                'name' => 'GST 0% (Exempt / Nil)',
                'rate' => 0.00,
                'cgst_rate' => 0.00,
                'sgst_rate' => 0.00,
                'igst_rate' => 0.00,
                'description' => 'Zero-rated and essential commodities exempt from GST',
                'is_default' => false,
                'is_active' => true,
            ],
            [
                'code' => 'GST_5',
                'name' => 'GST 5%',
                'rate' => 5.00,
                'cgst_rate' => 2.50,
                'sgst_rate' => 2.50,
                'igst_rate' => 5.00,
                'description' => 'Standard lower tier for basic goods and raw inputs',
                'is_default' => false,
                'is_active' => true,
            ],
            [
                'code' => 'GST_12',
                'name' => 'GST 12%',
                'rate' => 12.00,
                'cgst_rate' => 6.00,
                'sgst_rate' => 6.00,
                'igst_rate' => 12.00,
                'description' => 'Processed goods, precision tools, and intermediate components',
                'is_default' => false,
                'is_active' => true,
            ],
            [
                'code' => 'GST_18',
                'name' => 'GST 18%',
                'rate' => 18.00,
                'cgst_rate' => 9.00,
                'sgst_rate' => 9.00,
                'igst_rate' => 18.00,
                'description' => 'Standard enterprise goods, industrial machinery, and engineering services',
                'is_default' => true,
                'is_active' => true,
            ],
            [
                'code' => 'GST_28',
                'name' => 'GST 28%',
                'rate' => 28.00,
                'cgst_rate' => 14.00,
                'sgst_rate' => 14.00,
                'igst_rate' => 28.00,
                'description' => 'Heavy luxury hardware, specialized appliances, and top-tier goods',
                'is_default' => false,
                'is_active' => true,
            ],
        ];

        foreach ($rates as $data) {
            TaxRate::updateOrCreate(['code' => $data['code']], $data);
        }
    }
}
