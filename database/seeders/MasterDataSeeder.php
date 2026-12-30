<?php

namespace Database\Seeders;

use App\Enums\ProductType;
use App\Models\Product;
use App\Models\UnitOfMeasure;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Units of Measure
        $uomKg = UnitOfMeasure::firstOrCreate(['code' => 'KG'], [
            'name' => 'Kilogram',
            'symbol' => 'kg',
            'is_active' => true,
        ]);

        $uomPcs = UnitOfMeasure::firstOrCreate(['code' => 'PCS'], [
            'name' => 'Pieces',
            'symbol' => 'pcs',
            'is_active' => true,
        ]);

        $uomLtr = UnitOfMeasure::firstOrCreate(['code' => 'LTR'], [
            'name' => 'Liters',
            'symbol' => 'L',
            'is_active' => true,
        ]);

        UnitOfMeasure::firstOrCreate(['code' => 'MTR'], [
            'name' => 'Meters',
            'symbol' => 'm',
            'is_active' => true,
        ]);

        // 2. Warehouses
        Warehouse::firstOrCreate(['code' => 'WH-MAIN'], [
            'name' => 'Main Finished Goods Warehouse',
            'location' => 'Building A - Zone 1',
            'is_active' => true,
        ]);

        Warehouse::firstOrCreate(['code' => 'WH-RAW'], [
            'name' => 'Raw Materials Storage',
            'location' => 'Building B - Zone 2',
            'is_active' => true,
        ]);

        // 3. Business Partners
        $this->call(PartnerSeeder::class);

        // 4. Products for Section 16 Acceptance Scenario
        Product::firstOrCreate(['sku' => 'CAB-IND-01'], [
            'name' => 'Industrial Metal Cabinet',
            'description' => 'Heavy-duty steel dual-door locking cabinet',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $uomPcs->id,
            'standard_cost' => 120.0000,
            'selling_price' => 250.0000,
            'is_active' => true,
        ]);

        Product::firstOrCreate(['sku' => 'RAW-STL-01'], [
            'name' => 'Steel Sheet 2mm',
            'description' => 'Cold-rolled commercial grade steel sheet',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uomKg->id,
            'standard_cost' => 4.5000,
            'selling_price' => 0.0000,
            'is_active' => true,
        ]);

        Product::firstOrCreate(['sku' => 'RAW-HNG-01'], [
            'name' => 'Heavy Duty Steel Hinges',
            'description' => 'Reinforced door hinges for metal enclosures',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uomPcs->id,
            'standard_cost' => 1.2500,
            'selling_price' => 0.0000,
            'is_active' => true,
        ]);

        Product::firstOrCreate(['sku' => 'RAW-LCK-01'], [
            'name' => 'Industrial Cam Lock',
            'description' => 'Standard keyed cylinder lock mechanism',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uomPcs->id,
            'standard_cost' => 3.7500,
            'selling_price' => 0.0000,
            'is_active' => true,
        ]);

        Product::firstOrCreate(['sku' => 'RAW-PNT-01'], [
            'name' => 'Industrial Powder Coating Paint',
            'description' => 'Matte grey anti-corrosive industrial finish',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uomLtr->id,
            'standard_cost' => 8.0000,
            'selling_price' => 0.0000,
            'is_active' => true,
        ]);
    }
}
