<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WarehouseLocationSeeder extends Seeder
{
    /**
     * Seed professional warehouse facilities and sub-location coordinates.
     */
    public function run(): void
    {
        // =========================================================================
        // 1. PROFESSIONAL WAREHOUSE MASTER FACILITIES
        // =========================================================================
        $warehouses = [
            [
                'code' => 'WH-RAW-01',
                'name' => 'Raw Materials & Components Logistics Hub',
                'location' => 'Building A, Heavy Industrial Park, Sector 4, Chicago IL',
                'is_active' => true,
            ],
            [
                'code' => 'WH-FG-01',
                'name' => 'Finished Goods Distribution Center',
                'location' => 'Midwest Logistics Center, Terminal Gate 12, Chicago IL',
                'is_active' => true,
            ],
            [
                'code' => 'WH-WIP-01',
                'name' => 'Shop-Floor WIP & Line-Side Buffer',
                'location' => 'Manufacturing Facility Unit 2, Production Corridor B',
                'is_active' => true,
            ],
            [
                'code' => 'WH-RMA-01',
                'name' => 'Quarantine & Warranty Service Depot',
                'location' => 'Technical Services Wing, Depot Bay C-03, Chicago IL',
                'is_active' => true,
            ],
        ];

        $warehouseModels = [];
        foreach ($warehouses as $whData) {
            $warehouseModels[$whData['code']] = Warehouse::updateOrCreate(
                ['code' => $whData['code']],
                $whData
            );
        }

        $rawWh = $warehouseModels['WH-RAW-01'];
        $fgWh = $warehouseModels['WH-FG-01'];
        $wipWh = $warehouseModels['WH-WIP-01'];
        $rmaWh = $warehouseModels['WH-RMA-01'];

        // =========================================================================
        // 2. RAW MATERIALS HUB LOCATIONS (WH-RAW-01)
        // =========================================================================
        $rawLocations = [
            // Aisle 01: Heavy Sheet Metal, Coils & Plates
            ['code' => 'A01-R01-S1-B01', 'aisle' => 'A01', 'rack' => 'R01', 'shelf' => 'S1', 'bin' => 'B01', 'max_capacity' => 5000.0000],
            ['code' => 'A01-R01-S1-B02', 'aisle' => 'A01', 'rack' => 'R01', 'shelf' => 'S1', 'bin' => 'B02', 'max_capacity' => 5000.0000],
            ['code' => 'A01-R01-S2-B01', 'aisle' => 'A01', 'rack' => 'R01', 'shelf' => 'S2', 'bin' => 'B01', 'max_capacity' => 3500.0000],
            ['code' => 'A01-R01-S2-B02', 'aisle' => 'A01', 'rack' => 'R01', 'shelf' => 'S2', 'bin' => 'B02', 'max_capacity' => 3500.0000],
            ['code' => 'A01-R02-S1-B01', 'aisle' => 'A01', 'rack' => 'R02', 'shelf' => 'S1', 'bin' => 'B01', 'max_capacity' => 4000.0000],
            ['code' => 'A01-R02-S2-B01', 'aisle' => 'A01', 'rack' => 'R02', 'shelf' => 'S2', 'bin' => 'B01', 'max_capacity' => 4000.0000],

            // Aisle 02: Fasteners, Hinges, Hardware, and Mechanisms
            ['code' => 'A02-R01-S1-B01', 'aisle' => 'A02', 'rack' => 'R01', 'shelf' => 'S1', 'bin' => 'B01', 'max_capacity' => 1500.0000],
            ['code' => 'A02-R01-S1-B02', 'aisle' => 'A02', 'rack' => 'R01', 'shelf' => 'S1', 'bin' => 'B02', 'max_capacity' => 1500.0000],
            ['code' => 'A02-R01-S2-B01', 'aisle' => 'A02', 'rack' => 'R01', 'shelf' => 'S2', 'bin' => 'B01', 'max_capacity' => 1200.0000],
            ['code' => 'A02-R01-S2-B02', 'aisle' => 'A02', 'rack' => 'R01', 'shelf' => 'S2', 'bin' => 'B02', 'max_capacity' => 1200.0000],
            ['code' => 'A02-R02-S1-B01', 'aisle' => 'A02', 'rack' => 'R02', 'shelf' => 'S1', 'bin' => 'B01', 'max_capacity' => 2000.0000],
            ['code' => 'A02-R02-S2-B01', 'aisle' => 'A02', 'rack' => 'R02', 'shelf' => 'S2', 'bin' => 'B01', 'max_capacity' => 2000.0000],

            // Aisle 03: Paints, Polymers & Chemical Drums
            ['code' => 'A03-R01-S1-B01', 'aisle' => 'A03', 'rack' => 'R01', 'shelf' => 'S1', 'bin' => 'B01', 'max_capacity' => 600.0000],
            ['code' => 'A03-R01-S1-B02', 'aisle' => 'A03', 'rack' => 'R01', 'shelf' => 'S1', 'bin' => 'B02', 'max_capacity' => 600.0000],
            ['code' => 'A03-R01-S2-B01', 'aisle' => 'A03', 'rack' => 'R01', 'shelf' => 'S2', 'bin' => 'B01', 'max_capacity' => 400.0000],

            // Receiving Staging Bays
            ['code' => 'STAGE-IN-01', 'aisle' => 'STAGE', 'rack' => 'IN', 'shelf' => 'S1', 'bin' => 'P01', 'max_capacity' => 10000.0000],
            ['code' => 'STAGE-IN-02', 'aisle' => 'STAGE', 'rack' => 'IN', 'shelf' => 'S1', 'bin' => 'P02', 'max_capacity' => 10000.0000],
        ];

        foreach ($rawLocations as $locData) {
            WarehouseLocation::updateOrCreate(
                ['warehouse_id' => $rawWh->id, 'code' => $locData['code']],
                array_merge($locData, ['is_active' => true])
            );
        }

        // =========================================================================
        // 3. FINISHED GOODS DISTRIBUTION LOCATIONS (WH-FG-01)
        // =========================================================================
        $fgLocations = [
            // Aisle FG01: Heavy Modular Cabinets & Enclosures
            ['code' => 'FG01-R01-S1-B01', 'aisle' => 'FG01', 'rack' => 'R01', 'shelf' => 'S1', 'bin' => 'B01', 'max_capacity' => 100.0000],
            ['code' => 'FG01-R01-S1-B02', 'aisle' => 'FG01', 'rack' => 'R01', 'shelf' => 'S1', 'bin' => 'B02', 'max_capacity' => 100.0000],
            ['code' => 'FG01-R01-S2-B01', 'aisle' => 'FG01', 'rack' => 'R01', 'shelf' => 'S2', 'bin' => 'B01', 'max_capacity' => 100.0000],
            ['code' => 'FG01-R01-S2-B02', 'aisle' => 'FG01', 'rack' => 'R01', 'shelf' => 'S2', 'bin' => 'B02', 'max_capacity' => 100.0000],
            ['code' => 'FG01-R02-S1-B01', 'aisle' => 'FG01', 'rack' => 'R02', 'shelf' => 'S1', 'bin' => 'B01', 'max_capacity' => 100.0000],
            ['code' => 'FG01-R02-S2-B01', 'aisle' => 'FG01', 'rack' => 'R02', 'shelf' => 'S2', 'bin' => 'B01', 'max_capacity' => 100.0000],

            // Aisle FG02: Pre-Packaged Assemblies & Network Racks
            ['code' => 'FG02-R01-S1-B01', 'aisle' => 'FG02', 'rack' => 'R01', 'shelf' => 'S1', 'bin' => 'B01', 'max_capacity' => 80.0000],
            ['code' => 'FG02-R01-S1-B02', 'aisle' => 'FG02', 'rack' => 'R01', 'shelf' => 'S1', 'bin' => 'B02', 'max_capacity' => 80.0000],
            ['code' => 'FG02-R01-S2-B01', 'aisle' => 'FG02', 'rack' => 'R01', 'shelf' => 'S2', 'bin' => 'B01', 'max_capacity' => 80.0000],

            // Outbound Shipping Docks & Marshalling
            ['code' => 'DOCK-OUT-01', 'aisle' => 'DOCK', 'rack' => 'OUT', 'shelf' => 'S1', 'bin' => 'BAY1', 'max_capacity' => 500.0000],
            ['code' => 'DOCK-OUT-02', 'aisle' => 'DOCK', 'rack' => 'OUT', 'shelf' => 'S1', 'bin' => 'BAY2', 'max_capacity' => 500.0000],
        ];

        foreach ($fgLocations as $locData) {
            WarehouseLocation::updateOrCreate(
                ['warehouse_id' => $fgWh->id, 'code' => $locData['code']],
                array_merge($locData, ['is_active' => true])
            );
        }

        // =========================================================================
        // 4. SHOP-FLOOR WIP BUFFER (WH-WIP-01)
        // =========================================================================
        $wipLocations = [
            ['code' => 'WIP-LINE-CNC', 'aisle' => 'LINE', 'rack' => 'CNC', 'shelf' => 'IN', 'bin' => 'B01', 'max_capacity' => 50.0000],
            ['code' => 'WIP-LINE-WELD', 'aisle' => 'LINE', 'rack' => 'WELD', 'shelf' => 'IN', 'bin' => 'B01', 'max_capacity' => 50.0000],
            ['code' => 'WIP-LINE-ASSY', 'aisle' => 'LINE', 'rack' => 'ASSY', 'shelf' => 'FEED', 'bin' => 'B01', 'max_capacity' => 100.0000],
            ['code' => 'WIP-STAGE-QC', 'aisle' => 'LINE', 'rack' => 'QC', 'shelf' => 'STAGE', 'bin' => 'B01', 'max_capacity' => 40.0000],
        ];

        foreach ($wipLocations as $locData) {
            WarehouseLocation::updateOrCreate(
                ['warehouse_id' => $wipWh->id, 'code' => $locData['code']],
                array_merge($locData, ['is_active' => true])
            );
        }

        // =========================================================================
        // 5. QUARANTINE & RMA REPAIR DEPOT (WH-RMA-01)
        // =========================================================================
        $rmaLocations = [
            ['code' => 'RMA-TRIAGE-01', 'aisle' => 'RMA', 'rack' => 'TRIAGE', 'shelf' => 'S1', 'bin' => 'B01', 'max_capacity' => 30.0000],
            ['code' => 'RMA-QUARANTINE-01', 'aisle' => 'RMA', 'rack' => 'QUAR', 'shelf' => 'S1', 'bin' => 'B01', 'max_capacity' => 50.0000],
            ['code' => 'RMA-REPAIR-BENCH', 'aisle' => 'RMA', 'rack' => 'BENCH', 'shelf' => 'S1', 'bin' => 'B01', 'max_capacity' => 20.0000],
            ['code' => 'RMA-DISPATCH-READY', 'aisle' => 'RMA', 'rack' => 'READY', 'shelf' => 'S1', 'bin' => 'B01', 'max_capacity' => 30.0000],
        ];

        foreach ($rmaLocations as $locData) {
            WarehouseLocation::updateOrCreate(
                ['warehouse_id' => $rmaWh->id, 'code' => $locData['code']],
                array_merge($locData, ['is_active' => true])
            );
        }

        // =========================================================================
        // 6. SYNCHRONIZE PHYSICAL PUT-AWAY LOCATIONS ON STOCK MOVEMENTS
        // =========================================================================
        // Map catalog items to designated primary bins
        $locationAssignments = [
            // Raw Warehouse assignments
            ['sku' => 'RAW-STL-01', 'wh_code' => 'WH-RAW-01', 'bin_code' => 'A01-R01-S1-B01'],
            ['sku' => 'RAW-TUB-50', 'wh_code' => 'WH-RAW-01', 'bin_code' => 'A01-R02-S1-B01'],
            ['sku' => 'RAW-TOP-2M', 'wh_code' => 'WH-RAW-01', 'bin_code' => 'A01-R01-S2-B01'],
            ['sku' => 'RAW-HNG-01', 'wh_code' => 'WH-RAW-01', 'bin_code' => 'A02-R01-S1-B01'],
            ['sku' => 'RAW-LCK-01', 'wh_code' => 'WH-RAW-01', 'bin_code' => 'A02-R01-S1-B02'],
            ['sku' => 'RAW-SCRW-01', 'wh_code' => 'WH-RAW-01', 'bin_code' => 'A02-R01-S2-B01'],
            ['sku' => 'RAW-CST-01', 'wh_code' => 'WH-RAW-01', 'bin_code' => 'A02-R02-S1-B01'],
            ['sku' => 'RAW-PNT-01', 'wh_code' => 'WH-RAW-01', 'bin_code' => 'A03-R01-S1-B01'],
            ['sku' => 'RAW-EPX-BLU', 'wh_code' => 'WH-RAW-01', 'bin_code' => 'A03-R01-S1-B02'],

            // Finished Goods assignments
            ['sku' => 'CAB-IND-01', 'wh_code' => 'WH-FG-01', 'bin_code' => 'FG01-R01-S1-B01'],
            ['sku' => 'WB-HD-200', 'wh_code' => 'WH-FG-01', 'bin_code' => 'FG02-R01-S1-B01'],
            ['sku' => 'RAW-STL-01', 'wh_code' => 'WH-FG-01', 'bin_code' => 'FG01-R01-S2-B01'],
            ['sku' => 'RAW-HNG-01', 'wh_code' => 'WH-FG-01', 'bin_code' => 'FG01-R01-S2-B02'],
            ['sku' => 'RAW-CST-01', 'wh_code' => 'WH-FG-01', 'bin_code' => 'FG02-R01-S1-B02'],
            ['sku' => 'TROLLEY-HEAVY-01', 'wh_code' => 'WH-FG-01', 'bin_code' => 'FG02-R01-S1-B01'],
            ['sku' => 'PROD-WARRANTY-01', 'wh_code' => 'WH-FG-01', 'bin_code' => 'FG01-R01-S1-B02'],
        ];

        foreach ($locationAssignments as $assignment) {
            $product = Product::where('sku', $assignment['sku'])->first();
            $wh = $warehouseModels[$assignment['wh_code']] ?? null;

            if ($product && $wh) {
                $bin = WarehouseLocation::where('warehouse_id', $wh->id)
                    ->where('code', $assignment['bin_code'])
                    ->first();

                if ($bin) {
                    // Update matching unassigned movements to reflect storage in this bin
                    DB::table('stock_movements')
                        ->where('warehouse_id', $wh->id)
                        ->where('product_id', $product->id)
                        ->whereNull('warehouse_location_id')
                        ->update(['warehouse_location_id' => $bin->id]);
                }
            }
        }

        // =========================================================================
        // 7. LINE-SIDE WIP & RMA SERVICE DEPOT BASELINE BALANCES
        // =========================================================================
        /** @var \App\Services\InventoryService $inventoryService */
        $inventoryService = app(\App\Services\InventoryService::class);

        $steel = Product::where('sku', 'RAW-STL-01')->first();
        $hinges = Product::where('sku', 'RAW-HNG-01')->first();
        $cabinet = Product::where('sku', 'CAB-IND-01')->first();

        // Populate WIP buffer inventory if empty
        if ($steel && $wipWh && $inventoryService->getOnHandQuantity($steel, $wipWh) <= 0.0001) {
            $cncBin = WarehouseLocation::where('warehouse_id', $wipWh->id)->where('code', 'WIP-LINE-CNC')->first();
            $assyBin = WarehouseLocation::where('warehouse_id', $wipWh->id)->where('code', 'WIP-LINE-ASSY')->first();
            $qcBin = WarehouseLocation::where('warehouse_id', $wipWh->id)->where('code', 'WIP-STAGE-QC')->first();

            $inventoryService->recordMovement(
                product: $steel,
                warehouse: $wipWh,
                type: \App\Enums\StockMovementType::INITIAL_STOCK,
                direction: 'in',
                quantity: 20.0000,
                unitCost: 4.5000,
                notes: 'Line-side material staged for MO CNC sheet profiling',
                location: $cncBin
            );

            if ($hinges && $assyBin) {
                $inventoryService->recordMovement(
                    product: $hinges,
                    warehouse: $wipWh,
                    type: \App\Enums\StockMovementType::INITIAL_STOCK,
                    direction: 'in',
                    quantity: 8.0000,
                    unitCost: 1.2500,
                    notes: 'Hinge hardware delivered to assembly kit cart',
                    location: $assyBin
                );
            }

            if ($cabinet && $qcBin) {
                $inventoryService->recordMovement(
                    product: $cabinet,
                    warehouse: $wipWh,
                    type: \App\Enums\StockMovementType::INITIAL_STOCK,
                    direction: 'in',
                    quantity: 4.0000,
                    unitCost: 120.0000,
                    notes: 'Finished enclosures at in-line quality inspection staging',
                    location: $qcBin
                );
            }
        }

        // Populate RMA warranty depot stock if empty
        if ($cabinet && $rmaWh && $inventoryService->getOnHandQuantity($cabinet, $rmaWh) <= 0.0001) {
            $triageBin = WarehouseLocation::where('warehouse_id', $rmaWh->id)->where('code', 'RMA-TRIAGE-01')->first();
            $quarantineBin = WarehouseLocation::where('warehouse_id', $rmaWh->id)->where('code', 'RMA-QUARANTINE-01')->first();
            $benchBin = WarehouseLocation::where('warehouse_id', $rmaWh->id)->where('code', 'RMA-REPAIR-BENCH')->first();

            if ($triageBin) {
                $inventoryService->recordMovement(
                    product: $cabinet,
                    warehouse: $rmaWh,
                    type: \App\Enums\StockMovementType::INITIAL_STOCK,
                    direction: 'in',
                    quantity: 2.0000,
                    unitCost: 120.0000,
                    notes: 'Customer warranty return RMA-2026-001 awaiting technician triage',
                    location: $triageBin
                );
            }

            if ($quarantineBin) {
                $inventoryService->recordMovement(
                    product: $cabinet,
                    warehouse: $rmaWh,
                    type: \App\Enums\StockMovementType::INITIAL_STOCK,
                    direction: 'in',
                    quantity: 1.0000,
                    unitCost: 120.0000,
                    notes: 'Enclosure with cosmetic transit damage held in quarantine',
                    location: $quarantineBin
                );
            }

            if ($benchBin) {
                $inventoryService->recordMovement(
                    product: $cabinet,
                    warehouse: $rmaWh,
                    type: \App\Enums\StockMovementType::INITIAL_STOCK,
                    direction: 'in',
                    quantity: 1.0000,
                    unitCost: 120.0000,
                    notes: 'Unit undergoing latch & lock mechanism warranty replacement',
                    location: $benchBin
                );
            }
        }
    }
}
